<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonInterface;

class CompanyLocationResolver
{
    public function activePlacementFor(
        StudentProfile $profile,
        CarbonInterface $date,
        bool $lockForUpdate = false,
    ): ?StudentPlacement {
        $query = $profile->placements()
            ->with('company')
            ->where('status', 'active')
            ->whereDate('starts_on', '<=', $date->toDateString())
            ->whereDate('ends_on', '>=', $date->toDateString())
            ->orderByDesc('starts_on')
            ->orderByDesc('id');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }
}
