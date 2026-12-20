<?php

namespace App\Modules\Students\Models;

use App\Modules\Placements\Models\StudentPlacement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolAdvisor extends Model
{
    protected $fillable = ['full_name'];

    public function placements(): HasMany
    {
        return $this->hasMany(StudentPlacement::class);
    }
}
