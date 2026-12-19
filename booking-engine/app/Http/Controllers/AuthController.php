<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, TotpService $totp): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::validate($credentials)) {
            return back()->withErrors([
                'email' => 'Invalid email or password.',
            ])->onlyInput('email');
        }

        $user = User::where('email', $credentials['email'])->firstOrFail();

        $request->session()->put([
            '2fa_pending_user_id' => $user->id,
            '2fa_remember' => $request->boolean('remember'),
            '2fa_pending_at' => now()->timestamp,
        ]);

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.challenge');
        }

        if (! $request->session()->has('2fa_setup_secret')) {
            $request->session()->put('2fa_setup_secret', $totp->generateSecret());
        }

        return redirect()->route('two-factor.setup');
    }

    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Please sign in first.']);
        }

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.setup');
        }

        return view('auth.two-factor-challenge', compact('user'));
    }

    public function verifyTwoFactorChallenge(Request $request, TotpService $totp): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user || ! $user->hasTwoFactorEnabled()) {
            return redirect()->route('login')->withErrors(['email' => 'Session expired. Please sign in again.']);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $secret = Crypt::decryptString($user->two_factor_secret);
        $valid = $totp->verifyCode($secret, $data['code']);

        if (! $valid && is_array($user->two_factor_recovery_codes)) {
            $remaining = $totp->consumeRecoveryCode($user->two_factor_recovery_codes, $data['code']);
            if ($remaining !== null) {
                $user->update(['two_factor_recovery_codes' => $remaining]);
                $valid = true;
            }
        }

        if (! $valid) {
            return back()->withErrors(['code' => 'Invalid authentication or recovery code.']);
        }

        return $this->completeLogin($request, $user);
    }

    public function showTwoFactorSetup(Request $request, TotpService $totp): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Please sign in first.']);
        }

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.challenge');
        }

        $secret = $request->session()->get('2fa_setup_secret');
        if (! $secret) {
            $secret = $totp->generateSecret();
            $request->session()->put('2fa_setup_secret', $secret);
        }

        $otpAuthUri = $totp->getOtpAuthUri('Sigiri Heaven Villa', $user->email, $secret);

        return view('auth.two-factor-setup', compact('user', 'secret', 'otpAuthUri'));
    }

    public function confirmTwoFactorSetup(Request $request, TotpService $totp): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('login')->withErrors(['email' => 'Session expired. Please sign in again.']);
        }

        $secret = $request->session()->get('2fa_setup_secret');
        if (! $secret) {
            return redirect()->route('two-factor.setup');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:12'],
        ]);

        if (! $totp->verifyCode($secret, $data['code'])) {
            return back()->withErrors(['code' => 'The 6-digit code did not match. Please check your authenticator app time and try again.']);
        }

        $recovery = $totp->generateRecoveryCodes();
        $user->update([
            'two_factor_secret' => Crypt::encryptString($secret),
            'two_factor_recovery_codes' => $recovery['hashed'],
            'two_factor_confirmed_at' => now(),
        ]);

        $request->session()->forget('2fa_setup_secret');

        return $this->completeLogin($request, $user)
            ->with('recovery_codes', $recovery['plain']);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('2fa_pending_user_id');
        $pendingAt = (int) $request->session()->get('2fa_pending_at', 0);
        if (! $userId || (now()->timestamp - $pendingAt) > 600) {
            $request->session()->forget(['2fa_pending_user_id', '2fa_remember', '2fa_pending_at', '2fa_setup_secret']);
            return null;
        }

        return User::find($userId);
    }

    private function completeLogin(Request $request, User $user): RedirectResponse
    {
        $remember = (bool) $request->session()->pull('2fa_remember', false);
        $request->session()->forget(['2fa_pending_user_id', '2fa_pending_at', '2fa_setup_secret']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
