<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Exceptions\AttendanceRuleViolation;
use App\Modules\Attendance\Models\AttendancePermitAuditEvent;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Students\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AttendancePermitService
{
    /**
     * Dipanggil dari AttendanceService::checkIn di dalam transaksi yang sudah mengunci profil.
     */
    public function assertCheckInAllowed(StudentProfile $profile, CarbonImmutable $now): void
    {
        $date = $now->toDateString();

        $blocked = AttendancePermitRequest::query()
            ->where('student_profile_id', $profile->getKey())
            ->whereIn('status', AttendancePermitRequest::BLOCKING_STATUSES)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->exists();

        if ($blocked) {
            throw new AttendanceRuleViolation('Check-in tidak dapat dicatat karena terdapat pengajuan izin atau sakit untuk tanggal ini.');
        }
    }

    public function submit(User $user, array $data): AttendancePermitRequest
    {
        Gate::forUser($user)->authorize('create', AttendancePermitRequest::class);

        return DB::transaction(function () use ($user, $data): AttendancePermitRequest {
            $profile = StudentProfile::query()->where('user_id', $user->getKey())->lockForUpdate()->firstOrFail();
            $today = CarbonImmutable::now(config('app.timezone'))->toDateString();

            $start = $data['start_date'] ?? $today;
            $end = $data['end_date'] ?? $start;

            if (! in_array($data['type'] ?? null, AttendancePermitRequest::TYPES, true)) {
                throw ValidationException::withMessages([
                    'type' => 'Pilih jenis pengajuan izin atau sakit.',
                ]);
            }
            if ($start !== $today) {
                throw ValidationException::withMessages([
                    'start_date' => 'Tanggal mulai pengajuan harus hari ini.',
                ]);
            }
            if ($end < $start) {
                throw ValidationException::withMessages([
                    'end_date' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
                ]);
            }
            if (trim((string) ($data['reason'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan pengajuan wajib diisi.',
                ]);
            }

            $alreadyCheckedIn = AttendanceRecord::query()
                ->where('student_profile_id', $profile->getKey())
                ->whereDate('attendance_date', $today)
                ->exists();
            if ($alreadyCheckedIn) {
                throw ValidationException::withMessages([
                    'permit' => 'Pengajuan tidak dapat dibuat karena Anda sudah check-in hari ini.',
                ]);
            }

            $overlapping = AttendancePermitRequest::query()
                ->where('student_profile_id', $profile->getKey())
                ->whereIn('status', AttendancePermitRequest::BLOCKING_STATUSES)
                ->whereDate('start_date', '<=', $end)
                ->whereDate('end_date', '>=', $start)
                ->exists();
            if ($overlapping) {
                throw ValidationException::withMessages([
                    'end_date' => 'Rentang tanggal bertabrakan dengan pengajuan izin atau sakit yang masih aktif.',
                ]);
            }

            $permit = AttendancePermitRequest::query()->forceCreate([
                'student_profile_id' => $profile->getKey(),
                'type' => $data['type'],
                'start_date' => $start,
                'end_date' => $end,
                'reason' => trim((string) $data['reason']),
                'evidence_path' => $data['evidence_path'] ?? null,
                'status' => AttendancePermitRequest::STATUS_PENDING,
            ]);

            $this->audit($permit, AttendancePermitAuditEvent::ACTION_CREATED, $user, null, AttendancePermitRequest::STATUS_PENDING, $permit->reason);

            return $permit;
        });
    }

    public function review(User $reviewer, AttendancePermitRequest $permit, string $decision, ?string $note = null): AttendancePermitRequest
    {
        Gate::forUser($reviewer)->authorize('review', $permit);

        if (! in_array($decision, [AttendancePermitRequest::STATUS_APPROVED, AttendancePermitRequest::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan pengajuan tidak valid.',
            ]);
        }
        if ($decision === AttendancePermitRequest::STATUS_REJECTED && trim((string) $note) === '') {
            throw ValidationException::withMessages([
                'review_note' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($reviewer, $permit, $decision, $note): AttendancePermitRequest {
            $locked = AttendancePermitRequest::query()->lockForUpdate()->findOrFail($permit->getKey());

            if ($locked->status !== AttendancePermitRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'permit' => 'Pengajuan ini sudah diproses dan keputusannya bersifat final.',
                ]);
            }

            $locked->forceFill([
                'status' => $decision,
                'reviewer_user_id' => $reviewer->getKey(),
                'reviewed_at' => now(config('app.timezone')),
                'review_note' => filled($note) ? trim((string) $note) : null,
            ])->save();

            $action = $decision === AttendancePermitRequest::STATUS_APPROVED
                ? AttendancePermitAuditEvent::ACTION_APPROVED
                : AttendancePermitAuditEvent::ACTION_REJECTED;

            $this->audit($locked, $action, $reviewer, AttendancePermitRequest::STATUS_PENDING, $decision, $locked->review_note);

            return $locked;
        });
    }

    private function audit(
        AttendancePermitRequest $permit,
        string $action,
        User $actor,
        ?string $before,
        ?string $after,
        ?string $reason,
    ): void {
        AttendancePermitAuditEvent::query()->forceCreate([
            'attendance_permit_request_id' => $permit->getKey(),
            'action' => $action,
            'actor_user_id' => $actor->getKey(),
            'actor_role_snapshot' => $actor->roleNames()->values()->all(),
            'status_before' => $before,
            'status_after' => $after,
            'reason' => $reason,
            'occurred_at' => now(config('app.timezone')),
        ]);
    }
}
