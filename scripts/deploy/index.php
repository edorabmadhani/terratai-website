<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// Docroot StackCP . Kode aplikasi di luar docroot: ~/laravel/__APLIKASI__.
define('LARAVEL_START', microtime(true));
header_remove('X-Powered-By');
$app_dir = __DIR__.'/../../laravel/__APLIKASI__';

// @include, bukan require: saat `artisan up` berkas ini bisa hilang di antara file_exists dan pemuatan (cache stat/realpath
// PHP-FPM). Dengan require itu galat fatal 500 (10 Des 2026, ±1 detik setelah deploy); dengan @include situs lanjut normal.
if (file_exists($maintenance = $app_dir.'/storage/framework/maintenance.php')) {
    @include $maintenance;
}

require $app_dir.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $app_dir.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
