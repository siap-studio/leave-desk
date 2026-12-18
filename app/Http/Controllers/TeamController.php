<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Services\LeaveService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    /** Month calendar of approved and pending leave for the user's team (HR sees everyone). */
    public function calendar(Request $request)
    {
        $user = $request->user();
        $month = CarbonImmutable::parse($request->query('month', now()->format('Y-m')).'-01');
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();

        $members = $this->membersFor($user);

        $leaves = LeaveRequest::with('leaveType')
            ->whereIn('user_id', $members->pluck('id'))
            ->whereIn('status', [LeaveStatus::Approved, LeaveStatus::Pending])
            ->overlapping($start->toDateString(), $end->toDateString())
            ->get()
            ->groupBy('user_id');

        $holidays = PublicHoliday::whereBetween('date', [$start, $end])->get()->keyBy(fn ($h) => $h->date->toDateString());

        return view('team.calendar', compact('month', 'start', 'end', 'members', 'leaves', 'holidays'));
    }

    /** Balance overview for managers (their reports) and HR (all staff). */
    public function balances(Request $request, LeaveService $leave)
    {
        $user = $request->user();
        abort_unless($user->isManager() || $user->isHr(), 403);

        $types = LeaveType::active()->orderBy('id')->get();
        $members = $user->isHr() ? User::orderBy('department')->orderBy('name')->get() : $user->reports()->orderBy('name')->get();
        $year = now()->year;

        $rows = $members->map(fn ($m) => [
            'user' => $m,
            'balances' => $types->mapWithKeys(fn ($t) => [$t->id => $leave->balanceFor($m, $t, $year)]),
        ]);

        return view('team.balances', compact('types', 'rows', 'year'));
    }

    private function membersFor(User $user)
    {
        if ($user->isHr()) {
            return User::orderBy('department')->orderBy('name')->get();
        }

        return User::where('department', $user->department)->orderBy('name')->get();
    }
}
