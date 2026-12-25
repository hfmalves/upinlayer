<?php

namespace Modules\Evidence\Services;

use Modules\Evidence\Models\DocumentModel;
use Modules\Evidence\Models\LinkModel;

/** Which proofs a product has: its own and the ones of its materials. */
final class Proofs
{
    /** @var array<string, list<array>> "product:12" => links with their document. */
    private array $byTarget = [];

    /** @param array<string, list<int>> $targets Type => ids */
    public function __construct(array $targets)
    {
        $links = [];
        foreach ($targets as $type => $ids) {
            foreach (array_chunk(array_unique($ids), 500) as $block) {
                array_push($links, ...model(LinkModel::class, false)->where('target_type', $type)->whereIn('target_id', $block)->findAll());
            }
        }
        $ids = array_unique(array_column($links, 'document_id'));
        $documents = $ids === [] ? [] : array_column(model(DocumentModel::class, false)->whereIn('id', $ids)->findAll(), null, 'id');
        foreach ($links as $link) {
            $this->byTarget["{$link['target_type']}:{$link['target_id']}"][] = $link + ['document' => $documents[$link['document_id']]];
        }
    }

    /**
     * Situation of the proof of a field. A document for the whole record also counts.
     *
     * @return string valid, pending, expired or missing
     */
    public function state(string $type, int $id, ?string $field = null): string
    {
        $found = 'missing';
        foreach ($this->byTarget["{$type}:{$id}"] ?? [] as $link) {
            if ($link['field'] !== null && $link['field'] !== $field) {
                continue;
            }
            $state = self::stateOf($link['document']);
            if ($state === 'valid') {
                return 'valid';
            }
            $found = $state === 'missing' ? $found : $state;
        }

        return $found;
    }

    /** @return list<array> Approved documents of a record that are still valid. */
    public function valid(string $type, int $id): array
    {
        $documents = [];
        foreach ($this->byTarget["{$type}:{$id}"] ?? [] as $link) {
            if (self::stateOf($link['document']) === 'valid') {
                $documents[$link['document_id']] = $link['document'];
            }
        }

        return array_values($documents);
    }

    private static function stateOf(array $document): string
    {
        return match (true) {
            $document['status'] === 'rejected' => 'missing',
            $document['expires_at'] !== null && $document['expires_at'] < date('Y-m-d') => 'expired',
            $document['status'] === 'approved' => 'valid',
            default => 'pending',
        };
    }
}
