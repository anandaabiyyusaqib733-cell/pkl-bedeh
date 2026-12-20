<?php

namespace App\Modules\Attendance\Models;

use App\Modules\Placements\Models\StudentPlacement;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    protected $fillable = ['student_profile_id', 'student_placement_id', 'attendance_date', 'checked_in_at', 'check_in_latitude', 'check_in_longitude', 'check_in_gps_accuracy', 'check_in_photo_path', 'check_in_location_status', 'checked_out_at', 'check_out_latitude', 'check_out_longitude', 'check_out_gps_accuracy', 'check_out_photo_path', 'check_out_location_status', 'status', 'validation_notes'];

    protected function casts(): array
    {
        return ['attendance_date' => 'date', 'checked_in_at' => 'datetime', 'checked_out_at' => 'datetime'];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function studentPlacement(): BelongsTo
    {
        return $this->belongsTo(StudentPlacement::class);
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(AttendanceCorrectionRequest::class);
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(AttendanceAuditEvent::class);
    }
}
