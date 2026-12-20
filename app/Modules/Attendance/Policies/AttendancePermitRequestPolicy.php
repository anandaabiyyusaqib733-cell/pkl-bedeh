<?php

namespace App\Modules\Attendance\Policies;

use App\Models\User;
use App\Modules\Attendance\Models\AttendancePermitRequest;

class AttendancePermitRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole('admin', 'wali_kelas');
    }

    public function view(User $user, AttendancePermitRequest $attendancePermitRequest): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->hasAnyRole('admin', 'wali_kelas')
            || ($user->hasRole('siswa')
                && $attendancePermitRequest->studentProfile()->where('user_id', $user->getKey())->exists());
    }

    public function create(User $user): bool
    {
        return $user->is_active
            && $user->hasRole('siswa')
            && $user->studentProfile()->exists();
    }

    public function review(User $user, AttendancePermitRequest $attendancePermitRequest): bool
    {
        return $user->is_active && $user->hasAnyRole('admin', 'wali_kelas');
    }
}
