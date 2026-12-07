<?php

// Mã nghiệp vụ dùng tiền tố và số thứ tự tối thiểu ba chữ số.
function warehouseNumberedCode(string $prefix, int|string $number): string
{
    return $prefix . str_pad(ltrim((string)$number, '0'), 3, '0', STR_PAD_LEFT);
}

// Đối số SQL chỉ dùng tên cột cố định do ứng dụng khai báo.
function warehouseNumberedCodeSql(string $prefix, string $column): string
{
    return "CONCAT('{$prefix}', LPAD({$column}, GREATEST(3, LENGTH({$column})), '0'))";
}

function normalizeWarehouseReference(string $code): string
{
    $code = mb_strtoupper(trim($code));
    if (preg_match('/\A(YCNTP|YCNNL|KHSX)([0-9]+)\z/', $code, $match)) {
        return warehouseNumberedCode($match[1], $match[2]);
    }
    return $code;
}

function defectiveProductCode(string $productCode): string
{
    if (preg_match('/\ATP([0-9]+)\z/i', $productCode, $match)) {
        return 'TPL' . $match[1];
    }
    return 'TPL-' . $productCode;
}
