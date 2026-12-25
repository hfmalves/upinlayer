<?php

namespace App\Services\Plans;

use Config\Plans;
use DateTimeImmutable;

/** Where a company is in relation to the end of its plan. */
final class PlanStatus
{
    public const ACTIVE = 'active';
    public const ENDING = 'ending';
    public const GRACE = 'grace';
    public const READ_ONLY = 'read_only';

    private function __construct(
        public readonly string $state,
        public readonly ?string $endDate = null,
        /** First day on which the company can only read. */
        public readonly ?string $readOnlyDate = null,
        /** Days until the end. Negative after it. */
        public readonly ?int $daysLeft = null,
    ) {
    }

    /** @param array $company Row of the clients table. */
    public static function of(array $company, ?string $today = null): self
    {
        $end = $company['plan_end_date'] ?? null;
        if (!$end) {
            return new self(self::ACTIVE);
        }
        $config = config(Plans::class);
        $endDate = new DateTimeImmutable(substr($end, 0, 10));
        $daysLeft = (int) (new DateTimeImmutable($today ?? 'today'))->diff($endDate)->format('%r%a');
        $state = match (true) {
            $daysLeft < -$config->graceDays => self::READ_ONLY,
            $daysLeft < 0 => self::GRACE,
            $daysLeft <= max([0, ...$config->warningDays]) => self::ENDING,
            default => self::ACTIVE,
        };

        return new self(
            $state,
            $endDate->format('Y-m-d'),
            $endDate->modify('+' . ($config->graceDays + 1) . ' days')->format('Y-m-d'),
            $daysLeft,
        );
    }

    public function isReadOnly(): bool
    {
        return $this->state === self::READ_ONLY;
    }

    /** Identifies the notice due now, or null when there is nothing to say. Each one is sent once per end date. */
    public function notice(): ?string
    {
        if ($this->state === self::ACTIVE) {
            return null;
        }
        if ($this->state !== self::ENDING) {
            return $this->endDate . ':' . $this->state;
        }
        $reached = array_filter(
            config(Plans::class)->warningDays,
            fn (int $days): bool => $this->daysLeft <= $days,
        );

        return $reached === [] ? null : $this->endDate . ':' . min($reached);
    }
}
