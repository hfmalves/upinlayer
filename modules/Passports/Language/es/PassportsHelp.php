<?php

return [
    'rules' => [
        'title' => 'Reglas del pasaporte',
        'intro' => 'Qué datos hacen falta y quién puede verlos.',
        'steps' => [
            'En [[Passports.schemas]] cree una regla para todos los artículos o para una categoría.',
            'Añada los campos. Para cada uno elija la importancia, si exige prueba y quién lo ve.',
            'Pulse [[Passports.activate]].',
            'En [[Passports.readiness]] vea lo que falta en cada artículo y pídalo al proveedor.',
        ],
        'tips' => [
            'Una regla usada no se cambia: pulse [[Passports.new_version]].',
            'La plataforma ayuda a preparar los datos. Confirme con la ley lo que es obligatorio para usted.',
        ],
    ],
    'publish' => [
        'title' => 'Publicar un pasaporte',
        'intro' => 'La página pública que se abre con el código QR.',
        'steps' => [
            'En [[Passports.passports]] pulse [[Catalog.create]] y elija el artículo, el lote o una sola pieza.',
            'Ábralo y pulse [[Passports.submit_review]].',
            'Quien aprueba pulsa [[Passports.do_approve]] y después [[Passports.do_publish]].',
            'Si los datos cambian, pulse [[Passports.submit_version]]. El código QR es siempre el mismo.',
        ],
        'tips' => [
            'Si faltan datos obligatorios no se puede publicar.',
            'El envío al registro europeo es, por ahora, una simulación.',
        ],
    ],
    'labels' => [
        'title' => 'Imprimir etiquetas con QR',
        'intro' => 'Muchas etiquetas a la vez, en rollo o en hoja.',
        'steps' => [
            'En [[Passports.print_labels]] marque los pasaportes, o elija todos los de la búsqueda.',
            'Elija el formato y las copias. En una hoja empezada, rellene [[Passports.skip]].',
            'Pulse [[Passports.see_labels]] y después [[Passports.print]].',
            'Para otras medidas, cree un formato en [[Passports.labels]].',
        ],
        'tips' => [
            'En la impresora use escala 100 % y sin márgenes. Imprima una y léala con el móvil antes de imprimir todas.',
        ],
    ],
];
