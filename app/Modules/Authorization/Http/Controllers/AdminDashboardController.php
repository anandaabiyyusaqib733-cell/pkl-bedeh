<?php

namespace App\Modules\Authorization\Http\Controllers;

use App\Models\User;
use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\SchoolAdvisor;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminDashboardController
{
    public function __invoke(): View
    {
        Gate::authorize('manage-users');

        return view('admin.dashboard', [
            'studentCount' => StudentProfile::query()->count(),
            'companyCount' => Company::query()->count(),
            'schoolAdvisorCount' => SchoolAdvisor::query()->count(),
            'activePlacementCount' => StudentPlacement::query()->where('status', 'active')->count(),
            'activatedAccountCount' => User::query()->withRole('siswa')->whereNotNull('activated_at')->count(),
            'pendingAccountCount' => User::query()->withRole('siswa')->whereNull('activated_at')->count(),
            'accountsWithoutTokenCount' => User::query()
                ->withRole('siswa')
                ->whereNull('activated_at')
                ->whereDoesntHave('accountActivationTokens')
                ->count(),
        ]);
    }
}
