<?php

namespace App\Commands;

use App\Models\Platform\PlatformAdminsModel;
use App\Services\PasswordPolicy;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class AdminCreate extends BaseCommand
{
    protected $group = 'App';
    protected $name = 'admin:create';
    protected $description = 'Creates a platform administrator, or sets a new password for an existing one.';
    protected $usage = 'admin:create [email] [name]';
    protected $arguments = ['email' => 'Sign-in email', 'name' => 'Display name'];

    public function run(array $params)
    {
        $email = strtolower(trim($params[0] ?? CLI::prompt('Email', null, 'required')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Invalid email.');

            return EXIT_ERROR;
        }
        $model = model(PlatformAdminsModel::class);
        $existing = $model->where('email', $email)->first();
        if ($existing && CLI::prompt('This administrator exists. Set a new password?', ['y', 'n']) !== 'y') {
            return EXIT_SUCCESS;
        }
        $name = $existing['name'] ?? trim($params[1] ?? CLI::prompt('Name', null, 'required'));
        // Asked here and never accepted as an argument, so it does not stay in the shell history.
        $password = CLI::prompt('Password (12 to 72 characters)', null, 'required');
        if (!PasswordPolicy::accepts($password)) {
            CLI::error('The password must have between 12 and 72 characters.');

            return EXIT_ERROR;
        }
        $model->savePassword($email, $name, $password);
        CLI::write('Administrator saved. Sign in at ' . site_url('admin/login'), 'green');

        return EXIT_SUCCESS;
    }
}
