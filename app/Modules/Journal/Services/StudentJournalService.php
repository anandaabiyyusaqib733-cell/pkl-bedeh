<?php

namespace App\Modules\Journal\Services;

use App\Models\User;
use App\Modules\Journal\Models\StudentJournal;
use App\Modules\Journal\Models\StudentJournalStatusHistory;
use App\Modules\Students\Models\StudentProfile;
use DateTimeInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

class StudentJournalService
{
    public function save(
        StudentProfile $profile,
        array $data,
        ?UploadedFile $photo = null,
        ?StudentJournal $journal = null,
    ): StudentJournal {
        $newPhotoPath = $photo?->store('journals', 'local');
        $oldPhotoPath = null;

        if ($photo !== null && ! is_string($newPhotoPath)) {
            throw new LogicException('Dokumentasi jurnal gagal disimpan.');
        }

        try {
            $savedJournal = DB::transaction(function () use ($profile, $data, $journal, $newPhotoPath, &$oldPhotoPath): StudentJournal {
                if ($journal === null) {
                    $journal = new StudentJournal;
                } else {
                    $journal = StudentJournal::query()
                        ->whereKey($journal->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ((int) $journal->student_profile_id !== (int) $profile->getKey()) {
                        throw new LogicException('Jurnal tidak dimiliki oleh profil siswa ini.');
                    }

                    if (! in_array($journal->status, StudentJournal::EDITABLE_STATUSES, true)) {
                        throw ValidationException::withMessages([
                            'journal' => 'Jurnal yang sudah dikirim tidak dapat diedit.',
                        ]);
                    }
                }

                $oldPhotoPath = $journal->photo_path;
                $journal->fill($data);
                $journal->student_profile_id = $profile->getKey();

                if (is_string($newPhotoPath)) {
                    $journal->photo_path = $newPhotoPath;
                }

                $journal->save();

                return $journal->refresh();
            });
        } catch (QueryException $exception) {
            $this->deletePhotoIfPresent($newPhotoPath);

            if ($this->isDuplicateActivityDate($exception)) {
                throw ValidationException::withMessages([
                    'activity_date' => 'Satu jurnal untuk tanggal tersebut sudah tercatat.',
                ]);
            }

            throw $exception;
        } catch (Throwable $exception) {
            $this->deletePhotoIfPresent($newPhotoPath);

            throw $exception;
        }

        if (is_string($newPhotoPath) && filled($oldPhotoPath) && $oldPhotoPath !== $newPhotoPath) {
            $this->deletePhotoIfPresent($oldPhotoPath);
        }

        return $savedJournal;
    }

    public function submit(User $student, StudentJournal $journal): StudentJournal
    {
        Gate::forUser($student)->authorize('submit', $journal);

        return DB::transaction(function () use ($student, $journal): StudentJournal {
            $journal = StudentJournal::query()
                ->whereKey($journal->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            Gate::forUser($student)->authorize('submit', $journal);

            if (! in_array($journal->status, StudentJournal::EDITABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'journal' => 'Status jurnal ini tidak dapat dikirim.',
                ]);
            }

            if (blank($journal->title) || blank($journal->description)) {
                throw ValidationException::withMessages([
                    'journal' => 'Judul dan deskripsi wajib diisi sebelum jurnal dikirim.',
                ]);
            }

            $previousStatus = $journal->status;
            $submittedAt = now(config('app.timezone'));
            $journal->forceFill([
                'status' => StudentJournal::STATUS_SUBMITTED,
                'submitted_at' => $submittedAt,
            ])->save();
            $this->recordStatusChange(
                $journal,
                $previousStatus,
                StudentJournal::STATUS_SUBMITTED,
                $student,
                null,
                $submittedAt,
            );

            return $journal->refresh();
        });
    }

    public function approve(User $reviewer, StudentJournal $journal): StudentJournal
    {
        return $this->review(
            $reviewer,
            $journal,
            StudentJournal::STATUS_APPROVED,
        );
    }

    public function requestRevision(User $reviewer, StudentJournal $journal, string $note): StudentJournal
    {
        $note = trim($note);

        if ($note === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan revisi wajib diisi.',
            ]);
        }

        return $this->review(
            $reviewer,
            $journal,
            StudentJournal::STATUS_REVISION_REQUIRED,
            $note,
        );
    }

    private function isDuplicateActivityDate(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? (string) $exception->getCode();
        $message = strtolower($exception->getMessage());

        return in_array($sqlState, ['23505', '23000'], true)
            && str_contains($message, 'student_journals')
            && str_contains($message, 'student_profile_id')
            && str_contains($message, 'activity_date');
    }

    private function deletePhotoIfPresent(?string $path): void
    {
        if (! filled($path)) {
            return;
        }

        $disk = Storage::disk('local');

        if ($disk->exists($path) && ! $disk->delete($path)) {
            Log::warning('Unable to remove a journal photo after a journal operation.', [
                'path' => $path,
            ]);
        }
    }

    private function review(
        User $reviewer,
        StudentJournal $journal,
        string $nextStatus,
        ?string $note = null,
    ): StudentJournal {
        Gate::forUser($reviewer)->authorize('review', $journal);

        return DB::transaction(function () use ($reviewer, $journal, $nextStatus, $note): StudentJournal {
            $journal = StudentJournal::query()
                ->whereKey($journal->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            Gate::forUser($reviewer)->authorize('review', $journal);

            if ($journal->status !== StudentJournal::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'journal' => 'Jurnal hanya dapat diperiksa saat berstatus Submitted.',
                ]);
            }

            $previousStatus = $journal->status;
            $reviewedAt = now(config('app.timezone'));
            $journal->forceFill(['status' => $nextStatus])->save();
            $this->recordStatusChange(
                $journal,
                $previousStatus,
                $nextStatus,
                $reviewer,
                $note,
                $reviewedAt,
            );

            return $journal->refresh();
        });
    }

    private function recordStatusChange(
        StudentJournal $journal,
        string $previousStatus,
        string $nextStatus,
        User $actor,
        ?string $note,
        DateTimeInterface $actedAt,
    ): void {
        $history = new StudentJournalStatusHistory;
        $history->forceFill([
            'from_status' => $previousStatus,
            'to_status' => $nextStatus,
            'note' => $note,
            'actor_user_id' => $actor->getKey(),
            'actor_name' => $actor->name,
            'acted_at' => $actedAt,
        ]);
        $journal->statusHistories()->save($history);
    }
}
