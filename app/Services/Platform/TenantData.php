<?php

namespace App\Services\Platform;

use App\Models\Clients\ClientsModel;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Everything a company has: exports it or deletes it for good.
 *
 * Tables are found by their client_id, so those of the modules are included without any extra work.
 */
final class TenantData
{
    private const SECRET = '/password|token|secret|recovery/i';
    private const BATCH = 500;

    public function __construct(
        private readonly BaseConnection $db,
        private readonly TenantFiles $files = new TenantFiles(),
    ) {
    }

    /** @return string Path of a temporary ZIP file. Whoever asks for it removes it. */
    public function export(int $clientId): string
    {
        $temporary = [];
        $target = $this->temporaryFile();
        $zip = new ZipArchive();
        try {
            if ($zip->open($target, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to create the export.');
            }
            // Waiting jobs are technical and encrypted.
            foreach (array_diff_key(['clients' => 'id'] + $this->tables(), ['jobs' => true]) as $table => $column) {
                $temporary[] = $file = $this->temporaryFile();
                $this->write($file, $table, $column, $clientId);
                $zip->addFile($file, 'data/' . $table . '.json');
            }
            foreach ($this->files->all($clientId) as $name => $path) {
                $zip->addFile($path, 'files/' . $name);
            }
            if (!$zip->close()) {
                throw new RuntimeException('Unable to write the export.');
            }
        } catch (\Throwable $error) {
            @unlink($target);
            throw $error;
        } finally {
            array_map('unlink', $temporary);
        }

        return $target;
    }

    /**
     * Cannot be undone. Only for a company that is already inactive.
     *
     * @return bool False when the data was deleted but some file was not.
     */
    public function delete(int $clientId): bool
    {
        $company = model(ClientsModel::class)->find($clientId);
        if (!$company) {
            throw new InvalidArgumentException('not_found');
        }
        if ($company['status']) {
            throw new InvalidArgumentException('delete_active');
        }
        $this->db->transException(true)->transStart();
        // Related tables follow the company. The others are cleared one by one.
        $this->db->table('clients')->where('id', $clientId)->delete();
        foreach ($this->tables() as $table => $column) {
            $this->db->table($table)->where($column, $clientId)->delete();
        }
        $this->db->transComplete();

        return $this->files->delete($clientId);
    }

    /** @return array<string, string> Table => column with the company. */
    private function tables(): array
    {
        $tables = [];
        foreach ($this->db->listTables() as $table) {
            $name = substr($table, strlen($this->db->DBPrefix));
            if ($this->db->fieldExists('client_id', $name)) {
                $tables[$name] = 'client_id';
            }
        }

        return $tables;
    }

    /** Written in parts so that a large table does not fill the memory. */
    private function write(string $file, string $table, string $column, int $clientId): void
    {
        $handle = fopen($file, 'wb');
        $sorted = $this->db->fieldExists('id', $table);
        $offset = 0;
        fwrite($handle, '[');
        do {
            $query = $this->db->table($table)->where($column, $clientId);
            if ($sorted) {
                $query->orderBy('id');
            }
            $rows = $query->limit(self::BATCH, $offset)->get()->getResultArray();
            foreach ($rows as $index => $row) {
                $row = array_filter(
                    $row,
                    static fn (string $field): bool => !preg_match(self::SECRET, $field),
                    ARRAY_FILTER_USE_KEY,
                );
                $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;
                fwrite($handle, ($offset + $index > 0 ? ',' : '') . "\n" . json_encode($row, $flags));
            }
            $offset += self::BATCH;
        } while (count($rows) === self::BATCH);
        fwrite($handle, "\n]\n");
        fclose($handle);
    }

    private function temporaryFile(): string
    {
        return tempnam(sys_get_temp_dir(), 'exp') ?: throw new RuntimeException('No temporary folder available.');
    }
}
