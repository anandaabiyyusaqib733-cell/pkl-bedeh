<?php

namespace App\Modules\Companies\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanySchedule extends Model
{
    protected $fillable = [
        'company_id',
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

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
