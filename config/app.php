<?php
declare(strict_types=1);

const APP_NAME        = 'Moving Service POS';
const CURRENCY        = 'MMK';
const TIMEZONE        = 'Asia/Yangon';
const DB_TIMEZONE     = '+06:30';           // Must match TIMEZONE
const SESSION_DAYS    = 60;                 // Stay signed in on a device; renewed while in use
const LOGIN_MAX_TRIES = 5;                  // Per username + IP
const LOGIN_WINDOW    = 15;                 // Minutes
const SETUP_KEY       = '';                 // Set temporarily to use /setup.php, then clear it
const BASE_URL_FIXED  = null;               // e.g. '/moving-pos' if auto-detection is wrong
const LUCIDE_URL      = 'https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js';

define('ROOT_PATH', dirname(__DIR__));
date_default_timezone_set(TIMEZONE);
ini_set('display_errors', '0');
error_reporting(E_ALL);

(function (): void {
    if (BASE_URL_FIXED !== null) { define('BASE_URL', rtrim(BASE_URL_FIXED, '/')); return; }
    $root = str_replace('\\', '/', (string) realpath(ROOT_PATH));
    $doc  = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    define('BASE_URL', ($doc !== '' && str_starts_with($root, $doc . '/')) ? substr($root, strlen($doc)) : '');
})();

require ROOT_PATH . '/config/database.php';
require ROOT_PATH . '/includes/functions.php';
require ROOT_PATH . '/includes/csrf.php';
require ROOT_PATH . '/includes/auth.php';
require ROOT_PATH . '/includes/trips.php';
