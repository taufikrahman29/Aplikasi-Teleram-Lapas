<?php

// Vercel Serverless Entrypoint untuk Laravel
$tmpStorage = '/tmp/storage';
foreach ([
    "{$tmpStorage}/app/public",
    "{$tmpStorage}/framework/cache/data",
    "{$tmpStorage}/framework/sessions",
    "{$tmpStorage}/framework/views",
    "{$tmpStorage}/logs",
] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

$_ENV['VERCEL'] = '1';
$_SERVER['VERCEL'] = '1';
putenv('VERCEL=1');

$_ENV['VIEW_COMPILED_PATH'] = "{$tmpStorage}/framework/views";
$_SERVER['VIEW_COMPILED_PATH'] = "{$tmpStorage}/framework/views";
putenv("VIEW_COMPILED_PATH={$tmpStorage}/framework/views");

// Mencegah Laravel menganggap '/api' sebagai base subdirectory saat dipanggil lewat api/index.php
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__ . '/../public/index.php';
