<?php

use App\Http\Controllers\ControlPanelController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', function () {
    return view('welcome');
});

$controlPanelPath = trim((string) config('control_panel.path', '_cn-ops-7f9a3c'), '/');

Route::prefix($controlPanelPath)
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        ValidateCsrfToken::class,
    ])
    ->group(function () {
        Route::get('/', [ControlPanelController::class, 'index']);
        Route::post('/login', [ControlPanelController::class, 'login']);
        Route::post('/logout', [ControlPanelController::class, 'logout']);
        Route::get('/state', [ControlPanelController::class, 'state']);
        Route::post('/toggle-endpoint', [ControlPanelController::class, 'toggleEndpoint']);
        Route::post('/toggle-group', [ControlPanelController::class, 'toggleGroup']);
        Route::post('/toggle-master', [ControlPanelController::class, 'toggleMaster']);
        Route::post('/toggle-all', [ControlPanelController::class, 'toggleAll']);
        Route::post('/settings', [ControlPanelController::class, 'updateSettings']);
    });
