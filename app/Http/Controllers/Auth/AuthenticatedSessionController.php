<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\AdminLogin;
use App\Support\SystemActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly SystemActivityLogger $systemActivityLogger,
    ) {
    }

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AdminLogin $adminLogin): RedirectResponse
    {
        $user = $request->authenticate();

        if ($user->two_factor_confirmed_at !== null) {
            $request->session()->regenerate();
            $request->session()->put(TwoFactorChallengeController::SESSION_KEY, [
                'user_id' => $user->id,
                'password_hash' => $user->password,
                'remember' => $request->boolean('remember'),
                'expires_at' => now()->addMinutes(5)->timestamp,
            ]);

            return redirect()->route('login.two-factor');
        }

        $adminLogin->complete($request, $user, $request->boolean('remember'));

        return redirect()->intended(
            route($user->adminLandingRouteName(), absolute: false)
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->systemActivityLogger->log(
                category: 'login',
                event: 'logout',
                description: 'Logout admin berhasil.',
                subject: 'admin-auth',
                user: $user,
                request: $request,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
