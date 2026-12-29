<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AdminLogin;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Two-factor settings on the profile page. */
class TwoFactorController extends Controller
{
    private const ERROR_BAG = 'twoFactor';

    public function __construct(private readonly TwoFactor $twoFactor) {}

    /** Start setup: create a secret that stays inactive until a code confirms it. */
    public function store(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);

        $user = $request->user();

        if ($user->two_factor_confirmed_at === null) {
            $this->twoFactor->disable($user);
            $user->forceFill(['two_factor_secret' => $this->twoFactor->generateSecret()])->save();
        }

        return redirect()->route('profile.edit');
    }

    public function confirm(Request $request, AdminLogin $adminLogin): RedirectResponse
    {
        $request->validateWithBag(self::ERROR_BAG, ['code' => ['required', 'string']]);

        $user = $request->user();

        if (! $this->twoFactor->verifyCode($user, $request->string('code')->toString())) {
            throw ValidationException::withMessages(['code' => 'Kode salah atau sudah kedaluwarsa.'])
                ->errorBag(self::ERROR_BAG);
        }

        // Sessions and "remember me" cookies created before 2FA must not skip it.
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();
        $adminLogin->terminateOtherSessions($user, $request->session()->getId());

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Autentikasi dua faktor aktif.')
            ->with('recovery_codes', $this->twoFactor->regenerateRecoveryCodes($user));
    }

    public function recoveryCodes(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);
        abort_if($request->user()->two_factor_confirmed_at === null, 404);

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Kode cadangan baru dibuat.')
            ->with('recovery_codes', $this->twoFactor->regenerateRecoveryCodes($request->user()));
    }

    public function disable(Request $request): RedirectResponse
    {
        $wasActive = $request->user()->two_factor_confirmed_at !== null;

        // Cancelling an unfinished setup needs no password.
        if ($wasActive) {
            $this->confirmPassword($request);
        }

        $this->twoFactor->disable($request->user());

        return redirect()
            ->route('profile.edit')
            ->with('status', $wasActive ? 'Autentikasi dua faktor dimatikan.' : 'Setup dibatalkan.');
    }

    /** Superadmin rescue for a user who lost both the phone and the recovery codes. */
    public function reset(User $user): RedirectResponse
    {
        $this->twoFactor->disable($user);

        return redirect()
            ->route('user-management.edit', $user)
            ->with('status', '2FA user berhasil direset.');
    }

    private function confirmPassword(Request $request): void
    {
        $request->validateWithBag(
            self::ERROR_BAG,
            ['current_password' => ['required', 'string', 'current_password']],
            [
                'current_password.required' => 'Password wajib diisi.',
                'current_password.current_password' => 'Password salah.',
            ],
        );
    }
}
