<?php

namespace App\Modules\Feedback\Http\Requests;

use App\Modules\Feedback\Models\StudentFeedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStudentFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('siswa') ?? false;
    }

    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::in(array_keys(StudentFeedback::CATEGORIES))],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:10000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = array_merge(array_keys($this->rules()), ['_token']);
                $unexpected = array_diff(array_keys($this->except(['_token'])), $allowed);

                foreach ($unexpected as $field) {
                    $validator->errors()->add($field, 'Kolom ini tidak dapat dikirim.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'category' => 'kategori',
            'subject' => 'subjek',
            'message' => 'pesan',
        ];
    }

    public function messages(): array
    {
        return [
            'category.required' => 'Kategori wajib dipilih.',
            'category.in' => 'Pilih kategori kritik dan saran yang tersedia.',
            'subject.required' => 'Subjek wajib diisi.',
            'subject.max' => 'Subjek maksimal 160 karakter.',
            'message.required' => 'Pesan wajib diisi.',
            'message.max' => 'Pesan maksimal 10.000 karakter.',
        ];
    }
}
