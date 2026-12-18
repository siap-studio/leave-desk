<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function index(Request $request, LeaveService $leave)
    {
        $user = $request->user();
        abort_unless($user->isManager() || $user->isHr(), 403);

        $scope = fn ($q) => $user->isHr()
            ? $q->where('user_id', '!=', $user->id)
            : $q->whereIn('user_id', $user->reports()->select('id'));

        $pending = LeaveRequest::with('user', 'leaveType')
            ->where('status', LeaveStatus::Pending)->where($scope)
            ->orderBy('start_date')->get()
            ->each(function (LeaveRequest $r) use ($leave) {
                $balance = $leave->balanceFor($r->user, $r->leaveType, $r->start_date->year);
                $r->balance_total = $balance->total();
                $r->balance_after = $balance->total() - $balance->used - $r->days;

                // Who else in the same department is away (or asking to be) on these dates?
                $r->clashes = LeaveRequest::with('user')
                    ->whereIn('status', [LeaveStatus::Approved, LeaveStatus::Pending])
                    ->where('user_id', '!=', $r->user_id)
                    ->whereHas('user', fn ($q) => $q->where('department', $r->user->department))
                    ->overlapping($r->start_date->toDateString(), $r->end_date->toDateString())
                    ->get();
            });

        $history = LeaveRequest::with('user', 'leaveType', 'approver')
            ->whereIn('status', [LeaveStatus::Approved, LeaveStatus::Rejected])->where($scope)
            ->latest('decided_at')->take(10)->get();

        return view('approvals.index', compact('pending', 'history'));
    }

    public function approve(Request $request, LeaveRequest $leaveRequest, LeaveService $leave)
    {
        $data = $request->validate(['remark' => 'nullable|string|max:500']);
        $leave->approve($leaveRequest, $request->user(), $data['remark'] ?? null);

        return back()->with('success', "Approved {$leaveRequest->user->name}'s leave.");
    }

    public function reject(Request $request, LeaveRequest $leaveRequest, LeaveService $leave)
    {
        $data = $request->validate(['remark' => 'required|string|max:500'], ['remark.required' => 'Please give a reason when rejecting.']);
        $leave->reject($leaveRequest, $request->user(), $data['remark']);

        return back()->with('success', "Declined {$leaveRequest->user->name}'s leave.");
    }
}
