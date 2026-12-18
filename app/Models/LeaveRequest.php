<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\LeaveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    protected $fillable = [
        'user_id', 'leave_type_id', 'start_date', 'end_date', 'half_day', 'days',
        'reason', 'status', 'approver_id', 'approver_remark', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => DateOnly::class,
            'end_date' => DateOnly::class,
            'days' => 'float',
            'status' => LeaveStatus::class,
            'decided_at' => 'datetime',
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

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function isPending(): bool
    {
        return $this->status === LeaveStatus::Pending;
    }

    public function dateLabel(): string
    {
        $s = $this->start_date;
        $e = $this->end_date;
        if ($s->equalTo($e)) {
            $label = $s->format('D, j M Y');
        } elseif ($s->year === $e->year && $s->month === $e->month) {
            $label = $s->format('j').' – '.$e->format('j M Y');
        } elseif ($s->year === $e->year) {
            $label = $s->format('j M').' – '.$e->format('j M Y');
        } else {
            $label = $s->format('j M Y').' – '.$e->format('j M Y');
        }
        if ($this->half_day) {
            $label .= $this->half_day === 'am' ? ' · morning' : ' · afternoon';
        }

        return $label;
    }

    public function scopeOverlapping($query, $start, $end)
    {
        return $query->where('start_date', '<=', $end)->where('end_date', '>=', $start);
    }
}
