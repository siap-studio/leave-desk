<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    protected $fillable = ['user_id', 'leave_type_id', 'year', 'entitled', 'carried_forward', 'used'];

    protected function casts(): array
    {
        return [
            'entitled' => 'float',
            'carried_forward' => 'float',
            'used' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function total(): float
    {
        return $this->entitled + $this->carried_forward;
    }

    /** Days tied up in requests still waiting for a decision. */
    public function pending(): float
    {
        return (float) LeaveRequest::where('user_id', $this->user_id)
            ->where('leave_type_id', $this->leave_type_id)
            ->where('status', LeaveStatus::Pending)
            ->whereYear('start_date', $this->year)
            ->sum('days');
    }

    /** What the employee can still apply for: total - used - pending. */
    public function available(): float
    {
        return max(0, $this->total() - $this->used - $this->pending());
    }
}
