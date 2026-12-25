<?php

namespace App\Models\Users;

use CodeIgniter\Model;

class UsersModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'uuid',
        'client_id',
        'name',
        'email',
        'password',
        'remember_token',
        'reset_token',
        'reset_token_expires',
        'two_factor_enabled',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'phone',
        'avatar',
        'email_verified_at',
        'last_login_at',
        'last_login_ip',
        'login_attempts',
        'blocked_until',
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

    /** Why a valid account may not be used (key in auth.php), or null. */
    public function accessError(array $user): ?string
    {
        if (!(bool) $user['status']) {
            return 'account_disabled';
        }
        $active = $this->db
            ->table('clients')
            ->where('id', (int) $user['client_id'])
            ->where('status', 1)
            ->where('deleted_at', null)
            ->countAllResults();

        return $active ? null : 'company_disabled';
    }
}
