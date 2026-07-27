<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;

final class RoleBasedLoginResponse implements LoginResponse, TwoFactorLoginResponse
{
    /**
     * Redirect the authenticated user to their role's landing page.
     *
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        $user = $request->user();

        $home = $user !== null && $user->hasRole(Role::Admin->value)
            ? route('admin.organisations.index')
            : config('fortify.home');

        return redirect()->intended($home);
    }
}
