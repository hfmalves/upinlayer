<?php

namespace Modules\Channels\Services;

use Modules\Channels\Models\NameModel;

/** Translates the names of our options and categories to the ones of a channel, and back. */
final class Names
{
    /** @var array<string, array<string, string>> Field => name in lower case => id. */
    private array $import = [];

    /** @var array<string, array<string, string>> Field => id => name. */
    private array $export = [];

    /** @var array<string, array<string, true>> Already waiting for a choice. */
    private array $pending = [];

    public function __construct(private readonly int $channel)
    {
        foreach (model(NameModel::class, false)->where('channel_id', $channel)->findAll() as $row) {
            $id = $row['option_id'] ?? $row['category_id'];
            if ($id === null) {
                $this->pending[$row['field']][self::plain($row['name'])] = true;
            } elseif ($row['direction'] === 'import') {
                $this->import[$row['field']][self::plain($row['name'])] = (string) $id;
            } else {
                $this->export[$row['field']][$id] = $row['name'];
            }
        }
    }

    /**
     * The id for a name of the channel. A new one is kept, so the user can say what it is.
     *
     * @param array<int|string, string> $options Our names by id
     */
    public function received(string $field, string $name, array $options): ?string
    {
        $plain = self::plain($name);
        if (isset($this->import[$field][$plain])) {
            return $this->import[$field][$plain];
        }
        foreach ($options as $id => $option) {
            if (self::plain($option) === $plain) {
                return (string) $id;
            }
        }
        // Without a channel there is nowhere to keep it.
        if ($this->channel > 0 && !isset($this->pending[$field][$plain]) && mb_strlen($name) <= 255) {
            model(NameModel::class, false)->insert([
                'channel_id' => $this->channel,
                'direction' => 'import',
                'field' => $field,
                'name' => $name,
            ]);
            $this->pending[$field][$plain] = true;
        }

        return null;
    }

    public function sent(string $field, string $id, array $options): string
    {
        return $this->export[$field][$id] ?? (string) ($options[$id] ?? '');
    }

    /** "Women > Knitwear", "women/knitwear" and "Women › Knitwear" are the same. */
    private static function plain(string $name): string
    {
        return mb_strtolower(preg_replace('~\s*[›>/]\s*~u', '/', trim($name)) ?? $name);
    }
}
