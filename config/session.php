<?php


use app\constant\CacheKey;
use Webman\Session\RedisSessionHandler;

return [

    'type' => 'redis',

    'handler' => RedisSessionHandler::class,

    'config' => [
        'file' => [
            'save_path' => runtime_path() . '/sessions',
        ],
        'redis' => [
            'host' => (string) (getenv('REDIS_HOST') ?: '127.0.0.1'),
            'port' => (int) (getenv('REDIS_PORT') ?: 6379),
            'auth' => (string) (getenv('REDIS_PASSWORD') ?: ''),
            'timeout' => 2,
            'database' => (int) (getenv('REDIS_DATABASE') ?: 0),
            'prefix' => CacheKey::SESSION,
        ],
        'redis_cluster' => [
            'host' => ['127.0.0.1:7000', '127.0.0.1:7001', '127.0.0.1:7001'],
            'timeout' => 2,
            'auth' => '',
            'prefix' => CacheKey::SESSION,
        ],
    ],

    'session_name' => 'PHPSID',

    'auto_update_timestamp' => false,

    'lifetime' => 7 * 24 * 60 * 60,

    'cookie_lifetime' => 365 * 24 * 60 * 60,

    'cookie_path' => '/',

    'domain' => '',

    'http_only' => true,

    'secure' => false,

    'same_site' => '',

    'gc_probability' => [1, 1000],

];
