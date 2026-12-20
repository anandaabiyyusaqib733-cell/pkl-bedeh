<?php

namespace App\Modules\Students\Http\Controllers;

use App\Modules\Students\Models\SchoolAdvisor;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SchoolAdvisorController
{
    public function index(): View
    {
        Gate::authorize('manage-users');

        $advisors = SchoolAdvisor::query()
            ->withCount(['placements as active_students_count' => fn ($query) => $query->where('status', 'active')])
            ->orderBy('full_name')
            ->paginate(50);

        return view('admin.advisors.index', ['advisors' => $advisors]);
    }

    public function show(SchoolAdvisor $schoolAdvisor): View
    {
        Gate::authorize('manage-users');

        $placements = $schoolAdvisor->placements()
            ->with(['studentProfile.user', 'company', 'academicYear'])
            ->where('status', 'active')
            ->orderBy('student_profile_id')
            ->get();

        return view('admin.advisors.show', [
            'advisor' => $schoolAdvisor,
            'placements' => $placements,
        ]);
    }
}
