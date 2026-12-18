<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PublicHoliday;
use App\Services\LeaveService;
use App\Services\WorkingDayCalculator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeaveRequestController extends Controller
{
    public function index(Request $request)
    {
        $requests = $request->user()->leaveRequests()
            ->with('leaveType', 'approver')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('start_date')
            ->paginate(10)
            ->withQueryString();

        $counts = $request->user()->leaveRequests()
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('leave.index', compact('requests', 'counts'));
    }

    public function create(Request $request, LeaveService $leave)
    {
        $user = $request->user();
        $types = LeaveType::active()->orderBy('id')->get();
        $years = [now()->year, now()->year + 1];

        // Available days per type per year, so the form can show the right balance for the dates picked.
        $balances = $types->mapWithKeys(fn ($t) => [$t->id => collect($years)->mapWithKeys(
            fn ($y) => [$y => ['available' => $leave->balanceFor($user, $t, $y)->available(), 'total' => $leave->balanceFor($user, $t, $y)->total()]]
        )]);

        $holidays = PublicHoliday::whereBetween('date', [$years[0].'-01-01', $years[1].'-12-31'])
            ->orderBy('date')->get()
            ->mapWithKeys(fn ($h) => [$h->date->toDateString() => $h->name]);

        return view('leave.create', [
            'types' => $types,
            'balances' => $balances,
            'holidays' => $holidays,
            'approver' => $user->manager,
        ]);
    }

    public function store(Request $request, LeaveService $leave)
    {
        $data = $request->validate([
            'leave_type_id' => ['required', Rule::exists('leave_types', 'id')->where('is_active', true)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'half_day' => ['nullable', Rule::in(['am', 'pm'])],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $leaveRequest = $leave->apply($request->user(), $data);

        return redirect()->route('leave.index')
            ->with('success', sprintf('Leave applied for %.1f day(s). Waiting for approval.', $leaveRequest->days));
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest, LeaveService $leave)
    {
        $leave->cancel($leaveRequest, $request->user());

        return back()->with('success', 'Leave request cancelled.');
    }

    /** Small JSON helper used by the apply form to preview the day count live. */
    public function preview(Request $request, WorkingDayCalculator $calculator)
    {
        $request->validate(['start_date' => 'required|date', 'end_date' => 'required|date']);

        return response()->json([
            'days' => $calculator->count($request->start_date, $request->end_date, $request->half_day),
        ]);
    }
}
