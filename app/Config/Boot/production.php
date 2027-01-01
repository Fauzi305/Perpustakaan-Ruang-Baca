<?php

/*
 |--------------------------------------------------------------------------
 | ERROR DISPLAY
 |--------------------------------------------------------------------------
 | Don't show ANY in production environments. Instead, let the system catch
 | it and display a generic error message.
 |
 | If you set 'display_errors' to '1', CI4's detailed error report will show.
 */
error_reporting(E_ALL & ~E_DEPRECATED);
// If you want to suppress more types of errors.
// error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);
ini_set('display_errors', '0');

/*
 |--------------------------------------------------------------------------
 | DEBUG MODE
 |--------------------------------------------------------------------------
 | Debug mode is an experimental flag that can allow changes throughout
 | the system. It's not widely used currently, and may not survive
 | release of the framework.
 */
defined('CI_DEBUG') || define('CI_DEBUG', false);

// Memetakan env vars huruf kapital (EthioDeploy) ke format CodeIgniter 4
$ciEnvMap = [
    'APP_BASEURL'               => 'app.baseURL',
    'DATABASE_DEFAULT_HOSTNAME' => 'database.default.hostname',
    'DATABASE_DEFAULT_PORT'     => 'database.default.port',
    'DATABASE_DEFAULT_DATABASE' => 'database.default.database',
    'DATABASE_DEFAULT_USERNAME' => 'database.default.username',
    'DATABASE_DEFAULT_PASSWORD' => 'database.default.password',
    'DATABASE_DEFAULT_DBDRIVER' => 'database.default.DBDriver',
    'COOKIE_SECURE'             => 'cookie.secure',
    'SESSION_SAVEPATH'          => 'session.savePath',
];
foreach ($ciEnvMap as $src => $dst) {
    $val = $_ENV[$src] ?? $_SERVER[$src] ?? getenv($src);
    if ($val !== false && $val !== null && $val !== '') {
        $_ENV[$dst] = $_SERVER[$dst] = $val;
    }
}
