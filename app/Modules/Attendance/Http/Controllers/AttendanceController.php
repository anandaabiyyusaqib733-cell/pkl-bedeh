<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Attendance\Exceptions\AttendanceRuleViolation;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Attendance\Services\AttendancePermitCalendarService;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\CompanyLocationResolver;
use App\Modules\Attendance\Services\CoordinateValidator;
use App\Modules\Attendance\Services\DailyMotivationService;
use App\Modules\Attendance\Services\GeofencingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class AttendanceController extends Controller
{
    public function index(
        Request $request,
        CompanyLocationResolver $companyLocations,
        GeofencingService $geofencing,
        AttendancePermitCalendarService $permitCalendar,
    ): View {
        $profile = $request->user()->studentProfile()->first();
        abort_unless($profile, 403);

        $now = CarbonImmutable::now(config('app.timezone'));
        $todayRecord = $profile->attendanceRecords()
            ->with('studentPlacement.company')
            ->whereDate('attendance_date', $now->toDateString())
            ->first();
        $placement = $todayRecord?->studentPlacement
            ?? $companyLocations->activePlacementFor($profile, $now);
        $company = $placement?->company;
        $locationConfigured = $company && $geofencing->isConfigured($company);
        $companyLocation = [
            'status' => ! $placement
                ? 'no_active_placement'
                : ($locationConfigured ? 'configured' : 'location_not_configured'),
            'name' => $company?->name,
            'address' => $company?->address,
            'latitude' => $locationConfigured ? (float) $company->latitude : null,
            'longitude' => $locationConfigured ? (float) $company->longitude : null,
            'radius_meters' => $company?->attendance_radius_meters,
        ];
        $permitRequests = $profile->permitRequests()
            ->with('reviewer')
            ->latest()
            ->paginate(10, ['*'], 'permit_page')
            ->withQueryString();
        $todayPermit = $profile->permitRequests()
            ->whereIn('status', AttendancePermitRequest::BLOCKING_STATUSES)
            ->whereDate('start_date', '<=', $now->toDateString())
            ->whereDate('end_date', '>=', $now->toDateString())
            ->with('reviewer')
            ->first();
        $permitDays = $permitCalendar->expandApprovedPermits(
            $todayPermit?->status === AttendancePermitRequest::STATUS_APPROVED
                ? collect([$todayPermit])
                : collect(),
            $now->toDateString(),
            $now->toDateString(),
        );

        return view('student.attendance', [
            'user' => $request->user(),
            'profile' => $profile,
            'todayRecord' => $todayRecord,
            'companyLocation' => $companyLocation,
            'maximumGpsAccuracyMeters' => CoordinateValidator::MAX_GPS_ACCURACY_METERS,
            'history' => $profile->attendanceRecords()->latest('attendance_date')->paginate(10),
            'permitRequests' => $permitRequests,
            'permitDays' => $permitDays,
            'todayPermit' => $todayPermit,
            'todayDate' => $now->toDateString(),
        ]);
    }

    public function checkIn(
        Request $request,
        AttendanceService $service,
        DailyMotivationService $dailyMotivation,
    ): JsonResponse {
        return $this->run($request, $service, $dailyMotivation, 'checkIn');
    }

    public function checkOut(
        Request $request,
        AttendanceService $service,
        DailyMotivationService $dailyMotivation,
    ): JsonResponse {
        return $this->run($request, $service, $dailyMotivation, 'checkOut');
    }

    private function run(
        Request $request,
        AttendanceService $service,
        DailyMotivationService $dailyMotivation,
        string $method,
    ): JsonResponse {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps_accuracy' => ['required', 'numeric', 'min:0'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $storedPath = null;
        $pendingPhotoPath = null;
        try {
            if ($request->hasFile('photo')) {
                $photo = $request->file('photo');
                $pendingPhotoPath = $photo->hashName('attendance');
                $putFileResult = Storage::disk('local')->putFile('attendance', $photo);
                if (! is_string($putFileResult) || $putFileResult === '') {
                    $this->cleanupUnreferencedPhoto($pendingPhotoPath);
                    $pendingPhotoPath = null;
                    Log::warning('Attendance photo could not be stored.', [
                        'user_id' => $request->user()->getKey(),
                        'operation' => $method,
                    ]);

                    return response()->json(['message' => 'Foto tidak dapat disimpan. Presensi belum dicatat.'], 503);
                }

                $storedPath = $putFileResult;
                $pendingPhotoPath = null;
                $data['photo_path'] = $storedPath;
            }

            $record = $service->{$method}($request->user(), $data);
            $attendanceType = $method === 'checkIn' ? 'check_in' : 'check_out';
            // Advance the workbook day slot only when the student has an active attendance date.
            $activeDayNumber = AttendanceRecord::query()
                ->where('student_placement_id', $record->student_placement_id)
                ->whereDate('attendance_date', '<=', $record->attendance_date)
                ->count();

            return response()->json([
                'data' => $record,
                'motivation' => $dailyMotivation->forAttendance(
                    $record->student_profile_id,
                    $attendanceType,
                    $activeDayNumber,
                ),
            ], $method === 'checkIn' ? 201 : 200);
        } catch (AttendanceRuleViolation $exception) {
            $this->cleanupUnreferencedPhoto($storedPath ?? $pendingPhotoPath);

            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            $this->cleanupUnreferencedPhoto($storedPath ?? $pendingPhotoPath);
            report($exception);

            return response()->json([
                'message' => 'Presensi gagal diproses. Muat ulang halaman untuk memastikan status terbaru sebelum mencoba kembali.',
            ], 500);
        }
    }

    private function cleanupUnreferencedPhoto(?string $path): void
    {
        if (! $path) {
            return;
        }

        try {
            $isReferenced = AttendanceRecord::query()
                ->where('check_in_photo_path', $path)
                ->orWhere('check_out_photo_path', $path)
                ->exists();
        } catch (Throwable $exception) {
            Log::warning('Attendance photo cleanup skipped because its database reference could not be checked.', [
                'photo_path' => $path,
                'exception_class' => $exception::class,
            ]);

            return;
        }

        if ($isReferenced) {
            return;
        }

        try {
            if (! Storage::disk('local')->delete($path)) {
                Log::warning('Attendance photo cleanup returned false.', ['photo_path' => $path]);
            }
        } catch (Throwable $exception) {
            Log::warning('Attendance photo cleanup threw an exception.', [
                'photo_path' => $path,
                'exception_class' => $exception::class,
            ]);
        }
    }
}
