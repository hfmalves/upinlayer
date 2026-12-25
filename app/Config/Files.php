<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** Documents that companies can store. */
class Files extends BaseConfig
{
    public int $maxMb = 20;

    /** Extension => types that its content may have. Never add SVG or HTML: they can run code in the browser. */
    public array $types = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'txt' => ['text/plain'],
        'csv' => ['text/csv', 'text/plain', 'application/csv'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/zip',
            'application/octet-stream',
        ],
        'zip' => ['application/zip'],
    ];
}
