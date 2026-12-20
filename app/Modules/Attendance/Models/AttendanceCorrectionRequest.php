<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class AttendanceCorrectionRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_STALE = 'stale';

    public const FIELD_CHECKED_IN_AT = 'checked_in_at';

    public const FIELD_CHECKED_OUT_AT = 'checked_out_at';

    public const CORRECTABLE_FIELDS = [
        self::FIELD_CHECKED_IN_AT,
        self::FIELD_CHECKED_OUT_AT,
    ];

    protected $guarded = ['*'];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected static function booted(): void
    {
        static::creating(function (AttendanceCorrectionRequest $correction): void {
            if (! in_array($correction->status, [self::STATUS_PENDING], true)
                || ! in_array($correction->correction_field, self::CORRECTABLE_FIELDS, true)
                || trim((string) $correction->reason) === '') {
                throw new LogicException('Invalid attendance correction request.');
            }
        });

        static::updating(function (AttendanceCorrectionRequest $correction): void {
            $allowedReviewFields = [
                'status',
                'reviewer_user_id',
                'review_note',
                'reviewed_at',
                'applied_at',
                'updated_at',
            ];

            foreach (array_keys($correction->getDirty()) as $attribute) {
                if (! in_array($attribute, $allowedReviewFields, true)) {
                    throw new LogicException('Submitted attendance correction fields are immutable.');
                }
            }

            $originalStatus = $correction->getRawOriginal('status');
            $newStatus = $correction->status;

            if ($originalStatus === $newStatus) {
                return;
            }

            $allowedNextStatuses = [
                self::STATUS_PENDING => [
                    self::STATUS_APPROVED,
                    self::STATUS_REJECTED,
                    self::STATUS_STALE,
                ],
                self::STATUS_APPROVED => [],
                self::STATUS_REJECTED => [],
                self::STATUS_STALE => [],
            ];

            if (! in_array($newStatus, $allowedNextStatuses[$originalStatus] ?? [], true)) {
                throw new LogicException('Invalid attendance correction state transition.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'requested_changes' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'applied_at' => 'datetime',
            'base_record_updated_at' => 'datetime',
        ];
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(AttendanceAuditEvent::class, 'correction_request_id');
    }
}
