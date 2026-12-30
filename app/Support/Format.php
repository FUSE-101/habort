<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Format
{
    public static function money(float|string|int|null $amount, ?string $currency = null): string
    {
        $currency ??= config('hobort.currency', 'GHS');

        return $currency.' '.number_format((float) $amount, 2);
    }

    public static function dateTime(CarbonInterface|string|null $value): string
    {
        if (! $value) {
            return '—';
        }

        return Carbon::parse($value)->format('j M Y, H:i');
    }

    public static function date(CarbonInterface|string|null $value): string
    {
        if (! $value) {
            return '—';
        }

        return Carbon::parse($value)->format('j M Y');
    }

    public static function time(CarbonInterface|string|null $value): string
    {
        if (! $value) {
            return '—';
        }

        return Carbon::parse($value)->format('H:i');
    }
}
