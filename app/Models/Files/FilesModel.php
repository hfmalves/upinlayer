<?php

namespace App\Models\Files;

use App\Models\Concerns\GeneratesUuid;
use App\Models\TenantModel;

/** Documents of the companies. Use FileStorage to add or remove them, so that the file follows the record. */
class FilesModel extends TenantModel
{
    use GeneratesUuid;

    protected $table = 'files';
    protected $returnType = 'array';
    protected $allowedFields = [
        'client_id',
        'uuid',
        'entity',
        'entity_id',
        'permission',
        'name',
        'path',
        'mime_type',
        'size',
        'created_by',
    ];
    protected $useTimestamps = true;
    protected $updatedField = '';
    protected $beforeInsert = ['ensureUuid'];

    /** Documents attached to a record. */
    public function attachedTo(string $entity, int $entityId): array
    {
        return $this->where('entity', $entity)->where('entity_id', $entityId)->orderBy('id', 'DESC')->findAll();
    }

    public function totalSize(): int
    {
        return (int) ($this->selectSum('size')->first()['size'] ?? 0);
    }
}
