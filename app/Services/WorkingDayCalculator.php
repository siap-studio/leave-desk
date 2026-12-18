<?php

namespace App\Services;

use App\Models\PublicHoliday;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * Counts chargeable leave days between two dates:
 * skips weekends (Sat/Sun) and public holidays, and counts a half day as 0.5.
 */
class WorkingDayCalculator
{
    /** @param  int[]  $weekendDays  Carbon day-of-week numbers treated as rest days */
    public function __construct(private array $weekendDays = [CarbonImmutable::SATURDAY, CarbonImmutable::SUNDAY]) {}

    public function count(string|\DateTimeInterface $start, string|\DateTimeInterface $end, ?string $halfDay = null): float
    {
        $start = CarbonImmutable::parse($start)->startOfDay();
        $end = CarbonImmutable::parse($end)->startOfDay();

        if ($end->lessThan($start)) {
            return 0;
        }

        $holidays = PublicHoliday::whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->all();

        $days = 0;
        foreach (CarbonPeriod::create($start, $end) as $day) {
            if ($this->isWorkingDay($day, $holidays)) {
                $days++;
            }
        }

        if ($halfDay && $start->equalTo($end) && $days === 1) {
            return 0.5;
        }

        return (float) $days;
    }

    private function isWorkingDay(\DateTimeInterface $day, array $holidays): bool
    {
        $day = CarbonImmutable::instance($day);

        return ! in_array($day->dayOfWeek, $this->weekendDays, true)
            && ! in_array($day->toDateString(), $holidays, true);
    }
}
