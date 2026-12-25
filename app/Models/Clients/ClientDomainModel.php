<?php

namespace App\Models\Clients;

use App\Models\TenantModel;

/** Addresses where a company opens its area. See App\Services\Domains\CompanyDomains. */
class ClientDomainModel extends TenantModel
{
    /** Other values belong to public sites and are not used to sign in. */
    public const CONTEXT = 'admin';

    protected $table = 'client_domains';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = ['client_id', 'domain', 'context', 'type', 'is_primary', 'is_verified', 'status'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    // Validation
    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert = [];
    protected $afterInsert = [];
    protected $beforeUpdate = [];
    protected $afterUpdate = [];
    protected $beforeFind = [];
    protected $afterFind = [];
    protected $beforeDelete = [];
    protected $afterDelete = [];

    /** With the name of the company and whether its plan includes custom domains. */
    public function withCompany(): static
    {
        return $this->select('client_domains.*, clients.name AS company_name, plans.has_custom_domain')
            ->join('clients', 'clients.id = client_domains.client_id')
            ->join('plans', 'plans.id = clients.plan_id', 'left')
            ->where('client_domains.context', self::CONTEXT)
            ->where('client_domains.deleted_at', null)
            ->where('clients.deleted_at', null);
    }
}
