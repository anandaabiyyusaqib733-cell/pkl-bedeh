<?php

namespace App\Modules\Authorization\Http\Controllers;

use App\Modules\Placements\Services\EffectiveScheduleResolver;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeroomStudentController
{
    public function index(Request $request, EffectiveScheduleResolver $scheduleResolver): View
    {
        $schoolClass = $request->user()->homeroomClass;

        abort_if(! $schoolClass, 403);

        $profiles = $schoolClass->studentProfiles()
            ->with(['user', 'schedules', 'activePlacement.company.schedules'])
            ->latest('id')
            ->paginate(25);

        $profiles->getCollection()->each(function (StudentProfile $profile) use ($scheduleResolver): void {
            $profile->setAttribute('effective_schedule', $scheduleResolver->forStudent($profile));
        });

        return view('auth.homeroom-students', [
            'schoolClass' => $schoolClass,
            'profiles' => $profiles,
        ]);
    }
}
