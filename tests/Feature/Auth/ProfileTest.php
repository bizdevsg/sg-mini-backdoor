<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('lets every role see its profile and change its own password', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role, 'password' => 'password-lama']);

    $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee($user->email);

    $this->actingAs($user)->put(route('profile.password'), [
        'current_password' => 'password-lama',
        'password' => 'password-baru',
        'password_confirmation' => 'password-baru',
    ])->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();

    expect(Hash::check('password-baru', $user->refresh()->password))->toBeTrue();
})->with(UserRole::cases());

it('rejects a wrong current password', function () {
    $user = User::factory()->create(['password' => 'password-lama']);

    $this->actingAs($user)->put(route('profile.password'), [
        'current_password' => 'salah-banget',
        'password' => 'password-baru',
        'password_confirmation' => 'password-baru',
    ])->assertSessionHasErrors('current_password');

    expect(Hash::check('password-lama', $user->refresh()->password))->toBeTrue();
});

it('updates the name without a password but never the role', function () {
    $user = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($user)->put(route('profile.update'), [
        'name' => 'Nama Baru',
        'email' => $user->email,
        'role' => UserRole::Superadmin->value,
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->name)->toBe('Nama Baru')
        ->and($user->role)->toBe(UserRole::Admin);
});

it('requires the password to change the email', function () {
    $user = User::factory()->create(['password' => 'password-lama']);
    $data = ['name' => $user->name, 'email' => 'baru-'.$user->id.'@example.test'];

    $this->actingAs($user)->put(route('profile.update'), $data)
        ->assertSessionHasErrorsIn('updateProfile', 'current_password');

    $this->actingAs($user)->put(route('profile.update'), $data + ['current_password' => 'password-lama'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe($data['email']);
});

it('requires login', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));
});
