<?php

namespace App\Service;

final class QuoteMakerMachineData
{
    public static function parseNumber(mixed $value, string $unit = ''): int|float|null
    {
        if (is_int($value) || is_float($value)) {
            return is_finite($value) ? $value : null;
        }
        if (!is_string($value)) {
            return null;
        }

        $number = '[+-]?(?:[0-9]{1,3}(?:\h[0-9]{3})+|[0-9]+)(?:[.,][0-9]+)?';
        $suffix = $unit === '' ? '' : '(?:\s*' . preg_quote($unit, '/') . '\.?)?';
        if (!preg_match('/^\s*(' . $number . ')' . $suffix . '\s*$/iuD', $value, $match)) {
            return null;
        }

        $parsed = +str_replace(',', '.', preg_replace('/\h+/u', '', $match[1]));

        return is_finite($parsed) ? $parsed : null;
    }
}
