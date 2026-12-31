<?php

return [
    'slug' => 'yum',
    'name' => env('APP_NAME', 'Yum'),
    'tagline' => 'Family Cookbook',
    'accent' => 'amber',
    'icon' => 'UtensilsCrossed',

    'auth' => [
        'mode' => env('AUTH_MODE', 'invite_only'),
        'cloudflare_exempt' => ['up', 's/*'],
    ],

    'workers' => [
        'queue' => false,
        'scheduler' => false,
    ],

    'navigation' => [
        'sidebar' => [
            ['label' => 'Cookbook', 'href' => '/', 'icon' => 'BookOpen'],
            ['label' => 'Import', 'href' => '/import', 'icon' => 'Camera'],
            ['label' => 'Sources', 'href' => '/sources', 'icon' => 'Users'],
            ['label' => 'Categories', 'href' => '/categories', 'icon' => 'Tag'],
        ],
        'mobile' => [
            ['label' => 'Cookbook', 'href' => '/', 'icon' => 'BookOpen'],
            ['label' => 'Import', 'href' => '/import', 'icon' => 'Camera'],
            ['label' => 'Sources', 'href' => '/sources', 'icon' => 'Users'],
            ['label' => 'Categories', 'href' => '/categories', 'icon' => 'Tag'],
        ],
    ],

    'admin_tabs' => [
        ['title' => 'AI Vision', 'href' => '/admin/settings', 'icon' => 'Sparkles'],
    ],

    'user_owned_relations' => [
        'recipes' => 'Recipes',
        'recipeLogs' => 'Cook Logs',
    ],

    'exporters' => [],
];
