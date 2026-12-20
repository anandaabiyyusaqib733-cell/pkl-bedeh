<?php

namespace App\Modules\Placements\Services;

use App\Modules\Companies\Models\Company;
use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Support\Collection;

class EffectiveScheduleResolver
{
    /**
     * @return array{
     *     source: string,
     *     source_label: string,
     *     days: list<array{
     *         day_of_week: int,
     *         is_operational: ?bool,
     *         clock_in: ?string,
     *         clock_out: ?string,
     *         break_start: ?string,
     *         break_end: ?string
     *     }>
     * }
     */
    public function forCompany(Company $company): array
    {
        $company->loadMissing('schedules');

        if ($company->schedules->isEmpty()) {
            return $this->defaultSchedule();
        }

        return $this->fromRows('company', $company->schedules);
    }

    /**
     * @return array{
     *     source: string,
     *     source_label: string,
     *     days: list<array{
     *         day_of_week: int,
     *         is_operational: ?bool,
     *         clock_in: ?string,
     *         clock_out: ?string,
     *         break_start: ?string,
     *         break_end: ?string
     *     }>
     * }
     */
    public function forStudent(StudentProfile $student, ?StudentPlacement $placement = null): array
    {
        $student->loadMissing('schedules');

        if ($student->schedules->isNotEmpty()) {
            return $this->fromRows('individual', $student->schedules);
        }

        if ($placement === null) {
            if ($student->relationLoaded('placements')) {
                $placements = $student->placements->where('status', 'active');
            } else {
                $student->loadMissing('activePlacement.company.schedules');
                $placements = $student->activePlacement;
            }

            $placement = $placements
                ->sortByDesc(fn (StudentPlacement $candidate): int => $candidate->starts_on?->getTimestamp() ?? 0)
                ->first();
        }

        if ($placement === null) {
            return $this->defaultSchedule();
        }

        $placement->loadMissing('company.schedules');

        return $this->forCompany($placement->company);
    }

    /**
     * @return array{
     *     source: string,
     *     source_label: string,
     *     days: list<array{
     *         day_of_week: int,
     *         is_operational: ?bool,
     *         clock_in: ?string,
     *         clock_out: ?string,
     *         break_start: ?string,
     *         break_end: ?string
     *     }>
     * }
     */
    public function defaultSchedule(): array
    {
        $days = [];

        foreach (range(1, 7) as $day) {
            $days[] = [
                'day_of_week' => $day,
                'is_operational' => null,
                'clock_in' => '09:00',
                'clock_out' => '17:30',
                'break_start' => null,
                'break_end' => null,
            ];
        }

        return [
            'source' => 'default',
            'source_label' => 'Default',
            'days' => $days,
        ];
    }

    /**
     * @param  Collection<int, mixed>  $rows
     * @return array{
     *     source: string,
     *     source_label: string,
     *     days: list<array{
     *         day_of_week: int,
     *         is_operational: ?bool,
     *         clock_in: ?string,
     *         clock_out: ?string,
     *         break_start: ?string,
     *         break_end: ?string
     *     }>
     * }
     */
    private function fromRows(string $source, Collection $rows): array
    {
        $rowsByDay = $rows->keyBy('day_of_week');
        $days = [];

        foreach (range(1, 7) as $day) {
            $row = $rowsByDay->get($day);
            $days[] = [
                'day_of_week' => $day,
                'is_operational' => $row?->is_operational,
                'clock_in' => $this->formatTime($row?->clock_in),
                'clock_out' => $this->formatTime($row?->clock_out),
                'break_start' => $this->formatTime($row?->break_start),
                'break_end' => $this->formatTime($row?->break_end),
            ];
        }

        return [
            'source' => $source,
            'source_label' => $source === 'individual' ? 'Individual' : 'Perusahaan',
            'days' => $days,
        ];
    }

    private function formatTime(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }
}
