<?php

namespace App\Services\Billing;

use CodeIgniter\HTTP\Files\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

/** PDF files of the invoices and receipts. They stay outside the public folder, one folder per record. */
class BillingDocuments
{
    public const KINDS = ['invoice', 'receipt'];
    private const MAX_BYTES = 10 * 1048576;

    public function __construct(private readonly string $root = WRITEPATH)
    {
    }

    /**
     * Path of a file sent in a form that is a real PDF, or null when none was chosen.
     *
     * @throws InvalidArgumentException When the file is not accepted.
     */
    public function accept(?UploadedFile $file): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!$file->isValid()) {
            throw new InvalidArgumentException('invalid_pdf');
        }
        $this->assertPdf($file->getTempName());

        return $file->getTempName();
    }

    /** Copies the file into the folder of the record. The result goes in invoice_file or receipt_file. */
    public function store(string $source, int $clientId, int $id, string $kind): string
    {
        $this->assertPdf($source);
        $folder = 'billing/' . $clientId . '/' . $id;
        $directory = $this->root . $folder;
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create ' . $folder);
        }
        $relative = $folder . '/' . $kind . '-' . bin2hex(random_bytes(8)) . '.pdf';
        if (!@copy($source, $this->root . $relative)) {
            throw new RuntimeException('Unable to write ' . $relative);
        }

        return $relative;
    }

    /** Full path of a saved document, only when it is in the folder of this record. */
    public function path(int $clientId, int $id, ?string $relative): ?string
    {
        if (!preg_match('~^billing/' . $clientId . '/' . $id . '/[a-zA-Z0-9_-]+\.pdf$~D', (string) $relative)) {
            return null;
        }
        $base = realpath($this->root . 'billing/' . $clientId . '/' . $id);
        $path = realpath($this->root . $relative);

        return $base && $path && str_starts_with($path, $base . DIRECTORY_SEPARATOR) && is_file($path) ? $path : null;
    }

    public function remove(int $clientId, int $id, ?string $relative): void
    {
        $path = $this->path($clientId, $id, $relative);
        if ($path !== null && !@unlink($path)) {
            log_message('error', 'Billing document was not removed: {path}', ['path' => $relative]);
        }
    }

    private function assertPdf(string $path): void
    {
        clearstatcache(true, $path);
        $size = is_file($path) ? (int) filesize($path) : 0;
        // The type comes from the content. The name and what the browser says are not trusted.
        if (
            $size === 0 ||
            $size > self::MAX_BYTES ||
            (new \finfo(FILEINFO_MIME_TYPE))->file($path) !== 'application/pdf'
        ) {
            throw new InvalidArgumentException('invalid_pdf');
        }
    }
}
