<?php


use support\Request;

$appDebugValue = getenv('APP_DEBUG');
$appDebug = filter_var($appDebugValue === false ? 'true' : $appDebugValue, FILTER_VALIDATE_BOOLEAN);

return [
    'debug' => $appDebug,
    'error_reporting' => $appDebug ? E_ALL : E_ALL & ~E_DEPRECATED,
    'default_timezone' => 'Asia/Shanghai',
    'request_class' => Request::class,
    'public_path' => base_path() . DIRECTORY_SEPARATOR . 'public',
    'runtime_path' => base_path(false) . DIRECTORY_SEPARATOR . 'runtime',
    'controller_suffix' => 'Controller',
    'controller_reuse' => false,
];
