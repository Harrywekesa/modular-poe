<?php

return [
    'key' => 'marks',
    'name' => 'Assessments & Grading',
    'menu' => [
        [
            'label' => 'Transcripts',
            'url' => '/marks/transcripts',
            'icon' => 'file-text',
            'roles' => ['Admin', 'HOD']
        ],
        [
            'label' => 'Approvals',
            'url' => '/marks/approvals',
            'icon' => 'check-square',
            'roles' => ['HOD', 'InternalVerifier']
        ]
    ]
];
