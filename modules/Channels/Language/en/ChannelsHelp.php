<?php

return [
    'import' => [
        'title' => 'Import from Excel, XML or an API',
        'intro' => 'A channel remembers how each supplier or shop writes the products.',
        'steps' => [
            'In [[Channels.channels]] click [[Catalog.create]] and choose the direction and the connection.',
            'Open the channel and, in [[Channels.fields]], say what it calls each of your fields. Start with the SKU.',
            'Add the file or, for an API, just click [[Channels.import_now]].',
            'If there are names to match, click [[Channels.solve]]: for example, the supplier\'s "yellow" is your "burnt green".',
            'See the result in [[Channels.history]] and what failed in [[Channels.see_errors]].',
            'To repeat it without anyone clicking, fill in [[Channels.schedule]].',
        ],
        'tips' => [
            'New products come in as drafts. What is not in the file stays as it is.',
        ],
    ],
    'erp' => [
        'title' => 'Connect the ERP (SQL Server)',
        'intro' => 'Reads the products straight from the database of your software.',
        'steps' => [
            'Create a channel with the connection [[Channels.connection_mssql]] and choose the software. If it is not in the list, use [[Channels.erp_other]].',
            'Enter the server, the database and a user that can only read.',
            'Open the channel and click [[Channels.db_open]].',
            'Choose the view, check the first rows and click [[Channels.use_suggested]].',
            'Review the fields and import.',
        ],
        'tips' => [
            'The suggested fields are a starting point: check each one before you import everything.',
            'The platform only reads. It never writes to your ERP.',
        ],
    ],
    'export' => [
        'title' => 'Send to shops, with their own prices',
        'intro' => 'Each shop gets its own names, language and price.',
        'steps' => [
            'Create a channel with the direction [[Channels.direction_export]] and choose the language.',
            'In [[Channels.fields]] choose what the shop receives.',
            'In [[Channels.prices]] enter the price in this shop. Without one, the normal price is sent.',
            'Click [[Channels.download]] or, for an API, [[Channels.export_now]].',
        ],
        'tips' => [
            'Only products whose status says they are available go out.',
        ],
    ],
];
