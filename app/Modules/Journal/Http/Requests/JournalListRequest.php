<?php

namespace App\Modules\Journal\Http\Requests;

use App\Modules\Journal\Models\StudentJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class JournalListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', StudentJournal::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:160'],
            'student' => ['nullable', 'string', 'max:100'],
            'student_profile_id' => ['nullable', 'integer', Rule::exists('student_profiles', 'id')],
            'class_id' => ['nullable', 'integer', Rule::exists('school_classes', 'id')],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(StudentJournal::STATUSES)],
            'view' => ['nullable', 'string', Rule::in(['calendar', 'list'])],
            'month' => ['nullable', 'date_format:Y-m'],
            'selected_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['month', 'selected_date'])) {
                    return;
                }

                $month = $this->input('month');
                $selectedDate = $this->input('selected_date');

                if ($month !== null && $selectedDate !== null && substr($selectedDate, 0, 7) !== $month) {
                    $validator->errors()->add(
                        'selected_date',
                        'Tanggal terpilih harus berada dalam bulan yang ditampilkan.',
                    );
                }
            },
        ];
    }
}
