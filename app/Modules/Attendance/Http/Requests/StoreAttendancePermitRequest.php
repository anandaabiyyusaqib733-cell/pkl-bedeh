<?php

namespace App\Modules\Attendance\Http\Requests;

use App\Modules\Attendance\Models\AttendancePermitRequest;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAttendancePermitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', AttendancePermitRequest::class) ?? false;
    }

    public function rules(): array
    {
        $today = CarbonImmutable::now(config('app.timezone'))->toDateString();

        return [
            'type' => ['required', Rule::in(AttendancePermitRequest::TYPES)],
            'start_date' => ['required', 'date_format:Y-m-d', Rule::in([$today])],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = ['type', 'start_date', 'end_date', 'reason', 'evidence'];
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
            'type.in' => 'Pilih jenis pengajuan izin atau sakit.',
            'start_date.in' => 'Tanggal mulai pengajuan harus hari ini.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
            'evidence.mimes' => 'Bukti harus berupa PDF, JPG, JPEG, atau PNG.',
            'evidence.max' => 'Ukuran bukti maksimal 5 MB.',
        ];
    }
}
