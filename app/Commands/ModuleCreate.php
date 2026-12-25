<?php

namespace App\Commands;

use App\Modules\ModuleGenerator;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ModuleCreate extends BaseCommand
{
    protected $group = 'App';
    protected $name = 'module:create';
    protected $description = 'Creates the starting files of a module in modules/.';
    protected $usage = 'module:create <Name>';
    protected $arguments = ['Name' => 'Name in CamelCase, for example Buildings.'];

    public function run(array $params)
    {
        try {
            $files = (new ModuleGenerator())->create($params[0] ?? CLI::prompt('Module name'), ROOTPATH . 'modules');
        } catch (\InvalidArgumentException $error) {
            CLI::error($error->getMessage());

            return EXIT_USER_INPUT;
        }
        foreach ($files as $file) {
            CLI::write('  ' . $file);
        }
        CLI::write(
            'Next: php spark migrate --all && php spark db:seed BaseSeeder, then enable it in /admin/plans.',
            'green',
        );

        return EXIT_SUCCESS;
    }
}
