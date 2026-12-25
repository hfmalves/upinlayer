<?php

return [
    'rules' => [
        'title' => 'Passport rules',
        'intro' => 'Which data is needed and who can see it.',
        'steps' => [
            'In [[Passports.schemas]] create a rule for all products or for one category.',
            'Add the fields. For each one choose how important it is, whether it needs evidence and who sees it.',
            'Click [[Passports.activate]].',
            'In [[Passports.readiness]] see what each product is missing and ask the supplier for it.',
        ],
        'tips' => [
            'A rule in use cannot be changed: click [[Passports.new_version]].',
            'The platform helps you prepare the data. Check with the law what is mandatory for you.',
        ],
    ],
    'publish' => [
        'title' => 'Publish a passport',
        'intro' => 'The public page that opens with the QR code.',
        'steps' => [
            'In [[Passports.passports]] click [[Catalog.create]] and choose the product, the batch or a single item.',
            'Open it and click [[Passports.submit_review]].',
            'The approver clicks [[Passports.do_approve]] and then [[Passports.do_publish]].',
            'If the data changes, click [[Passports.submit_version]]. The QR code is always the same.',
        ],
        'tips' => [
            'It cannot be published while mandatory data is missing.',
            'Sending to the European registry is, for now, a simulation.',
        ],
    ],
    'labels' => [
        'title' => 'Print QR labels',
        'intro' => 'Many labels at once, on a roll or a sheet.',
        'steps' => [
            'In [[Passports.print_labels]] tick the passports, or choose all of the search.',
            'Choose the format and the copies. On a sheet already started, fill in [[Passports.skip]].',
            'Click [[Passports.see_labels]] and then [[Passports.print]].',
            'For other sizes, create a format in [[Passports.labels]].',
        ],
        'tips' => [
            'In the printer use 100% scale and no margins. Print one and scan it with a phone before printing them all.',
        ],
    ],
];
