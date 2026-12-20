<?php

namespace App\Modules\Feedback\Http\Requests;

use App\Modules\Feedback\Models\StudentFeedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AdminFeedbackFilterRequest extends FormRequest
{
    protected $redirectRoute = 'admin.feedback.index';

    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
            'category' => ['nullable', 'string', Rule::in(array_keys(StudentFeedback::CATEGORIES))],
            'status' => ['nullable', 'string', Rule::in(array_keys(StudentFeedback::STATUSES))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (
                    $validator->errors()->hasAny(['date_from', 'date_to'])
                    || ! $this->filled('date_from')
                    || ! $this->filled('date_to')
                ) {
                    return;
                }

                if ($this->input('date_to') < $this->input('date_from')) {
                    $validator->errors()->add('date_to', 'Tanggal akhir harus sama dengan atau setelah tanggal awal.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'search' => 'pencarian',
            'class_id' => 'kelas',
            'category' => 'kategori',
            'status' => 'status tindak lanjut',
            'date_from' => 'tanggal awal',
            'date_to' => 'tanggal akhir',
        ];
    }

    public function messages(): array
    {
        return [
            'class_id.exists' => 'Kelas yang dipilih tidak tersedia.',
            'category.in' => 'Kategori masukan tidak tersedia.',
            'status.in' => 'Status tindak lanjut tidak tersedia.',
            'date_from.date_format' => 'Tanggal awal harus menggunakan format tanggal yang valid.',
            'date_to.date_format' => 'Tanggal akhir harus menggunakan format tanggal yang valid.',
        ];
    }
}
