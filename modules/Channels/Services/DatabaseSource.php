<?php

namespace Modules\Channels\Services;

use PDO;
use PDOException;

/** Reads a table or view of SQL Server as a list of items, one for each row, like a spreadsheet. */
final class DatabaseSource
{
    /** Table or view, with an optional schema before it. */
    public const VIEW = '/\A(?:[^\[\]\x00-\x1F.]{1,128}\.)?[^\[\]\x00-\x1F.]{1,128}\z/u';
    private const MAX_NAMES = 2000;
    private const BINARY = ['image', 'binary', 'varbinary', 'timestamp', 'rowversion', 'geography', 'geometry', 'hierarchyid', 'sql_variant'];
    private const NUMBERS = ['decimal', 'numeric', 'money', 'smallmoney', 'float', 'real'];

    private PDO $database;

    public function __construct(private readonly array $channel)
    {
        $this->database = service('channelDatabase')->open($channel);
    }

    /** @return list<string> Tables and views, with the schema. Views first. */
    public function names(): array
    {
        $rows = $this->rows('SELECT TABLE_SCHEMA, TABLE_NAME, TABLE_TYPE FROM INFORMATION_SCHEMA.TABLES ORDER BY TABLE_TYPE DESC, TABLE_SCHEMA, TABLE_NAME', [], self::MAX_NAMES);

        return array_map(static fn (array $row): string => "{$row[0]}.{$row[1]}", $rows);
    }

    /** @return array<string, string> Column => type, without those that have no text. */
    public function columns(): array
    {
        [$schema, $name] = $this->view();
        $rows = $this->rows(
            'SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$schema, $name],
            self::MAX_NAMES,
        );
        $columns = array_map(strtolower(...), array_column($rows, 1, 0));

        return $columns === []
            ? throw new ChannelException(lang('Channels.no_view', ["{$schema}.{$name}"]))
            : array_filter($columns, static fn (string $type): bool => !in_array($type, self::BINARY, true));
    }

    /**
     * @param list<string>|null $wanted Names of the columns as Spreadsheet::name() writes them; null for all
     *
     * @return list<array<string, string>>
     */
    public function read(?array $wanted = null, int $limit = Feed::MAX_ITEMS): array
    {
        $columns = [];
        foreach ($this->columns() as $column => $type) {
            $name = Spreadsheet::name((string) $column);
            if ($name !== '' && !isset($columns[$name]) && ($wanted === null || in_array($name, $wanted, true))) {
                $columns[$name] = [(string) $column, $type];
            }
        }
        $missing = array_diff($wanted ?? [], array_keys($columns));
        if ($missing !== []) {
            throw new ChannelException(lang('Channels.no_column', [implode(', ', $missing)]));
        }
        $list = implode(', ', array_map(static fn (array $column): string => self::quote($column[0]), $columns));
        $view = implode('.', array_map(self::quote(...), $this->view()));
        $items = [];
        // Reads one more than allowed, to know that there are too many.
        foreach ($this->rows("SELECT {$list} FROM {$view}", [], $limit + ($wanted === null ? 0 : 1)) as $row) {
            $item = [];
            foreach (array_keys($columns) as $i => $name) {
                $item[$name] = self::text($row[$i], $columns[$name][1]);
            }
            $items[] = $item;
        }
        if (count($items) > $limit) {
            throw new ChannelException(lang('Channels.too_many', [$limit]));
        }

        return $items;
    }

    /** @return array{0: string, 1: string} */
    private function view(): array
    {
        $view = (string) $this->channel['db_view'];
        if (!preg_match(self::VIEW, $view)) {
            throw new ChannelException(lang('Channels.needs_view'));
        }
        $parts = explode('.', $view, 2);

        return isset($parts[1]) ? $parts : ['dbo', $view];
    }

    private static function quote(string $name): string
    {
        return '[' . str_replace(']', ']]', $name) . ']';
    }

    private static function text(mixed $value, string $type): string
    {
        $value = trim((string) $value);
        if (!mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
        }
        if (in_array($type, self::NUMBERS, true) && is_numeric($value)) {
            // SQL Server writes 0.5 as .5000 and pads with zeros.
            $value = preg_match('/e/i', $value) ? sprintf('%.10F', (float) $value) : preg_replace('/\A(-?)\./', '${1}0.', $value);

            return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
        }

        return str_starts_with($type, 'date') || $type === 'smalldatetime' ? preg_replace('/ 00:00(:00(\.0+)?)?\z/', '', $value) : $value;
    }

    /** @return list<array<int, mixed>> */
    private function rows(string $query, array $values, int $limit): array
    {
        $rows = [];
        $size = 0;
        try {
            $answer = $this->database->prepare($query);
            $answer->execute($values);
            while (count($rows) < $limit && ($row = $answer->fetch(PDO::FETCH_NUM)) !== false) {
                $size += array_sum(array_map(static fn (mixed $value): int => strlen((string) $value), $row));
                if ($size > Feed::MAX_BYTES) {
                    throw new ChannelException(lang('Channels.too_big', [Feed::MAX_BYTES / 1048576]));
                }
                $rows[] = $row;
            }
            $answer->closeCursor();
        } catch (PDOException $error) {
            log_message('error', '[channels] SQL Server: ' . $error->getMessage());
            throw new ChannelException(lang('Channels.db_refused'));
        }

        return $rows;
    }
}
