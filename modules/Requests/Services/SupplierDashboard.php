<?php

namespace Modules\Requests\Services;

use App\Modules\DashboardPart;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\SupplierModel;
use Modules\Catalog\Services\Translations;
use Modules\Requests\Models\ItemModel;
use Modules\Requests\Models\RequestModel;

/**
 * What a supplier sees about its requests. It only has the ones sent to the same email as the request of the address:
 * whoever reads that mailbox already received all of them. Nothing else of the company is shown.
 */
final class SupplierDashboard extends DashboardPart
{
    private const REQUESTS = 200;
    private const LINES = 8;
    private const ANSWERED = ['answered', 'accepted'];

    /** @var list<array> */
    private array $requests;

    /** @var list<array> */
    private array $items = [];

    public function __construct(private readonly array $anchor)
    {
        $rows = model(RequestModel::class, false)
            ->where(['supplier_id' => $anchor['supplier_id'], 'status !=' => 'draft'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->findAll(self::REQUESTS);
        $email = mb_strtolower($anchor['email']);
        $this->requests = array_column(
            array_filter($rows, static fn (array $row): bool => mb_strtolower($row['email']) === $email),
            null,
            'id',
        );
        if ($this->requests !== []) {
            $this->items = model(ItemModel::class, false)->whereIn('request_id', array_keys($this->requests))->orderBy('id')->findAll();
        }
    }

    public function blocks(): array
    {
        $supplier = model(SupplierModel::class, false)->find($this->anchor['supplier_id']);
        $open = array_filter($this->requests, static fn (array $row): bool => $row['status'] === 'sent');
        // A closed request no longer waits for anything.
        $count = fn (string $status): int => count(array_filter(
            $this->items,
            fn (array $item): bool => $item['status'] === $status
                && ($status === 'accepted' || $this->requests[$item['request_id']]['status'] !== 'closed'),
        ));
        $steps = ['pending' => $count('pending'), 'returned' => $count('returned'), 'answered' => $count('answered'), 'accepted' => $count('accepted')];
        $todo = $steps['pending'] + $steps['returned'];
        $next = array_values(array_filter($open, static fn (array $row): bool => $row['due_date'] !== null))[0] ?? array_values($open)[0] ?? null;
        $documents = array_values(array_filter($this->items, static fn (array $item): bool => $item['file_uuid'] !== null));

        return [
            'supplier' => $supplier['legal_name'] ?? '',
            'pending' => $todo,
            'health' => [
                'percent' => self::percent($steps['answered'] + $steps['accepted'], array_sum($steps)),
                'label' => lang('Requests.portal_answered'),
            ],
            'actions' => $next && $todo > 0
                ? [['label' => lang('Requests.portal_answer_next'), 'url' => SupplierLink::url($next), 'icon' => 'bi-reply']]
                : [],
            'kpis' => [
                ['label' => lang('Requests.item_pending'), 'value' => $steps['pending'], 'icon' => 'bi-pencil-square', 'tone' => 'blue'],
                $this->deadline($next),
                ['label' => lang('Requests.portal_returned'), 'value' => $steps['returned'], 'icon' => 'bi-arrow-counterclockwise', 'tone' => 'orange'],
                ['label' => lang('Requests.portal_documents'), 'value' => count($documents), 'icon' => 'bi-paperclip', 'tone' => 'purple'],
            ],
            'cards' => [
                [
                    'type' => 'steps',
                    'title' => lang('Requests.portal_path'),
                    'help' => lang('Requests.portal_path_help'),
                    'size' => 12,
                    'items' => [
                        ['label' => lang('Requests.item_pending'), 'count' => $steps['pending'], 'tone' => 'blue'],
                        ['label' => lang('Requests.portal_returned'), 'count' => $steps['returned'], 'tone' => 'orange'],
                        ['label' => lang('Requests.portal_reviewing'), 'count' => $steps['answered'], 'tone' => 'teal'],
                        ['label' => lang('Requests.portal_accepted'), 'count' => $steps['accepted'], 'tone' => 'green'],
                    ],
                ],
                $this->list(),
                $this->corrections(),
                $this->products(),
                $this->documents($documents),
                $this->history(),
            ],
        ];
    }

    private function deadline(?array $next): array
    {
        $date = $next['due_date'] ?? null;
        $days = $date === null ? null : self::days($date);

        return [
            'label' => lang('Requests.portal_deadline'),
            'value' => platform_date($date),
            'icon' => 'bi-calendar-event',
            'tone' => $days !== null && $days < 0 ? 'pink' : ($days !== null && $days <= 7 ? 'orange' : 'green'),
            'note' => $days === null ? '' : self::left($days),
        ] + ($next ? ['url' => SupplierLink::url($next)] : []);
    }

    /** The open requests first, by deadline. */
    private function list(): array
    {
        $items = [];
        $order = ['sent' => 0, 'submitted' => 1, 'closed' => 2];
        $requests = $this->requests;
        uasort($requests, static fn (array $a, array $b): int => [$order[$a['status']], $a['due_date'] ?? '9999'] <=> [$order[$b['status']], $b['due_date'] ?? '9999']);
        foreach ($requests as $id => $row) {
            $mine = array_filter($this->items, static fn (array $item): bool => (int) $item['request_id'] === $id);
            $answered = count(array_filter($mine, static fn (array $item): bool => in_array($item['status'], self::ANSWERED, true)));
            $days = $row['due_date'] ? self::days($row['due_date']) : null;
            $late = $row['status'] === 'sent' && $days !== null && $days < 0;
            $items[] = [
                'label' => $row['title'],
                'small' => $row['status'] === 'sent' && $days !== null
                    ? platform_date($row['due_date']) . ' · ' . self::left($days)
                    : lang('Requests.status_' . $row['status']),
                'percent' => self::percent($answered, count($mine)),
                'text' => $answered . '/' . count($mine),
                'tone' => $late ? 'pink' : ($row['status'] === 'sent' ? 'blue' : 'green'),
            ] + ($row['status'] === 'closed' ? [] : ['url' => SupplierLink::url($row)]);
        }

        return ['type' => 'bars', 'title' => lang('Requests.portal_requests'), 'size' => 8, 'items' => $items];
    }

    /** What came back, with the reason. */
    private function corrections(): array
    {
        $items = [];
        foreach ($this->items as $item) {
            $request = $this->requests[$item['request_id']];
            if ($item['status'] === 'returned' && $request['status'] === 'sent') {
                $items[] = [
                    'icon' => 'bi-arrow-counterclockwise',
                    'tone' => 'orange',
                    'title' => $item['question'],
                    'text' => $item['note'] ?: lang('Requests.item_returned'),
                    'date' => $request['title'],
                    'url' => SupplierLink::url($request),
                ];
            }
        }

        return [
            'type' => 'timeline',
            'title' => lang('Requests.portal_corrections'),
            'size' => 4,
            'items' => array_slice($items, 0, self::LINES),
            'empty' => lang('Requests.portal_no_corrections'),
        ];
    }

    private function products(): array
    {
        $asked = $answered = [];
        foreach ($this->items as $item) {
            if ($id = $item['product_id']) {
                $asked[$id] = ($asked[$id] ?? 0) + 1;
                $answered[$id] = ($answered[$id] ?? 0) + (in_array($item['status'], self::ANSWERED, true) ? 1 : 0);
            }
        }
        $rows = $asked === [] ? [] : model(ProductModel::class, false)->select('id, name, sku')->whereIn('id', array_keys($asked))->orderBy('sku')->findAll();
        $items = [];
        foreach (Translations::show($rows, ProductModel::class) as $row) {
            $percent = self::percent($answered[$row['id']], $asked[$row['id']]);
            $items[] = [
                'label' => $row['name'],
                'small' => $row['sku'],
                'percent' => $percent,
                'text' => $answered[$row['id']] . '/' . $asked[$row['id']],
                'tone' => $percent === 100 ? 'green' : 'purple',
            ];
        }
        usort($items, static fn (array $a, array $b): int => $a['percent'] <=> $b['percent']);

        return ['type' => 'bars', 'title' => lang('Requests.portal_products'), 'size' => 4, 'items' => array_slice($items, 0, self::LINES)];
    }

    /** The ones that end first come first. */
    private function documents(array $documents): array
    {
        usort($documents, static fn (array $a, array $b): int => ($a['expires_at'] ?? '9999') <=> ($b['expires_at'] ?? '9999'));
        $items = [];
        foreach (array_slice($documents, 0, self::LINES) as $item) {
            $days = $item['expires_at'] ? self::days($item['expires_at']) : null;
            $items[] = [
                'icon' => 'bi-file-earmark-text',
                'tone' => $days === null ? 'grey' : ($days < 0 ? 'pink' : ($days <= 30 ? 'orange' : 'green')),
                'title' => (string) $item['file_name'],
                'text' => $item['question'],
                'date' => $days === null ? '' : lang('Requests.expires_at') . ' ' . platform_date($item['expires_at']),
            ];
        }

        return ['type' => 'timeline', 'title' => lang('Requests.portal_documents'), 'size' => 4, 'items' => $items, 'empty' => lang('Requests.portal_no_documents')];
    }

    private function history(): array
    {
        $events = [];
        foreach ($this->requests as $row) {
            foreach (['sent_at' => ['bi-envelope', 'blue', 'portal_received'], 'submitted_at' => ['bi-reply', 'green', 'portal_sent']] as $column => [$icon, $tone, $text]) {
                if ($row[$column]) {
                    $events[] = ['icon' => $icon, 'tone' => $tone, 'title' => $row['title'], 'text' => lang('Requests.' . $text), 'at' => $row[$column]];
                }
            }
        }
        usort($events, static fn (array $a, array $b): int => $b['at'] <=> $a['at']);
        $items = array_map(static fn (array $event): array => $event + ['date' => platform_date($event['at'], true)], array_slice($events, 0, self::LINES));

        return ['type' => 'timeline', 'title' => lang('Requests.portal_history'), 'size' => 4, 'items' => $items];
    }

    private static function days(string $date): int
    {
        return (int) (new \DateTimeImmutable('today'))->diff(new \DateTimeImmutable($date))->format('%r%a');
    }

    private static function left(int $days): string
    {
        return match (true) {
            $days < 0 => lang('Requests.portal_late', [-$days]),
            $days === 0 => lang('Requests.portal_today'),
            default => lang('Requests.portal_left', [$days]),
        };
    }
}
