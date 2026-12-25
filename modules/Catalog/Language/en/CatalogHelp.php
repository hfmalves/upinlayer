<?php

return [
    'products' => [
        'title' => 'Products and variants',
        'intro' => 'The product is the model. The variants are its sizes and colours.',
        'steps' => [
            'In [[Catalog.products]] click [[Catalog.create]] and fill in at least the SKU, the name and the status.',
            'Choose the category: it brings the attributes that the product should have.',
            'Open the product and add the [[Catalog.variants]], with the GTIN or RFID of each one.',
            'Add photos and choose the main one with [[Catalog.make_main]].',
            'Fill in the cost price and the sale price. A variant without a price uses the one of the product.',
        ],
        'tips' => [
            'Many products? Bring them all at once through the channels.',
        ],
    ],
    'organise' => [
        'title' => 'Categories, attributes and statuses',
        'intro' => 'The platform has no ready-made lists: you create the ones your company uses.',
        'steps' => [
            'In [[Catalog.categories]] create the levels, such as Women › Trousers › Jeans, with [[Catalog.parent_id]].',
            'In [[Catalog.attributes]] create the colour, the size or whatever you need. For a list attribute, open it and add the options.',
            'For attributes that only suit some products, use [[Catalog.groups]] and link the group to the category.',
            'In [[Catalog.statuses]] create the steps of a product: prototype, purchasing, sales.',
        ],
        'tips' => [
            'In each status, say whether the product goes out in exports. The name is free; this choice is what counts.',
        ],
    ],
    'translations' => [
        'title' => 'Product languages',
        'intro' => 'Names and descriptions can have up to six languages.',
        'steps' => [
            'In [[Catalog.languages]] add the languages you sell in and mark the main one.',
            'When you edit a product, a category or an option, write each language under its flag, in [[Catalog.translations]].',
            'Where you write nothing, the main text is used, shown in grey.',
        ],
        'tips' => [
            'Changing the main language does not translate what is already written.',
        ],
    ],
    'partners' => [
        'title' => 'Suppliers, operators and facilities',
        'intro' => 'Who supplies, who answers for the product and where it is made.',
        'steps' => [
            'In [[Catalog.suppliers]] add each supplier, with the email that receives the requests.',
            'In [[Catalog.operators]] register the manufacturer, the importer and others responsible.',
            'In [[Catalog.facilities]] register the factories and warehouses.',
            'Open a product and link the operators in [[Catalog.product_operators]].',
        ],
        'tips' => [
            'The passport usually asks for the manufacturer or the importer.',
        ],
    ],
];
