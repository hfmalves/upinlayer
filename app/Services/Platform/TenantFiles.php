<?php

namespace App\Services\Platform;

use App\Exceptions\TenantException;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Every folder with files of a company. A new place to store files must be added here. */
final class TenantFiles
{
    /** @var array<string, string> Name used in the export => folder that holds one folder per company. */
    private array $roots;

    public function __construct(?array $roots = null)
    {
        $this->roots = $roots ?? self::roots();
    }

    /** @return array<string, string> Used by the backups too. */
    public static function roots(): array
    {
        return [
            'public' => FCPATH . 'uploads/company',
            'documents' => WRITEPATH . 'uploads',
            'billing' => WRITEPATH . 'billing',
        ];
    }

    /** @return iterable<string, string> Path inside the export => full path. */
    public function all(int $clientId): iterable
    {
        foreach ($this->folders($clientId) as $name => $folder) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
            );
            foreach ($files as $file) {
                if ($file->isFile() && !$file->isLink()) {
                    $relative = substr($file->getPathname(), strlen($folder) + 1);
                    yield $name . '/' . str_replace('\\', '/', $relative) => $file->getPathname();
                }
            }
        }
    }

    /** @return bool False when something could not be removed. */
    public function delete(int $clientId): bool
    {
        $done = true;
        foreach ($this->folders($clientId) as $folder) {
            $entries = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($entries as $entry) {
                $path = $entry->getPathname();
                $done = ($entry->isDir() && !$entry->isLink() ? @rmdir($path) : @unlink($path)) && $done;
            }
            unset($entries);
            $done = @rmdir($folder) && $done;
        }

        return $done;
    }

    /** @return array<string, string> Existing folders of the company. */
    private function folders(int $clientId): array
    {
        if ($clientId < 1) {
            throw new TenantException('Invalid company.');
        }
        $folders = array_map(static fn (string $root): string => rtrim($root, '/\\') . '/' . $clientId, $this->roots);

        return array_filter($folders, 'is_dir');
    }
}
