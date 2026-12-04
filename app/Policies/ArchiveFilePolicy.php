<?php

namespace App\Policies;

use App\Models\ArchiveFile;
use App\Models\User;

class ArchiveFilePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return (bool) ($user->is_active ?? true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ArchiveFile $archiveFile): bool
    {
        return (bool) ($user->is_active ?? true);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->canManageArchives();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ArchiveFile $archiveFile): bool
    {
        return $user->canManageArchives();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ArchiveFile $archiveFile): bool
    {
        return $user->isArchiveOfficer();
    }

    /**
     * Determine whether the user can bulk delete models.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isArchiveOfficer();
    }
}
