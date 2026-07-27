<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Settings\GeneralController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('settings', '/settings/general');

    Route::get('settings/general', [GeneralController::class, 'edit'])->name('settings.general');
});
