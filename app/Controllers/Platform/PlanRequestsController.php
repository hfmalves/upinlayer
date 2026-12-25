<?php

namespace App\Controllers\Platform;

use App\Models\Plans\PlanRequestsModel;
use App\Models\Plans\PlansModel;
use App\Services\Plans\PlanRequests;

/** Companies that asked for another plan. */
class PlanRequestsController extends PlatformController
{
    private const PAGE = 'admin/plan-requests';

    public function index()
    {
        $requests = model(PlanRequestsModel::class)->acrossTenants();
        $plans = array_column(model(PlansModel::class)->findAll(), null, 'id');
        $waiting = [];
        foreach ($requests->withCompany(true)->findAll() as $request) {
            $target = $plans[$request['plan_id']] ?? null;
            $waiting[] = $request + [
                'current' => $plans[$request['current_plan_id']] ?? null,
                'target' => $target,
                'effects' => $target === null
                    ? ['over' => [], 'modules' => []]
                    : (new PlanRequests())->effects((int) $request['client_id'], (int) $request['current_plan_id'], $target),
            ];
        }

        return view('platform/plan_requests/index', [
            'title' => lang('Platform.plan_requests'),
            'waiting' => $waiting,
            'decided' => $requests->withCompany(false)->paginate(20),
            'pager' => $requests->pager,
        ]);
    }

    public function approve(int $id)
    {
        return $this->decide($id, 'approve');
    }

    public function refuseRequest(int $id)
    {
        return $this->decide($id, 'refuse');
    }

    private function decide(int $id, string $decision)
    {
        $answer = trim((string) $this->request->getPost('answer'));
        if (!$this->validateData(['answer' => $answer], ['answer' => 'permit_empty|max_length[500]'])) {
            $errors = $this->fieldErrors(['answer' => 'Platform.request_answer']);

            return $this->refuse(self::PAGE, implode(' ', $errors), ['answer' => $answer], $errors);
        }
        try {
            $told = (new PlanRequests())->{$decision}($id, (string) session('platform_admin.name'), $answer);
        } catch (\InvalidArgumentException $error) {
            return $this->refuse(self::PAGE, lang('Billing.' . $error->getMessage()));
        } catch (\Throwable $error) {
            log_message('error', 'Plan decision failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse(self::PAGE, lang('Platform.save_error'));
        }
        $message = lang('Platform.request_' . ($decision === 'approve' ? 'approved' : 'refused'));

        return $this->done(self::PAGE, $told ? $message : $message . ' ' . lang('Platform.request_not_told'), !$told);
    }
}
