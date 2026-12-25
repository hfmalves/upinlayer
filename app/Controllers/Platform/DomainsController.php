<?php

namespace App\Controllers\Platform;

use App\Models\Clients\ClientsModel;
use App\Models\Plans\PlansModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use InvalidArgumentException;

/** Addresses of a company, managed by the platform. */
class DomainsController extends PlatformController
{
    public function store(int $clientId)
    {
        $plan = model(PlansModel::class)->find((int) $this->company($clientId)['plan_id']);

        return $this->change($clientId, 'added', fn () => service('domains')->add(
            $clientId,
            (string) $this->request->getPost('domain'),
            !empty($plan['has_custom_domain']),
        ));
    }

    public function verify(int $clientId, int $id)
    {
        return $this->change($clientId, 'verified', static function () use ($clientId, $id): void {
            if (!service('domains')->verify($clientId, $id)) {
                throw new InvalidArgumentException('not_pointing');
            }
        });
    }

    public function primary(int $clientId, int $id)
    {
        return $this->change(
            $clientId,
            'primary_saved',
            static fn () => service('domains')->makePrimary($clientId, $id),
        );
    }

    public function delete(int $clientId, int $id)
    {
        return $this->change($clientId, 'removed', static fn () => service('domains')->remove($clientId, $id));
    }

    /** Asked by the web server before it requests a certificate, so that it only does it for our domains. */
    public function allowed()
    {
        $host = strtolower(trim((string) $this->request->getGet('domain')));
        $known = $host === service('domains')->platformHost() || service('domains')->find($host) !== null;

        return $this->response->setStatusCode($known ? 200 : 404)->setBody($known ? 'ok' : 'unknown');
    }

    private function change(int $clientId, string $done, callable $task)
    {
        $this->company($clientId);
        $page = 'admin/companies/' . $clientId . '#domains';
        try {
            $task();
        } catch (InvalidArgumentException $error) {
            $message = lang('Domains.' . $error->getMessage());
            $typed = $this->typed();

            return $this->refuse($page, $message, $typed, $typed === [] ? [] : ['domain' => $message]);
        } catch (\Throwable $error) {
            log_message('error', 'Domain change failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse($page, lang('Platform.save_error'));
        }

        return $this->done($page, lang('Domains.' . $done));
    }

    private function typed(): array
    {
        $domain = $this->request->getPost('domain');

        return is_string($domain) ? ['domain' => $domain] : [];
    }

    private function company(int $id): array
    {
        return model(ClientsModel::class)->where('deleted_at', null)->find($id) ??
            throw PageNotFoundException::forPageNotFound();
    }
}
