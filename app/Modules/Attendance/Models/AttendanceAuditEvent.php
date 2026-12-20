<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AttendanceAuditEvent extends Model
{
    public const ACTION_REQUESTED = 'correction_requested';

    public const ACTION_APPROVED = 'correction_approved';

    public const ACTION_REJECTED = 'correction_rejected';

    public const ACTION_APPLIED = 'correction_applied';

    public const ACTION_STALE = 'correction_staled';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'actor_role_snapshot' => 'array',
            'before_values' => 'array',
            'after_values' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AttendanceAuditEvent $event): void {
            $allowedActions = [
                self::ACTION_REQUESTED,
                self::ACTION_APPROVED,
                self::ACTION_REJECTED,
                self::ACTION_APPLIED,
                self::ACTION_STALE,
            ];

            if ($event->attendance_record_id === null
                || $event->actor_user_id === null
                || ! in_array($event->action, $allowedActions, true)
                || $event->occurred_at === null) {
                throw new LogicException('Invalid attendance audit event.');
            }
        });

        static::updating(function (): never {
            throw new LogicException('Attendance audit events are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Attendance audit events are append-only.');
        });
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function correctionRequest(): BelongsTo
    {
        return $this->belongsTo(AttendanceCorrectionRequest::class, 'correction_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
