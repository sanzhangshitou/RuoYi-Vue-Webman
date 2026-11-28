<?php

declare(strict_types=1);

namespace app\constant;

final class CacheKey
{
    public const CAPTCHA_CODE = 'captcha_codes:';
    public const LOGIN_TOKEN = 'login_tokens:';
    public const PASSWORD_ERROR_COUNT = 'pwd_err_cnt:';
    public const SESSION = 'redis_session_';
    public const SYS_CONFIG = 'sys_config:';
    public const SYS_DICT = 'sys_dict:';
}
