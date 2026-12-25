<?php

namespace App\Services\Legal;

use App\Models\Clients\ClientsModel;
use App\Models\Legal\LegalAcceptancesModel;
use App\Models\Legal\LegalDocumentsModel;
use Config\App;
use Config\Backup;
use Config\Legal;
use Config\Plans;
use Config\Retention;
use InvalidArgumentException;

/**
 * Terms, privacy and data processing agreement. The platform writes and publishes them; each published version is kept.
 *
 * The first drafts come from Database/Seeds/Data/legal. They are a starting point for a lawyer: what is between
 * brackets has to be decided, and a text that still has them cannot be published.
 */
final class LegalDocuments
{
    public const TYPES = ['terms', 'privacy', 'dpa'];

    /** The owner accepts these in the name of the company. The privacy policy only informs. */
    public const ACCEPTED = ['terms', 'dpa'];
    private const MAIN = 'pt';
    private const DRAFTS = APPPATH . 'Database/Seeds/Data/legal/';

    /** @var array<string, int>|null */
    private static ?array $current = null;

    /** @return array<string, int> Type => version that is public now. */
    public static function current(): array
    {
        if (self::$current === null || ENVIRONMENT === 'testing') {
            try {
                $rows = model(LegalDocumentsModel::class)
                    ->select('type, MAX(version) AS version')
                    ->where('published_at IS NOT NULL')
                    ->groupBy('type')
                    ->findAll();
            } catch (\Throwable) {
                // Pages without a database, such as an error page, still have a footer.
                return [];
            }
            $found = array_map(intval(...), array_column($rows, 'version', 'type'));
            self::$current = array_intersect_key(array_replace(array_flip(self::TYPES), $found), $found);
        }

        return self::$current;
    }

    /** The text for reading: in the language asked for or, without it, in Portuguese. */
    public function published(string $type, string $locale, ?int $version = null): ?array
    {
        $version ??= self::current()[$type] ?? null;
        $rows = $version === null ? [] : model(LegalDocumentsModel::class)
            ->where(['type' => $type, 'version' => $version, 'published_at IS NOT NULL' => null])
            ->findAll();
        $rows = array_filter(array_column($rows, null, 'locale'), static fn (array $row): bool => $row['body'] !== '');
        $row = $rows[$locale] ?? $rows[self::MAIN] ?? null;

        return $row;
    }

    /** @return array<string, array> Language => row of the version being prepared, created when there is none. */
    public function draft(string $type): array
    {
        $this->assertType($type);
        $model = model(LegalDocumentsModel::class);
        $rows = $model->where(['type' => $type, 'published_at' => null])->findAll();
        if ($rows === []) {
            $last = self::lastVersion($type);
            $old = $last === 0 ? [] : array_column(model(LegalDocumentsModel::class)->where(['type' => $type, 'version' => $last])->findAll(), null, 'locale');
            foreach (config(App::class)->supportedLocales as $locale) {
                [$title, $body] = $last === 0 ? $this->example($type, $locale) : [$old[$locale]['title'] ?? '', $old[$locale]['body'] ?? ''];
                $model->insert(['type' => $type, 'version' => $last + 1, 'locale' => $locale, 'title' => $title, 'body' => $body]);
            }
            $rows = $model->where(['type' => $type, 'published_at' => null])->findAll();
        }

        return array_column($rows, null, 'locale');
    }

    /** @param array<string, array{title: string, body: string}> $texts */
    public function save(string $type, array $texts): void
    {
        foreach ($this->draft($type) as $locale => $row) {
            if (isset($texts[$locale])) {
                model(LegalDocumentsModel::class)->update($row['id'], $texts[$locale]);
            }
        }
    }

    /** @return list<string> What is still missing to publish, as language keys and values. */
    public function missing(string $type): array
    {
        $rows = $this->draft($type);
        $missing = [];
        if (trim($rows[self::MAIN]['body'] ?? '') === '' || trim($rows[self::MAIN]['title']) === '') {
            $missing[] = lang('Legal.main_needed');
        }
        foreach ($rows as $locale => $row) {
            if (trim($row['body']) !== '' && trim($row['title']) === '') {
                $missing[] = strtoupper($locale) . ': ' . lang('Legal.title_needed');
            }
            $open = preg_match_all('/\[[^\]\n]+\]/u', $row['body']);
            if ($open > 0) {
                $missing[] = strtoupper($locale) . ': ' . lang('Legal.open_points', [$open]);
            }
            preg_match_all('/{{(\w+)}}/', $row['title'] . $row['body'], $found);
            foreach (array_unique($found[1]) as $name) {
                if (($this->values()[$name] ?? '') === '') {
                    $missing[] = strtoupper($locale) . ': ' . lang('Legal.value_needed', ['{{' . $name . '}}']);
                }
            }
        }

        return $missing;
    }

    /** From now on this is the public text. The values are written in it, so that it never changes afterwards. */
    public function publish(string $type): int
    {
        if ($this->missing($type) !== []) {
            throw new InvalidArgumentException('missing');
        }
        $now = date('Y-m-d H:i:s');
        $version = 0;
        $db = db_connect();
        $db->transException(true)->transStart();
        foreach ($this->draft($type) as $row) {
            $version = (int) $row['version'];
            model(LegalDocumentsModel::class)->update($row['id'], [
                'title' => $this->fill($row['title']),
                'body' => $this->fill($row['body']),
                'published_at' => $now,
            ]);
        }
        $db->transComplete();
        self::$current = null;

        return $version;
    }

    public function fill(string $text): string
    {
        foreach ($this->values() as $name => $value) {
            $text = str_replace('{{' . $name . '}}', $value, $text);
        }

        return $text;
    }

    /** @return list<string> Types that the current company has not accepted in the public version. */
    public function pending(): array
    {
        $current = array_intersect_key(self::current(), array_flip(self::ACCEPTED));
        if ($current === []) {
            return [];
        }
        $accepted = [];
        foreach (model(LegalAcceptancesModel::class)->findAll() as $row) {
            $accepted[$row['type']] = max($accepted[$row['type']] ?? 0, (int) $row['version']);
        }

        return array_keys(array_filter($current, static fn (int $version, string $type): bool => ($accepted[$type] ?? 0) < $version, ARRAY_FILTER_USE_BOTH));
    }

    public function isOwner(int $clientId, int $userId): bool
    {
        return in_array($userId, array_map(intval(...), array_column(model(ClientsModel::class)->owners($clientId), 'id')), true);
    }

    /** @return bool False when the text changed while it was being read. */
    public function accept(string $type, int $version, array $user, string $locale, string $ip): bool
    {
        if (!in_array($type, self::ACCEPTED, true) || (self::current()[$type] ?? null) !== $version) {
            return false;
        }
        if (!in_array($type, $this->pending(), true)) {
            return true;
        }
        $row = $this->published($type, $locale);
        model(LegalAcceptancesModel::class)->insert([
            'type' => $type,
            'version' => $version,
            'locale' => $row['locale'],
            'checksum' => hash('sha256', $row['title'] . "\n" . $row['body']),
            'user_id' => (int) $user['id'],
            'user_name' => $user['name'],
            'ip_address' => $ip,
        ]);

        return true;
    }

    /** Titles (##), lists (-) and paragraphs. Everything else is plain text. */
    public static function html(string $body): string
    {
        $html = '';
        $list = false;
        foreach (preg_split('/\R/u', trim($body)) as $line) {
            $line = trim($line);
            $item = str_starts_with($line, '- ');
            if ($list !== $item) {
                $html .= $item ? '<ul>' : '</ul>';
                $list = $item;
            }
            $html .= match (true) {
                $line === '' => '',
                $item => '<li>' . esc(substr($line, 2)) . '</li>',
                str_starts_with($line, '## ') => '<h2 class="h5 mt-4">' . esc(substr($line, 3)) . '</h2>',
                default => '<p>' . esc($line) . '</p>',
            };
        }

        return $html . ($list ? '</ul>' : '');
    }

    /** @return array<string, string> */
    private function values(): array
    {
        $legal = config(Legal::class);
        $retention = config(Retention::class);
        $backup = config(Backup::class);

        return [
            'product_name' => brand()->name,
            'provider_name' => $legal->name,
            'provider_tax_number' => $legal->taxNumber,
            'provider_address' => $legal->address,
            'provider_email' => $legal->email,
            'grace_days' => (string) config(Plans::class)->graceDays,
            'ip_days' => (string) $retention->ipDays,
            'audit_days' => (string) $retention->auditDays,
            'notification_days' => (string) $retention->notificationDays,
            'backup_days' => (string) $backup->keepDays,
            'backup_months' => (string) $backup->keepMonths,
        ];
    }

    private function example(string $type, string $locale): array
    {
        $file = self::DRAFTS . "{$type}.{$locale}.txt";
        if (!is_file($file)) {
            return ['', ''];
        }
        [$title, $body] = explode("\n", str_replace("\r", '', (string) file_get_contents($file)), 2);

        return [$title, trim($body)];
    }

    private static function lastVersion(string $type): int
    {
        return (int) (model(LegalDocumentsModel::class)->selectMax('version')->where('type', $type)->first()['version'] ?? 0);
    }

    private function assertType(string $type): void
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('Unknown document.');
        }
    }
}
