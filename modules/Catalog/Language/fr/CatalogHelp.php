<?php

return [
    'products' => [
        'title' => 'Articles et variantes',
        'intro' => 'L’article est le modèle. Les variantes sont ses tailles et couleurs.',
        'steps' => [
            'Dans [[Catalog.products]] cliquez sur [[Catalog.create]] et remplissez au moins le SKU, le nom et l’état.',
            'Choisissez la catégorie : elle apporte les attributs que l’article doit avoir.',
            'Ouvrez l’article et ajoutez les [[Catalog.variants]], avec le GTIN ou le RFID de chacune.',
            'Ajoutez des photos et choisissez la principale avec [[Catalog.make_main]].',
            'Remplissez le prix de revient et le prix de vente. Une variante sans prix prend celui de l’article.',
        ],
        'tips' => [
            'Beaucoup d’articles ? Importez-les en une fois par les canaux.',
        ],
    ],
    'organise' => [
        'title' => 'Catégories, attributs et états',
        'intro' => 'La plateforme n’a pas de listes toutes faites : vous créez celles de votre entreprise.',
        'steps' => [
            'Dans [[Catalog.categories]] créez les niveaux, par exemple Femme › Pantalons › Jeans, avec [[Catalog.parent_id]].',
            'Dans [[Catalog.attributes]] créez la couleur, la taille ou ce qu’il vous faut. Pour un attribut de type liste, ouvrez-le et ajoutez les options.',
            'Pour les attributs réservés à certains articles, utilisez [[Catalog.groups]] et liez le groupe à la catégorie.',
            'Dans [[Catalog.statuses]] créez les étapes de l’article : prototype, achats, ventes.',
        ],
        'tips' => [
            'Dans chaque état, indiquez si l’article part dans les exportations. Le nom est libre ; c’est ce choix qui compte.',
        ],
    ],
    'translations' => [
        'title' => 'Langues des articles',
        'intro' => 'Les noms et les descriptions peuvent avoir jusqu’à six langues.',
        'steps' => [
            'Dans [[Catalog.languages]] ajoutez les langues dans lesquelles vous vendez et marquez la principale.',
            'En modifiant un article, une catégorie ou une option, écrivez chaque langue sous son drapeau, dans [[Catalog.translations]].',
            'Là où vous n’écrivez rien, le texte principal est utilisé, affiché en gris.',
        ],
        'tips' => [
            'Changer la langue principale ne traduit pas ce qui est déjà écrit.',
        ],
    ],
    'partners' => [
        'title' => 'Fournisseurs, opérateurs et sites',
        'intro' => 'Qui fournit, qui répond du produit et où il est fabriqué.',
        'steps' => [
            'Dans [[Catalog.suppliers]] ajoutez chaque fournisseur, avec l’e-mail qui reçoit les demandes.',
            'Dans [[Catalog.operators]] enregistrez le fabricant, l’importateur et les autres responsables.',
            'Dans [[Catalog.facilities]] enregistrez les usines et les entrepôts.',
            'Ouvrez un article et liez les opérateurs dans [[Catalog.product_operators]].',
        ],
        'tips' => [
            'Le passeport demande souvent le fabricant ou l’importateur.',
        ],
    ],
];
