<?php

namespace App\Commands;

use App\Models\Clients\ClientsModel;
use App\Services\Domains\CompanyDomains;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class DomainsCreate extends BaseCommand
{
    protected $group = 'App';
    protected $name = 'domains:create';
    protected $description = 'Gives a subdomain to every company without one. Run it after setting domains.base.';

    public function run(array $params)
    {
        $domains = service('domains');
        if ($domains->base() === '') {
            CLI::error('Set domains.base in .env first.');

            return EXIT_ERROR;
        }
        foreach (model(ClientsModel::class)->where('deleted_at', null)->findAll() as $company) {
            $clientId = (int) $company['id'];
            $ready = array_filter(
                $domains->all($clientId),
                static fn (array $row): bool => $row['type'] === CompanyDomains::SUBDOMAIN && $row['usable'],
            );
            if ($ready === []) {
                $domain = $domains->suggest($company['slug']);
                $domains->add($clientId, $domain, false);
                CLI::write($company['name'] . ': ' . $domain);
            }
        }

        return EXIT_SUCCESS;
    }
}
