<?php

namespace Modules\Channels\Services;

use Modules\Catalog\Services\Translations;
use Modules\Channels\Models\FieldModel;
use Modules\Channels\Models\RunModel;

/** Does an import and keeps how it is going and how it ended in the history of the channel. */
final class Runs
{
    private const FOLDER = WRITEPATH . 'imports/';
    private const PROGRESS = 100;

    /** @param array<string, mixed> $result */
    public static function finish(int $run, array $result): void
    {
        $errors = $result['errors'] ?? [];
        $total = $result['total'] ?? 0;
        $failed = $result['failed'] ?? 0;
        model(RunModel::class, false)->update($run, [
            'status' => $errors === [] ? 'done' : ($total > $failed ? 'partial' : 'failed'),
            'total' => $total,
            'created' => $result['created'] ?? 0,
            'updated' => $result['updated'] ?? 0,
            'failed' => $failed,
            'details' => $errors === [] ? null : json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
        ]);
    }

    /** An import that is waiting or running. After an hour without news it was interrupted. */
    public static function isBusy(int $channel): bool
    {
        return model(RunModel::class, false)
            ->where(['channel_id' => $channel, 'direction' => 'import'])
            ->whereIn('status', ['queued', 'running'])
            ->where('updated_at >', date('Y-m-d H:i:s', time() - HOUR))
            ->countAllResults() > 0;
    }

    public static function start(int $channel, string $direction, string $status = 'running'): int
    {
        return (int) model(RunModel::class, false)->insert(['channel_id' => $channel, 'direction' => $direction, 'status' => $status]);
    }

    /**
     * @param string|null $path File of the channel; without it, the data comes from its API
     *
     * @throws ChannelException
     */
    public static function import(array $channel, ?string $path, int $run): array
    {
        if ($channel['connection'] === 'sheet') {
            $items = Spreadsheet::read((string) $path);
        } elseif ($channel['connection'] === 'mssql') {
            $fields = model(FieldModel::class, false)->where('channel_id', $channel['id'])->findAll();
            if ($fields === []) {
                throw new ChannelException(lang('Channels.needs_fields'));
            }
            $items = (new DatabaseSource($channel))->read(array_values(array_unique(array_column($fields, 'path'))))
                ?: throw new ChannelException(lang('Channels.no_rows'));
        } else {
            $content = $path === null ? (new Connection($channel))->receive() : (string) file_get_contents($path);
            $items = Feed::read($content, $channel['connection'] === 'api_json', (string) $channel['item_path']);
        }

        $import = static fn (): array => (new ProductImport($channel))->run($items, static function (array $result) use ($run): void {
            if ($result['total'] % self::PROGRESS === 0) {
                model(RunModel::class, false)->update($run, array_intersect_key($result, array_flip(['total', 'created', 'updated', 'failed'])));
            }
        });

        return Translations::in($channel['locale'], $import);
    }

    /** Keeps an uploaded file until the worker reads it. @return string Its name */
    public static function keep(string $path): string
    {
        if (!is_dir(self::FOLDER) && !mkdir(self::FOLDER, 0750, true) && !is_dir(self::FOLDER)) {
            throw new ChannelException(lang('Catalog.save_error'));
        }
        // What an interrupted import left behind.
        foreach (glob(self::FOLDER . '*.import') ?: [] as $old) {
            if (filemtime($old) < time() - 2 * DAY) {
                @unlink($old);
            }
        }
        $name = bin2hex(random_bytes(16)) . '.import';
        if (!copy($path, self::FOLDER . $name)) {
            throw new ChannelException(lang('Catalog.save_error'));
        }

        return $name;
    }

    public static function kept(string $name): string
    {
        return self::FOLDER . basename($name);
    }
}
