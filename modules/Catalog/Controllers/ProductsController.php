<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\PhotoModel;
use Modules\Catalog\Models\ProductGroupModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\ProductOperatorModel;
use Modules\Catalog\Models\ProductValueModel;
use Modules\Catalog\Models\StatusModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Rules;
use Modules\Catalog\Services\Photos;
use Modules\Catalog\Services\Translations;

class ProductsController extends RecordsController
{
    use HasAttributes;
    use HasGroups;

    protected const APPLIES_TO = 'product';
    protected const VALUES = ProductValueModel::class;
    protected const OWNER = 'product_id';
    protected const GROUPS = ProductGroupModel::class;
    protected const GROUPS_OWNER = 'product_id';
    protected const AREA = 'products';
    protected const PARTS = [VariantsController::class, ProductOperatorsController::class];
    protected const MODEL = ProductModel::class;
    protected const USED_BY = [
        [VariantModel::class, 'product_id'],
        [ProductOperatorModel::class, 'product_id'],
        [PhotoModel::class, 'product_id'],
    ];

    /** What is only for the company: never in a passport nor in a request to a supplier. */
    private const INTERNAL = ['groups', 'status', 'cost_price', 'price', 'currency'];

    private ?array $categories = null;
    private ?array $statuses = null;

    /** Fields that describe the product to other people. @return array<string, array<string, mixed>> */
    public function facts(): array
    {
        $fields = array_diff_key($this->describe(), array_flip(self::INTERNAL));

        return array_filter($fields, static fn (array $field): bool => !isset($field['translation']));
    }

    /** @return list<array> Steps made by the company; without any, there are only the three of the system. */
    private function statuses(): array
    {
        return $this->statuses ??= Translations::show(
            model(StatusModel::class, false)->orderBy('position')->orderBy('name')->findAll(),
            StatusModel::class,
        );
    }

    /** First step of the company that means this. */
    private function statusFor(string $stage): string
    {
        return (string) (array_column(array_reverse($this->statuses()), 'id', 'stage')[$stage] ?? '');
    }

    /** @return array<string, mixed> */
    private function statusField(): array
    {
        $own = $this->statuses();

        return [
            'type' => 'select',
            'options' => $own === [] ? $this->labels('status', ['draft', 'active', 'archived']) : array_column($own, 'name', 'id'),
            'colors' => array_column($own, 'color', 'id'),
            'required' => true,
            'default' => $own === [] ? 'draft' : (string) $own[0]['id'],
            'list' => true,
        ];
    }

    /** Imports and other modules say what the status means, without knowing the steps of the company. */
    public function write(array $data, ?int $id = null, array $parent = []): array
    {
        if ($this->statuses() !== [] && in_array($data['status'] ?? '', ['draft', 'active', 'archived'], true)) {
            $data['status'] = $this->statusFor($data['status']) ?: (string) $this->statuses()[0]['id'];
        }

        return parent::write($data, $id, $parent);
    }

    protected function row(array $row, array $input, ?int $id): array
    {
        $row['currency'] ??= 'EUR';
        $stages = array_column($this->statuses(), 'stage', 'id');

        return isset($stages[$input['status']])
            ? ['status' => $stages[$input['status']], 'status_id' => (int) $input['status']] + $row
            : $row + ['status_id' => null];
    }

    protected function receive(array $data): void
    {
        // The groups being sent decide which attributes are checked and saved.
        $groups = $data['groups'] ?? [];
        $category = $data['category_id'] ?? '';
        $this->onlyGroups([
            ...array_map(intval(...), array_filter(is_array($groups) ? $groups : [], is_string(...))),
            ...$this->categories()[is_string($category) ? $category : '']['groups'] ?? [],
        ]);
    }

    public function dataOf(array $row): array
    {
        $this->onlyGroups(model(ProductModel::class, false)->groups($row));

        return parent::dataOf($row);
    }

    protected function saveSeparate(int $id, array $input): void
    {
        $this->saveGroups($id, $input['groups']);
        $this->saveAttributes($id, $input);
    }

    protected function more(array $row): string
    {
        return view('Modules\Catalog\Views\photos', [
            'url' => site_url('catalog/products/' . $row['id'] . '/photos'),
            'photos' => Photos::of([(int) $row['id']])[(int) $row['id']] ?? [],
            'name' => $row['name'],
            'can' => auth_can('catalog.products.update'),
        ], ['saveData' => false]);
    }

    protected function parts(array $row): array
    {
        // The page of a product only shows what its groups have.
        $this->onlyGroups(model(ProductModel::class, false)->groups($row));

        return parent::parts($row);
    }

    private function categories(): array
    {
        return $this->categories ??= model(CategoryModel::class, false)->tree();
    }

    public function rows(array $rows): array
    {
        if ($this->statuses() !== []) {
            foreach ($rows as $i => $row) {
                $rows[$i]['status'] = (string) ($row['status_id'] ?? $this->statusFor($row['status']));
            }
        }

        return $this->withAttributes($this->withGroups($rows));
    }

    protected function fields(): array
    {
        return [
            'sku' => ['max' => 100, 'required' => true, 'unique' => true, 'list' => true],
            'name' => ['max' => 255, 'required' => true, 'list' => true, 'translate' => true],
            'category_id' => [
                'type' => 'select',
                'model' => CategoryModel::class,
                'options' => array_map(static fn (array $category): string => $category['path'], $this->categories()),
                'brings' => array_map(static fn (array $category): string => implode(',', $category['groups']), $this->categories()),
                'list' => true,
            ],
            'rfid' => Rules::RFID,
            'brand' => ['max' => 120, 'list' => true],
            'model_identifier' => ['max' => 150, 'list' => true],
            'status' => $this->statusField(),
            'cost_price' => Rules::PRICE,
            'price' => Rules::PRICE + ['list' => true],
            'currency' => ['type' => 'select', 'options' => array_combine(Rules::CURRENCIES, Rules::CURRENCIES), 'default' => 'EUR'],
            'espr_category' => ['max' => 80],
            'pefcr_category' => ['max' => 80],
            'hs_code' => ['max' => 6, 'rules' => ['regex_match[/\A\d{6}\z/]']],
            'cn_code' => ['max' => 8, 'rules' => ['regex_match[/\A\d{8}\z/]'], 'help' => 'cn_help'],
            'taric_code' => ['max' => 10, 'rules' => ['regex_match[/\A\d{10}\z/]']],
            'description' => ['type' => 'textarea', 'max' => 5000, 'wide' => true, 'translate' => true],
            ...$this->groupsField('product_groups_help'),
            ...$this->attributes(),
        ];
    }

    /** Customs codes: HS has 6 digits, the European CN code adds two and TARIC another two. */
    protected function compare(array $input): array
    {
        foreach ([['cn_code', 'hs_code'], ['taric_code', 'cn_code'], ['taric_code', 'hs_code']] as [$long, $short]) {
            if ($input[$long] !== '' && !str_starts_with($input[$long], $input[$short])) {
                return [$long => lang('Catalog.customs_mismatch', [lang('Catalog.' . $long), lang('Catalog.' . $short)])];
            }
        }

        return [];
    }
}
