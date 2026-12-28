<?php

declare(strict_types=1);

namespace App\Support\Crud;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Throwable;

class Formatters
{
    public static function currency(int|float|string|null $value, ?string $symbol = null, ?int $decimals = null): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $config = config('crud.ui.currency', []);
        $symbol ??= (string) ($config['symbol'] ?? 'Rp');
        $decimals ??= (int) ($config['decimals'] ?? 0);
        $decimalSeparator = (string) ($config['decimal_separator'] ?? ',');
        $thousandsSeparator = (string) ($config['thousands_separator'] ?? '.');

        $formatted = number_format((float) $value, $decimals, $decimalSeparator, $thousandsSeparator);

        return trim($symbol.' '.$formatted);
    }

    public static function number(int|float|string|null $value, int $decimals = 0): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $config = config('crud.ui.currency', []);
        $decimalSeparator = (string) ($config['decimal_separator'] ?? ',');
        $thousandsSeparator = (string) ($config['thousands_separator'] ?? '.');

        return number_format((float) $value, $decimals, $decimalSeparator, $thousandsSeparator);
    }

    public static function date(CarbonInterface|string|null $value, ?string $format = null): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $format ??= (string) config('crud.ui.date_format', 'd M Y');

        return self::parseCarbon($value)?->translatedFormat($format) ?? (string) $value;
    }

    public static function datetime(CarbonInterface|string|null $value, ?string $format = null): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $format ??= (string) config('crud.ui.datetime_format', 'd M Y H:i');

        return self::parseCarbon($value)?->translatedFormat($format) ?? (string) $value;
    }

    public static function booleanLabel(mixed $value, string $trueLabel = 'Aktif', string $falseLabel = 'Nonaktif'): string
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? $trueLabel : $falseLabel;
    }

    public static function sanitizeHtml(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $clean = strip_tags(
            $html,
            '<p><br><h2><h3><h4><strong><b><em><i><u><s><strike><ul><ol><li><blockquote><a><code><pre><hr><div><span>'
        );

        $clean = (string) preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = (string) preg_replace('/(href|src)\s*=\s*([\'"])\s*(?:javascript|vbscript|data):[^\'"]*\2/i', '$1=$2#$2', $clean);

        return trim($clean);
    }

    protected static function parseCarbon(CarbonInterface|string $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }
}
