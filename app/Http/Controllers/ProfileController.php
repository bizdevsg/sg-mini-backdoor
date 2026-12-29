<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\SystemActivityLog;
use App\Support\AdminLogin;
use App\Support\DuplicateEntryGuard;
use App\Support\TwoFactor;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    private const LOGIN_HISTORY_LIMIT = 5;

    public function edit(Request $request, TwoFactor $twoFactor): View
    {
        $user = $request->user();

        $logins = SystemActivityLog::query()
            ->where('category', 'login')
            ->where('event', 'login_success')
            ->where('user_id', $user->id)
            ->get()
            ->take(self::LOGIN_HISTORY_LIMIT)
            ->map(fn (SystemActivityLog $log): array => [
                'at' => $log->created_at->timezone(config('app.timezone')),
                'ip' => $log->ip_address ?? '-',
                'device' => $this->describeDevice($log->user_agent),
            ]);

        return view('profile.edit', [
            'user' => $user,
            'logins' => $logins,
            'currentDevice' => $this->describeDevice($request->userAgent()),
            'currentIp' => $request->ip(),
            'qrCode' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null
                ? $twoFactor->qrCodeSvg($user)
                : null,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        try {
            $request->user()->update($request->safe()->only(['name', 'email']));
        } catch (QueryException $exception) {
            throw DuplicateEntryGuard::translate($exception, 'email', 'Email ini sudah dipakai user lain.');
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(ChangePasswordRequest $request, AdminLogin $adminLogin): RedirectResponse
    {
        $user = $request->user();

        // Rotating the remember token signs out "remember me" cookies on other devices.
        $user->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        $adminLogin->terminateOtherSessions($user, $request->session()->getId());

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Password berhasil diganti.');
    }

    private function describeDevice(?string $userAgent): string
    {
        $userAgent = (string) $userAgent;

        // Order matters: Edge and Opera also claim to be Chrome, and Chrome claims to be Safari.
        $browser = collect([
            'Edg' => 'Edge',
            'OPR' => 'Opera',
            'Firefox' => 'Firefox',
            'Chrome' => 'Chrome',
            'Safari' => 'Safari',
        ])->first(fn (string $label, string $needle): bool => str_contains($userAgent, $needle));

        $system = collect([
            'Android' => 'Android',
            'iPhone' => 'iPhone',
            'iPad' => 'iPad',
            'Windows' => 'Windows',
            'Mac OS' => 'macOS',
            'Linux' => 'Linux',
        ])->first(fn (string $label, string $needle): bool => str_contains($userAgent, $needle));

        return implode(' · ', array_filter([$browser, $system])) ?: 'Perangkat tidak dikenal';
    }
}
