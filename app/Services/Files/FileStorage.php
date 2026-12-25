<?php

namespace App\Services\Files;

use App\Models\Files\FilesModel;
use App\Services\PlanUsageService;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Files;

/**
 * The only way to store documents of a company. They stay outside the public folder, count towards the
 * storage of the plan and are opened through /files/{uuid}.
 */
class FileStorage
{
    public function __construct(private readonly string $root = WRITEPATH . 'uploads')
    {
    }

    /**
     * @param string|null $entity Table of the record the document belongs to.
     * @param string|null $permission Permission needed to open it. Without one, any user of the company can.
     *
     * @throws FileException When the document is not accepted.
     */
    public function upload(
        ?UploadedFile $file,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $permission = null,
    ): array {
        if ($file !== null && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new FileException(lang('Files.too_large', [config(Files::class)->maxMb]));
        }
        if ($file === null || !$file->isValid()) {
            throw new FileException(lang('Files.upload_error'));
        }

        return $this->store($file->getTempName(), $file->getClientName(), $entity, $entityId, $permission);
    }

    /** Stores a copy of a file that is already on the server, such as a generated document. */
    public function store(
        string $source,
        string $name,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $permission = null,
    ): array {
        $clientId = service('tenantContext')->clientId();
        $name = $this->cleanName($name);
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        // PHP remembers the size of a path. A long process may reuse the same one.
        clearstatcache(true, $source);
        $size = is_file($source) ? (int) filesize($source) : 0;
        $config = config(Files::class);
        if ($size === 0) {
            throw new FileException(lang('Files.upload_error'));
        }
        if ($size > $config->maxMb * 1048576) {
            throw new FileException(lang('Files.too_large', [$config->maxMb]));
        }
        // The type comes from the content. What the browser says is not trusted.
        $type = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($source);
        if (!in_array($type, $config->types[$extension] ?? [], true)) {
            throw new FileException(lang('Files.invalid_type', [implode(', ', array_keys($config->types))]));
        }
        $this->assertSpace($clientId, $size);

        $folder = $clientId . '/' . date('Y-m');
        $path = $folder . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
        $directory = $this->root . '/' . $folder;
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw $this->unavailable('Unable to create ' . $directory);
        }
        if (!@copy($source, $this->root . '/' . $path)) {
            throw $this->unavailable('Unable to write ' . $path);
        }
        try {
            $files = model(FilesModel::class);
            $id = $files->insert([
                'entity' => $entity,
                'entity_id' => $entityId,
                'permission' => $permission,
                'name' => $name,
                'path' => $path,
                'mime_type' => $type,
                'size' => $size,
                'created_by' => auth_user()['id'] ?? null,
            ]);

            return $files->find($id) ?? throw new \RuntimeException('The record was not saved.');
        } catch (\Throwable $error) {
            @unlink($this->root . '/' . $path);
            throw $this->unavailable($error->getMessage());
        }
    }

    /** @throws FileException When the plan has no room for that many more bytes. */
    public function assertSpace(int $clientId, int $bytes): void
    {
        $left = (new PlanUsageService())->storageLeft($clientId);
        if ($left !== null && $bytes > $left) {
            throw new FileException(lang('Files.no_space'));
        }
    }

    /** Full path of a document, or null when the file is not there. */
    public function path(array $file): ?string
    {
        $base = realpath($this->root . '/' . (int) $file['client_id']);
        $path = realpath($this->root . '/' . $file['path']);

        return $base && $path && str_starts_with($path, $base . DIRECTORY_SEPARATOR) && is_file($path) ? $path : null;
    }

    public function canOpen(array $file): bool
    {
        return empty($file['permission']) || auth_can($file['permission']);
    }

    /** Removes the document from the current company. */
    public function delete(int $id): bool
    {
        $files = model(FilesModel::class);
        $file = $files->find($id);
        if (!$file || !$files->delete($id)) {
            return false;
        }
        $path = $this->path($file);
        if ($path !== null && !@unlink($path)) {
            log_message('error', 'File was not removed: {path}', ['path' => $file['path']]);
        }

        return true;
    }

    private function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = trim(preg_replace('/[\x00-\x1F\x7F"]+/', '', mb_scrub($name)));
        $extension = pathinfo($name, PATHINFO_EXTENSION);

        return mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 150) . ($extension === '' ? '' : '.' . $extension);
    }

    private function unavailable(string $reason): FileException
    {
        log_message('error', 'File storage failed: {reason}', ['reason' => $reason]);

        return new FileException(lang('Files.upload_error'));
    }
}
