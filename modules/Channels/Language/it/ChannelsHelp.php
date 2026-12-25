<?php

return [
    'import' => [
        'title' => 'Importare da Excel, XML o API',
        'intro' => 'Un canale ricorda come ogni fornitore o negozio scrive gli articoli.',
        'steps' => [
            'In [[Channels.channels]] faccia clic su [[Catalog.create]] e scelga la direzione e il collegamento.',
            'Apra il canale e, in [[Channels.fields]], indichi come chiama ogni suo campo. Cominci dallo SKU.',
            'Aggiunga il file o, per un’API, faccia solo clic su [[Channels.import_now]].',
            'Se ci sono nomi da collegare, faccia clic su [[Channels.solve]]: per esempio, il "giallo" del fornitore è il suo "verde bruciato".',
            'Veda il risultato in [[Channels.history]] e gli errori in [[Channels.see_errors]].',
            'Per ripetere senza che nessuno faccia clic, compili [[Channels.schedule]].',
        ],
        'tips' => [
            'I nuovi articoli entrano come bozza. Ciò che non è nel file resta com’è.',
        ],
    ],
    'erp' => [
        'title' => 'Collegare l’ERP (SQL Server)',
        'intro' => 'Legge gli articoli direttamente dal database del suo programma.',
        'steps' => [
            'Crei un canale con il collegamento [[Channels.connection_mssql]] e scelga il programma. Se non è nell’elenco, usi [[Channels.erp_other]].',
            'Scriva il server, il database e un utente che possa solo leggere.',
            'Apra il canale e faccia clic su [[Channels.db_open]].',
            'Scelga la vista, controlli le prime righe e faccia clic su [[Channels.use_suggested]].',
            'Riveda i campi e importi.',
        ],
        'tips' => [
            'I campi suggeriti sono un punto di partenza: controlli ciascuno prima di importare tutto.',
            'La piattaforma legge soltanto. Non scrive mai nel suo ERP.',
        ],
    ],
    'export' => [
        'title' => 'Inviare ai negozi, con prezzi propri',
        'intro' => 'Ogni negozio riceve i suoi nomi, la sua lingua e il suo prezzo.',
        'steps' => [
            'Crei un canale con la direzione [[Channels.direction_export]] e scelga la lingua.',
            'In [[Channels.fields]] scelga cosa riceve il negozio.',
            'In [[Channels.prices]] scriva il prezzo in questo negozio. Senza prezzo, va quello normale.',
            'Faccia clic su [[Channels.download]] o, per un’API, su [[Channels.export_now]].',
        ],
        'tips' => [
            'Escono solo gli articoli il cui stato dice che sono disponibili.',
        ],
    ],
];
