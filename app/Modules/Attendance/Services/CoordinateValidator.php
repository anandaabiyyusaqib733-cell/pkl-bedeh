<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Exceptions\AttendanceRuleViolation;

class CoordinateValidator
{
    public const MAX_GPS_ACCURACY_METERS = 50;

    public function validate(float $latitude, float $longitude, float $accuracy): void
    {
        if (
            ! is_finite($latitude)
            || ! is_finite($longitude)
            || ! is_finite($accuracy)
            || $latitude < -90
            || $latitude > 90
            || $longitude < -180
            || $longitude > 180
            || $accuracy < 0
        ) {
            throw new AttendanceRuleViolation('Koordinat GPS atau akurasi tidak valid.');
        }

        if ($accuracy > self::MAX_GPS_ACCURACY_METERS) {
            throw new AttendanceRuleViolation('Akurasi GPS tidak memadai. Ambil lokasi ulang dengan akurasi maksimal 50 meter.');
        }
    }
}
