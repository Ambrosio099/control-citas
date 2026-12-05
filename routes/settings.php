<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

// Configuración para usuarios autenticados.
// La verificación de correo es opcional.

Route::middleware(['auth'])->group(function () {

    // Redirigir a la configuración del perfil.
    Route::redirect('settings', '/settings/profile');

    // Consultar y actualizar el perfil.
    Route::get('settings/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('settings/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    // Eliminar la cuenta.
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    // Configuración de seguridad.
    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->name('security.edit');

    // Actualizar contraseña.
    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    // Configuración de apariencia.
    Route::inertia('settings/appearance', 'settings/Appearance')
        ->name('appearance.edit');

});
