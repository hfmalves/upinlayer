<?php

return [
    'requests' => [
        'title' => 'Chiedere dati ai fornitori',
        'intro' => 'Il fornitore risponde da un link, senza account.',
        'steps' => [
            'In [[Requests.requests]] crei la richiesta, con il fornitore, la sua lingua e la scadenza.',
            'La apra e aggiunga le domande. Se sceglie un campo dell’articolo, la risposta accettata va lì.',
            'Faccia clic su [[Requests.send]].',
            'Quando risponde, usi [[Requests.accept]], o [[Requests.return]] dicendo cosa correggere.',
        ],
        'tips' => [
            'Se l’e-mail non arriva, copi il link e lo invii. Chi ha il link può rispondere.',
        ],
    ],
];
