<?php

return [
    'host' => env('FTP_HOST'),
    'port' => (int) env('FTP_PORT', 21),
    'username' => env('FTP_USERNAME'),
    'password' => env('FTP_PASSWORD'),
    'root' => env('FTP_ROOT', '/dev-upload'),
    'timeout' => 10,
    // Set a different value per installation that shares the same FTP folder
    'prefix' => env('FTP_PREFIX', ''),
];
