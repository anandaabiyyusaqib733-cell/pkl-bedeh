<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AttendancePermitCalendarService
{
    /**
     * @param  Collection<int, AttendancePermitRequest>  $permits
     * @return Collection<int, array{
     *     student_profile_id: int,
     *     student_profile: ?StudentProfile,
     *     attendance_date: CarbonImmutable,
     *     type: string,
     *     permit: AttendancePermitRequest
     * }>
     */
    public function expandApprovedPermits(
        Collection $permits,
        ?string $from = null,
        ?string $to = null,
    ): Collection {
        $timezone = config('app.timezone');
        $days = [];

        foreach ($permits as $permit) {
            if ($permit->status !== AttendancePermitRequest::STATUS_APPROVED) {
                continue;
            }

            $permitStart = CarbonImmutable::parse($permit->start_date->toDateString(), $timezone);
            $permitEnd = CarbonImmutable::parse($permit->end_date->toDateString(), $timezone);
            $start = $from === null
                ? $permitStart
                : $permitStart->max(CarbonImmutable::parse($from, $timezone));
            $end = $to === null
                ? $permitEnd
                : $permitEnd->min(CarbonImmutable::parse($to, $timezone));

            if ($start->greaterThan($end)) {
                continue;
            }

            for ($date = $start; $date->lessThanOrEqualTo($end); $date = $date->addDay()) {
                $key = $permit->student_profile_id.'|'.$date->toDateString();
                $days[$key] ??= [
                    'student_profile_id' => (int) $permit->student_profile_id,
                    'student_profile' => $permit->studentProfile,
                    'attendance_date' => $date,
                    'type' => $permit->type,
                    'permit' => $permit,
                ];
            }
        }

        return collect(array_values($days))
            ->sortByDesc(fn (array $day): string => $day['attendance_date']->toDateString())
            ->values();
    }
}
