<?php

use App\Http\Controllers\Auth\HubSsoController;
use Illuminate\Support\Facades\Route;

Route::get('login', [HubSsoController::class, 'login'])->name('login');
Route::get('register', [HubSsoController::class, 'login'])->name('register');
Route::get('auth/hub/redirect', [HubSsoController::class, 'login'])->name('auth.hub.redirect');
Route::get('auth/sso/callback', [HubSsoController::class, 'callback'])->name('auth.sso.callback');
Route::get('auth/sso-callback', [HubSsoController::class, 'mobileTicketCallback'])->name('auth.sso.mobile-callback');
Route::post('logout', [HubSsoController::class, 'logout'])->middleware('auth')->name('logout');
