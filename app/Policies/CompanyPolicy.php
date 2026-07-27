<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Company;

final class CompanyPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('companies.view');
    }

    /**
     * Determine whether the user can view the model.
     *
     * Quality controllers may also view the company behind any license
     * assigned to them, so they can manage its consignees and similar
     * company-level records.
     */
    public function view(User $user, Company $company): bool
    {
        if ($user->can('companies.view')) {
            return $user->organisation_id === $company->organisation_id;
        }

        return $company->licenses()->where('qc_user_id', $user->id)->exists();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('companies.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Company $company): bool
    {
        return $user->can('companies.update')
            && $user->organisation_id === $company->organisation_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Company $company): bool
    {
        return $user->can('companies.delete')
            && $user->organisation_id === $company->organisation_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Company $company): bool
    {
        return $this->delete($user, $company);
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Company $company): bool
    {
        return $this->delete($user, $company);
    }
}
