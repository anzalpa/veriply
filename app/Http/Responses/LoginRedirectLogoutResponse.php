<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LogoutResponse;

final class LoginRedirectLogoutResponse implements LogoutResponse
{
    /**
     * Redirect the user to the login page after logging out.
     *
     * @param  \Illuminate\Http\Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        return to_route('login');
    }
}
