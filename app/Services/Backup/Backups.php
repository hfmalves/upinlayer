<?php

namespace App\Services\Backup;

use App\Services\Platform\TenantFiles;
use Config\Backup;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/** ZIP files with the database and the documents of every company. */
final class Backups
{
    private const NAME = '/\Abackup-(\d{4}-\d{2}-\d{2})-\d{6}\.zip\z/';
    private const DATABASE = 'database.sql';

    private readonly Backup $config;

    public function __construct(?Backup $config = null)
    {
        $this->config = $config ?? config(Backup::class);
    }

    /** @return string Name of the new backup. It is only kept after it was read back. */
    public function create(): string
    {
        $folder = $this->folder($this->config->folder);
        $lock = fopen($folder . '/.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new RuntimeException('Another backup is running.');
        }
        $name = 'backup-' . date('Y-m-d-His') . '.zip';
        $part = $folder . '/' . $name . '.part';
        $sql = $folder . '/' . $name . '.sql';
        try {
            (new DatabaseDump())->write($sql);
            $zip = new ZipArchive();
            if ($zip->open($part, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to create the backup.');
            }
            $this->add($zip, $sql, self::DATABASE);
            foreach (TenantFiles::roots() as $root => $path) {
                foreach ($this->files($path) as $relative => $file) {
                    $this->add($zip, $file, 'files/' . $root . '/' . $relative);
                }
            }
            if (!$zip->close()) {
                throw new RuntimeException('Unable to write the backup.');
            }
            $this->verify($part, (int) filesize($sql));
            if (!rename($part, $folder . '/' . $name)) {
                throw new RuntimeException('Unable to keep the backup.');
            }
        } finally {
            @unlink($sql);
            @unlink($part);
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        $this->copy($name);
        $this->clean();

        return $name;
    }

    /** @return list<array{name: string, size: int, date: string, copied: bool|null}> Newest first. */
    public function all(): array
    {
        $list = [];
        foreach ($this->names($this->config->folder) as $name) {
            $file = $this->config->folder . '/' . $name;
            $list[] = [
                'name' => $name,
                'size' => (int) filesize($file),
                'date' => date('Y-m-d H:i:s', (int) filemtime($file)),
                'copied' => $this->config->copyTo === '' ? null : is_file($this->config->copyTo . '/' . $name),
            ];
        }

        return $list;
    }

    public function isLate(): bool
    {
        $last = $this->all()[0]['date'] ?? null;

        return $last === null || strtotime($last) < time() - $this->config->warnAfter * HOUR;
    }

    public function path(string $name): ?string
    {
        $file = $this->config->folder . '/' . $name;

        return preg_match(self::NAME, $name) && is_file($file) ? $file : null;
    }

    /**
     * Puts back the database and the documents. Documents that are not in the backup stay.
     *
     * @param string|null $database Another database, to try the backup without touching the real one nor the documents.
     */
    public function restore(string $file, ?string $database = null): void
    {
        $sql = tempnam(sys_get_temp_dir(), 'sql');
        $zip = $this->open($file);
        try {
            $this->extract($zip, self::DATABASE, $sql);
            (new DatabaseDump($database))->read($sql);
            if ($database !== null) {
                return;
            }
            $roots = TenantFiles::roots();
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (!preg_match('~\Afiles/([a-z]+)/(.+)\z~s', $name, $part) || !isset($roots[$part[1]]) || in_array('..', explode('/', $part[2]), true)) {
                    continue;
                }
                $target = rtrim($roots[$part[1]], '/\\') . '/' . $part[2];
                $this->folder(dirname($target));
                $this->extract($zip, $name, $target);
            }
        } finally {
            $zip->close();
            @unlink($sql);
        }
    }

    private function add(ZipArchive $zip, string $file, string $name): void
    {
        if (!$zip->addFile($file, $name)) {
            throw new RuntimeException('Unable to add ' . $name);
        }
        if ($this->config->password !== '' && !$zip->setEncryptionName($name, ZipArchive::EM_AES_256, $this->config->password)) {
            throw new RuntimeException('This server cannot protect the backup with a password.');
        }
    }

    /** Reads the whole file again: a backup that does not open is worse than none. */
    private function verify(string $file, int $size): void
    {
        $zip = $this->open($file);
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stream = $zip->getStreamIndex($i);
                $read = 0;
                while ($stream && !feof($stream)) {
                    $read += strlen((string) fread($stream, 1048576));
                }
                $status = $zip->statIndex($i);
                if (!$stream || $read !== $status['size'] || ($status['name'] === self::DATABASE && $read !== $size)) {
                    throw new RuntimeException('The backup cannot be read back: ' . $status['name']);
                }
                fclose($stream);
            }
        } finally {
            $zip->close();
        }
    }

    private function open(string $file): ZipArchive
    {
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Unable to open the backup.');
        }
        if ($this->config->password !== '') {
            $zip->setPassword($this->config->password);
        }

        return $zip;
    }

    private function extract(ZipArchive $zip, string $name, string $target): void
    {
        $from = $zip->getStream($name) ?: throw new RuntimeException('Unable to read ' . $name . '. Check the password.');
        $to = fopen($target, 'wb') ?: throw new RuntimeException('Unable to write ' . $target);
        $copied = stream_copy_to_stream($from, $to);
        fclose($to);
        fclose($from);
        if ($copied !== ($zip->statName($name)['size'] ?? null)) {
            throw new RuntimeException('Unable to restore ' . $name);
        }
    }

    private function copy(string $name): void
    {
        if ($this->config->copyTo === '') {
            return;
        }
        $target = $this->folder($this->config->copyTo) . '/' . $name;
        $source = $this->config->folder . '/' . $name;
        if (!@copy($source, $target . '.part') || filesize($target . '.part') !== filesize($source) || !rename($target . '.part', $target)) {
            @unlink($target . '.part');
            throw new RuntimeException('The backup was made but not copied to the second folder.');
        }
    }

    /** Keeps the last days and the first backup of each of the last months. */
    private function clean(): void
    {
        $recent = date('Y-m-d', strtotime('-' . $this->config->keepDays . ' days'));
        $months = date('Y-m', strtotime('first day of -' . $this->config->keepMonths . ' months'));
        foreach (array_filter([$this->config->folder, $this->config->copyTo]) as $folder) {
            $first = [];
            foreach (array_reverse($this->names($folder)) as $name) {
                preg_match(self::NAME, $name, $match);
                $month = substr($match[1], 0, 7);
                $isFirst = !isset($first[$month]);
                $first[$month] = true;
                if ($match[1] < $recent && !($isFirst && $month >= $months)) {
                    @unlink($folder . '/' . $name);
                }
            }
        }
    }

    /** @return list<string> Newest first. */
    private function names(string $folder): array
    {
        $names = array_values(preg_grep(self::NAME, is_dir($folder) ? scandir($folder) ?: [] : []));
        rsort($names);

        return $names;
    }

    /** @return iterable<string, string> */
    private function files(string $folder): iterable
    {
        if (!is_dir($folder)) {
            return;
        }
        $folder = (string) realpath($folder);
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && !$file->isLink()) {
                yield str_replace('\\', '/', substr($file->getPathname(), strlen($folder) + 1)) => $file->getPathname();
            }
        }
    }

    private function folder(string $path): string
    {
        if (!is_dir($path) && !@mkdir($path, 0750, true) && !is_dir($path)) {
            throw new RuntimeException('Unable to create the folder ' . $path);
        }

        return rtrim($path, '/\\');
    }
}
