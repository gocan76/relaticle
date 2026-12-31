<?php

declare(strict_types=1);

return [
    // Lowercase to match the en/ convention (Filament title-cases for display contexts).
    'label' => 'devis',
    'plural_label' => 'devis',
    'navigation_label' => 'Devis',

    'sections' => [
        'header' => [
            'title' => 'En-tête',
        ],
        'fornitura' => [
            'title' => 'Fourniture',
        ],
        'areas' => [
            'title' => 'Zones du devis',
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
        'installazione' => 'Installation',
        'trasferta' => 'Déplacement',
        'trasporto' => 'Transport',
    ],

    'fields' => [
        'number' => [
            'label' => 'Numéro',
        ],
        'company' => [
            'label' => 'Entreprise',
        ],
        'status' => [
            'label' => 'Statut',
        ],
        'issued_at' => [
            'label' => 'Émis le',
        ],
        'valid_until' => [
            'label' => 'Valable jusqu\'au',
        ],
        'notes' => [
            'label' => 'Notes',
        ],
        'deposit_percentage' => [
            'label' => 'Acompte',
        ],
        'balance_terms' => [
            'label' => 'Solde',
        ],
        'subtotal' => [
            'label' => 'Sous-total',
        ],
        'iva' => [
            'label' => 'TVA (22 %)',
        ],
        'total' => [
            'label' => 'Total',
        ],
        'created_at' => [
            'label' => 'Créé le',
        ],
        'fornitura' => [
            'description' => 'Description',
            'unit' => 'Unité',
            'quantity' => 'Quantité',
            'quantity_per_meter' => 'Quantité (m)',
            'quantity_per_square_meter' => 'Quantité (m²)',
            'unit_price' => 'Prix unitaire',
            'price_per_meter' => 'Prix au mètre',
            'price_per_square_meter' => 'Prix au m²',
        ],
        'attachments' => [
            'version' => 'Version',
            'name' => 'Fichier',
            'size' => 'Taille',
            'created_at' => 'Ajouté le',
        ],
    ],

    'actions' => [
        'add_fornitura_item' => 'Ajouter une ligne',
        'export_easyfatt' => [
            'label' => 'Exporter Easyfatt-Xml',
        ],
        'preview' => [
            'label' => 'Aperçu',
        ],
        'send' => [
            'label' => 'Envoyer',
            'confirm_heading' => 'Envoyer ce devis ?',
            'confirm_description' => 'Le devis sera envoyé à :company en pièce jointe PDF.',
            'success' => 'Devis envoyé.',
            'email_subject' => 'Devis :number',
            'message_label' => 'Message',
            'message_default' => 'Veuillez trouver ci-joint le devis demandé.',
            'cc_label' => 'Copie (CC)',
            'cc_placeholder' => 'email@exemple.com',
            'bcc_label' => 'Copie cachée (CCI)',
            'bcc_placeholder' => 'email@exemple.com',
            'no_email' => 'Cette entreprise n\'a pas d\'adresse email enregistrée.',
        ],
        'edit' => [
            'overwrite_description' => 'Un fichier portant le même nom existe déjà dans Esecutivo. Voulez-vous le remplacer ?',
        ],
    ],

    'pages' => [
        'view' => [
            'actions' => [
                'edit' => [
                    'label' => 'Modifier',
                ],
            ],
        ],
    ],
];
