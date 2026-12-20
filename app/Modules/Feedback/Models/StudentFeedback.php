<?php

namespace App\Modules\Feedback\Models;

use App\Models\User;
use App\Modules\Students\Models\StudentProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFeedback extends Model
{
    public const STATUS_NEW = 'new';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_FOLLOWED_UP = 'followed_up';

    public const STATUS_NOT_ACTIONABLE = 'not_actionable';

    public const CATEGORIES = [
        'kritik' => 'Kritik',
        'saran' => 'Saran',
        'kendala' => 'Kendala',
        'lainnya' => 'Lainnya',
    ];

    public const STATUSES = [
        self::STATUS_NEW => 'Baru',
        self::STATUS_UNDER_REVIEW => 'Sedang Ditinjau',
        self::STATUS_FOLLOWED_UP => 'Ditindaklanjuti',
        self::STATUS_NOT_ACTIONABLE => 'Tidak Dapat Ditindaklanjuti',
    ];

    protected $attributes = [
        'status' => self::STATUS_NEW,
    ];

    protected $fillable = ['category', 'subject', 'message'];

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    protected function casts(): array
    {
        return [
            'status_updated_at' => 'datetime',
        ];
    }

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    public function statusUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_updated_by_user_id');
    }
}
