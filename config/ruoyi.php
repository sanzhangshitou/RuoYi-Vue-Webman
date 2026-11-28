<?php

$corsOrigins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) getenv('CORS_ALLOWED_ORIGINS')),
)));

return [
    'app' => [
        'name' => (string) (getenv('APP_NAME') ?: 'RuoYi'),
        'version' => '3.9.2',
    ],
    'token' => [
        'header' => 'Authorization',
        'prefix' => 'Bearer ',
        'secret' => (string) (getenv('JWT_SECRET') ?: 'ruoyi-webman-development-secret-change-before-production-2026'),
        'expire_minutes' => max(1, (int) (getenv('TOKEN_EXPIRE_MINUTES') ?: 30)),
    ],
    'captcha' => [
        'type' => (string) (getenv('CAPTCHA_TYPE') ?: 'math'),
        'expiration_minutes' => 2,
    ],
    'user' => [
        'username_min_length' => 2,
        'username_max_length' => 20,
        'password_min_length' => 5,
        'password_max_length' => 20,
        'max_retry_count' => max(1, (int) (getenv('PASSWORD_MAX_RETRY') ?: 5)),
        'lock_time_minutes' => max(1, (int) (getenv('PASSWORD_LOCK_MINUTES') ?: 10)),
    ],
    'storage' => [
        'root' => (string) (getenv('UPLOAD_PATH') ?: base_path(false) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads'),
        'url_prefix' => '/uploads',
        'max_size' => 10 * 1024 * 1024,
        'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', '7z'],
        'image_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],
    ],
    'cors' => [
        'allowed_origins' => $corsOrigins ?: [
            'http://localhost',
            'http://127.0.0.1',
        ],
    ],
];
