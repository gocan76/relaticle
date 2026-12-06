<?php

declare(strict_types=1);

return [
    // Lowercase singular/plural so Filament's "New :label" button reads naturally.
    'label' => 'product',
    'plural_label' => 'products',
    'navigation_label' => 'Products',

    'fields' => [
        'name' => [
            'label' => 'Name',
        ],
        'supplier' => [
            'label' => 'Supplier',
        ],
        'description' => [
            'label' => 'Description',
        ],
        'created_at' => [
            'label' => 'Created At',
        ],
        'updated_at' => [
            'label' => 'Updated At',
        ],
        'deleted_at' => [
            'label' => 'Deleted At',
        ],
    ],
];
