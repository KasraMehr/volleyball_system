<?php

namespace App\Support;

final class IranianMobile
{
    public static function normalize(?string $value): string
    {
        $value = trim((string) $value);
        $value = strtr($value, array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789'),
        ));
        $value = preg_replace('/[\s\-()]/u', '', $value);

        if (str_starts_with($value, '+98')) {
            $value = '0'.substr($value, 3);
        } elseif (str_starts_with($value, '0098')) {
            $value = '0'.substr($value, 4);
        }

        return $value;
    }
}
