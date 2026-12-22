<?php

namespace App\Policies;

use App\Models\AcademicDocument;
use App\Models\User;

class DocumentPolicy
{
    /**
     * Determine whether the user can view any documents.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view/download the document.
     */
    public function view(User $user, AcademicDocument $document): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($document->is_archived) {
            return false;
        }

        if ($document->uploaded_by === $user->id) {
            return true;
        }

        $studentDocumentQuery = $document->studentDocuments()->whereHas('enrollment', function ($query) use ($user): void {
            $query->where('user_id', $user->id);

            if ($user->isGuardian()) {
                $query->orWhereHas('user.guardians', fn ($guardians) => $guardians->whereKey($user->id));
            }
        });

        if ($studentDocumentQuery->exists()) {
            return true;
        }

        switch ($document->visibility) {
            case 'public':
                return true;

            case 'admin_only':
                return $user->isAdmin();

            case 'teachers_only':
                return $user->isAdmin() || $user->isTeacher();

            case 'students_only':
                return $user->isAdmin() || $user->isStudent();

            case 'guardians_only':
                return $user->isAdmin() || $user->isGuardian();

            case 'specific_users':
                return $document->shares()
                    ->where('user_id', $user->id)
                    ->where(function ($query) {
                        $query->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                    })
                    ->exists();

            default:
                return false;
        }
    }

    /**
     * Determine whether the user can upload a document.
     */
    public function create(User $user): bool
    {
        return ($user->isAdmin() || $user->isTeacher()) && $user->can('documents.upload');
    }

    /**
     * Determine whether the user can update the document.
     */
    public function update(User $user, AcademicDocument $document): bool
    {
        return $user->isAdmin() || $document->uploaded_by === $user->id;
    }

    /**
     * Determine whether the user can delete the document.
     */
    public function delete(User $user, AcademicDocument $document): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can download the document.
     */
    public function download(User $user, AcademicDocument $document): bool
    {
        if (! $this->view($user, $document)) {
            return false;
        }

        if ($document->visibility !== 'specific_users') {
            return true;
        }

        return $user->isAdmin() || $document->uploaded_by === $user->id || $document->shares()
            ->where('user_id', $user->id)
            ->where('can_download', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }
}
