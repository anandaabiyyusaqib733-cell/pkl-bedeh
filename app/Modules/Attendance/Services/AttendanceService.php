<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Exceptions\AttendanceRuleViolation;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(
        private CoordinateValidator $coordinates,
        private CompanyLocationResolver $companyLocations,
        private GeofencingService $geofencing,
    ) {}

    public function checkIn(User $user, array $data): AttendanceRecord
    {
        return DB::transaction(function () use ($user, $data): AttendanceRecord {
            $profile = StudentProfile::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now(config('app.timezone'));
            (new AttendancePermitService)->assertCheckInAllowed($profile, $now);
            $placement = $this->companyLocations->activePlacementFor($profile, $now, true);
            if (! $placement) {
                throw new AttendanceRuleViolation('Siswa belum memiliki penempatan aktif pada tanggal server.');
            }
            $this->coordinates->validate((float) $data['latitude'], (float) $data['longitude'], (float) $data['gps_accuracy']);
            $company = $placement->company;
            if (! $company) {
                throw new AttendanceRuleViolation('Lokasi perusahaan belum dikonfigurasi untuk presensi.');
            }
            $this->geofencing->validate($company, (float) $data['latitude'], (float) $data['longitude']);
            if (AttendanceRecord::query()->where('student_profile_id', $profile->id)->whereDate('attendance_date', $now)->exists()) {
                throw new AttendanceRuleViolation('Check-in untuk tanggal ini sudah tercatat.');
            }
            try {
                return AttendanceRecord::create(['student_profile_id' => $profile->id, 'student_placement_id' => $placement->id, 'attendance_date' => $now->toDateString(), 'checked_in_at' => $now, 'check_in_latitude' => $data['latitude'], 'check_in_longitude' => $data['longitude'], 'check_in_gps_accuracy' => $data['gps_accuracy'], 'check_in_photo_path' => $data['photo_path'] ?? null, 'check_in_location_status' => 'pending', 'status' => 'checked_in']);
            } catch (QueryException $e) {
                if ($e->getCode() === '23505') {
                    throw new AttendanceRuleViolation('Check-in untuk tanggal ini sudah tercatat.', 0, $e);
                }
                throw $e;
            }
        });
    }

    public function checkOut(User $user, array $data): AttendanceRecord
    {
        return DB::transaction(function () use ($user, $data): AttendanceRecord {
            $profile = StudentProfile::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now(config('app.timezone'));
            $record = AttendanceRecord::query()
                ->with('studentPlacement.company')
                ->where('student_profile_id', $profile->id)
                ->whereDate('attendance_date', $now)
                ->lockForUpdate()
                ->first();
            if (! $record) {
                throw new AttendanceRuleViolation('Check-in belum tercatat.');
            }
            if ($record->checked_out_at) {
                throw new AttendanceRuleViolation('Check-out sudah tercatat.');
            }
            $this->coordinates->validate((float) $data['latitude'], (float) $data['longitude'], (float) $data['gps_accuracy']);
            $company = $record->studentPlacement?->company;
            if (! $company) {
                throw new AttendanceRuleViolation('Lokasi perusahaan belum dikonfigurasi untuk presensi.');
            }
            $this->geofencing->validate($company, (float) $data['latitude'], (float) $data['longitude']);
            $record->update(['checked_out_at' => $now, 'check_out_latitude' => $data['latitude'], 'check_out_longitude' => $data['longitude'], 'check_out_gps_accuracy' => $data['gps_accuracy'], 'check_out_photo_path' => $data['photo_path'] ?? null, 'check_out_location_status' => 'pending', 'status' => 'completed']);

            return $record->fresh();
        });
    }
}
