<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;

test('inactive users cannot log in and see a deactivated account message', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'is_active' => false,
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'email' => EnsureUserIsActive::INACTIVE_MESSAGE,
    ]);
});

test('active users can log in', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'is_active' => true,
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('a user deactivated mid-session is logged out on the next request', function () {
    $user = User::factory()->create(['is_active' => true]);

    $this->actingAs($user);
    $this->get(route('dashboard'))->assertOk();

    $user->update(['is_active' => false]);

    $this->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'email' => EnsureUserIsActive::INACTIVE_MESSAGE,
        ]);

    $this->assertGuest();
});

test('inactive users cannot log in with a passkey', function () {
    $user = User::factory()->create(['is_active' => false]);

    $passkey = new Passkey;
    $passkey->setRelation('user', $user);

    expect(Passkeys::allowsLogin(request(), $passkey))->toBeFalse();
});
