<?php

namespace App\Modules\Auth\Services;

use App\Models\User;

class RoleDashboardRedirector
{
    public function destination(User $user): ?string
    {
        return match (true) {
            $user->hasRole('admin') => route('admin.dashboard'),
            $user->hasRole('wali_kelas') => route('homeroom.students.index'),
            $user->hasRole('siswa') => route('student.dashboard'),
            default => null,
        };
    }
}
