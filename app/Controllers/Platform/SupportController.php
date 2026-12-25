<?php

namespace App\Controllers\Platform;

use App\Services\Platform\SupportAccess;
use InvalidArgumentException;

/** Opens the account of a company to help it. Leaving is done with the normal sign-out address. */
class SupportController extends PlatformController
{
    public function store(int $clientId)
    {
        $page = 'admin/companies/' . $clientId;
        $reason = $this->request->getPost('reason');
        $reason = is_string($reason) ? trim($reason) : '';
        if (!$this->validateData(['reason' => $reason], ['reason' => 'required|max_length[200]'])) {
            $errors = $this->fieldErrors(['reason' => 'Support.reason']);

            return $this->refuse($page, implode(' ', $errors), [], $errors);
        }
        try {
            (new SupportAccess())->start($clientId, $reason);
        } catch (InvalidArgumentException $error) {
            return $this->refuse($page, lang('Support.' . $error->getMessage()));
        } catch (\Throwable $error) {
            log_message('error', 'Support access failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse($page, lang('Platform.save_error'));
        }

        return $this->done('dashboard', lang('Support.started'));
    }
}
