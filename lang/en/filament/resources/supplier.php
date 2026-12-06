<?php

declare(strict_types=1);

return [
    // Lowercase singular/plural so Filament's "New :label" button reads naturally.
    'label' => 'supplier',
    'plural_label' => 'suppliers',
    'navigation_label' => 'Suppliers',

    'fields' => [
        'name' => [
            'label' => 'Name',
        ],
        'description' => [
            'label' => 'Description',
        ],
        'email' => [
            'label' => 'Email',
        ],
        'address' => [
            'label' => 'Address',
        ],
        'city' => [
            'label' => 'City',
        ],
        'postal_code' => [
            'label' => 'Postal Code',
        ],
        'province' => [
            'label' => 'Province',
        ],
        'country' => [
            'label' => 'Country',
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
