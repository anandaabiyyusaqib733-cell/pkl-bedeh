<?php

namespace Tests\Unit;

use App\Modules\Attendance\Exceptions\AttendanceRuleViolation;
use App\Modules\Attendance\Services\CoordinateValidator;
use App\Modules\Attendance\Services\GeofencingService;
use App\Modules\Companies\Models\Company;
use PHPUnit\Framework\TestCase;

class GeofencingServiceTest extends TestCase
{
    private const COMPANY_LATITUDE = -6.272895;

    private const COMPANY_LONGITUDE = 106.821045;

    public function test_haversine_calculates_expected_distances_from_the_company_center(): void
    {
        $service = new GeofencingService;
        $metersPerDegree = 6_371_000 * M_PI / 180;

        self::assertSame(
            0.0,
            $service->distanceMeters(
                self::COMPANY_LATITUDE,
                self::COMPANY_LONGITUDE,
                self::COMPANY_LATITUDE,
                self::COMPANY_LONGITUDE,
            ),
        );

        foreach ([10, 50, 99, 100, 101, 150] as $expectedDistance) {
            $latitude = self::COMPANY_LATITUDE + ($expectedDistance / $metersPerDegree);

            self::assertEqualsWithDelta(
                (float) $expectedDistance,
                $service->distanceMeters(
                    self::COMPANY_LATITUDE,
                    self::COMPANY_LONGITUDE,
                    $latitude,
                    self::COMPANY_LONGITUDE,
                ),
                0.001,
            );
        }
    }

    public function test_radius_boundary_is_inclusive_and_locations_beyond_it_are_rejected(): void
    {
        $service = new GeofencingService;
        $company = $this->company();
        $metersPerDegree = 6_371_000 * M_PI / 180;
        $latitudeAt100Meters = self::COMPANY_LATITUDE + (100 / $metersPerDegree);

        self::assertEqualsWithDelta(
            100.0,
            $service->validate($company, $latitudeAt100Meters, self::COMPANY_LONGITUDE),
            0.000001,
        );

        $this->expectException(AttendanceRuleViolation::class);
        $service->validate(
            $company,
            self::COMPANY_LATITUDE + (101 / $metersPerDegree),
            self::COMPANY_LONGITUDE,
        );
    }

    public function test_invalid_company_coordinates_or_radius_are_not_configured(): void
    {
        $service = new GeofencingService;
        $company = $this->company();
        $company->latitude = 91;

        self::assertFalse($service->isConfigured($company));

        $company->latitude = self::COMPANY_LATITUDE;
        $company->attendance_radius_meters = 0;

        self::assertFalse($service->isConfigured($company));
    }

    public function test_gps_accuracy_at_or_below_fifty_meters_is_valid(): void
    {
        $validator = new CoordinateValidator;
        $this->expectNotToPerformAssertions();

        foreach ([5, 30, 50] as $accuracy) {
            $validator->validate(self::COMPANY_LATITUDE, self::COMPANY_LONGITUDE, (float) $accuracy);
        }
    }

    public function test_gps_accuracy_above_fifty_meters_is_rejected(): void
    {
        $this->expectException(AttendanceRuleViolation::class);

        (new CoordinateValidator)->validate(self::COMPANY_LATITUDE, self::COMPANY_LONGITUDE, 51);
    }

    public function test_non_finite_or_out_of_range_gps_coordinates_are_rejected(): void
    {
        $this->expectException(AttendanceRuleViolation::class);

        (new CoordinateValidator)->validate(NAN, self::COMPANY_LONGITUDE, 5);
    }

    private function company(): Company
    {
        $company = new Company;
        $company->latitude = self::COMPANY_LATITUDE;
        $company->longitude = self::COMPANY_LONGITUDE;
        $company->attendance_radius_meters = 100;

        return $company;
    }
}
