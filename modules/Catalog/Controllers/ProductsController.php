<?php

namespace Modules\Catalog\Controllers;

use Modules\Catalog\Models\CategoryModel;
use Modules\Catalog\Models\ProductGroupModel;
use Modules\Catalog\Models\ProductModel;
use Modules\Catalog\Models\ProductOperatorModel;
use Modules\Catalog\Models\ProductValueModel;
use Modules\Catalog\Models\VariantModel;
use Modules\Catalog\Rules;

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
    protected const USED_BY = [[VariantModel::class, 'product_id'], [ProductOperatorModel::class, 'product_id']];

    private ?array $categories = null;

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
        return $this->withAttributes($this->withGroups($rows));
    }

    protected function fields(): array
    {
        return [
            'sku' => ['max' => 100, 'required' => true, 'unique' => true, 'list' => true],
            'name' => ['max' => 255, 'required' => true, 'list' => true],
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
            'status' => [
                'type' => 'select',
                'options' => $this->labels('status', ['draft', 'active', 'archived']),
                'required' => true,
                'default' => 'draft',
                'list' => true,
            ],
            'espr_category' => ['max' => 80],
            'pefcr_category' => ['max' => 80],
            'hs_code' => ['max' => 6, 'rules' => ['regex_match[/\A\d{6}\z/]']],
            'cn_code' => ['max' => 8, 'rules' => ['regex_match[/\A\d{8}\z/]'], 'help' => 'cn_help'],
            'taric_code' => ['max' => 10, 'rules' => ['regex_match[/\A\d{10}\z/]']],
            'description' => ['type' => 'textarea', 'max' => 5000, 'wide' => true],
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
