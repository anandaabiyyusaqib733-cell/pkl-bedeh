<?php

namespace App\Modules\Attendance\Policies;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use Illuminate\Database\Eloquent\Builder;

class AttendanceCorrectionRequestPolicy
{
    public function create(User $user, AttendanceRecord $attendance): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasAnyRole('admin', 'wali_kelas')) {
            return true;
        }

        return $user->hasRole('siswa')
            && $attendance->studentProfile()->where('user_id', $user->id)->exists();
    }

    public function view(User $user, AttendanceCorrectionRequest $correction): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasAnyRole('admin', 'wali_kelas')) {
            return true;
        }

        return $user->hasRole('siswa')
            && $correction->attendanceRecord()
                ->whereHas('studentProfile', fn (Builder $query) => $query->where('user_id', $user->id))
                ->exists();
    }

    public function review(User $user, AttendanceCorrectionRequest $correction): bool
    {
        return $user->is_active
            && $user->hasAnyRole('admin', 'wali_kelas')
            && $correction->status === AttendanceCorrectionRequest::STATUS_PENDING
            && $correction->requester_user_id !== $user->id;
    }
}
