<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Attendance\Exceptions\AttendanceRuleViolation;
use App\Modules\Companies\Models\Company;

class GeofencingService
{
    private const EARTH_RADIUS_METERS = 6_371_000;

    public function isConfigured(Company $company): bool
    {
        $latitude = $company->latitude;
        $longitude = $company->longitude;
        $radius = $company->attendance_radius_meters;

        return is_numeric($latitude)
            && is_numeric($longitude)
            && is_finite((float) $latitude)
            && is_finite((float) $longitude)
            && (float) $latitude >= -90
            && (float) $latitude <= 90
            && (float) $longitude >= -180
            && (float) $longitude <= 180
            && is_numeric($radius)
            && (int) $radius > 0;
    }

    public function validate(Company $company, float $latitude, float $longitude): float
    {
        if (! $this->isConfigured($company)) {
            throw new AttendanceRuleViolation('Lokasi perusahaan belum dikonfigurasi untuk presensi.');
        }

        $distance = $this->distanceMeters(
            (float) $company->latitude,
            (float) $company->longitude,
            $latitude,
            $longitude,
        );
        $radius = (int) $company->attendance_radius_meters;

        if ($distance > $radius + 0.000001) {
            throw new AttendanceRuleViolation(
                "Anda berada di luar radius presensi perusahaan ({$radius} meter). Silakan menuju lokasi perusahaan.",
            );
        }

        return $distance;
    }

    public function distanceMeters(
        float $latitude1,
        float $longitude1,
        float $latitude2,
        float $longitude2,
    ): float {
        $this->validateCoordinates($latitude1, $longitude1);
        $this->validateCoordinates($latitude2, $longitude2);

        $latitudeDelta = deg2rad($latitude2 - $latitude1);
        $longitudeDelta = deg2rad($longitude2 - $longitude1);
        $latitude1Radians = deg2rad($latitude1);
        $latitude2Radians = deg2rad($latitude2);

        $a = sin($latitudeDelta / 2) ** 2
            + cos($latitude1Radians) * cos($latitude2Radians) * sin($longitudeDelta / 2) ** 2;
        $a = min(1.0, max(0.0, $a));
        $centralAngle = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_METERS * $centralAngle;
    }

    private function validateCoordinates(float $latitude, float $longitude): void
    {
        if (
            ! is_finite($latitude)
            || ! is_finite($longitude)
            || $latitude < -90
            || $latitude > 90
            || $longitude < -180
            || $longitude > 180
        ) {
            throw new AttendanceRuleViolation('Koordinat GPS tidak valid.');
        }
    }
}
