<?php

namespace App\Modules\Students\Models;

use App\Models\User;
use App\Modules\Attendance\Models\AttendancePermitRequest;
use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Feedback\Models\StudentFeedback;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Placements\Models\StudentPlacement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentProfile extends Model
{
    protected $fillable = [
        'user_id',
        'nis',
        'nisn',
        'full_name',
        'gender',
        'phone',
        'email',
        'address',
        'school_class_id',
        'academic_status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(StudentPlacement::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(StudentSchedule::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function permitRequests(): HasMany
    {
        return $this->hasMany(AttendancePermitRequest::class);
    }

    public function journals(): HasMany
    {
        return $this->hasMany(StudentJournal::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(StudentFeedback::class);
    }

    public function activePlacement(): HasMany
    {
        return $this->placements()->where('status', 'active');
    }
}
