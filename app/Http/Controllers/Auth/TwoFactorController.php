<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PragmaRX\Google2FALaravel\Facade as Google2FA;

class TwoFactorController extends Controller
{
    public function setup(Request $request): View
    {
        $user = $request->user();
        $secret = $request->session()->get('two_factor_secret', $user->google2fa_secret ?? Google2FA::generateSecretKey());
        $request->session()->put('two_factor_secret', $secret);

        return view('auth.two-factor.setup', [
            'secret' => $secret,
            'enabled' => (bool) $user->google2fa_secret,
            'recoveryCodes' => session('recovery_codes', []),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'one_time_password' => ['required', 'digits:6'],
        ]);
        $secret = (string) $request->session()->get('two_factor_secret');

        if (! $secret || ! Google2FA::verifyKey($secret, $validated['one_time_password'])) {
            throw ValidationException::withMessages([
                'one_time_password' => __('Kode 2FA tidak valid.'),
            ]);
        }

        $codes = collect(range(1, 8))->map(fn (): string => Str::upper(Str::random(10)))->all();
        $request->user()->forceFill([
            'google2fa_secret' => $secret,
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => collect($codes)->map(fn (string $code): string => Hash::make($code))->all(),
        ])->save();
        $request->session()->forget('two_factor_secret');

        return redirect()->route('two-factor.setup')
            ->with('recovery_codes', $codes)
            ->with('status', __('2FA berhasil diaktifkan. Simpan recovery codes.'));
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $request->user()->forceFill([
            'google2fa_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $request->session()->forget('two_factor_passed');

        return redirect()->route('two-factor.setup')
            ->with('status', __('2FA dinonaktifkan.'));
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $request->user()->google2fa_secret) {
            return redirect()->route('two-factor.setup');
        }

        if ($request->session()->boolean('two_factor_passed')) {
            return redirect()->route('seller.dashboard');
        }

        return view('auth.two-factor.challenge');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'one_time_password' => ['nullable', 'digits:6'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
        ]);

        $secret = $request->user()->google2fa_secret;
        $otpValid = ! empty($validated['one_time_password'])
            && Google2FA::verifyKey($secret, $validated['one_time_password']);
        $recoveryCodes = $request->user()->two_factor_recovery_codes ?? [];
        $recoveryCode = $validated['recovery_code'] ?? null;
        $matchedRecoveryIndex = null;

        if ($recoveryCode) {
            foreach ($recoveryCodes as $index => $hashedCode) {
                if (Hash::check($recoveryCode, $hashedCode)) {
                    $matchedRecoveryIndex = $index;
                    break;
                }
            }
        }

        if (! $otpValid && $matchedRecoveryIndex === null) {
            throw ValidationException::withMessages([
                'one_time_password' => __('Kode 2FA atau recovery code tidak valid.'),
            ]);
        }

        if ($matchedRecoveryIndex !== null) {
            unset($recoveryCodes[$matchedRecoveryIndex]);
            $request->user()->forceFill([
                'two_factor_recovery_codes' => array_values($recoveryCodes),
            ])->save();
        }

        $request->session()->put('two_factor_passed', true);

        return redirect()->intended(route('seller.dashboard'));
    }
}
