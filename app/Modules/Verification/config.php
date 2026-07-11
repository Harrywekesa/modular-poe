<?php

return [
    'key' => 'verification',
    'name' => 'Internal Verification & Audit',
    'menu' => [
        [
            'label' => 'Audit Sessions',
            'url' => '/audit',
            'icon' => 'shield',
            'roles' => ['InternalVerifier', 'Admin']
        ],
        [
            'label' => 'Reports & Analytics',
            'url' => '/reports',
            'icon' => 'bar-chart-2',
            'roles' => ['InternalVerifier', 'HOD', 'Admin', 'Trainer']
        ]
    ]
];
