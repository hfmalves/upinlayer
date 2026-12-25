<?php

return [
    'import' => [
        'title' => 'Importar de Excel, XML o API',
        'intro' => 'Un canal guarda cómo escribe los artículos cada proveedor o tienda.',
        'steps' => [
            'En [[Channels.channels]] pulse [[Catalog.create]] y elija el sentido y la conexión.',
            'Abra el canal y, en [[Channels.fields]], indique cómo llama a cada campo suyo. Empiece por el SKU.',
            'Añada el archivo o, en una API, solo pulse [[Channels.import_now]].',
            'Si aparecen nombres sin asociar, pulse [[Channels.solve]]: por ejemplo, el "amarillo" del proveedor es su "verde tostado".',
            'Vea el resultado en [[Channels.history]] y lo que falló en [[Channels.see_errors]].',
            'Para repetir sin que nadie pulse, rellene [[Channels.schedule]].',
        ],
        'tips' => [
            'Los artículos nuevos entran como borrador. Lo que no venga en el archivo queda como está.',
        ],
    ],
    'erp' => [
        'title' => 'Conectar el ERP (SQL Server)',
        'intro' => 'Lee los artículos directamente de la base de datos de su programa.',
        'steps' => [
            'Cree un canal con la conexión [[Channels.connection_mssql]] y elija el programa. Si no está en la lista, use [[Channels.erp_other]].',
            'Escriba el servidor, la base de datos y un usuario que solo pueda leer.',
            'Abra el canal y pulse [[Channels.db_open]].',
            'Elija la vista, confirme las primeras filas y pulse [[Channels.use_suggested]].',
            'Revise los campos e importe.',
        ],
        'tips' => [
            'Los campos sugeridos son un punto de partida: confirme cada uno antes de importar todo.',
            'La plataforma solo lee. Nunca escribe en su ERP.',
        ],
    ],
    'export' => [
        'title' => 'Enviar a tiendas, con precios propios',
        'intro' => 'Cada tienda recibe sus nombres, su idioma y su precio.',
        'steps' => [
            'Cree un canal con el sentido [[Channels.direction_export]] y elija el idioma.',
            'En [[Channels.fields]] elija lo que recibe la tienda.',
            'En [[Channels.prices]] escriba el precio en esta tienda. Sin precio, va el normal.',
            'Pulse [[Channels.download]] o, en una API, [[Channels.export_now]].',
        ],
        'tips' => [
            'Solo salen los artículos cuyo estado dice que están disponibles.',
        ],
    ],
];
