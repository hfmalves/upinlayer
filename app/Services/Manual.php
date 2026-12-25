<?php

namespace App\Services;

/**
 * Help manual: the chapters of the platform and those of the modules of the company (see Module::help).
 *
 * The texts are in the language files, as Help.{topic} and {Module}Help.{topic}. In them, [[File.key]] is the name of a
 * button or page, taken from its own translation, so the manual always says what is on the screen.
 */
final class Manual
{
    private const BASE = [
        'start' => ['paths' => ['setup', 'dashboard'], 'permission' => null, 'icon' => 'bi-rocket-takeoff'],
        'team' => ['paths' => ['settings/users', 'settings/permissions'], 'permission' => 'settings.users.view', 'icon' => 'bi-people'],
        'plan' => ['paths' => ['settings/company/plan'], 'permission' => 'settings.company.view', 'icon' => 'bi-box'],
        'account' => ['paths' => ['account'], 'permission' => null, 'icon' => 'bi-person'],
    ];

    /** @return list<array{name: string, topics: list<array{id: string, icon: string, url: string, title: string, intro: string, steps: list<string>, tips: list<string>}>}> */
    public function chapters(): array
    {
        $chapters = [];
        foreach ($this->sources() as [$name, $file, $prefix, $topics]) {
            $found = [];
            foreach ($topics as $key => $topic) {
                $text = lang("{$file}.{$key}");
                if (is_array($text)) {
                    $found[] = ['id' => "{$prefix}-{$key}", 'icon' => $topic['icon'], 'url' => site_url($this->path($topic))] + $text + ['tips' => []];
                }
            }
            if ($found !== []) {
                $chapters[] = ['name' => $name, 'topics' => $found];
            }
        }

        return $chapters;
    }

    /** Address of the manual, in the topic that explains a page when there is one. */
    public function address(string $page): string
    {
        $best = $id = '';
        foreach ($this->sources() as [, , $prefix, $topics]) {
            foreach ($topics as $key => $topic) {
                foreach ($topic['paths'] as $path) {
                    if (($page === $path || str_starts_with($page, $path . '/')) && strlen($path) > strlen($best)) {
                        [$best, $id] = [$path, "#{$prefix}-{$key}"];
                    }
                }
            }
        }

        return site_url('help') . $id;
    }

    /** A text of the manual in HTML, with the names of the screen in bold. */
    public static function html(string $text): string
    {
        return preg_replace_callback(
            '/\[\[([\w\/.]+)\]\]/',
            static fn (array $name): string => '<strong>' . esc(lang($name[1])) . '</strong>',
            esc($text),
        );
    }

    /** The first steps are only for who manages the company. */
    private function path(array $topic): string
    {
        return $topic['paths'][0] === 'setup' && !auth_can('settings.company.update') ? 'dashboard' : $topic['paths'][0];
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: array}> Name, language file, start of the ids and topics that the person can use */
    private function sources(): array
    {
        $sources = [[lang('Help.platform'), 'Help', 'app', self::BASE]];
        foreach (service('modules')->enabledFor((int) current_tenant_id()) as $key) {
            $module = service('modules')->all()[$key];
            $sources[] = [$module->name(), $module->folder() . 'Help', $key, $module->help()];
        }

        return array_map(static function (array $source): array {
            $source[3] = array_filter($source[3], static fn (array $topic): bool => $topic['permission'] === null || auth_can($topic['permission']));

            return $source;
        }, $sources);
    }
}
