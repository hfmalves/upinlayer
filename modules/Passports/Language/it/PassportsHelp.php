<?php

return [
    'rules' => [
        'title' => 'Regole del passaporto',
        'intro' => 'Quali dati servono e chi può vederli.',
        'steps' => [
            'In [[Passports.schemas]] crei una regola per tutti gli articoli o per una categoria.',
            'Aggiunga i campi. Per ciascuno scelga l’importanza, se richiede una prova e chi lo vede.',
            'Faccia clic su [[Passports.activate]].',
            'In [[Passports.readiness]] veda cosa manca a ogni articolo e lo chieda al fornitore.',
        ],
        'tips' => [
            'Una regola usata non si modifica: faccia clic su [[Passports.new_version]].',
            'La piattaforma aiuta a preparare i dati. Verifichi nella legge cosa è obbligatorio per lei.',
        ],
    ],
    'publish' => [
        'title' => 'Pubblicare un passaporto',
        'intro' => 'La pagina pubblica che si apre con il codice QR.',
        'steps' => [
            'In [[Passports.passports]] faccia clic su [[Catalog.create]] e scelga l’articolo, il lotto o un solo pezzo.',
            'Lo apra e faccia clic su [[Passports.submit_review]].',
            'Chi approva fa clic su [[Passports.do_approve]] e poi su [[Passports.do_publish]].',
            'Se i dati cambiano, faccia clic su [[Passports.submit_version]]. Il codice QR è sempre lo stesso.',
        ],
        'tips' => [
            'Se mancano dati obbligatori non si può pubblicare.',
            'L’invio al registro europeo è, per ora, una simulazione.',
        ],
    ],
    'labels' => [
        'title' => 'Stampare etichette con QR',
        'intro' => 'Molte etichette insieme, su rotolo o su foglio.',
        'steps' => [
            'In [[Passports.print_labels]] segni i passaporti, o scelga tutti quelli della ricerca.',
            'Scelga il formato e le copie. Su un foglio già iniziato, compili [[Passports.skip]].',
            'Faccia clic su [[Passports.see_labels]] e poi su [[Passports.print]].',
            'Per altre misure, crei un formato in [[Passports.labels]].',
        ],
        'tips' => [
            'Nella stampante usi scala 100% e senza margini. Ne stampi una e la legga con il telefono prima di stamparle tutte.',
        ],
    ],
];
