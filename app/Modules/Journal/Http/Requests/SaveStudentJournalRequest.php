<?php

namespace App\Modules\Journal\Http\Requests;

use App\Modules\Journal\Models\StudentJournal;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveStudentJournalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $journal = $this->route('journal');

        if ($journal instanceof StudentJournal) {
            Gate::authorize('update', $journal);

            return true;
        }

        Gate::authorize('create', StudentJournal::class);

        return true;
    }

    public function rules(): array
    {
        $journal = $this->route('journal');
        $profileId = $this->user()->studentProfile()->value('id');
        $uniqueDate = Rule::unique('student_journals', 'activity_date')
            ->where(fn (Builder $query): Builder => $query->where('student_profile_id', $profileId));

        if ($journal instanceof StudentJournal) {
            $uniqueDate->ignore($journal->getKey());
        }

        return [
            'activity_date' => ['required', 'date_format:Y-m-d', $uniqueDate],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:10000'],
            'competencies' => ['nullable', 'string', 'max:5000'],
            'obstacles' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            '_intent' => ['nullable', Rule::in(['draft', 'submit'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = array_merge(array_keys($this->rules()), ['_token', '_method']);
                $unexpected = array_diff(array_keys($this->except(['_token', '_method'])), $allowed);

                foreach ($unexpected as $field) {
                    $validator->errors()->add($field, 'Kolom ini tidak dapat dikirim.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'activity_date' => 'tanggal kegiatan',
            'title' => 'judul kegiatan',
            'description' => 'deskripsi kegiatan',
            'competencies' => 'kompetensi yang diperoleh',
            'obstacles' => 'kendala yang dihadapi',
            'photo' => 'dokumentasi',
        ];
    }

    public function messages(): array
    {
        return [
            'activity_date.required' => 'Tanggal kegiatan wajib diisi.',
            'activity_date.date_format' => 'Tanggal kegiatan harus menggunakan format yang valid.',
            'activity_date.unique' => 'Satu jurnal untuk tanggal tersebut sudah tercatat.',
            'title.required' => 'Judul kegiatan wajib diisi.',
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'photo.image' => 'Dokumentasi harus berupa gambar yang valid.',
            'photo.mimes' => 'Dokumentasi hanya dapat berupa JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran dokumentasi maksimal 5 MB.',
        ];
    }
}
