<?php

namespace App\Modules\Companies\Models;

use App\Modules\Placements\Models\StudentPlacement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'code',
        'name',
        'address',
        'contact_name',
        'contact_phone',
        'pic_name',
        'pic_phone',
        'status',
        'additional_info',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'string',
            'latitude' => 'float',
            'longitude' => 'float',
            'attendance_radius_meters' => 'integer',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(CompanySchedule::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(StudentPlacement::class);
    }
}
