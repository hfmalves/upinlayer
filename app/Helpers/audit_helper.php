<?php

if (!function_exists('audit_filters')) {
    /** Filters, order and page size of the action log. Anything unexpected falls back to the default. */
    function audit_filters(\CodeIgniter\HTTP\IncomingRequest $request): array
    {
        $text = static function (string $field) use ($request): string {
            $value = $request->getGet($field);

            return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
        };
        $one = static function (string $field, array $allowed) use ($text): string {
            $value = $text($field);

            return in_array($value, $allowed, true) ? $value : $allowed[0];
        };
        $date = static function (string $field) use ($text): string {
            $value = $text($field);

            return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) ? $value : '';
        };

        return [
            'q' => $text('q'),
            'who' => $text('who'),
            'record' => $text('record'),
            'action' => $text('action'),
            'entity' => $text('entity'),
            'company' => $text('company'),
            'from' => $date('from'),
            'to' => $date('to'),
            'sort' => $one('sort', ['date', 'company', 'who', 'action', 'record', 'entity']),
            'dir' => $one('dir', ['desc', 'asc']),
            'size' => (int) $one('size', ['10', '25', '50', '100']),
        ];
    }
}

if (!function_exists('audit_actor')) {
    /** Who did it. Companies see that it was the platform, not the name of the administrator. */
    function audit_actor(array $log, bool $forPlatform): string
    {
        return match (true) {
            $log['actor_type'] === 'user' => (string) $log['actor_name'],
            $log['actor_type'] === 'platform' => $forPlatform
                ? (string) $log['actor_name']
                : lang('Audit.platform'),
            default => lang('Audit.system'),
        };
    }
}

if (!function_exists('audit_options')) {
    /** Translated names of the known actions or entities, in alphabetical order. */
    function audit_options(string $group): array
    {
        $options = lang('Audit.' . $group);
        if ($group === 'entities') {
            foreach (service('modules')->all() as $module) {
                $options = $module->entities() + $options;
            }
        }
        (new Collator(service('request')->getLocale()))->asort($options);

        return $options;
    }
}

if (!function_exists('audit_csv')) {
    /** Every record of the search as a CSV file that Excel opens correctly. */
    function audit_csv(\App\Models\AuditLogModel $logs, ?array $companies): \CodeIgniter\HTTP\DownloadResponse
    {
        $file = fopen('php://temp', 'w+');
        $write = static function (array $cells) use ($file): void {
            // A cell that starts like a formula would be executed by the spreadsheet.
            $cells = array_map(
                static fn ($cell): string => preg_replace('/^\s*[=+@\-]/', "'$0", (string) $cell),
                $cells,
            );
            fputcsv($file, $cells, ',', '"', '');
        };
        $columns = ['date', 'company', 'who', 'action', 'record', 'type', 'ip'];
        if ($companies === null) {
            unset($columns[1]);
        }
        fwrite($file, "\xEF\xBB\xBF");
        $write(array_map(static fn (string $column): string => lang('Audit.' . $column), $columns));
        $logs->chunk(1000, static function (array $log) use ($write, $companies): void {
            $row = [
                $log['created_at'],
                audit_company($log, $companies ?? []),
                audit_actor($log, $companies !== null),
                audit_label('actions', $log['action']),
                $log['label'],
                audit_label('entities', $log['entity']),
                $log['actor_type'] === 'platform' && $companies === null ? '' : $log['ip_address'],
            ];
            if ($companies === null) {
                unset($row[1]);
            }
            $write($row);
        });
        rewind($file);
        $content = stream_get_contents($file);
        fclose($file);

        return service('response')->download('audit-' . date('Y-m-d') . '.csv', $content);
    }
}

if (!function_exists('audit_company')) {
    /** Name of the company of a record, or of the platform. */
    function audit_company(array $log, array $companies): string
    {
        return $log['client_id'] === null
            ? lang('Audit.platform')
            : $companies[$log['client_id']] ?? '#' . $log['client_id'];
    }
}

if (!function_exists('audit_label')) {
    /** Translation of an action, entity or field, or its readable identifier when there is none. */
    function audit_label(string $group, string $key): string
    {
        if ($group === 'entities') {
            foreach (service('modules')->all() as $module) {
                if (isset($module->entities()[$key])) {
                    return $module->entities()[$key];
                }
            }
        }
        $labels = lang('Audit.' . $group);

        return (is_array($labels) ? $labels[$key] ?? null : null) ?? ucfirst(str_replace(['_', '.'], ' ', $key));
    }
}
