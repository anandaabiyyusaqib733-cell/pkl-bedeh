<?php

namespace App\Modules\Journal\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentJournalStatusHistory extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['acted_at' => 'datetime'];
    }

    public function studentJournal(): BelongsTo
    {
        return $this->belongsTo(StudentJournal::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
