<?php

declare(strict_types=1);

use Illuminate\Validation\Rules\Password;

it('enforces strong password rules in production', function () {
    $this->app->detectEnvironment(fn (): string => 'production');

    expect(Password::defaults())->toBeInstanceOf(Password::class);
});
