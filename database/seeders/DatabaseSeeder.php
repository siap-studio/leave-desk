<?php

namespace Database\Seeders;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Services\LeaveService;
use App\Services\WorkingDayCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Fictional company and people. Leave dates are generated relative to today,
 * so the demo always has recent history, pending approvals and upcoming leave.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedLeaveTypes();
        $this->seedHolidays();

        $hr = User::factory()->hr()->create(['name' => 'Nurul Huda Rahman', 'email' => 'hr@leavedesk.test', 'position' => 'HR Executive']);

        $engMgr = User::factory()->manager()->create(['name' => 'Daniel Lim', 'email' => 'manager@leavedesk.test', 'department' => 'Engineering', 'position' => 'Engineering Manager']);
        $opsMgr = User::factory()->manager()->create(['name' => 'Siti Aishah Kamal', 'email' => 'ops.manager@leavedesk.test', 'department' => 'Operations', 'position' => 'Operations Manager']);

        $staff = collect([
            ['Aiman Hakim', 'employee@leavedesk.test', 'Engineering', 'Software Engineer', $engMgr],
            ['Priya Nair', 'priya@leavedesk.test', 'Engineering', 'QA Engineer', $engMgr],
            ['Wong Mei Ling', 'meiling@leavedesk.test', 'Engineering', 'UI/UX Designer', $engMgr],
            ['Hafiz Zulkifli', 'hafiz@leavedesk.test', 'Operations', 'Operations Executive', $opsMgr],
            ['Farah Izzati', 'farah@leavedesk.test', 'Operations', 'Customer Support Lead', $opsMgr],
        ])->map(fn ($s) => User::factory()->create([
            'name' => $s[0], 'email' => $s[1], 'department' => $s[2], 'position' => $s[3], 'manager_id' => $s[4]->id,
        ]));

        $engMgr->update(['manager_id' => $hr->id]);
        $opsMgr->update(['manager_id' => $hr->id]);

        $service = app(LeaveService::class);
        $year = now()->year;
        foreach (User::all() as $user) {
            foreach (LeaveType::all() as $type) {
                $balance = $service->balanceFor($user, $type, $year);
                if ($type->code === 'AL') {
                    $balance->update(['carried_forward' => 2]);
                }
            }
        }

        $today = CarbonImmutable::today();
        [$aiman, $priya, $meiling, $hafiz, $farah] = $staff->all();

        // Past decisions
        $this->past($aiman, 'AL', $today->subDays(40), $today->subDays(38), LeaveStatus::Approved, $engMgr, 'Enjoy your trip!', 'Family trip to Langkawi');
        $this->past($aiman, 'MC', $today->subDays(20), $today->subDays(20), LeaveStatus::Approved, $engMgr, 'Get well soon', 'Fever');
        $this->past($priya, 'AL', $today->subDays(15), $today->subDays(14), LeaveStatus::Rejected, $engMgr, 'Release week, can we move this to next week?', 'Personal matters');
        $this->past($hafiz, 'EL', $today->subDays(8), $today->subDays(8), LeaveStatus::Approved, $opsMgr, null, 'Car broke down');
        $this->past($farah, 'AL', $today->subDays(3), $today->addDays(1), LeaveStatus::Approved, $opsMgr, 'Approved', 'Year-end holiday');

        $this->past($priya, 'MC', $today->subDays(2), $today->subDays(1), LeaveStatus::Approved, $engMgr, 'Rest well', 'Clinic MC, flu');
        $this->past($meiling, 'AL', $today->addDays(3), $today->addDays(5), LeaveStatus::Approved, $engMgr, 'Have a good break', 'Visiting family in Ipoh');
        $this->past($engMgr, 'AL', $today->addDays(7), $today->addDays(8), LeaveStatus::Approved, $hr, null, 'Year-end break');

        // Pending, waiting for managers
        $this->pending($aiman, 'AL', $today->addDays(14), $today->addDays(16), 'Year-end break with family');
        $this->pending($priya, 'AL', $today->addDays(7), $today->addDays(7), 'Moving house');
        $this->pending($meiling, 'AL', $today->addDays(21), $today->addDays(25), 'Balik kampung');
        $this->pending($hafiz, 'AL', $today->addDays(10), $today->addDays(10), 'Wedding of a relative', 'am');
        $this->pending($engMgr, 'AL', $today->addDays(30), $today->addDays(31), 'Conference');
    }

    private function seedLeaveTypes(): void
    {
        foreach ([
            ['AL', 'Annual Leave', 14, false, 3, 'moss'],
            ['MC', 'Medical Leave', 14, false, 0, 'rose'],
            ['EL', 'Emergency Leave', 3, true, 0, 'ochre'],
            ['UL', 'Unpaid Leave', 10, true, 7, 'slate'],
        ] as [$code, $name, $days, $reason, $notice, $color]) {
            LeaveType::updateOrCreate(compact('code'), compact('name') + [
                'default_days' => $days, 'requires_reason' => $reason, 'min_notice_days' => $notice, 'color' => $color,
            ]);
        }
    }

    private function seedHolidays(): void
    {
        // Sample national holidays (fixed-date ones + CNY 2027). HR would maintain the real list.
        foreach ([
            ['2026-12-25', 'Christmas Day'],
            ['2027-01-01', 'New Year\'s Day'],
            ['2027-02-08', 'Chinese New Year (replacement)'],
            ['2027-05-01', 'Labour Day'],
            ['2027-08-31', 'National Day'],
            ['2027-09-16', 'Malaysia Day'],
            ['2027-12-25', 'Christmas Day'],
        ] as [$date, $name]) {
            PublicHoliday::updateOrCreate(compact('date'), compact('name'));
        }
    }

    private function past(User $u, string $code, $start, $end, LeaveStatus $status, User $approver, ?string $remark, string $reason): void
    {
        [$start, $end] = $this->onWorkingDays($start, $end);
        $type = LeaveType::where('code', $code)->first();
        $days = app(WorkingDayCalculator::class)->count($start, $end);

        LeaveRequest::create([
            'user_id' => $u->id, 'leave_type_id' => $type->id,
            'start_date' => $start, 'end_date' => $end, 'days' => $days, 'reason' => $reason,
            'status' => $status, 'approver_id' => $approver->id, 'approver_remark' => $remark,
            'decided_at' => min(CarbonImmutable::parse($start)->subDays(2)->setTime(10, 15), now()->subHours(3)),
            'created_at' => min(CarbonImmutable::parse($start)->subDays(4)->setTime(9, 40), now()->subDays(1)),
        ]);

        if ($status === LeaveStatus::Approved) {
            app(LeaveService::class)->balanceFor($u, $type, CarbonImmutable::parse($start)->year)->increment('used', $days);
        }
    }

    private function pending(User $u, string $code, $start, $end, string $reason, ?string $half = null): void
    {
        [$start, $end] = $this->onWorkingDays($start, $end);

        static $hoursAgo = 2;
        $hoursAgo += 7;

        app(LeaveService::class)->apply($u, [
            'leave_type_id' => LeaveType::where('code', $code)->value('id'),
            'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
            'half_day' => $half, 'reason' => $reason,
        ])->forceFill(['created_at' => now()->subHours($hoursAgo)])->save();
    }

    /** Seed dates are relative to "today", so nudge them onto a working day and keep them inside one year. */
    private function onWorkingDays(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $calc = app(WorkingDayCalculator::class);
        $span = $start->diffInDays($end);
        if ($start->year !== $end->year) {
            $start = $end->startOfYear();
        }
        while ($calc->count($start, $start) == 0) {
            $start = $start->addDay();
        }
        $end = $start->addDays($span);
        if ($end->year !== $start->year) {
            $end = $start->endOfYear()->startOfDay();
        }

        return [$start, $end];
    }
}
