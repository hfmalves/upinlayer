<?php

namespace Modules\Catalog\Database\Seeds;

/** Translations of the sample records: Portuguese => Spanish, English, French, Italian and Chinese. */
final class DemoTexts
{
    private const LOCALES = ['es', 'en', 'fr', 'it', 'ch'];

    private static ?string $pattern = null;

    private const TEXTS = [
        // Statuses
        'Protótipo' => ['Prototipo', 'Prototype', 'Prototype', 'Prototipo', '样品'],
        'Compras' => ['Compras', 'Purchasing', 'Achats', 'Acquisti', '采购'],
        'Vendas' => ['Ventas', 'Sales', 'Ventes', 'Vendite', '销售'],
        'Fora de stock' => ['Sin stock', 'Out of stock', 'Rupture de stock', 'Esaurito', '缺货'],
        'Descontinuado' => ['Descatalogado', 'Discontinued', 'Arrêté', 'Fuori produzione', '停产'],
        // Categories and groups
        'Mulher' => ['Mujer', 'Women', 'Femme', 'Donna', '女装'],
        'Homem' => ['Hombre', 'Men', 'Homme', 'Uomo', '男装'],
        'Criança' => ['Niños', 'Kids', 'Enfant', 'Bambino', '童装'],
        'Malhas' => ['Punto', 'Knitwear', 'Maille', 'Maglieria', '针织'],
        'Gangas' => ['Vaqueros', 'Denim', 'Denim', 'Denim', '牛仔'],
        'Cerimónia' => ['Ceremonia', 'Occasion wear', 'Cérémonie', 'Cerimonia', '礼服'],
        'Vestidos' => ['Vestidos', 'Dresses', 'Robes', 'Abiti', '连衣裙'],
        'Camisas' => ['Camisas', 'Shirts', 'Chemises', 'Camicie', '衬衫'],
        'Vinhos' => ['Vinos', 'Wines', 'Vins', 'Vini', '葡萄酒'],
        'Tintos' => ['Tintos', 'Red', 'Rouges', 'Rossi', '红葡萄酒'],
        'Brancos' => ['Blancos', 'White', 'Blancs', 'Bianchi', '白葡萄酒'],
        'Cervejas' => ['Cervezas', 'Beers', 'Bières', 'Birre', '啤酒'],
        'Águas' => ['Aguas', 'Waters', 'Eaux', 'Acque', '水'],
        // Attributes
        'Composição' => ['Composición', 'Composition', 'Composition', 'Composizione', '成分'],
        'Coleção' => ['Colección', 'Collection', 'Collection', 'Collezione', '系列'],
        'Reciclável' => ['Reciclable', 'Recyclable', 'Recyclable', 'Riciclabile', '可回收'],
        'Data de lançamento' => ['Fecha de lanzamiento', 'Launch date', 'Date de lancement', 'Data di lancio', '上市日期'],
        'Gramagem' => ['Gramaje', 'Fabric weight', 'Grammage', 'Grammatura', '克重'],
        'Lavagem' => ['Lavado', 'Wash', 'Délavage', 'Lavaggio', '水洗'],
        'Ocasião' => ['Ocasión', 'Occasion', 'Occasion', 'Occasione', '场合'],
        'Cor' => ['Color', 'Colour', 'Couleur', 'Colore', '颜色'],
        'Tamanho' => ['Talla', 'Size', 'Taille', 'Taglia', '尺码'],
        'Região' => ['Región', 'Region', 'Région', 'Regione', '产区'],
        'Biológico' => ['Ecológico', 'Organic', 'Biologique', 'Biologico', '有机'],
        'Teor alcoólico' => ['Graduación', 'Alcohol content', 'Teneur en alcool', 'Gradazione alcolica', '酒精度'],
        'Casta' => ['Variedad', 'Grape variety', 'Cépage', 'Vitigno', '葡萄品种'],
        'Estilo' => ['Estilo', 'Style', 'Style', 'Stile', '风格'],
        'Capacidade' => ['Capacidad', 'Capacity', 'Contenance', 'Capacità', '容量'],
        'Embalagem' => ['Envase', 'Packaging', 'Emballage', 'Confezione', '包装'],
        'Lote' => ['Lote', 'Lot', 'Lot', 'Lotto', '批次'],
        // Options
        'Verde torrado' => ['Verde tostado', 'Toasted green', 'Vert grillé', 'Verde bruciato', '焦绿色'],
        'Preto' => ['Negro', 'Black', 'Noir', 'Nero', '黑色'],
        'Azul-marinho' => ['Azul marino', 'Navy blue', 'Bleu marine', 'Blu navy', '海军蓝'],
        'Branco' => ['Blanco', 'White', 'Blanc', 'Bianco', '白色'],
        'Cinza' => ['Gris', 'Grey', 'Gris', 'Grigio', '灰色'],
        'Escura' => ['Oscuro', 'Dark', 'Foncé', 'Scuro', '深色'],
        'Crua' => ['Crudo', 'Raw', 'Brut', 'Grezzo', '原色'],
        'Festa' => ['Fiesta', 'Party', 'Fête', 'Festa', '派对'],
        'Casamento' => ['Boda', 'Wedding', 'Mariage', 'Matrimonio', '婚礼'],
        'Garrafa de vidro' => ['Botella de vidrio', 'Glass bottle', 'Bouteille en verre', 'Bottiglia di vetro', '玻璃瓶'],
        'Lata' => ['Lata', 'Can', 'Canette', 'Lattina', '罐装'],
        'Bordeaux' => ['Burdeos', 'Burgundy', 'Bordeaux', 'Bordeaux', '酒红色'],
        // Values and descriptions
        'algodão orgânico' => ['algodón orgánico', 'organic cotton', 'coton biologique', 'cotone biologico', '有机棉'],
        'algodão' => ['algodón', 'cotton', 'coton', 'cotone', '棉'],
        'elastano' => ['elastano', 'elastane', 'élasthanne', 'elastan', '氨纶'],
        'poliéster' => ['poliéster', 'polyester', 'polyester', 'poliestere', '聚酯纤维'],
        'Artigo de demonstração' => ['Artículo de demostración', 'Sample product', 'Article de démonstration', 'Articolo dimostrativo', '演示产品'],
        'Grupo de demonstração' => ['Grupo de demostración', 'Sample group', 'Groupe de démonstration', 'Gruppo dimostrativo', '演示分组'],
        // Products
        'Camisola de malha' => ['Jersey de punto', 'Knitted jumper', 'Pull en maille', 'Maglione', '针织衫'],
        'T-shirt básica' => ['Camiseta básica', 'Basic T-shirt', 'T-shirt basique', 'T-shirt basic', '基础T恤'],
        'Jeans slim' => ['Vaqueros slim', 'Slim jeans', 'Jean slim', 'Jeans slim', '修身牛仔裤'],
        'Camisa clássica' => ['Camisa clásica', 'Classic shirt', 'Chemise classique', 'Camicia classica', '经典衬衫'],
        'Vestido comprido' => ['Vestido largo', 'Long dress', 'Robe longue', 'Abito lungo', '长款连衣裙'],
        'Sweat com capuz' => ['Sudadera con capucha', 'Hooded sweatshirt', 'Sweat à capuche', 'Felpa con cappuccio', '连帽卫衣'],
        'Vinho tinto' => ['Vino tinto', 'Red wine', 'Vin rouge', 'Vino rosso', '红葡萄酒'],
        'Vinho branco' => ['Vino blanco', 'White wine', 'Vin blanc', 'Vino bianco', '白葡萄酒'],
        'Cerveja artesanal' => ['Cerveza artesanal', 'Craft beer', 'Bière artisanale', 'Birra artigianale', '精酿啤酒'],
        'Água mineral' => ['Agua mineral', 'Mineral water', 'Eau minérale', 'Acqua minerale', '矿泉水'],
    ];

    /** The text in another language. Names that are the same everywhere, such as sizes and collections, stay as they are. */
    public static function in(string $locale, string $text): string
    {
        $column = array_search($locale, self::LOCALES, true);
        if ($column === false) {
            return $text;
        }
        self::$pattern ??= self::pattern();

        return preg_replace_callback(self::$pattern, static fn (array $found): string => self::TEXTS[$found[0]][$column], $text);
    }

    /** Whole words, the longest texts first. */
    private static function pattern(): string
    {
        $texts = array_keys(self::TEXTS);
        usort($texts, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return '/(?<!\pL)(?:' . implode('|', array_map(static fn (string $text): string => preg_quote($text, '/'), $texts)) . ')(?!\pL)/u';
    }
}
