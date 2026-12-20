<?php

namespace App\Modules\Feedback\Http\Requests;

use App\Modules\Feedback\Models\StudentFeedback;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAdminFeedbackStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(array_keys(StudentFeedback::STATUSES))],
            'internal_note' => ['nullable', 'string', 'max:10000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = array_merge(array_keys($this->rules()), ['_token', '_method']);
                $unexpected = array_diff(array_keys($this->all()), $allowed);

                if ($unexpected !== []) {
                    $validator->errors()->add('feedback', 'Permintaan memuat kolom yang tidak diizinkan.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => 'status tindak lanjut',
            'internal_note' => 'catatan internal',
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status tindak lanjut wajib dipilih.',
            'status.in' => 'Pilih status tindak lanjut yang tersedia.',
            'internal_note.max' => 'Catatan internal maksimal 10.000 karakter.',
        ];
    }
}
