<?php

namespace App\Models\Plans;

use App\Models\TenantModel;

class PlanRequestsModel extends TenantModel
{
    protected $table = 'plan_requests';
    protected $returnType = 'array';
    protected $allowedFields = [
        'client_id',
        'from_plan',
        'plan_id',
        'plan_name',
        'status',
        'waiting',
        'user_id',
        'user_name',
        'answer',
        'decided_by',
        'decided_at',
    ];
    protected $useTimestamps = true;
    // PlanRequests writes the plan names in the action log, which say more than the fields.
    protected bool $audited = false;

    /** The last request of the company, whatever its state. */
    public function last(): ?array
    {
        return $this->orderBy('id', 'DESC')->first();
    }

    /** With the company. The platform area uses it with acrossTenants(). */
    public function withCompany(bool $waiting): static
    {
        return $this->select('plan_requests.*, clients.name AS company_name, clients.plan_id AS current_plan_id')
            ->join('clients', 'clients.id = plan_requests.client_id')
            ->where('plan_requests.status' . ($waiting ? '' : ' !='), 'pending')
            ->orderBy('plan_requests.id', $waiting ? 'ASC' : 'DESC');
    }
}
