<?php

namespace App\Modules\Placements\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlacementAudit extends Model
{
    protected $fillable = [
        'student_placement_id',
        'performed_by',
        'action',
        'old_values',
        'new_values',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    public function placement(): BelongsTo
    {
        return $this->belongsTo(StudentPlacement::class, 'student_placement_id');
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
