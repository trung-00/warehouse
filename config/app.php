<?php

// Dùng '' nếu mã nguồn nằm ngay ở thư mục web gốc của tên miền.
define('APP_BASE_PATH', getenv('WAREHOUSE_BASE_PATH') !== false ? getenv('WAREHOUSE_BASE_PATH') : '/warehouse');

function appUrl(string $path): string
{
    $basePath = trim(APP_BASE_PATH, '/');
    return ($basePath === '' ? '' : '/' . $basePath) . $path;
}
