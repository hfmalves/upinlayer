<?php

namespace App\Services\Domains;

use Closure;

/** Finds out whether a domain points to one of our names or addresses. */
class DnsCheck
{
    private readonly Closure $lookup;

    /** @param Closure(string, int): array|null $lookup Replaced in the tests. */
    public function __construct(?Closure $lookup = null)
    {
        $this->lookup = $lookup ?? static fn (string $name, int $type): array => @dns_get_record($name, $type) ?: [];
    }

    /** @param list<string> $targets */
    public function pointsTo(string $domain, array $targets): bool
    {
        $targets = array_map(static fn (string $target): string => strtolower(rtrim($target, '.')), $targets);
        foreach (($this->lookup)($domain, DNS_CNAME) as $record) {
            if (in_array(strtolower(rtrim($record['target'] ?? '', '.')), $targets, true)) {
                return true;
            }
        }
        $own = [];
        foreach ($targets as $target) {
            $own = [...$own, ...filter_var($target, FILTER_VALIDATE_IP) ? [$target] : $this->addresses($target)];
        }

        return array_intersect($this->addresses($domain), $own) !== [];
    }

    /** @return list<string> */
    private function addresses(string $name): array
    {
        $records = [...($this->lookup)($name, DNS_A), ...($this->lookup)($name, DNS_AAAA)];

        return array_values(array_filter(array_map(static fn (array $row) => $row['ip'] ?? ($row['ipv6'] ?? null), $records)));
    }
}
