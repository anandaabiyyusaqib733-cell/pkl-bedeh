<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Models\AttendancePermitRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReviewAttendancePermitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permit = $this->route('permit');

        return $permit instanceof AttendancePermitRequest
            && ($this->user()?->can('review', $permit) ?? false);
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([
                AttendancePermitRequest::STATUS_APPROVED,
                AttendancePermitRequest::STATUS_REJECTED,
            ])],
            'review_note' => ['nullable', 'string', 'max:2000', 'required_if:decision,rejected'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = ['decision', 'review_note'];
                $unexpected = array_diff(array_keys($this->except(['_token', '_method'])), $allowed);

                if ($unexpected !== []) {
                    $validator->errors()->add('permit', 'Permintaan memuat kolom yang tidak diizinkan.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'decision.in' => 'Keputusan pengajuan tidak valid.',
            'review_note.required_if' => 'Catatan penolakan wajib diisi.',
        ];
    }
}
