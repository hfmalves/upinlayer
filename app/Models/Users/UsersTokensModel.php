<?php

namespace App\Models\Users;

use CodeIgniter\Model;

class UsersTokensModel extends Model
{
    protected $table = 'users_tokens';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'user_id',
        'token',
        'type',
        'name',
        'abilities',
        'last_used_at',
        'expires_at',
        'revoked',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = false;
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

    /** Whether the signed-in session of this user is still allowed. */
    public function sessionIsOpen(int $userId, ?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        return $this->builder()
            ->where('user_id', $userId)
            ->where('type', 'auth')
            ->where('token', hash('sha256', $token))
            ->where('revoked', 0)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->countAllResults() > 0;
    }

    public function closeSession(string $token): void
    {
        $this->builder()
            ->where('type', 'auth')
            ->where('token', hash('sha256', $token))
            ->update(['revoked' => 1]);
    }

    /**
     * Ends the open sessions and cancels pending links. Used when the password changes.
     *
     * @param string|null $exceptToken Session that stays open.
     */
    public function revokeAll(int $userId, ?string $exceptToken = null): void
    {
        $builder = $this->builder()->where('user_id', $userId)->where('revoked', 0);
        if ($exceptToken !== null) {
            $builder->where('token !=', hash('sha256', $exceptToken));
        }
        $builder->update(['revoked' => 1]);
    }
}
