<?php

return [
    'key' => 'poe',
    'name' => 'Portfolio of Evidence',
    'menu' => [
        [
            'label' => 'My POE',
            'url' => '/poe/dashboard',
            'icon' => 'folder',
            'roles' => ['Student']
        ],
        [
            'label' => 'Review Docs',
            'url' => '/documents/review',
            'icon' => 'check-circle',
            'roles' => ['HOD']
        ],
        [
            'label' => 'Upload Doc',
            'url' => '/documents/upload',
            'icon' => 'upload-cloud',
            'roles' => ['Trainer']
        ]
    ]
];
