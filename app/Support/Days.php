<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class Days
{
    /** 3.0 -> "3", 2.5 -> "2.5" */
    public static function fmt(float $days): string
    {
        return rtrim(rtrim(number_format($days, 1, '.', ''), '0'), '.');
    }

    /** "1 day", "2.5 days" */
    public static function label(float $days): string
    {
        return self::fmt($days).' '.($days == 1 ? 'day' : 'days');
    }

    /** "starts today", "starts tomorrow", "starts in 2 weeks", "started 3 days ago" */
    public static function when(\DateTimeInterface $date): string
    {
        $d = CarbonImmutable::instance($date)->startOfDay();
        $today = CarbonImmutable::today();
        if ($d->equalTo($today)) {
            return 'starts today';
        }
        if ($d->equalTo($today->addDay())) {
            return 'starts tomorrow';
        }
        $span = $d->diffForHumans($today, ['parts' => 1, 'syntax' => CarbonInterface::DIFF_ABSOLUTE]);

        return $d->greaterThan($today) ? "starts in {$span}" : "started {$span} ago";
    }
}
