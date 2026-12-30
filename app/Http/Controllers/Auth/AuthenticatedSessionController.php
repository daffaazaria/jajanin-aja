<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'login:'.strtolower($credentials['email']).'|'.$request->ip();
        $user = User::query()->where('email', $credentials['email'])->first();
        if ($user?->is_suspended) {
            throw ValidationException::withMessages([
                'email' => __('Akun disuspend: :reason', ['reason' => $user->suspension_reason ?? __('Hubungi admin.')]),
            ]);
        }

        if ($user?->locked_until?->isFuture()) {
            throw ValidationException::withMessages([
                'email' => __('Akun dikunci sementara. Coba lagi dalam :seconds detik.', [
                    'seconds' => now()->diffInSeconds($user->locked_until),
                ]),
            ]);
        }

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => __('Terlalu banyak percobaan masuk. Coba lagi dalam :seconds detik.', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ]),
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            if ($user) {
                $user->increment('failed_login_attempts');
                $user->refresh();
                if ($user->failed_login_attempts >= 5) {
                    $user->forceFill([
                        'locked_until' => now()->addMinutes(15),
                        'failed_login_attempts' => 0,
                    ])->save();
                }
            }
            throw ValidationException::withMessages([
                'email' => __('Email atau kata sandi tidak sesuai.'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::user()->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
        $request->session()->forget('two_factor_passed');
        $request->session()->regenerate();
        $user = $request->user();

        return match ($user->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'seller' => redirect()->route('seller.dashboard'),
            default => redirect()->route('restaurants.index'),
        };
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('restaurants.index');
    }
}
