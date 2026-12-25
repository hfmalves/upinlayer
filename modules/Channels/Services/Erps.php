<?php

namespace Modules\Channels\Services;

/**
 * Starting points for each ERP. The names change between versions and companies, so they are only suggestions:
 * match() keeps what really exists in the database that answered.
 */
final class Erps
{
    /** @var array<string, array{name: string, view: string, fields: array<string, string>}> Our field => column */
    private const LIST = [
        'cegid_retail' => ['name' => 'Cegid Retail (CBR / Y2)', 'view' => 'dbo.ARTICLE', 'fields' => [
            'product.sku' => 'GA_CODEARTICLE', 'product.name' => 'GA_LIBELLE', 'product.price' => 'GA_PVTTC', 'product.category_id' => 'GA_FAMILLENIV1',
        ]],
        'primavera' => ['name' => 'Cegid Primavera', 'view' => 'dbo.Artigo', 'fields' => [
            'product.sku' => 'Artigo', 'product.name' => 'Descricao', 'product.category_id' => 'Familia', 'product.brand' => 'Marca',
        ]],
        'phc' => ['name' => 'PHC', 'view' => 'dbo.st', 'fields' => [
            'product.sku' => 'ref', 'product.name' => 'design', 'product.category_id' => 'faminome', 'product.price' => 'epv1', 'product.cost_price' => 'epcusto',
        ]],
        'sage_100' => ['name' => 'Sage 100', 'view' => 'dbo.F_ARTICLE', 'fields' => [
            'product.sku' => 'AR_Ref', 'product.name' => 'AR_Design', 'product.category_id' => 'FA_CodeFamille', 'product.price' => 'AR_PrixVen', 'product.cost_price' => 'AR_PrixAch',
        ]],
        'sage_x3' => ['name' => 'Sage X3', 'view' => '', 'fields' => [
            'product.sku' => 'ITMREF_0', 'product.name' => 'ITMDES1_0', 'product.category_id' => 'TCLCOD_0',
        ]],
        'sap_b1' => ['name' => 'SAP Business One', 'view' => 'dbo.OITM', 'fields' => [
            'product.sku' => 'ItemCode', 'product.name' => 'ItemName', 'product.category_id' => 'ItmsGrpCod', 'product.cost_price' => 'LastPurPrc',
        ]],
        // The name of the table starts with the name of the company.
        'dynamics_nav' => ['name' => 'Microsoft Dynamics NAV / Business Central', 'view' => '', 'fields' => [
            'product.sku' => 'No_', 'product.name' => 'Description', 'product.price' => 'Unit Price', 'product.cost_price' => 'Unit Cost', 'product.category_id' => 'Item Category Code',
        ]],
        'dynamics_ax' => ['name' => 'Microsoft Dynamics AX / 365', 'view' => 'dbo.INVENTTABLE', 'fields' => [
            'product.sku' => 'ITEMID', 'product.name' => 'NAMEALIAS',
        ]],
        'eticadata' => ['name' => 'Eticadata', 'view' => '', 'fields' => [
            'product.sku' => 'strCodigo', 'product.name' => 'strDescricao',
        ]],
        'artsoft' => ['name' => 'Artsoft', 'view' => '', 'fields' => []],
    ];

    /** Usual names in any view, as Spreadsheet::name() writes them. */
    private const USUAL = [
        'product.sku' => ['sku', 'referencia', 'ref', 'codigo_artigo', 'cod_artigo', 'artigo', 'codigo', 'code_article', 'item_code', 'item_no', 'code'],
        'product.name' => ['nome', 'name', 'designacao', 'descricao', 'libelle', 'item_name', 'description'],
        'product.category_id' => ['categoria', 'category', 'subfamilia', 'familia', 'famille', 'family'],
        'product.brand' => ['marca', 'brand', 'marque'],
        'product.model_identifier' => ['modelo', 'model', 'modele'],
        'product.price' => ['pvp', 'pvp1', 'preco_venda', 'preco', 'price', 'prix_vente'],
        'product.cost_price' => ['preco_custo', 'custo', 'cost_price', 'cost', 'pcu', 'prix_achat'],
        'product.currency' => ['moeda', 'currency', 'devise'],
        'product.cn_code' => ['codigo_nc', 'nc8', 'cn_code', 'intrastat'],
        'product.description' => ['descricao_longa', 'descricao_completa', 'long_description', 'observacoes'],
        'variant.sku' => ['sku_variante', 'variante', 'referencia_variante', 'variant_sku', 'variant'],
        'variant.gtin' => ['ean', 'ean13', 'gtin', 'codigo_barras', 'cod_barras', 'codbarras', 'barcode', 'code_barre'],
        'variant.weight_kg' => ['peso', 'peso_liquido', 'weight', 'net_weight'],
    ];

    /** @return array<string, string> */
    public static function names(): array
    {
        return array_map(static fn (array $erp): string => $erp['name'], self::LIST) + ['other' => lang('Channels.erp_other')];
    }

    public static function view(string $erp): string
    {
        return self::LIST[$erp]['view'] ?? '';
    }

    /**
     * @param list<string>          $columns Of the view, as they are there
     * @param array<string, string> $titles  Name of each field of the company, its attributes included
     *
     * @return array<string, string> Our field => column
     */
    public static function match(string $erp, array $columns, array $titles): array
    {
        $found = [];
        foreach ($columns as $column) {
            $found[Spreadsheet::name($column)] ??= $column;
        }
        $result = [];
        foreach ($titles as $field => $title) {
            $names = [
                Spreadsheet::name(self::LIST[$erp]['fields'][$field] ?? ''),
                ...self::USUAL[$field] ?? [],
                // An attribute called "Cor" and a column called "COR".
                Spreadsheet::name($title),
            ];
            foreach ($names as $name) {
                if (isset($found[$name]) && !in_array($found[$name], $result, true)) {
                    $result[$field] = $found[$name];
                    break;
                }
            }
        }
        // Without its own code a variant cannot be imported.
        return isset($result['variant.sku'])
            ? $result
            : array_filter($result, static fn (string $field): bool => str_starts_with($field, 'product.'), ARRAY_FILTER_USE_KEY);
    }
}
