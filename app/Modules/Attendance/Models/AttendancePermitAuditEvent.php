<?php

namespace App\Modules\Attendance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AttendancePermitAuditEvent extends Model
{
    public const ACTION_CREATED = 'permit_created';

    public const ACTION_APPROVED = 'permit_approved';

    public const ACTION_REJECTED = 'permit_rejected';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'actor_role_snapshot' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AttendancePermitAuditEvent $event): void {
            $allowed = [self::ACTION_CREATED, self::ACTION_APPROVED, self::ACTION_REJECTED];

            if ($event->attendance_permit_request_id === null
                || $event->actor_user_id === null
                || ! in_array($event->action, $allowed, true)
                || $event->occurred_at === null) {
                throw new LogicException('Invalid attendance permit audit event.');
            }
        });

        static::updating(function (): never {
            throw new LogicException('Attendance permit audit events are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Attendance permit audit events are append-only.');
        });
    }

    public function permitRequest(): BelongsTo
    {
        return $this->belongsTo(AttendancePermitRequest::class, 'attendance_permit_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}