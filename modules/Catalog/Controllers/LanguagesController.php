<?php

namespace Modules\Catalog\Controllers;

use App\Models\TenantModel;
use Config\App;
use Modules\Catalog\Models\LanguageModel;

/** Languages in which the company writes its products, attributes and lists. */
class LanguagesController extends RecordsController
{
    protected const AREA = 'languages';
    protected const MODEL = LanguageModel::class;
    protected const LABEL = 'locale';

    protected function fields(): array
    {
        $locales = config(App::class)->supportedLocales;

        return [
            'locale' => [
                'type' => 'select',
                'options' => array_combine($locales, array_map(static fn (string $code): string => lang('auth.languages.' . $code), $locales)),
                'required' => true,
                'unique' => true,
                'list' => true,
                'note' => 'languages_help',
            ],
            'is_main' => [
                'type' => 'select',
                'options' => ['0' => lang('Catalog.no'), '1' => lang('Catalog.yes')],
                'required' => true,
                'default' => '0',
                'list' => true,
                'note' => 'main_language_help',
            ],
        ];
    }

    protected function sort(TenantModel $records): void
    {
        $records->orderBy('is_main', 'DESC');
    }

    /** Only one is the main. */
    protected function saveSeparate(int $id, array $input): void
    {
        if ($input['is_main'] !== '1') {
            return;
        }
        foreach (model(LanguageModel::class, false)->where(['is_main' => 1, 'id !=' => $id])->findAll() as $row) {
            model(LanguageModel::class, false)->update($row['id'], ['is_main' => 0]);
        }
    }
}
