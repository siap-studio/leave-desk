<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All leave business rules live here so controllers stay thin and the rules are unit-testable.
 */
class LeaveService
{
    public function __construct(private WorkingDayCalculator $calculator) {}

    public function balanceFor(User $user, LeaveType $type, int $year): LeaveBalance
    {
        return LeaveBalance::firstOrCreate(
            ['user_id' => $user->id, 'leave_type_id' => $type->id, 'year' => $year],
            ['entitled' => $type->default_days, 'carried_forward' => 0, 'used' => 0],
        );
    }

    /** @param  array{leave_type_id:int,start_date:string,end_date:string,half_day?:?string,reason?:?string}  $data */
    public function apply(User $user, array $data): LeaveRequest
    {
        $type = LeaveType::active()->findOrFail($data['leave_type_id']);
        $start = CarbonImmutable::parse($data['start_date']);
        $end = CarbonImmutable::parse($data['end_date']);
        $halfDay = $data['half_day'] ?? null;

        if ($halfDay && ! $start->equalTo($end)) {
            throw ValidationException::withMessages(['half_day' => 'Half day is only allowed for a single-day request.']);
        }

        if ($start->year !== $end->year) {
            throw ValidationException::withMessages(['end_date' => 'Please split leave that crosses into a new year into two requests.']);
        }

        if ($type->requires_reason && blank($data['reason'] ?? null)) {
            throw ValidationException::withMessages(['reason' => "A reason is required for {$type->name}."]);
        }

        if ($type->min_notice_days > 0 && $start->lessThan(CarbonImmutable::today()->addDays($type->min_notice_days))) {
            throw ValidationException::withMessages([
                'start_date' => "{$type->name} must be applied at least {$type->min_notice_days} days in advance.",
            ]);
        }

        $days = $this->calculator->count($start, $end, $halfDay);
        if ($days <= 0) {
            throw ValidationException::withMessages(['start_date' => 'The selected dates fall on weekends or public holidays only.']);
        }

        $clash = LeaveRequest::where('user_id', $user->id)
            ->whereIn('status', [LeaveStatus::Pending, LeaveStatus::Approved])
            ->overlapping($start->toDateString(), $end->toDateString())
            ->exists();
        if ($clash) {
            throw ValidationException::withMessages(['start_date' => 'You already have leave applied on these dates.']);
        }

        return DB::transaction(function () use ($user, $type, $start, $end, $halfDay, $days, $data) {
            $balance = $this->balanceFor($user, $type, $start->year);

            if ($days > $balance->available()) {
                throw ValidationException::withMessages([
                    'leave_type_id' => sprintf('Not enough %s balance. Requested %.1f, available %.1f.', $type->name, $days, $balance->available()),
                ]);
            }

            return LeaveRequest::create([
                'user_id' => $user->id,
                'leave_type_id' => $type->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'half_day' => $halfDay,
                'days' => $days,
                'reason' => $data['reason'] ?? null,
                'status' => LeaveStatus::Pending,
            ]);
        });
    }

    public function approve(LeaveRequest $request, User $approver, ?string $remark = null): LeaveRequest
    {
        $this->guardDecision($request, $approver);

        return DB::transaction(function () use ($request, $approver, $remark) {
            $balance = $this->balanceFor($request->user, $request->leaveType, $request->start_date->year);
            $balance->increment('used', $request->days);

            $request->update([
                'status' => LeaveStatus::Approved,
                'approver_id' => $approver->id,
                'approver_remark' => $remark,
                'decided_at' => now(),
            ]);

            return $request;
        });
    }

    public function reject(LeaveRequest $request, User $approver, string $remark): LeaveRequest
    {
        $this->guardDecision($request, $approver);

        $request->update([
            'status' => LeaveStatus::Rejected,
            'approver_id' => $approver->id,
            'approver_remark' => $remark,
            'decided_at' => now(),
        ]);

        return $request;
    }

    /** Employees can cancel a pending request, or an approved one that hasn't started; approved days are refunded. */
    public function cancel(LeaveRequest $request, User $by): LeaveRequest
    {
        if (! $request->user->is($by)) {
            abort(403);
        }

        $cancellable = $request->isPending()
            || ($request->status === LeaveStatus::Approved && $request->start_date->isFuture());

        if (! $cancellable) {
            throw ValidationException::withMessages(['status' => 'This request can no longer be cancelled.']);
        }

        return DB::transaction(function () use ($request) {
            if ($request->status === LeaveStatus::Approved) {
                $this->balanceFor($request->user, $request->leaveType, $request->start_date->year)
                    ->decrement('used', $request->days);
            }

            $request->update(['status' => LeaveStatus::Cancelled]);

            return $request;
        });
    }

    private function guardDecision(LeaveRequest $request, User $approver): void
    {
        if (! $approver->canApproveFor($request->user)) {
            abort(403, 'You are not the approver for this employee.');
        }

        if (! $request->isPending()) {
            throw ValidationException::withMessages(['status' => 'This request has already been decided.']);
        }
    }
}
