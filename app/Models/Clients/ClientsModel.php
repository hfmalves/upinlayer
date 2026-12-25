<?php

namespace App\Models\Clients;

use CodeIgniter\Model;

class ClientsModel extends Model
{
    protected $table = 'clients';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'uuid',
        'name',
        'slug',
        'plan_id',
        'plan_start_date',
        'plan_end_date',
        'plan_notice',
        'email',
        'phone',
        'vat_number',
        'activity_code',
        'address',
        'city',
        'postal_code',
        'country',
        'timezone',
        'locale',
        'logo',
        'status',
    ];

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

    /** Companies with their plan and number of users, for the platform area. */
    public function directory(array $filters = []): static
    {
        $users = $this->db->prefixTable('users');
        $clients = $this->db->prefixTable('clients');
        $this->select('clients.*, plans.name AS plan_name, plans.max_users')
            ->select(
                "(SELECT COUNT(*) FROM {$users} u WHERE u.client_id = {$clients}.id AND u.deleted_at IS NULL) AS users_count",
                false,
            )
            ->join('plans', 'plans.id = clients.plan_id', 'left')
            ->where('clients.deleted_at', null)
            ->orderBy('clients.name')
            ->orderBy('clients.id');
        if (($filters['q'] ?? '') !== '') {
            $this->groupStart()
                ->like('clients.name', $filters['q'])
                ->orLike('clients.email', $filters['q'])
                ->orLike('clients.vat_number', $filters['q'])
                ->groupEnd();
        }
        if (($filters['plan'] ?? 0) > 0) {
            $this->where('clients.plan_id', $filters['plan']);
        }
        if (in_array($filters['status'] ?? '', ['0', '1'], true)) {
            $this->where('clients.status', (int) $filters['status']);
        }

        return $this;
    }

    /** Users of the owner group of a company. */
    public function owners(int $clientId): array
    {
        return $this->db
            ->table('users u')
            ->select('u.id, u.name, u.email, u.status, u.last_login_at')
            ->join('settings_user_groups ug', 'ug.user_id = u.id AND ug.client_id = u.client_id')
            ->join('settings_permission_groups g', 'g.id = ug.group_id')
            ->where('u.client_id', $clientId)
            ->where('u.deleted_at', null)
            ->where('ug.deleted_at', null)
            ->where('g.code', 'owner')
            ->orderBy('u.name')
            ->get()
            ->getResultArray();
    }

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
}
