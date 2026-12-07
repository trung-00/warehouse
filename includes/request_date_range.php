<?php

function requestDateRange(array $query, string $label = 'ngày yêu cầu'): array
{
    $dates = ['from' => '', 'to' => ''];
    $error = '';
    foreach ($dates as $key => $default) {
        $value = $query[$key] ?? $default;
        if ($value === '') continue;
        if (!is_string($value) || !preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
            || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
            $error = 'Vui lòng chọn ' . $label . ' hợp lệ.';
            continue;
        }
        $dates[$key] = $value;
    }
    if ($error === '' && $dates['from'] !== '' && $dates['to'] !== '' && $dates['from'] > $dates['to']) {
        $error = 'Đến ' . $label . ' phải bằng hoặc sau Từ ' . $label . '.';
    }
    return [$dates['from'], $dates['to'], $error];
}
