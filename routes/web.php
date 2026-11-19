<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
use App\Livewire\Batches;
use App\Livewire\Finance;
use App\Livewire\Operations;
use App\Livewire\OperatorDashboard;
use App\Livewire\Operators;
use App\Livewire\OwnerDashboard;
use App\Livewire\Profile;
use App\Livewire\Settings;
use App\Livewire\Tasks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::get('/session/recover', [AuthController::class, 'recoverSession'])->name('session.recover');
Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:password-email')->name('password.email');
    Route::get('/reset-password/{token}', fn (string $token, Request $request) => view('auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]))->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/pending', 'auth.pending')->name('pending');
    Route::get('/dashboard', fn (Request $request) => redirect()->route($request->user()->isOwner() ? 'owner.dashboard' : 'operator.dashboard'))->middleware('active')->name('dashboard');
    Route::middleware('active')->group(function (): void {
        Route::get('/operations', fn (Request $request) => redirect()->route(
            $request->user()->isOwner() ? 'owner.operations' : 'operator.operations',
            $request->only(['kind', 'task', 'batch'])
        ))->name('operations');
        Route::get('/profile', fn (Request $request) => redirect()->route($request->user()->isOwner() ? 'owner.profile' : 'operator.profile'))->name('profile');
        Route::middleware('operator')->group(function (): void {
            Route::get('/operator', OperatorDashboard::class)->name('operator.dashboard');
            Route::get('/operator/operations', Operations::class)->name('operator.operations');
            Route::get('/operator/profile', Profile::class)->name('operator.profile');
        });
        Route::middleware('owner')->group(function (): void {
            Route::get('/owner', OwnerDashboard::class)->name('owner.dashboard');
            Route::get('/owner/operations', fn () => redirect()->route('owner.dashboard', ['operator_only' => 1]))->name('owner.operations');
            Route::get('/owner/profile', Profile::class)->name('owner.profile');
            Route::get('/batches', Batches::class)->name('batches');
            Route::get('/tasks', Tasks::class)->name('tasks');
            Route::get('/operators', Operators::class)->name('operators');
            Route::get('/settings', Settings::class)->name('settings');
            Route::get('/finance', Finance::class)->name('finance');
            Route::get('/finance.csv', [ReportController::class, 'finance'])->name('finance.report');
            Route::get('/reports.csv', [ReportController::class, 'download'])->name('reports');
        });
    });
});
