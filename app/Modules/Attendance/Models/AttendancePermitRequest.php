<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class AttendancePermitRequest extends Model
{
    public const TYPE_IZIN = 'izin';

    public const TYPE_SAKIT = 'sakit';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const TYPES = [self::TYPE_IZIN, self::TYPE_SAKIT];

    public const BLOCKING_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
    ];

    protected $guarded = ['*'];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected static function booted(): void
    {
        static::creating(function (AttendancePermitRequest $permit): void {
            $startDate = $permit->start_date?->toDateString();
            $endDate = $permit->end_date?->toDateString();

            if (! in_array($permit->type, self::TYPES, true)
                || $startDate === null
                || $endDate === null
                || $endDate < $startDate
                || trim((string) $permit->reason) === ''
                || $permit->status !== self::STATUS_PENDING
                || $permit->reviewer_user_id !== null
                || $permit->reviewed_at !== null
                || $permit->review_note !== null) {
                throw new LogicException('Invalid attendance permit request.');
            }
        });

        static::updating(function (AttendancePermitRequest $permit): void {
            $allowedReviewFields = [
                'status',
                'reviewer_user_id',
                'reviewed_at',
                'review_note',
                'updated_at',
            ];

            if (array_diff(array_keys($permit->getDirty()), $allowedReviewFields) !== []) {
                throw new LogicException('Submitted attendance permit fields are immutable.');
            }

            $originalStatus = $permit->getRawOriginal('status');
            $newStatus = $permit->status;

            if ($originalStatus === $newStatus) {
                if (array_diff(array_keys($permit->getDirty()), ['updated_at']) !== []) {
                    throw new LogicException('Attendance permit decisions are final.');
                }

                return;
            }

            if ($originalStatus !== self::STATUS_PENDING
                || ! in_array($newStatus, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)
                || $permit->reviewer_user_id === null
                || $permit->reviewed_at === null
                || ($newStatus === self::STATUS_REJECTED && trim((string) $permit->review_note) === '')) {
                throw new LogicException('Invalid attendance permit state transition.');
            }
        });

        static::deleting(function (): never {
            throw new LogicException('Attendance permit requests cannot be deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(AttendancePermitAuditEvent::class, 'attendance_permit_request_id');
    }
}
