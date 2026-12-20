<?php

namespace App\Modules\Placements\Models;

use App\Modules\Attendance\Models\AttendanceRecord;
use App\Modules\Companies\Models\Company;
use App\Modules\Students\Models\AcademicYear;
use App\Modules\Students\Models\SchoolAdvisor;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentPlacement extends Model
{
    protected $fillable = [
        'student_profile_id',
        'company_id',
        'academic_year_id',
        'school_advisor_id',
        'starts_on',
        'ends_on',
        'status',
        'industrial_supervisor_name',
        'industrial_supervisor_position',
        'industrial_supervisor_phone',
        'industrial_supervisor_email',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolAdvisor(): BelongsTo
    {
        return $this->belongsTo(SchoolAdvisor::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(PlacementAudit::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }
}
