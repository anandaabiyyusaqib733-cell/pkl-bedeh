<?php

namespace App\Modules\Attendance\Services;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceAuditEvent;
use App\Modules\Attendance\Models\AttendanceCorrectionRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class AttendanceCorrectionService
{
    public function submit(
        User $requester,
        AttendanceRecord $attendance,
        string $field,
        string $value,
        string $reason,
        ?string $reference = null,
    ): AttendanceCorrectionRequest {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan koreksi wajib diisi.',
            ]);
        }

        Gate::forUser($requester)->authorize('create', [AttendanceCorrectionRequest::class, $attendance]);

        try {
            return DB::transaction(function () use ($requester, $attendance, $field, $value, $reason, $reference): AttendanceCorrectionRequest {
                $record = AttendanceRecord::query()->lockForUpdate()->findOrFail($attendance->getKey());
                $candidate = $this->parseProposedTimestamp($record, $field, $value);

                if ($record->correctionRequests()
                    ->where('correction_field', $field)
                    ->where('status', AttendanceCorrectionRequest::STATUS_PENDING)
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'field' => 'Masih ada permintaan koreksi aktif untuk waktu ini.',
                    ]);
                }

                $correction = AttendanceCorrectionRequest::query()->forceCreate([
                    'reference' => (string) Str::uuid(),
                    'attendance_record_id' => $record->getKey(),
                    'requester_user_id' => $requester->getKey(),
                    'correction_field' => $field,
                    'reason' => trim($reason),
                    'supporting_reference' => filled($reference) ? trim($reference) : null,
                    'requested_changes' => [$field => $candidate->toIso8601String()],
                    'status' => AttendanceCorrectionRequest::STATUS_PENDING,
                    'submitted_at' => now(config('app.timezone')),
                    'base_record_updated_at' => $record->updated_at,
                ]);

                $this->appendEvent(
                    $record,
                    $correction,
                    AttendanceAuditEvent::ACTION_REQUESTED,
                    $requester,
                    [$field => $this->timestampValue($this->currentTimestamp($record, $field))],
                    [$field => $candidate->toIso8601String()],
                    $correction->reason,
                );

                return $correction;
            });
        } catch (QueryException $exception) {
            if ($this->isPendingRequestConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'field' => 'Masih ada permintaan koreksi aktif untuk waktu ini.',
                ]);
            }

            throw $exception;
        }
    }

    public function approve(
        User $reviewer,
        AttendanceCorrectionRequest $correction,
        ?string $reviewNote = null,
    ): bool {
        Gate::forUser($reviewer)->authorize('review', $correction);

        return DB::transaction(function () use ($reviewer, $correction, $reviewNote): bool {
            $lockedCorrection = AttendanceCorrectionRequest::query()
                ->lockForUpdate()
                ->findOrFail($correction->getKey());

            $this->ensurePending($lockedCorrection);

            $record = AttendanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($lockedCorrection->attendance_record_id);
            $reviewedAt = now(config('app.timezone'));

            if (! $this->sameVersion($record->updated_at, $lockedCorrection->base_record_updated_at)) {
                $staleMessage = 'Data presensi berubah setelah permintaan diajukan. Ajukan koreksi baru.';
                $lockedCorrection->forceFill([
                    'status' => AttendanceCorrectionRequest::STATUS_STALE,
                    'reviewer_user_id' => $reviewer->getKey(),
                    'review_note' => $reviewNote ?: $staleMessage,
                    'reviewed_at' => $reviewedAt,
                ])->save();

                $current = $this->timestampValue($this->currentTimestamp($record, $lockedCorrection->correction_field));
                $this->appendEvent(
                    $record,
                    $lockedCorrection,
                    AttendanceAuditEvent::ACTION_STALE,
                    $reviewer,
                    [$lockedCorrection->correction_field => $current],
                    [$lockedCorrection->correction_field => $current],
                    $staleMessage,
                );

                return false;
            }

            $field = $lockedCorrection->correction_field;
            $requestedChanges = $lockedCorrection->requested_changes;

            if (! in_array($field, AttendanceCorrectionRequest::CORRECTABLE_FIELDS, true)
                || array_keys($requestedChanges) !== [$field]
                || ! is_string($requestedChanges[$field] ?? null)) {
                throw ValidationException::withMessages([
                    'correction' => 'Isi permintaan koreksi tidak valid. Permintaan tidak diterapkan.',
                ]);
            }

            $candidate = $this->parseStoredTimestamp($record, $field, $requestedChanges[$field]);
            $beforeValues = [
                $field => $this->timestampValue($this->currentTimestamp($record, $field)),
                'status' => $record->status,
            ];

            $record->setAttribute($field, $candidate);
            $record->setAttribute('status', $record->checked_out_at ? 'completed' : 'checked_in');
            $record->save();

            $afterValues = [
                $field => $this->timestampValue($this->currentTimestamp($record, $field)),
                'status' => $record->status,
            ];

            $lockedCorrection->forceFill([
                'status' => AttendanceCorrectionRequest::STATUS_APPROVED,
                'reviewer_user_id' => $reviewer->getKey(),
                'review_note' => $reviewNote,
                'reviewed_at' => $reviewedAt,
                'applied_at' => $reviewedAt,
            ])->save();

            $this->appendEvent(
                $record,
                $lockedCorrection,
                AttendanceAuditEvent::ACTION_APPROVED,
                $reviewer,
                $beforeValues,
                $beforeValues,
                $reviewNote ?: $lockedCorrection->reason,
            );
            $this->appendEvent(
                $record,
                $lockedCorrection,
                AttendanceAuditEvent::ACTION_APPLIED,
                $reviewer,
                $beforeValues,
                $afterValues,
                $lockedCorrection->reason,
            );

            return true;
        });
    }

    public function reject(
        User $reviewer,
        AttendanceCorrectionRequest $correction,
        string $reviewNote,
    ): void {
        if (trim($reviewNote) === '') {
            throw ValidationException::withMessages([
                'review_note' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        Gate::forUser($reviewer)->authorize('review', $correction);

        DB::transaction(function () use ($reviewer, $correction, $reviewNote): void {
            $lockedCorrection = AttendanceCorrectionRequest::query()
                ->lockForUpdate()
                ->findOrFail($correction->getKey());

            $this->ensurePending($lockedCorrection);

            $record = AttendanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($lockedCorrection->attendance_record_id);
            $field = $lockedCorrection->correction_field;
            $current = $this->timestampValue($this->currentTimestamp($record, $field));

            $lockedCorrection->forceFill([
                'status' => AttendanceCorrectionRequest::STATUS_REJECTED,
                'reviewer_user_id' => $reviewer->getKey(),
                'review_note' => trim($reviewNote),
                'reviewed_at' => now(config('app.timezone')),
            ])->save();

            $this->appendEvent(
                $record,
                $lockedCorrection,
                AttendanceAuditEvent::ACTION_REJECTED,
                $reviewer,
                [$field => $current],
                [$field => $current],
                trim($reviewNote),
            );
        });
    }

    private function ensurePending(AttendanceCorrectionRequest $correction): void
    {
        if ($correction->status !== AttendanceCorrectionRequest::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'correction' => 'Permintaan koreksi ini sudah diproses.',
            ]);
        }
    }

    private function parseProposedTimestamp(
        AttendanceRecord $record,
        string $field,
        string $value,
    ): CarbonImmutable {
        if (! in_array($field, AttendanceCorrectionRequest::CORRECTABLE_FIELDS, true)) {
            throw ValidationException::withMessages([
                'field' => 'Hanya waktu check-in atau check-out yang dapat dikoreksi.',
            ]);
        }

        try {
            $candidate = CarbonImmutable::createFromFormat('!Y-m-d\TH:i:s', $value, config('app.timezone'));
        } catch (InvalidArgumentException) {
            $candidate = false;
        }

        $parseErrors = CarbonImmutable::getLastErrors();

        if ($candidate === false
            || ($parseErrors !== false && ($parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0))
            || $candidate->format('Y-m-d\TH:i:s') !== $value) {
            throw ValidationException::withMessages([
                'value' => 'Masukkan tanggal dan waktu yang valid.',
            ]);
        }

        return $this->validateTimestampOrder($record, $field, $candidate);
    }

    private function parseStoredTimestamp(
        AttendanceRecord $record,
        string $field,
        string $value,
    ): CarbonImmutable {
        try {
            $candidate = CarbonImmutable::createFromFormat('!Y-m-d\TH:i:sP', $value);
        } catch (InvalidArgumentException) {
            $candidate = false;
        }

        $parseErrors = CarbonImmutable::getLastErrors();

        if ($candidate === false
            || ($parseErrors !== false && ($parseErrors['warning_count'] > 0 || $parseErrors['error_count'] > 0))
            || $candidate->toIso8601String() !== $value) {
            throw ValidationException::withMessages([
                'correction' => 'Nilai timestamp tersimpan tidak valid. Permintaan tidak diterapkan.',
            ]);
        }

        return $this->validateTimestampOrder(
            $record,
            $field,
            $candidate->setTimezone(config('app.timezone')),
        );
    }

    private function validateTimestampOrder(
        AttendanceRecord $record,
        string $field,
        CarbonImmutable $candidate,
    ): CarbonImmutable {
        if (! in_array($field, AttendanceCorrectionRequest::CORRECTABLE_FIELDS, true)) {
            throw ValidationException::withMessages([
                'field' => 'Hanya waktu check-in atau check-out yang dapat dikoreksi.',
            ]);
        }

        if ($candidate->toDateString() !== $record->attendance_date->format('Y-m-d')) {
            throw ValidationException::withMessages([
                'value' => 'Tanggal presensi tidak dapat diubah melalui permintaan koreksi.',
            ]);
        }

        if ($field === AttendanceCorrectionRequest::FIELD_CHECKED_OUT_AT
            && ($record->checked_in_at === null || ! $candidate->greaterThan($record->checked_in_at))) {
            throw ValidationException::withMessages([
                'value' => 'Waktu check-out harus setelah waktu check-in.',
            ]);
        }

        if ($field === AttendanceCorrectionRequest::FIELD_CHECKED_IN_AT
            && $record->checked_out_at !== null
            && ! $candidate->lessThan($record->checked_out_at)) {
            throw ValidationException::withMessages([
                'value' => 'Waktu check-in harus sebelum waktu check-out.',
            ]);
        }

        return $candidate;
    }

    private function currentTimestamp(AttendanceRecord $record, string $field): ?CarbonInterface
    {
        return match ($field) {
            AttendanceCorrectionRequest::FIELD_CHECKED_IN_AT => $record->checked_in_at,
            AttendanceCorrectionRequest::FIELD_CHECKED_OUT_AT => $record->checked_out_at,
            default => null,
        };
    }

    private function timestampValue(?CarbonInterface $timestamp): ?string
    {
        return $timestamp === null
            ? null
            : CarbonImmutable::instance($timestamp)->setTimezone(config('app.timezone'))->toIso8601String();
    }

    private function sameVersion(?CarbonInterface $current, ?CarbonInterface $base): bool
    {
        return $current !== null
            && $base !== null
            && $current->format('U.u') === $base->format('U.u');
    }

    private function appendEvent(
        AttendanceRecord $record,
        AttendanceCorrectionRequest $correction,
        string $action,
        User $actor,
        ?array $beforeValues,
        ?array $afterValues,
        ?string $reason,
    ): AttendanceAuditEvent {
        return AttendanceAuditEvent::query()->forceCreate([
            'attendance_record_id' => $record->getKey(),
            'correction_request_id' => $correction->getKey(),
            'action' => $action,
            'actor_user_id' => $actor->getKey(),
            'actor_role_snapshot' => $actor->roleNames()->values()->all(),
            'before_values' => $beforeValues,
            'after_values' => $afterValues,
            'reason' => $reason,
            'occurred_at' => now(config('app.timezone')),
        ]);
    }

    private function isPendingRequestConstraintViolation(QueryException $exception): bool
    {
        $state = $exception->errorInfo[0] ?? null;

        return in_array($state, ['23000', '23505'], true)
            && str_contains($exception->getMessage(), 'attendance_correction_requests_one_pending_field');
    }
}
