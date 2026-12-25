<?php

namespace Modules\Channels\Services;

use App\Models\Settings\Company\SettingsCompanyModel;
use DateTimeImmutable;
use DateTimeZone;

/** When a channel imports by itself. The hours are those of the company, also when the clocks change. */
final class Schedule
{
    public const EVERY = ['hour', 'day', 'week'];

    /** Connections that the server can read alone. */
    public const CONNECTIONS = ['api_json', 'api_xml', 'mssql'];

    /** Whether the plan of the company includes imports without anyone asking for them. */
    public static function isAllowed(): bool
    {
        return db_connect()
            ->table('clients c')
            ->join('plans p', 'p.id = c.plan_id')
            ->where(['c.id' => (int) current_tenant_id(), 'p.has_automation' => 1])
            ->countAllResults() > 0;
    }

    /** @param array $channel schedule, schedule_hour and schedule_day @return string|null In the time zone of the application */
    public static function next(array $channel, ?DateTimeImmutable $now = null): ?string
    {
        $now = ($now ?? new DateTimeImmutable())->setTimezone(self::zone());
        $hour = (int) ($channel['schedule_hour'] ?? 0);
        $next = match ($channel['schedule'] ?? null) {
            // By elapsed time, because an hour is repeated or missing when the clocks change.
            'hour' => $now->setTimestamp($now->getTimestamp() + HOUR),
            'day' => $now->setTime($hour, 0) > $now ? $now->setTime($hour, 0) : $now->modify('+1 day')->setTime($hour, 0),
            'week' => self::weekly($now, (int) ($channel['schedule_day'] ?? 1), $hour),
            default => null,
        };

        return $next?->setTimezone(new DateTimeZone(app_timezone()))->format('Y-m-d H:i:s');
    }

    /** A saved date in the hours of the company. */
    public static function local(string $date): string
    {
        return (new DateTimeImmutable($date, new DateTimeZone(app_timezone())))->setTimezone(self::zone())->format('Y-m-d H:i');
    }

    private static function weekly(DateTimeImmutable $now, int $day, int $hour): DateTimeImmutable
    {
        $next = $now->modify('+' . (($day - (int) $now->format('N') + 7) % 7) . ' days')->setTime($hour, 0);

        return $next > $now ? $next : $next->modify('+7 days')->setTime($hour, 0);
    }

    private static function zone(): DateTimeZone
    {
        $name = model(SettingsCompanyModel::class)->first()['timezone'] ?? '';

        return new DateTimeZone(in_array($name, DateTimeZone::listIdentifiers(), true) ? $name : 'Europe/Lisbon');
    }
}
