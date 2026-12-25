<?php

namespace Modules\Catalog\Services;

use Config\App;
use Modules\Catalog\Models\AttributeModel;
use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\GroupModel;
use Modules\Catalog\Models\LanguageModel;
use Modules\Catalog\Models\OptionModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\StatusModel;
use Modules\Catalog\Models\TranslationModel;
use Modules\Catalog\Models\VariantModel;

/** What each company writes, in its languages. Where a translation is missing, the text of the main language is used. */
final class Translations
{
    public const TYPES = [
        ProductModel::class => 'product',
        VariantModel::class => 'variant',
        AttributeModel::class => 'attribute',
        OptionModel::class => 'option',
        GroupModel::class => 'group',
        CategoryModel::class => 'category',
        StatusModel::class => 'status',
    ];

    /** Language asked by an import or export, instead of the one of the person. */
    private static ?string $asked = null;

    /** @return list<string> Languages of the company, the main one first. Without choosing, it has all of them. */
    public static function languages(): array
    {
        $config = config(App::class);
        $chosen = array_column(model(LanguageModel::class, false)->orderBy('is_main', 'DESC')->orderBy('id')->findAll(), 'locale');
        $chosen = array_values(array_intersect($chosen, $config->supportedLocales));

        return $chosen !== [] ? $chosen : array_values(array_unique([$config->defaultLocale, ...$config->supportedLocales]));
    }

    /** The language to show, or null when it is the main one and there is nothing to translate. */
    public static function locale(): ?string
    {
        $locale = self::$asked ?? service('language')->getLocale();
        $languages = self::languages();

        return $locale !== $languages[0] && in_array($locale, $languages, true) ? $locale : null;
    }

    /** Runs a task with the names in one language; without it, in the main one. */
    public static function in(?string $locale, callable $task): mixed
    {
        $before = self::$asked;
        self::$asked = $locale ?: self::languages()[0];
        try {
            return $task();
        } finally {
            self::$asked = $before;
        }
    }

    /** Replaces the texts of records already read by the ones of the current language. */
    public static function show(array $rows, string $model, array $fields = ['name']): array
    {
        $locale = $rows === [] ? null : self::locale();
        if ($locale === null) {
            return $rows;
        }
        $texts = self::load(self::TYPES[$model], array_column($rows, 'id'), $locale);
        foreach ($rows as $i => $row) {
            foreach ($fields as $field) {
                $rows[$i][$field] = $texts[$row['id']]["{$field}_{$locale}"] ?? $row[$field];
            }
        }

        return $rows;
    }

    /** @return array<int, array<string, string>> Record => "name_es" => text */
    public static function load(string $type, array $ids, ?string $locale = null): array
    {
        $texts = [];
        foreach (array_chunk($ids, 500) as $block) {
            $found = model(TranslationModel::class, false)->where('owner_type', $type)->whereIn('owner_id', $block);
            foreach (($locale === null ? $found : $found->where('locale', $locale))->findAll() as $row) {
                $texts[(int) $row['owner_id']]["{$row['field']}_{$row['locale']}"] = $row['value'];
            }
        }

        return $texts;
    }

    /** @param array<string, array{0: string, 1: string, 2: string}> $values "name_es" => field, language and text */
    public static function save(string $type, int $id, array $values): void
    {
        $old = [];
        foreach (model(TranslationModel::class, false)->where(['owner_type' => $type, 'owner_id' => $id])->findAll() as $row) {
            $old["{$row['field']}_{$row['locale']}"] = $row;
        }
        foreach ($values as $name => [$field, $locale, $text]) {
            $row = $old[$name] ?? null;
            if ($text === '') {
                if ($row) {
                    model(TranslationModel::class, false)->delete($row['id']);
                }
            } elseif (!$row) {
                model(TranslationModel::class, false)->insert([
                    'owner_type' => $type,
                    'owner_id' => $id,
                    'field' => $field,
                    'locale' => $locale,
                    'value' => $text,
                ]);
            } elseif ($row['value'] !== $text) {
                model(TranslationModel::class, false)->update($row['id'], ['value' => $text]);
            }
        }
    }

    public static function remove(string $type, int $id): void
    {
        foreach (model(TranslationModel::class, false)->select('id')->where(['owner_type' => $type, 'owner_id' => $id])->findAll() as $row) {
            model(TranslationModel::class, false)->delete($row['id']);
        }
    }
}
