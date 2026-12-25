<?php

return [
    'requests' => [
        'title' => 'Pedir datos a proveedores',
        'intro' => 'El proveedor responde por un enlace, sin necesitar cuenta.',
        'steps' => [
            'En [[Requests.requests]] cree la solicitud, con el proveedor, su idioma y el plazo.',
            'Ábrala y añada las preguntas. Si elige un campo del artículo, la respuesta aceptada va allí.',
            'Pulse [[Requests.send]].',
            'Cuando responda, use [[Requests.accept]], o [[Requests.return]] indicando qué corregir.',
        ],
        'tips' => [
            'Si el correo no llega, copie el enlace y envíelo. Quien tenga el enlace puede responder.',
        ],
    ],
];
