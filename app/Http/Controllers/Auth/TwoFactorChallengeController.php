<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AdminLogin;
use App\Support\SystemActivityLogger;
use App\Support\TwoFactor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Second login step for accounts with 2FA: the password has already passed. */
class TwoFactorChallengeController extends Controller
{
    public const SESSION_KEY = 'login.two_factor';

    private const MAX_ATTEMPTS = 5;

    public function create(Request $request): View|RedirectResponse
    {
        if ($this->pendingUser($request) === null) {
            return redirect()->route('login');
        }

        return view('auth.two-factor');
    }

    public function store(
        Request $request,
        TwoFactor $twoFactor,
        AdminLogin $adminLogin,
        SystemActivityLogger $logger,
    ): RedirectResponse {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login')->withErrors(['email' => 'Sesi verifikasi habis. Silakan login lagi.']);
        }

        $request->validate(['code' => ['required', 'string', 'max:20']], ['code.required' => 'Kode wajib diisi.']);

        $limiterKey = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($limiterKey).' detik.',
            ]);
        }

        $code = $request->string('code')->toString();

        if (! $twoFactor->verifyCode($user, $code) && ! $twoFactor->useRecoveryCode($user, $code)) {
            RateLimiter::hit($limiterKey);

            $logger->log(
                category: 'login',
                event: 'two_factor_failed',
                description: 'Kode verifikasi dua faktor salah.',
                subject: 'admin-auth',
                user: $user,
                request: $request,
            );

            throw ValidationException::withMessages(['code' => 'Kode salah atau sudah kedaluwarsa.']);
        }

        RateLimiter::clear($limiterKey);
        $remember = (bool) $request->session()->pull(self::SESSION_KEY)['remember'];
        $adminLogin->complete($request, $user, $remember);

        return redirect()->intended(route($user->adminLandingRouteName(), absolute: false));
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || $pending['expires_at'] < now()->timestamp) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $user = User::query()->find($pending['user_id']);

        // A password changed in the meantime cancels the pending login.
        if ($user === null || ! hash_equals($pending['password_hash'], $user->password)) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $user;
    }
}
