<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Rules\PasswordBytes;
use App\Services\AuditService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function recoverSession(Request $request): RedirectResponse
    {
        $user = $request->user()?->fresh();
        if ($user?->isOwner()) {
            $route = 'owner.dashboard';
        } elseif ($user?->isOperator()) {
            $route = 'operator.dashboard';
        } elseif ($user?->role === 'operator' && $user->status === 'pending') {
            $route = 'pending';
        } else {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $route = 'login';
        }

        // A URL marker keeps the notice local to each tab, unlike shared flash data.
        return redirect()->route($route, ['session_changed' => 1])
            ->header('Cache-Control', 'private, no-store');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $key = Str::transliterate($request->string('email')->toString()).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }
        if (! Auth::attempt($request->validated())) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $request->session()->regenerate();
        if ($request->user()->status === 'inactive') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Akun dinonaktifkan. Hubungi Owner.']);
        }
        RateLimiter::clear($key);

        return redirect()->route('dashboard');
    }

    public function register(RegisterRequest $request, AuditService $audit): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $audit): User {
            $user = User::query()->create($request->safe()->only(['name', 'email', 'password']));
            $audit->record($user, 'operator.registered', $user);

            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pending');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function forgot(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|string|email|max:255']);
        Password::sendResetLink(['email' => mb_strtolower(trim($data['email']))]);

        return back()->with('status', 'Jika email terdaftar, tautan reset akan dikirim.');
    }

    public function reset(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|email', 'password' => ['required', 'string', 'min:8', 'confirmed', new PasswordBytes]]);
        $status = Password::reset($data, function (User $user, string $password) use ($audit): void {
            DB::transaction(function () use ($user, $password, $audit): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $audit->record($user, 'password.reset', $user);
            });
            event(new PasswordReset($user));
        });
        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk.');
    }
}
