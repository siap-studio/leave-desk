<?php

namespace Tests\Unit;

use App\Models\PublicHoliday;
use App\Services\WorkingDayCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkingDayCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_weekdays_only(): void
    {
        $calc = new WorkingDayCalculator;
        $this->assertSame(5.0, $calc->count('2027-03-01', '2027-03-07')); // Mon–Sun
        $this->assertSame(0.0, $calc->count('2027-03-06', '2027-03-07')); // Sat–Sun
    }

    public function test_skips_public_holidays(): void
    {
        PublicHoliday::create(['date' => '2027-03-03', 'name' => 'Holiday']);
        $this->assertSame(4.0, (new WorkingDayCalculator)->count('2027-03-01', '2027-03-05'));
        $this->assertSame(0.0, (new WorkingDayCalculator)->count('2027-03-03', '2027-03-03'));
    }

    public function test_half_day_and_reversed_range(): void
    {
        $calc = new WorkingDayCalculator;
        $this->assertSame(0.5, $calc->count('2027-03-01', '2027-03-01', 'pm'));
        $this->assertSame(0.0, $calc->count('2027-03-05', '2027-03-01'));
    }

    public function test_weekend_days_are_configurable(): void
    {
        // Some states (e.g. Fri–Sat weekend) differ; the calculator takes the rest days as config.
        $calc = new WorkingDayCalculator([5, 6]);
        $this->assertSame(5.0, $calc->count('2027-03-01', '2027-03-07'));
        $this->assertSame(1.0, $calc->count('2027-03-05', '2027-03-07')); // only Sunday counts
    }
}
