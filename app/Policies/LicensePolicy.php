<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Models\License;

final class LicensePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('licenses.view');
    }

    /**
     * Determine whether the user can view the model.
     *
     * Organisation admins can view every license in their organisation,
     * while quality controllers can only view licenses assigned to them.
     */
    public function view(User $user, License $license): bool
    {
        if (! $user->can('licenses.view')) {
            return false;
        }

        if ($user->hasRole(Role::OrganisationAdmin->value)) {
            return $this->belongsToUsersOrganisation($user, $license);
        }

        return $license->qc_user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('licenses.create');
    }

    /**
     * Determine whether the user can update the model.
     *
     * Quality controllers manage the licenses assigned to them.
     */
    public function update(User $user, License $license): bool
    {
        if ($user->can('licenses.update')) {
            return $this->belongsToUsersOrganisation($user, $license);
        }

        return $license->qc_user_id === $user->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, License $license): bool
    {
        return $user->can('licenses.delete')
            && $this->belongsToUsersOrganisation($user, $license);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, License $license): bool
    {
        return $this->delete($user, $license);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, License $license): bool
    {
        return $this->delete($user, $license);
    }

    /**
     * Determine whether the license's company belongs to the user's organisation.
     */
    private function belongsToUsersOrganisation(User $user, License $license): bool
    {
        return $user->organisation_id !== null
            && $user->organisation_id === $license->company?->organisation_id;
    }
}
