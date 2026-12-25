<?php

return [
    'products' => [
        'title' => 'Artículos y variantes',
        'intro' => 'El artículo es el modelo. Las variantes son sus tallas y colores.',
        'steps' => [
            'En [[Catalog.products]] pulse [[Catalog.create]] y rellene al menos el SKU, el nombre y el estado.',
            'Elija la categoría: trae los atributos que debe tener el artículo.',
            'Abra el artículo y añada las [[Catalog.variants]], con el GTIN o el RFID de cada una.',
            'Añada fotos y elija la principal con [[Catalog.make_main]].',
            'Rellene el precio de coste y el de venta. Una variante sin precio usa el del artículo.',
        ],
        'tips' => [
            '¿Tiene muchos artículos? Tráigalos de una vez por los canales.',
        ],
    ],
    'organise' => [
        'title' => 'Categorías, atributos y estados',
        'intro' => 'La plataforma no trae listas hechas: usted crea las que usa su empresa.',
        'steps' => [
            'En [[Catalog.categories]] cree los niveles, por ejemplo Mujer › Pantalones › Vaqueros, con [[Catalog.parent_id]].',
            'En [[Catalog.attributes]] cree el color, la talla o lo que necesite. En un atributo de tipo lista, ábralo y añada las opciones.',
            'Para atributos que solo sirven a algunos artículos, use [[Catalog.groups]] y asocie el grupo a la categoría.',
            'En [[Catalog.statuses]] cree los pasos del artículo: prototipo, compras, ventas.',
        ],
        'tips' => [
            'En cada estado indique si el artículo sale en las exportaciones. El nombre es libre; cuenta esta elección.',
        ],
    ],
    'translations' => [
        'title' => 'Idiomas de los artículos',
        'intro' => 'Los nombres y las descripciones pueden tener hasta seis idiomas.',
        'steps' => [
            'En [[Catalog.languages]] añada los idiomas en que vende y marque el principal.',
            'Al editar un artículo, una categoría o una opción, escriba cada idioma en su bandera, en [[Catalog.translations]].',
            'Donde no escriba, se usa el texto principal, que aparece en gris.',
        ],
        'tips' => [
            'Cambiar el idioma principal no traduce lo ya escrito.',
        ],
    ],
    'partners' => [
        'title' => 'Proveedores, operadores e instalaciones',
        'intro' => 'Quién suministra, quién responde del producto y dónde se hace.',
        'steps' => [
            'En [[Catalog.suppliers]] añada cada proveedor, con el correo al que van las solicitudes.',
            'En [[Catalog.operators]] registre el fabricante, el importador y otros responsables.',
            'En [[Catalog.facilities]] registre las fábricas y los almacenes.',
            'Abra un artículo y asocie los operadores en [[Catalog.product_operators]].',
        ],
        'tips' => [
            'El pasaporte suele pedir el fabricante o el importador.',
        ],
    ],
];
