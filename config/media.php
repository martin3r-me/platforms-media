<?php

return [
    'name' => 'Media',
    'description' => 'Media Service',
    'version' => '1.0.0',

    'routing' => [
        'prefix' => 'media',
        'middleware' => ['web', 'auth'],
    ],

    'guard' => 'web',

    'navigation' => [
        'media' => [
            'title' => 'Media',
            'icon' => 'heroicon-o-photo',
            'route' => 'media.dashboard',
            'order' => 10,
        ],
    ],

    'sidebar' => [
        'media' => [
            'title' => 'Media',
            'icon' => 'heroicon-o-photo',
            'route' => 'media.dashboard',
            'order' => 10,
        ],
    ],

    'storage' => [
        'disk' => env('MEDIA_DISK', 'wasabi'),
        'prefixes' => [
            'public' => '{env}/public',
            'internal' => '{env}/internal',
            'private' => '{env}/private',
            'pool' => '{env}/media-pool/shared',
        ],
        'image_variants' => [
            'formats' => [
                // 4:3 Format
                '4_3' => [
                    'thumbnail' => [300, 225],
                    'medium' => [800, 600],
                    'large' => [1200, 900],
                    'high_resolution' => [2400, 1800],
                ],
                // 16:9 Format
                '16_9' => [
                    'thumbnail' => [300, 169],
                    'medium' => [800, 450],
                    'large' => [1200, 675],
                    'high_resolution' => [2400, 1350],
                ],
                // 1:1 Format (Instagram-Standard)
                '1_1' => [
                    'thumbnail' => [300, 300],
                    'medium' => [800, 800],
                    'large' => [1200, 1200],
                    'high_resolution' => [2400, 2400],
                ],
                // 9:16 Format (Stories, Reels)
                '9_16' => [
                    'thumbnail' => [300, 533],
                    'medium' => [800, 1422],
                    'large' => [1200, 2133],
                    'high_resolution' => [2400, 4267],
                ],
                // 3:1 Format (Panorama, Header-Banner)
                '3_1' => [
                    'thumbnail' => [300, 100],
                    'medium' => [900, 300],
                    'large' => [1500, 500],
                    'high_resolution' => [3000, 1000],
                ],
                // Original-Seitenverhältnis (nur Breite, Höhe wird proportional berechnet)
                'original' => [
                    'thumbnail' => [300, 0],
                    'medium' => [800, 0],
                    'large' => [1200, 0],
                    'high_resolution' => [2400, 0],
                ],
            ],
            'format' => 'webp',
            'quality' => 90,
        ],
    ],

    'upload' => [
        'max_size' => env('MEDIA_MAX_SIZE', 50 * 1024 * 1024), // 50MB
        'allowed_mimes' => [
            // Bilder
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml',
            'image/bmp',
            'image/tiff',

            // Videos
            'video/mp4',
            'video/avi',
            'video/mov',
            'video/wmv',
            'video/flv',
            'video/webm',
            'video/mkv',

            // Audio
            'audio/mpeg',
            'audio/wav',
            'audio/ogg',
            'audio/mp4',
            'audio/aac',
            'audio/flac',

            // Dokumente
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain',
            'text/csv',
            'application/zip',
            'application/x-rar-compressed',
        ],
        'chunk_size' => env('MEDIA_CHUNK_SIZE', 1024 * 1024), // 1MB
        'concurrent_uploads' => env('MEDIA_CONCURRENT_UPLOADS', 3),
    ],

    'pagination' => [
        'per_page' => env('MEDIA_PER_PAGE', 20),
        'pool_per_page' => env('MEDIA_POOL_PER_PAGE', 50),
    ],
];
