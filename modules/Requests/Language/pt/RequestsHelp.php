<?php

return [
    'requests' => [
        'title' => 'Pedir dados a fornecedores',
        'intro' => 'O fornecedor responde por um link, sem precisar de conta.',
        'steps' => [
            'Em [[Requests.requests]] crie o pedido, com o fornecedor, o idioma dele e o prazo.',
            'Abra-o e junte as perguntas. Se escolher um campo do artigo, a resposta aceite vai para lá.',
            'Carregue em [[Requests.send]].',
            'Quando ele responder, use [[Requests.accept]], ou [[Requests.return]] a dizer o que falta corrigir.',
        ],
        'tips' => [
            'Se o email não chegar, copie o link e envie-o. Quem tiver o link pode responder.',
        ],
    ],
];
