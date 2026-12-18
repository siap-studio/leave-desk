<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PublicHoliday;
use App\Services\LeaveService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LeaveService $leave)
    {
        $user = $request->user();
        $year = now()->year;
        $today = today()->toDateString();
        $weekEnd = today()->addDays(6)->toDateString();

        $balances = LeaveType::active()->orderBy('id')->get()
            ->map(fn ($type) => $leave->balanceFor($user, $type, $year)->setRelation('leaveType', $type));

        $upcoming = $user->leaveRequests()->with('leaveType')
            ->whereIn('status', [LeaveStatus::Approved, LeaveStatus::Pending])
            ->where('end_date', '>=', $today)
            ->orderBy('start_date')->take(3)->get();

        $recent = $user->leaveRequests()->with('leaveType', 'approver')->latest()->take(5)->get();

        $holidays = PublicHoliday::where('date', '>=', $today)->orderBy('date')->take(4)->get();

        $awayThisWeek = LeaveRequest::with('user', 'leaveType')
            ->where('status', LeaveStatus::Approved)
            ->overlapping($today, $weekEnd)
            ->whereHas('user', fn ($q) => $q->where('department', $user->department))
            ->orderBy('start_date')
            ->get();

        return view('dashboard', [
            'balances' => $balances,
            'upcoming' => $upcoming,
            'recent' => $recent,
            'holidays' => $holidays,
            'awayThisWeek' => $awayThisWeek,
            'pendingApprovals' => $user->isManager() || $user->isHr() ? $user->pendingApprovalsCount() : 0,
            'year' => $year,
        ]);
    }
}
