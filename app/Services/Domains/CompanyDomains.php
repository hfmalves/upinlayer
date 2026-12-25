<?php

namespace App\Services\Domains;

use App\Models\Clients\ClientDomainModel;
use Config\App;
use Config\Domains;
use InvalidArgumentException;

/** Addresses of each company: which one a request belongs to, and the links sent to its users. */
class CompanyDomains
{
    public const SUBDOMAIN = 'subdomain';
    public const CUSTOM = 'domain';
    private const HOST = '/\A(?=.{4,253}\z)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]([a-z0-9-]{0,61}[a-z0-9])\z/';

    /** @var array<string, array|null> */
    private array $found = [];

    public function __construct(private readonly DnsCheck $dns = new DnsCheck())
    {
    }

    /** Host of the request. Null in commands and when it is not a full name, such as an IP or "localhost". */
    public function requestHost(): ?string
    {
        $host = strtolower((string) service('superglobals')->server('HTTP_HOST'));
        $host = explode(':', $host, 2)[0];

        return preg_match(self::HOST, $host) ? $host : null;
    }

    public function platformHost(): string
    {
        return strtolower((string) parse_url(config(App::class)->baseURL, PHP_URL_HOST));
    }

    /** Company of the address in use. Null in the address of the platform, which serves all of them. */
    public function current(): ?array
    {
        $host = $this->requestHost();

        return $host === null || $host === $this->platformHost() ? null : $this->find($host);
    }

    public function currentId(): ?int
    {
        return $this->current()['client_id'] ?? null;
    }

    /** @return array{client_id: int, name: string}|null Only for a domain that is ready to be used. */
    public function find(string $host): ?array
    {
        if (!array_key_exists($host, $this->found)) {
            $row = $this->model()->withCompany()->where('client_domains.domain', $host)->first();
            $this->found[$host] =
                $row && $this->isUsable($row)
                    ? ['client_id' => (int) $row['client_id'], 'name' => $row['company_name']]
                    : null;
        }

        return $this->found[$host];
    }

    /** Address for the links of a company. Built from the configuration, never from what the browser sent. */
    public function url(string $path, ?int $clientId): string
    {
        $base = rtrim(config(App::class)->baseURL, '/');
        $host = $clientId === null ? null : $this->mainHost($clientId);
        if ($host !== null) {
            $base = preg_replace('~^(https?://)[^/:]+~', '${1}' . $host, $base);
        }

        return $base . '/' . ltrim($path, '/');
    }

    /** @return list<array> Domains of a company, with "usable" and "in_plan". */
    public function all(int $clientId): array
    {
        return array_map(
            fn (array $row): array => $row + [
                'usable' => $this->isUsable($row),
                'in_plan' => $row['type'] === self::SUBDOMAIN || !empty($row['has_custom_domain']),
            ],
            $this->model()
                ->withCompany()
                ->where('client_domains.client_id', $clientId)
                ->orderBy('client_domains.is_primary', 'DESC')
                ->orderBy('client_domains.id')
                ->findAll(),
        );
    }

    /**
     * A plain name becomes a subdomain. A full one is a custom domain and must be verified before it is used.
     *
     * @throws InvalidArgumentException With a key of the Domains language file.
     */
    public function add(int $clientId, string $value, bool $customAllowed): int
    {
        $domain = $this->normalise($value);
        $base = $this->base();
        $type = $base !== '' && str_ends_with($domain, '.' . $base) ? self::SUBDOMAIN : self::CUSTOM;
        if ($type === self::SUBDOMAIN) {
            $name = substr($domain, 0, -strlen('.' . $base));
            if (str_contains($name, '.')) {
                throw new InvalidArgumentException('invalid');
            }
            if (in_array($name, config(Domains::class)->reserved, true)) {
                throw new InvalidArgumentException('reserved');
            }
        } elseif (!$customAllowed) {
            throw new InvalidArgumentException('not_in_plan');
        }
        if (in_array($domain, [$this->platformHost(), $base, 'www.' . $base], true)) {
            throw new InvalidArgumentException('reserved');
        }
        if ($this->model()->where('domain', $domain)->countAllResults() > 0) {
            throw new InvalidArgumentException('used');
        }
        $id = $this->model()
            ->forTenant($clientId)
            ->insert([
                'domain' => $domain,
                'context' => ClientDomainModel::CONTEXT,
                'type' => $type,
                'is_primary' => (int) ($type === self::SUBDOMAIN && $this->mainHost($clientId) === null),
                'is_verified' => (int) ($type === self::SUBDOMAIN),
                'status' => 1,
            ]);
        $this->found = [];

        return (int) $id;
    }

    /** Free subdomain for a company, taken from its identifier. Null when subdomains are off. */
    public function suggest(string $slug): ?string
    {
        $base = $this->base();
        if ($base === '') {
            return null;
        }
        $name = trim(substr(preg_replace('/[^a-z0-9-]+/', '-', strtolower($slug)), 0, 55), '-') ?: 'company';
        for ($suffix = 1; ; $suffix++) {
            $candidate = $name . ($suffix > 1 ? '-' . $suffix : '');
            if (
                !in_array($candidate, config(Domains::class)->reserved, true) &&
                $candidate . '.' . $base !== $this->platformHost() &&
                $this->model()
                    ->where('domain', $candidate . '.' . $base)
                    ->countAllResults() === 0
            ) {
                return $candidate . '.' . $base;
            }
        }
    }

    /** Confirms that a custom domain points to this server. */
    public function verify(int $clientId, int $id): bool
    {
        $row = $this->row($clientId, $id);
        if (!$this->dns->pointsTo($row['domain'], $this->targets())) {
            return false;
        }
        $this->found = [];

        return $this->model()
            ->forTenant($clientId)
            ->update($id, ['is_verified' => 1]);
    }

    public function makePrimary(int $clientId, int $id): void
    {
        $row = $this->row($clientId, $id);
        if (!$this->isUsable($row)) {
            throw new InvalidArgumentException('not_ready');
        }
        $domains = $this->model()->forTenant($clientId);
        $domains
            ->where('is_primary', 1)
            ->where('id !=', $id)
            ->set('is_primary', 0)
            ->update();
        $domains->update($id, ['is_primary' => 1]);
    }

    public function remove(int $clientId, int $id): void
    {
        $this->row($clientId, $id);
        $this->model()->forTenant($clientId)->delete($id);
        $this->found = [];
    }

    public function base(): string
    {
        return strtolower(trim(config(Domains::class)->base, '. '));
    }

    /** @return list<string> */
    public function targets(): array
    {
        return config(Domains::class)->targets ?: [$this->platformHost()];
    }

    private function mainHost(int $clientId): ?string
    {
        foreach ($this->all($clientId) as $row) {
            if ($row['usable']) {
                return $row['domain'];
            }
        }

        return null;
    }

    private function isUsable(array $row): bool
    {
        if (!$row['is_verified'] || !$row['status']) {
            return false;
        }

        return $row['type'] === self::SUBDOMAIN
            ? $this->base() !== '' && str_ends_with($row['domain'], '.' . $this->base())
            : !empty($row['has_custom_domain']);
    }

    private function row(int $clientId, int $id): array
    {
        return array_column($this->all($clientId), null, 'id')[$id] ??
            throw new InvalidArgumentException('not_found');
    }

    private function normalise(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = rtrim(preg_replace('~^https?://~', '', $value), '/.');
        if ($value !== '' && !str_contains($value, '.') && $this->base() !== '') {
            $value .= '.' . $this->base();
        }
        // Names with accents are kept in the form that DNS and browsers use.
        $ascii = $value === '' ? false : idn_to_ascii($value, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        if ($ascii === false || !preg_match(self::HOST, $ascii)) {
            throw new InvalidArgumentException('invalid');
        }

        return $ascii;
    }

    private function model(): ClientDomainModel
    {
        return model(ClientDomainModel::class)->acrossTenants();
    }
}
