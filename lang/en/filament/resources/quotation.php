<?php

declare(strict_types=1);

return [
    // Lowercase to match the company.php convention (Filament title-cases
    // the labels for display contexts).
    'label' => 'quotation',
    'plural_label' => 'quotations',
    'navigation_label' => 'Quotations',

    'sections' => [
        'header' => [
            'title' => 'Header',
        ],
        'fornitura' => [
            'title' => 'Fornitura',
        ],
        'areas' => [
            'title' => 'Quotation Areas',
        ],
        'sopralluogo' => [
            'title' => 'doc. sopralluogo',
        ],
        'esecutivo' => [
            'title' => 'Esecutivo',
        ],
        'storico' => [
            'title' => 'Storico',
        ],
    ],

    'areas' => [
        'installazione' => 'Installazione',
        'trasferta' => 'Trasferta',
        'trasporto' => 'Trasporto',
    ],

    'fields' => [
        'number' => [
            'label' => 'Number',
        ],
        'company' => [
            'label' => 'Company',
        ],
        'status' => [
            'label' => 'Status',
        ],
        'issued_at' => [
            'label' => 'Issued at',
        ],
        'valid_until' => [
            'label' => 'Valid until',
        ],
        'notes' => [
            'label' => 'Notes',
        ],
        'deposit_percentage' => [
            'label' => 'Deposit',
        ],
        'balance_terms' => [
            'label' => 'Balance',
        ],
        'subtotal' => [
            'label' => 'Subtotal',
        ],
        'iva' => [
            'label' => 'VAT (22%)',
        ],
        'total' => [
            'label' => 'Total',
        ],
        'created_at' => [
            'label' => 'Created at',
        ],
        'fornitura' => [
            'description' => 'Description',
            'unit' => 'Unit',
            'quantity' => 'Quantity',
            'quantity_per_meter' => 'Quantity (m)',
            'quantity_per_square_meter' => 'Quantity (m²)',
            'unit_price' => 'Unit price',
            'price_per_meter' => 'Price per meter',
            'price_per_square_meter' => 'Price per m²',
        ],
        'attachments' => [
            'version' => 'Version',
            'name' => 'File',
            'size' => 'Size',
            'created_at' => 'Added on',
        ],
    ],

    'actions' => [
        'add_fornitura_item' => 'Add item',
        'export_easyfatt' => [
            'label' => 'Export Easyfatt-Xml',
        ],
        'preview' => [
            'label' => 'Preview',
        ],
        'send' => [
            'label' => 'Send',
            'confirm_heading' => 'Send this quotation?',
            'confirm_description' => 'The quotation will be sent to :company as a PDF attachment.',
            'success' => 'Quotation sent.',
            'email_subject' => 'Quotation :number',
            'message_label' => 'Message',
            'message_default' => 'Please find attached the requested quotation.',
            'cc_label' => 'CC',
            'cc_placeholder' => 'email@example.com',
            'bcc_label' => 'BCC',
            'bcc_placeholder' => 'email@example.com',
            'no_email' => 'This company has no email address on file.',
        ],
        'edit' => [
            'overwrite_description' => 'A file with the same name already exists in Esecutivo. Do you want to overwrite it?',
        ],
    ],

    'pages' => [
        'view' => [
            'actions' => [
                'edit' => [
                    'label' => 'Edit',
                ],
            ],
        ],
    ],
];
