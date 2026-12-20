<?php

namespace App\Modules\Feedback\Services;

use App\Modules\Feedback\Models\StudentFeedback;
use App\Modules\Students\Models\SchoolClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class AdminFeedbackQueryService
{
    private const STUDENT_RELATIONS = [
        'studentProfile:id,user_id,school_class_id,nis,full_name',
        'studentProfile.user:id,name',
        'studentProfile.schoolClass:id,name',
    ];

    /**
     * @param  array{
     *     search?: string|null,
     *     class_id?: int|string|null,
     *     category?: string|null,
     *     status?: string|null,
     *     date_from?: string|null,
     *     date_to?: string|null
     * }  $filters
     * @return array{
     *     feedbackItems: LengthAwarePaginator,
     *     classes: EloquentCollection<int, SchoolClass>,
     *     filters: array<string, mixed>,
     *     hasFilters: bool,
     *     summary: array{
     *         total: int,
     *         latest_at: Carbon|null,
     *         categories: array<int, array{label: string, count: int}>
     *     }
     * }
     */
    public function getIndexData(array $filters): array
    {
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $searchPattern = '%'.$search.'%';
        $feedbackItems = StudentFeedback::query()
            ->with(self::STUDENT_RELATIONS)
            ->when($search !== '', fn (Builder $query): Builder => $query->whereHas(
                'studentProfile',
                fn (Builder $profile): Builder => $profile
                    ->whereRaw('LOWER(nis) LIKE ?', [$searchPattern])
                    ->orWhereRaw('LOWER(full_name) LIKE ?', [$searchPattern])
                    ->orWhereHas('user', fn (Builder $user): Builder => $user
                        ->whereRaw('LOWER(name) LIKE ?', [$searchPattern])),
            ))
            ->when($filters['class_id'] ?? null, fn (Builder $query, string $classId): Builder => $query->whereHas(
                'studentProfile',
                fn (Builder $profile): Builder => $profile->where('school_class_id', $classId),
            ))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category): Builder => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $latestFeedback = StudentFeedback::query()
            ->latest('created_at')
            ->latest('id')
            ->first(['id', 'created_at']);
        $categorySummary = StudentFeedback::query()
            ->selectRaw('category, COUNT(*) AS feedback_count')
            ->groupBy('category')
            ->orderBy('category')
            ->get()
            ->map(static fn (StudentFeedback $feedback): array => [
                'label' => $feedback->categoryLabel(),
                'count' => (int) $feedback->feedback_count,
            ])
            ->all();

        return [
            'feedbackItems' => $feedbackItems,
            'classes' => SchoolClass::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'hasFilters' => collect($filters)->contains(fn ($value): bool => filled($value)),
            'summary' => [
                'total' => StudentFeedback::query()->count(),
                'latest_at' => $latestFeedback?->created_at,
                'categories' => $categorySummary,
            ],
        ];
    }

    public function loadForReview(StudentFeedback $feedback): StudentFeedback
    {
        return $feedback->load([
            ...self::STUDENT_RELATIONS,
            'statusUpdater:id,name',
        ]);
    }
}
