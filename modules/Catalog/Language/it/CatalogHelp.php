<?php

return [
    'products' => [
        'title' => 'Articoli e varianti',
        'intro' => 'L’articolo è il modello. Le varianti sono le sue taglie e i suoi colori.',
        'steps' => [
            'In [[Catalog.products]] faccia clic su [[Catalog.create]] e compili almeno lo SKU, il nome e lo stato.',
            'Scelga la categoria: porta gli attributi che l’articolo deve avere.',
            'Apra l’articolo e aggiunga le [[Catalog.variants]], con il GTIN o l’RFID di ciascuna.',
            'Aggiunga le foto e scelga la principale con [[Catalog.make_main]].',
            'Compili il prezzo di costo e quello di vendita. Una variante senza prezzo usa quello dell’articolo.',
        ],
        'tips' => [
            'Ha molti articoli? Li importi tutti insieme dai canali.',
        ],
    ],
    'organise' => [
        'title' => 'Categorie, attributi e stati',
        'intro' => 'La piattaforma non ha elenchi già pronti: crea quelli che usa la sua azienda.',
        'steps' => [
            'In [[Catalog.categories]] crei i livelli, per esempio Donna › Pantaloni › Jeans, con [[Catalog.parent_id]].',
            'In [[Catalog.attributes]] crei il colore, la taglia o ciò che serve. In un attributo di tipo elenco, lo apra e aggiunga le opzioni.',
            'Per attributi utili solo ad alcuni articoli, usi [[Catalog.groups]] e colleghi il gruppo alla categoria.',
            'In [[Catalog.statuses]] crei i passi dell’articolo: prototipo, acquisti, vendite.',
        ],
        'tips' => [
            'In ogni stato indichi se l’articolo esce nelle esportazioni. Il nome è libero; conta questa scelta.',
        ],
    ],
    'translations' => [
        'title' => 'Lingue degli articoli',
        'intro' => 'Nomi e descrizioni possono avere fino a sei lingue.',
        'steps' => [
            'In [[Catalog.languages]] aggiunga le lingue in cui vende e segni la principale.',
            'Modificando un articolo, una categoria o un’opzione, scriva ogni lingua sotto la sua bandiera, in [[Catalog.translations]].',
            'Dove non scrive, si usa il testo principale, mostrato in grigio.',
        ],
        'tips' => [
            'Cambiare la lingua principale non traduce ciò che è già scritto.',
        ],
    ],
    'partners' => [
        'title' => 'Fornitori, operatori e impianti',
        'intro' => 'Chi fornisce, chi risponde del prodotto e dove è fatto.',
        'steps' => [
            'In [[Catalog.suppliers]] aggiunga ogni fornitore, con l’e-mail che riceve le richieste.',
            'In [[Catalog.operators]] registri il fabbricante, l’importatore e altri responsabili.',
            'In [[Catalog.facilities]] registri fabbriche e magazzini.',
            'Apra un articolo e colleghi gli operatori in [[Catalog.product_operators]].',
        ],
        'tips' => [
            'Il passaporto di solito chiede il fabbricante o l’importatore.',
        ],
    ],
];
