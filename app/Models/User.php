<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'department', 'position', 'joined_on', 'manager_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'joined_on' => 'date',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(User::class, 'manager_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function isManager(): bool
    {
        return $this->role === Role::Manager;
    }

    public function isHr(): bool
    {
        return $this->role === Role::Hr;
    }

    public function canApproveFor(User $employee): bool
    {
        if ($employee->is($this)) {
            return false; // nobody approves their own leave
        }

        return $this->isHr() || $employee->manager_id === $this->id;
    }

    public function pendingApprovalsCount(): int
    {
        $query = LeaveRequest::where('status', LeaveStatus::Pending)->where('user_id', '!=', $this->id);

        if (! $this->isHr()) {
            $query->whereIn('user_id', $this->reports()->select('id'));
        }

        return $query->count();
    }

    /** Stable pastel hue per person for avatars. */
    public function avatarHue(): int
    {
        return crc32($this->email) % 360;
    }

    public function firstName(): string
    {
        return explode(' ', $this->name)[0];
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
    }
}
