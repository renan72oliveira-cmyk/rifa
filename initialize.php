<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 1);
error_reporting(0);
if (!defined('BASE_URL'))
    define('BASE_URL', 'https://oclickpremios.site/');
if (!defined('base_url'))
    define('base_url', 'https://oclickpremios.site/');

if (!defined('base_app'))
    define('base_app', str_replace('\\', '/', __DIR__) . '/');

if (!defined('BASE_APP'))
    define('BASE_APP', str_replace('\\', '/', __DIR__) . '/');
if (!defined('DB_SERVER'))
    define('DB_SERVER', 'localhost');
if (!defined('DB_USERNAME'))
    define('DB_USERNAME', 'u906350472_rifa');
if (!defined('DB_PASSWORD'))
    define('DB_PASSWORD', 'Bet220412$');
if (!defined('DB_NAME'))
    define('DB_NAME', 'u906350472_rifa');
?>