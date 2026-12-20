<?php

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentSchedule extends Model
{
    protected $fillable = [
        'student_profile_id',
        'day_of_week',
        'is_operational',
        'clock_in',
        'clock_out',
        'break_start',
        'break_end',
    ];

    protected function casts(): array
    {
        return ['is_operational' => 'boolean'];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }
}
