<?php

namespace App\Modules\Journal\Policies;

use App\Models\User;
use App\Modules\Journal\Models\StudentJournal;
use Illuminate\Auth\Access\Response;

class StudentJournalPolicy
{
    public function viewAny(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isRole('admin')) {
            return true;
        }

        if ($user->isRole('wali_kelas')) {
            return $user->homeroomClass()->exists();
        }

        return $user->isRole('siswa') && $user->studentProfile()->exists();
    }

    public function view(User $user, StudentJournal $journal): bool|Response
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isRole('admin')) {
            return true;
        }

        if ($user->isRole('wali_kelas')) {
            $classId = $user->homeroomClass?->getKey();

            if ($classId === null) {
                return false;
            }

            return $journal->studentProfile()->where('school_class_id', $classId)->exists()
                ? true
                : Response::denyAsNotFound();
        }

        if (! $user->isRole('siswa')) {
            return false;
        }

        return $journal->studentProfile()->where('user_id', $user->getKey())->exists()
            ? true
            : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->is_active
            && $user->isRole('siswa')
            && $user->studentProfile()->exists();
    }

    public function update(User $user, StudentJournal $journal): bool|Response
    {
        if (! $user->is_active || ! $user->isRole('siswa')) {
            return false;
        }

        if (! $journal->studentProfile()->where('user_id', $user->getKey())->exists()) {
            return Response::denyAsNotFound();
        }

        return in_array($journal->status, StudentJournal::EDITABLE_STATUSES, true);
    }

    public function submit(User $user, StudentJournal $journal): bool|Response
    {
        return $this->update($user, $journal);
    }

    public function review(User $user, StudentJournal $journal): bool|Response
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->isRole('admin')) {
            return true;
        }

        if (! $user->isRole('wali_kelas')) {
            return false;
        }

        $classId = $user->homeroomClass?->getKey();

        if ($classId === null) {
            return false;
        }

        return $journal->studentProfile()->where('school_class_id', $classId)->exists()
            ? true
            : Response::denyAsNotFound();
    }
}
