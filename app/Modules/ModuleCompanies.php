<?php

namespace App\Modules;

/** Runs a daily task in each active company whose plan has a module. One that fails does not stop the others. */
final class ModuleCompanies
{
    /** @param callable(array): void $task Receives the row of the company, already as the current one. */
    public static function each(string $module, callable $task): void
    {
        $companies = db_connect()->table('clients')->where(['status' => 1, 'deleted_at' => null])->orderBy('id')->get()->getResultArray();
        foreach ($companies as $company) {
            $id = (int) $company['id'];
            if (!service('modules')->isEnabled($module, $id)) {
                continue;
            }
            try {
                service('tenantContext')->run($id, static fn () => $task($company));
            } catch (\Throwable $error) {
                log_message('error', '[{module}] company {id}: {message}', [
                    'module' => $module,
                    'id' => $id,
                    'message' => $error->getMessage(),
                ]);
            }
        }
    }

    /** @return list<int> Active users of the current company who have a permission. */
    public static function usersWho(string $permission): array
    {
        $users = db_connect()
            ->table('users')
            ->select('id')
            ->where(['client_id' => service('tenantContext')->clientId(), 'status' => 1, 'deleted_at' => null])
            ->get()
            ->getResultArray();

        return array_values(array_filter(
            array_map(intval(...), array_column($users, 'id')),
            static fn (int $user): bool => service('roles')->can($permission, $user),
        ));
    }
}
