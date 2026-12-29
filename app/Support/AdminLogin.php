<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminLogin
{
    public function __construct(
        private readonly SystemActivityLogger $systemActivityLogger,
    ) {}

    /** Sign the user in once every login factor has passed. */
    public function complete(Request $request, User $user, bool $remember): void
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        $terminated = $this->terminateOtherSessions($user, $request->session()->getId());

        $this->systemActivityLogger->log(
            category: 'login',
            event: 'login_success',
            description: 'Login admin berhasil.',
            subject: 'admin-auth',
            user: $user,
            request: $request,
        );

        if ($terminated > 0) {
            $this->systemActivityLogger->log(
                category: 'login',
                event: 'login_other_sessions_terminated',
                description: 'Sesi login lain untuk akun ini diakhiri otomatis karena login baru.',
                subject: 'admin-auth',
                user: $user,
                request: $request,
                context: ['terminated_sessions' => $terminated],
            );
        }
    }

    /**
     * Only one active session is allowed per account. With the database session
     * driver, deleting the other rows signs those devices out on their next request.
     */
    public function terminateOtherSessions(User $user, string $currentSessionId): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }
}
