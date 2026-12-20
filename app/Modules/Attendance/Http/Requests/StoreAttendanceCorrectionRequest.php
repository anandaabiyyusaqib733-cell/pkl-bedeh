<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Models\AttendanceCorrectionRequest as AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAttendanceCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attendance = $this->route('attendance');

        return $attendance instanceof AttendanceRecord
            && ($this->user()?->can('create', [AttendanceCorrection::class, $attendance]) ?? false);
    }

    public function rules(): array
    {
        return [
            'field' => ['required', 'in:checked_in_at,checked_out_at'],
            'value' => ['required', 'date_format:Y-m-d\TH:i:s'],
            'reason' => ['required', 'string', 'max:2000'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = ['field', 'value', 'reason', 'reference'];
                $unexpected = array_diff(array_keys($this->except(['_token', '_method'])), $allowed);

                if ($unexpected !== []) {
                    $validator->errors()->add('field', 'Permintaan memuat kolom yang tidak dapat dikoreksi.');
                }
            },
        ];
    }
}
