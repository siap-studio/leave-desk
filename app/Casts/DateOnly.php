<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * Stores a pure calendar date as "Y-m-d" (no time part), so plain string
 * comparisons in queries (overlaps, holiday lookups) work on every database.
 */
class DateOnly implements CastsAttributes
{
    public function get($model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value)->startOfDay();
    }

    public function set($model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : CarbonImmutable::parse($value)->toDateString();
    }
}
