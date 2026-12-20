<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Policies\AttendanceCorrectionRequestPolicy;
use App\Modules\Attendance\Policies\AttendancePermitRequestPolicy;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Journal\Policies\StudentJournalPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn (): Password => Password::min(12)->mixedCase()->numbers()->symbols());

        Gate::policy(AttendanceCorrectionRequest::class, AttendanceCorrectionRequestPolicy::class);
        Gate::policy(AttendancePermitRequest::class, AttendancePermitRequestPolicy::class);
        Gate::policy(StudentJournal::class, StudentJournalPolicy::class);
        Gate::define('manage-users', fn (User $user): bool => $user->isRole('admin'));
        Gate::define('manage-activations', fn (User $user): bool => $user->isRole('admin'));
        Gate::define('view-attendance-audit', function (User $actor, AttendanceRecord $attendance): bool {
            if (! $actor->is_active) {
                return false;
            }

            if ($actor->hasAnyRole('admin', 'wali_kelas')) {
                return true;
            }

            return $actor->hasRole('siswa')
                && $attendance->studentProfile()->where('user_id', $actor->getKey())->exists();
        });

        Gate::define('view-student-profile', function (User $actor, User $student): bool {
            if ($actor->isRole('admin')) {
                return true;
            }

            if ($actor->is($student)) {
                return true;
            }

            if (! $actor->isRole('wali_kelas')) {
                return false;
            }

            $studentClassId = $student->studentProfile?->school_class_id;
            $homeroomClassId = $actor->homeroomClass?->id;

            return $studentClassId !== null
                && $homeroomClassId !== null
                && $studentClassId === $homeroomClassId;
        });
    }
}
