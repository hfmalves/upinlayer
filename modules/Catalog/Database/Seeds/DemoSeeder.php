<?php

namespace Modules\Catalog\Database\Seeds;

use App\Database\Seeds\DemoData;
use Modules\Catalog\Controllers;
use Modules\Catalog\Models;
use Modules\Catalog\Services\Photos;
use Modules\Catalog\Services\Translations;

/** Two companies of different sectors, each with its own categories, groups and attributes. All data is invented. */
class DemoSeeder extends DemoData
{
    use WritesRecords;

    /** @var array<string, int> */
    private array $attributes = [];

    /** @var array<string, array<string, int>> */
    private array $options = [];
    private int $serial = 0;
    private const PHOTOS = 6;

    protected function company(int $id, string $slug): void
    {
        $this->attributes = $this->options = [];
        $this->serial = $id * 100000;
        $data = $slug === 'demo-lisboa' ? $this->clothing() : $this->drinks();
        $this->languages();
        $this->statuses();
        $operators = $this->operators($data['suppliers']);
        foreach ($data['attributes'] as $position => $attribute) {
            $this->attribute($attribute, $position);
        }
        $groups = $this->groups($data['groups']);
        $categories = [];
        foreach ($data['categories'] as $code => [$name, $above, $has]) {
            $categories[$code] = $this->record(Controllers\CategoriesController::class, Models\CategoryModel::class, ['code' => $code], [
                'name' => $name,
                'parent_id' => $above === null ? '' : $categories[$above],
                'groups' => array_map(static fn (string $group): int => $groups[$group], $has),
            ]);
        }
        foreach ($data['products'] as $position => $product) {
            $this->product($product, $position, $data, $categories, $groups, $operators);
        }
        $this->translate();
    }

    /** All the languages, with Portuguese as the main one. A company that already chose keeps its choice. */
    private function languages(): void
    {
        if (model(Models\LanguageModel::class, false)->countAllResults() > 0) {
            return;
        }
        foreach (Translations::languages() as $order => $locale) {
            $this->record(Controllers\LanguagesController::class, Models\LanguageModel::class, ['locale' => $locale], ['is_main' => $order === 0 ? 1 : 0]);
        }
    }

    private function statuses(): void
    {
        $statuses = [
            'Protótipo' => ['draft', 'secondary'],
            'Compras' => ['draft', 'info'],
            'Vendas' => ['active', 'success'],
            'Fora de stock' => ['active', 'warning'],
            'Descontinuado' => ['archived', 'danger'],
        ];
        foreach (array_keys($statuses) as $position => $name) {
            [$stage, $color] = $statuses[$name];
            $this->record(Controllers\StatusesController::class, Models\StatusModel::class, ['name' => $name], [
                'stage' => $stage,
                'color' => $color,
                'position' => $position,
            ]);
        }
    }

    /** One of the statuses with this meaning; the products take turns. */
    private function step(string $stage, int $position): int
    {
        $steps = model(Models\StatusModel::class, false)->where('stage', $stage)->orderBy('position')->orderBy('id')->findAll();

        return (int) $steps[intdiv($position, 8) % count($steps)]['id'];
    }

    /** Every text that can be translated, in all the languages of the company. What is already written stays. */
    private function translate(): void
    {
        $locales = array_slice(Translations::languages(), 1);
        $texts = ['name', 'description'];
        foreach (model(Models\AttributeModel::class, false)->where('type', 'text')->findAll() as $attribute) {
            $texts[] = 'attribute_' . $attribute['id'];
        }
        $forms = [
            Models\ProductModel::class => Controllers\ProductsController::class,
            Models\VariantModel::class => Controllers\VariantsController::class,
        ];
        foreach (Translations::TYPES as $model => $type) {
            $rows = model($model, false)->findAll();
            // The values of the attributes come from the form.
            $rows = isset($forms[$model]) ? $forms[$model]::make()->full($rows) : $rows;
            $done = Translations::load($type, array_column($rows, 'id'));
            foreach ($rows as $row) {
                $missing = [];
                foreach ($texts as $field) {
                    $text = (string) ($row[$field] ?? '');
                    foreach ($text === '' ? [] : $locales as $locale) {
                        if (!isset($done[(int) $row['id']]["{$field}_{$locale}"])) {
                            $missing["{$field}_{$locale}"] = [$field, $locale, DemoTexts::in($locale, $text)];
                        }
                    }
                }
                if ($missing !== []) {
                    Translations::save($type, (int) $row['id'], $missing);
                }
            }
        }
    }

    /** What products created by an older version of these samples do not have yet. */
    private function complete(array $product, int $position): void
    {
        $missing = [];
        if ($product['price'] === null && $product['cost_price'] === null) {
            $price = 9.95 + $position % 6 * 10;
            $missing = ['price' => $price, 'cost_price' => round($price * 0.4, 2), 'currency' => $product['currency'] ?? 'EUR'];
        }
        if ($product['status_id'] === null) {
            $missing['status_id'] = $this->step($product['status'], $position);
        }
        if ($missing !== []) {
            model(Models\ProductModel::class, false)->update($product['id'], $missing);
        }
        if ($position < self::PHOTOS && model(Models\PhotoModel::class, false)->where('product_id', $product['id'])->countAllResults() === 0) {
            $this->photos($product, $position);
        }
    }

    private function photos(array $product, int $position): void
    {
        $colours = [[74, 103, 65], [178, 58, 72], [38, 70, 120], [214, 158, 46], [96, 72, 130], [60, 140, 140]];
        $source = tempnam(sys_get_temp_dir(), 'demo');
        try {
            foreach ([1, 2] as $order) {
                file_put_contents($source, SamplePhoto::png(...$colours[($position + $order - 1) % count($colours)]));
                $file = service('files')->store($source, strtolower($product['sku']) . "-{$order}.png", Photos::ENTITY, (int) $product['id'], 'catalog.products.view');
                model(Models\PhotoModel::class, false)->insert([
                    'product_id' => $product['id'],
                    'file_id' => $file['id'],
                    'file_uuid' => $file['uuid'],
                    'position' => $order,
                ]);
            }
        } finally {
            unlink($source);
        }
    }

    /** @return list<int> */
    private function operators(array $suppliers): array
    {
        $operators = [];
        foreach ($suppliers as $position => [$name, $country, $process, $city]) {
            $code = sprintf('F%03d', $position + 1);
            $mail = strtolower($code) . '@fornecedor.example';
            $company = ['legal_name' => $name, 'country_code' => $country, 'address' => "Rua de Exemplo {$position}, {$city}"];
            $supplier = $this->record(Controllers\SuppliersController::class, Models\SupplierModel::class, ['code' => $code], $company + [
                'tax_id' => $country . (500000000 + $position),
                'gln' => $this->gs1('560000000' . sprintf('%03d', $position)),
                'eori' => $country . (500000000 + $position),
                'contact_name' => 'Contacto de exemplo',
                'email' => $mail,
                'phone' => '+3519000000' . sprintf('%02d', $position),
                'status' => $position === count($suppliers) - 1 ? 'suspended' : 'active',
            ]);
            $operator = $this->record(Controllers\OperatorsController::class, Models\OperatorModel::class, ['legal_name' => $name], $company + [
                'supplier_id' => $supplier,
                'contact_email' => $mail,
                'contact_uri' => 'https://fornecedor.example/' . strtolower($code),
            ]);
            $this->record(Controllers\FacilitiesController::class, Models\FacilityModel::class, ['name' => "Unidade de {$city}"], [
                'operator_id' => $operator,
                'country_code' => $country,
                'process_type' => $process,
                'identifier_scheme' => 'Interno',
                'facility_identifier' => 'U-' . $code,
                'address' => $company['address'],
            ]);
            $operators[] = $operator;
        }

        return $operators;
    }

    private function attribute(array $attribute, int $position): void
    {
        [$name, $owner, $type, $all, $unit, $options] = $attribute + [4 => '', 5 => []];
        $key = ['name' => $name, 'applies_to' => $owner];
        $id = $this->record(Controllers\AttributesController::class, Models\AttributeModel::class, $key, [
            'type' => $type,
            'unit' => $unit,
            'all_products' => (int) $all,
            'is_required' => 0,
            'position' => $position,
            'status' => 'active',
        ]);
        $this->attributes[$name] = $id;
        foreach ($options as $order => $option) {
            $this->options[$name][$option] = $this->record(
                Controllers\OptionsController::class,
                Models\OptionModel::class,
                ['name' => $option],
                ['position' => $order],
                ['attribute_id' => ['id' => $id]],
            );
        }
    }

    /** @return array<string, int> */
    private function groups(array $groups): array
    {
        $ids = [];
        foreach ($groups as $name => $attributes) {
            $ids[$name] = $this->record(Controllers\GroupsController::class, Models\GroupModel::class, ['name' => $name], [
                'description' => 'Grupo de demonstração.',
            ]);
            foreach ($attributes as $attribute) {
                $this->record(
                    Controllers\GroupAttributesController::class,
                    Models\GroupAttributeModel::class,
                    ['attribute_id' => $this->attributes[$attribute]],
                    [],
                    ['group_id' => ['id' => $ids[$name]]],
                );
            }
        }

        return $ids;
    }

    private function product(array $product, int $position, array $data, array $categories, array $groups, array $operators): void
    {
        [$sku, $name, $category, $hs, $cn, $own, $values] = $product;
        $id = $this->record(Controllers\ProductsController::class, Models\ProductModel::class, ['sku' => $sku], [
            'name' => $name,
            'category_id' => $categories[$category],
            'brand' => $data['brand'],
            'model_identifier' => 'MOD-' . $sku,
            'rfid' => $this->rfid(),
            'espr_category' => $data['espr'],
            'pefcr_category' => $data['espr'],
            'hs_code' => $hs,
            'cn_code' => $cn,
            'taric_code' => $cn === '' ? '' : $cn . '00',
            // Every state appears: most active, some drafts and archived.
            'status' => $this->step(match ($position % 8) {
                5 => 'draft',
                7 => 'archived',
                default => 'active',
            }, $position),
            'description' => $name . '. Artigo de demonstração.',
            'groups' => array_map(static fn (string $group): int => $groups[$group], $own),
        ] + $this->values($values));
        $roles = ['manufacturer', 'importer', 'distributor', 'brand', 'responsible_operator'];
        foreach ([$position, $position + 1] as $order => $at) {
            $this->record(Controllers\ProductOperatorsController::class, Models\ProductOperatorModel::class, [
                'operator_id' => $operators[$at % count($operators)],
                'role_type' => $order === 0 ? 'manufacturer' : $roles[1 + $position % 4],
            ], [], ['product_id' => ['id' => $id]]);
        }
        $row = model(Models\ProductModel::class, false)->find($id);
        $this->complete($row, $position);
        foreach ($data['variants']($position) as $suffix => [$weight, $chosen]) {
            $this->record(Controllers\VariantsController::class, Models\VariantModel::class, ['sku' => "{$sku}-{$suffix}"], [
                'gtin' => $this->gs1('5609' . sprintf('%08d', ++$this->serial)),
                'rfid' => $this->rfid(),
                'weight_kg' => $weight,
            ] + $this->values($chosen), ['product_id' => $row]);
        }
    }

    /** @return array<string, string|int> Names of attributes and options changed to what the forms send. */
    private function values(array $values): array
    {
        $data = [];
        foreach ($values as $name => $value) {
            $data['attribute_' . $this->attributes[$name]] = $this->options[$name][$value] ?? $value;
        }

        return $data;
    }

    /** Adds the check digit of GTIN-13 and GLN. */
    private function gs1(string $digits): string
    {
        $sum = 0;
        foreach (str_split($digits) as $position => $digit) {
            $sum += (int) $digit * ($position % 2 === 0 ? 1 : 3);
        }

        return $digits . (10 - ($sum % 10)) % 10;
    }

    private function rfid(): string
    {
        return sprintf('3034%020X', ++$this->serial);
    }

    private function clothing(): array
    {
        $colours = ['Verde torrado', 'Preto', 'Azul-marinho', 'Branco', 'Bordeaux', 'Cinza'];
        $models = [
            ['Camisola de malha', 'M-MAL', '611020', '61102091', ['Malhas'], ['Composição' => '100% algodão', 'Gramagem' => '280']],
            ['T-shirt básica', 'M-TSH', '610910', '61091000', ['Malhas'], ['Composição' => '100% algodão orgânico', 'Gramagem' => '160']],
            ['Jeans slim', 'H-JEA', '620342', '62034231', ['Gangas'], ['Composição' => '98% algodão, 2% elastano', 'Lavagem' => 'Stone wash']],
            ['Camisa clássica', 'H-CAM', '620520', '62052000', [], ['Composição' => '100% algodão']],
            ['Vestido comprido', 'M-VES', '620442', '62044200', ['Cerimónia'], ['Composição' => '100% algodão', 'Ocasião' => 'Festa']],
            ['Sweat com capuz', 'C-SWE', '611020', '61102099', ['Malhas'], ['Composição' => '80% algodão, 20% poliéster', 'Gramagem' => '320']],
        ];
        $products = [];
        foreach (['Essencial', 'Urbano', 'Premium', 'Natura'] as $line => $collection) {
            foreach ($models as $order => [$name, $category, $hs, $cn, $groups, $values]) {
                $products[] = [sprintf('VES-%d%02d', $line + 1, $order + 1), "{$name} {$collection}", $category, $hs, $cn, $groups, $values + [
                    'Coleção' => $collection,
                    'Reciclável' => $order % 2 === 0 ? '1' : '0',
                    'Data de lançamento' => sprintf('2027-%02d-01', $line * 2 + 1),
                ]];
            }
        }

        return [
            'brand' => 'Marca Lisboa',
            'espr' => 'Têxteis',
            'suppliers' => [
                ['Malhas do Norte, Lda. (exemplo)', 'PT', 'Tricotagem', 'Barcelos'],
                ['Tinturaria do Ave, S.A. (exemplo)', 'PT', 'Tinturaria', 'Guimarães'],
                ['Confeções Atlântico, Lda. (exemplo)', 'PT', 'Confeção', 'Porto'],
                ['Tejidos Ibéricos, S.L. (exemplo)', 'ES', 'Tecelagem', 'Barcelona'],
                ['Demo Textiles Co. (exemplo)', 'CN', 'Fiação', 'Xangai'],
            ],
            'attributes' => [
                ['Composição', 'product', 'text', true],
                ['Coleção', 'product', 'list', true, '', ['Essencial', 'Urbano', 'Premium', 'Natura']],
                ['Reciclável', 'product', 'yes_no', true],
                ['Data de lançamento', 'product', 'date', true],
                ['Gramagem', 'product', 'number', false, 'g/m²'],
                ['Lavagem', 'product', 'list', false, '', ['Stone wash', 'Escura', 'Crua']],
                ['Ocasião', 'product', 'list', false, '', ['Festa', 'Casamento', 'Casual']],
                ['Cor', 'variant', 'list', true, '', $colours],
                ['Tamanho', 'variant', 'list', true, '', ['S', 'M', 'L']],
            ],
            'groups' => ['Malhas' => ['Gramagem'], 'Gangas' => ['Lavagem'], 'Cerimónia' => ['Ocasião']],
            'categories' => [
                'M' => ['Mulher', null, []],
                'M-MAL' => ['Malhas', 'M', ['Malhas']],
                'M-TSH' => ['T-shirts', 'M-MAL', []],
                'M-VES' => ['Vestidos', 'M', ['Cerimónia']],
                'H' => ['Homem', null, []],
                'H-JEA' => ['Jeans', 'H', ['Gangas']],
                'H-CAM' => ['Camisas', 'H', []],
                'C' => ['Criança', null, []],
                'C-SWE' => ['Sweats', 'C', ['Malhas']],
            ],
            'products' => $products,
            'variants' => static function (int $position) use ($colours): array {
                $variants = [];
                foreach ([$position % 6, ($position + 1) % 6] as $colour) {
                    foreach (['S', 'M', 'L'] as $order => $size) {
                        $variants[sprintf('C%d-%s', $colour + 1, $size)] = [
                            (string) (0.2 + $order * 0.05),
                            ['Cor' => $colours[$colour], 'Tamanho' => $size],
                        ];
                    }
                }

                return $variants;
            },
        ];
    }

    private function drinks(): array
    {
        $models = [
            ['Vinho tinto', 'V-TIN', '220421', ['Vinhos'], ['Teor alcoólico' => '13.5', 'Casta' => 'Touriga Nacional']],
            ['Vinho branco', 'V-BRA', '220421', ['Vinhos'], ['Teor alcoólico' => '12.5', 'Casta' => 'Alvarinho']],
            ['Cerveja artesanal', 'CER', '220300', ['Cervejas'], ['Teor alcoólico' => '5.2', 'Estilo' => 'IPA']],
            ['Água mineral', 'AGU', '220110', [], []],
        ];
        $products = [];
        foreach (['Clássica', 'Reserva', 'Edição limitada'] as $line => $range) {
            foreach ($models as $order => [$name, $category, $hs, $groups, $values]) {
                $products[] = [sprintf('BEB-%d%02d', $line + 1, $order + 1), "{$name} {$range}", $category, $hs, '', $groups, $values + [
                    'Região' => ['Douro', 'Minho', 'Alentejo'][$line],
                    'Biológico' => $line === 1 ? '1' : '0',
                ]];
            }
        }

        return [
            'brand' => 'Marca Porto',
            'espr' => 'Bebidas',
            'suppliers' => [
                ['Quinta de Exemplo, Lda.', 'PT', 'Vinificação', 'Peso da Régua'],
                ['Vidros Demo, S.A.', 'PT', 'Produção de garrafas', 'Marinha Grande'],
                ['Bodegas Ejemplo, S.L.', 'ES', 'Engarrafamento', 'Vigo'],
            ],
            'attributes' => [
                ['Região', 'product', 'list', true, '', ['Douro', 'Minho', 'Alentejo']],
                ['Biológico', 'product', 'yes_no', true],
                ['Teor alcoólico', 'product', 'number', false, '% vol'],
                ['Casta', 'product', 'list', false, '', ['Touriga Nacional', 'Alvarinho', 'Arinto']],
                ['Estilo', 'product', 'list', false, '', ['IPA', 'Lager', 'Stout']],
                ['Capacidade', 'variant', 'list', true, '', ['33 cl', '75 cl', '1,5 l']],
                ['Embalagem', 'variant', 'list', true, '', ['Garrafa de vidro', 'Lata']],
                ['Lote', 'variant', 'text', true],
            ],
            'groups' => ['Vinhos' => ['Teor alcoólico', 'Casta'], 'Cervejas' => ['Teor alcoólico', 'Estilo']],
            'categories' => [
                'V' => ['Vinhos', null, ['Vinhos']],
                'V-TIN' => ['Tintos', 'V', []],
                'V-BRA' => ['Brancos', 'V', []],
                'CER' => ['Cervejas', null, ['Cervejas']],
                'AGU' => ['Águas', null, []],
            ],
            'products' => $products,
            'variants' => static fn (int $position): array => [
                '33' => ['0.55', ['Capacidade' => '33 cl', 'Embalagem' => $position % 2 ? 'Lata' : 'Garrafa de vidro', 'Lote' => "L27-{$position}A"]],
                '75' => ['1.25', ['Capacidade' => '75 cl', 'Embalagem' => 'Garrafa de vidro', 'Lote' => "L27-{$position}B"]],
            ],
        ];
    }
}
