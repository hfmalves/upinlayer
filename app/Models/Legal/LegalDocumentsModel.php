<?php

namespace App\Models\Legal;

use CodeIgniter\Model;

class LegalDocumentsModel extends Model
{
    protected $table = 'legal_documents';
    protected $returnType = 'array';
    protected $allowedFields = ['type', 'version', 'locale', 'title', 'body', 'published_at'];
    protected $useTimestamps = true;
}
