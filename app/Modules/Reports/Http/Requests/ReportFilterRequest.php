<?php

namespace App\Modules\Reports\Http\Requests;

use App\Modules\Reports\Services\ReportDataService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')],
            'class_id' => ['nullable', 'integer', Rule::exists('school_classes', 'id')],
            'company_id' => ['nullable', 'integer', Rule::exists('companies', 'id')],
            'placement_status' => ['nullable', Rule::in(['active', 'completed', 'cancelled'])],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(ReportDataService $data): array
    {
        $filters = array_filter(
            $this->validated(),
            static fn (mixed $value): bool => $value !== null && $value !== '',
        );

        if (! isset($filters['academic_year_id'])) {
            $filters['academic_year_id'] = $data->activeAcademicYear()?->getKey();
        }

        return $filters;
    }
}
