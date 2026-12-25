<?php

namespace App\Modules;

use App\Services\Access\PermissionCatalog;

/** Writes the starting files of a module: one area with list, creation, editing and removal. */
class ModuleGenerator
{
    private const RESERVED = ['admin', 'auth', 'language', 'logout', 'uploads', 'assets', 'app', 'module', 'modules'];

    /** @return list<string> Files created. */
    public function create(string $name, string $root): array
    {
        if (!preg_match('/^[A-Z][A-Za-z0-9]{1,29}$/D', $name)) {
            throw new \InvalidArgumentException('Use a name such as Buildings or WorkOrders.');
        }
        $key = strtolower(preg_replace('/(?<!^)(?=[A-Z])/', '_', $name));
        if (in_array($key, [...self::RESERVED, ...PermissionCatalog::baseModules()], true)) {
            throw new \InvalidArgumentException('Reserved name: ' . $name);
        }
        $target = rtrim($root, '/\\') . '/' . $name;
        if (file_exists($target)) {
            throw new \InvalidArgumentException('Module already exists: ' . $name);
        }

        $files = [
            'Module.php' => 'module',
            'Config/Routes.php' => 'routes',
            'Controllers/ItemsController.php' => 'controller',
            'Models/ItemModel.php' => 'model',
            'Views/items.php' => 'view',
            'Database/Migrations/' . date('Y-m-d-His') . "_Create{$name}Items.php" => 'migration',
        ];
        foreach (config(\Config\App::class)->supportedLocales as $locale) {
            $translated = is_file(__DIR__ . "/Stubs/language/{$locale}.stub");
            $files["Language/{$locale}/{$name}.php"] = 'language/' . ($translated ? $locale : 'en');
        }
        foreach ($files as $file => $stub) {
            $path = $target . '/' . $file;
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            file_put_contents(
                $path,
                strtr(file_get_contents(__DIR__ . '/Stubs/' . $stub . '.stub'), [
                    '{Name}' => $name,
                    '{key}' => $key,
                    '{path}' => str_replace('_', '-', $key),
                ]),
            );
        }

        return array_keys($files);
    }
}
