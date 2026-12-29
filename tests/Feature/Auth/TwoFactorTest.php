<?php

use App\Models\User;
use App\Support\TwoFactor;
use PragmaRX\Google2FA\Google2FA;

function userWithTwoFactor(): User
{
    $user = User::factory()->create(['password' => 'password-lama']);
    $user->forceFill([
        'two_factor_secret' => app(TwoFactor::class)->generateSecret(),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return $user;
}

it('asks for a code before signing in', function () {
    $user = userWithTwoFactor();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password-lama'])
        ->assertRedirect(route('login.two-factor'));
    $this->assertGuest();

    $this->post(route('login.two-factor.store'), ['code' => '000000x'])->assertSessionHasErrors('code');
    $this->assertGuest();

    $code = app(Google2FA::class)->getCurrentOtp($user->two_factor_secret);
    $this->post(route('login.two-factor.store'), ['code' => $code])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

it('accepts a recovery code only once', function () {
    $user = userWithTwoFactor();
    [$code] = app(TwoFactor::class)->regenerateRecoveryCodes($user);

    expect(app(TwoFactor::class)->useRecoveryCode($user, $code))->toBeTrue()
        ->and(app(TwoFactor::class)->useRecoveryCode($user, $code))->toBeFalse();
});

it('activates only after a valid code', function () {
    $user = User::factory()->create(['password' => 'password-lama']);

    $this->actingAs($user)->post(route('profile.2fa.enable'), ['current_password' => 'password-lama']);
    expect($user->refresh()->two_factor_confirmed_at)->toBeNull();

    $code = app(Google2FA::class)->getCurrentOtp($user->two_factor_secret);
    $this->actingAs($user)->post(route('profile.2fa.confirm'), ['code' => $code])
        ->assertSessionHas('recovery_codes');

    expect($user->refresh()->two_factor_confirmed_at)->not->toBeNull();
});
