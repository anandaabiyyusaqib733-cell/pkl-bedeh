<?php

namespace App\Modules\Authorization\Http\Controllers;

use App\Models\User;
use App\Modules\Placements\Services\EffectiveScheduleResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudentProfileController
{
    public function show(Request $request, EffectiveScheduleResolver $scheduleResolver): View
    {
        return $this->render($request->user(), $scheduleResolver);
    }

    public function showByUser(Request $request, User $student, EffectiveScheduleResolver $scheduleResolver): View
    {
        Gate::authorize('view-student-profile', $student);

        return $this->render($student, $scheduleResolver);
    }

    private function render(User $student, EffectiveScheduleResolver $scheduleResolver): View
    {
        $student->loadMissing([
            'studentProfile.schedules',
            'studentProfile.activePlacement.company.schedules',
        ]);
        $profile = $student->studentProfile;

        return view('auth.student-profile', [
            'student' => $student,
            'profile' => $profile,
            'effectiveSchedule' => $profile
                ? $scheduleResolver->forStudent($profile)
                : $scheduleResolver->defaultSchedule(),
        ]);
    }
}
