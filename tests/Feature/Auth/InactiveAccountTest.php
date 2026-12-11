<?php

use App\Models\User;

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
        'email' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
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
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
