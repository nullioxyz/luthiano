<?php

return [
    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [
            resource_path('js/Pages'),
            resource_path('themes/'.env('SITE_THEME', 'luthiano').'/Pages'),
        ],
        'page_extensions' => ['jsx'],
    ],
];
