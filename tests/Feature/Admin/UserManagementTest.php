<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

test('admin sees the user list with name, email, role and active status', function () {
    $member = User::factory()->create(['name' => 'Member One', 'email' => 'member@qms.test']);
    $member->assignRole('sales_executive');

    $this->actingAs($this->admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->has('users', 2)
            ->has('roles')
            ->where('users', fn ($users) => collect($users)->contains(
                fn ($user) => $user['email'] === 'member@qms.test'
                    && $user['role'] === 'sales_executive'
                    && $user['is_active'] === true,
            )),
        );
});

test('admin can create a user with exactly one role', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), [
            'name' => 'New Person',
            'email' => 'new@qms.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'role' => 'sales_manager',
        ])
        ->assertRedirect(route('users.index'));

    $user = User::where('email', 'new@qms.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->is_active)->toBeTrue()
        ->and($user->hasRole('sales_manager'))->toBeTrue()
        ->and($user->getRoleNames())->toHaveCount(1);
});

test('admin can update a user name, email and role', function () {
    $user = User::factory()->create();
    $user->assignRole('sales_executive');

    $this->actingAs($this->admin)
        ->patch(route('users.update', $user), [
            'name' => 'Renamed Person',
            'email' => 'renamed@qms.test',
            'role' => 'finance',
        ])
        ->assertRedirect(route('users.index'));

    $user->refresh();

    expect($user->name)->toBe('Renamed Person')
        ->and($user->email)->toBe('renamed@qms.test')
        ->and($user->hasRole('finance'))->toBeTrue()
        ->and($user->getRoleNames())->toHaveCount(1);
});

test('admin can deactivate and reactivate a user', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)
        ->patch(route('users.status', $user), ['is_active' => false])
        ->assertRedirect(route('users.index'));

    expect($user->refresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)
        ->patch(route('users.status', $user), ['is_active' => true])
        ->assertRedirect(route('users.index'));

    expect($user->refresh()->is_active)->toBeTrue();
});

test('admin can reset another user password', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)
        ->patch(route('users.password', $user), [
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])
        ->assertRedirect(route('users.index'));

    expect(Hash::check('brand-new-password', $user->refresh()->password))->toBeTrue();
});

test('admin cannot deactivate their own account when another admin remains', function () {
    $other = User::factory()->create();
    $other->assignRole('admin');

    $this->actingAs($this->admin)
        ->patch(route('users.status', $this->admin), ['is_active' => false])
        ->assertSessionHasErrors(['is_active' => 'You cannot deactivate your own account.']);

    expect($this->admin->refresh()->is_active)->toBeTrue();
});

test('the last active admin cannot be deactivated', function () {
    // $this->admin is the only active admin.
    $this->actingAs($this->admin)
        ->patch(route('users.status', $this->admin), ['is_active' => false])
        ->assertSessionHasErrors(['is_active' => 'You cannot deactivate the last active Admin.']);

    expect($this->admin->refresh()->is_active)->toBeTrue();
});

test('an admin can be deactivated while another active admin remains', function () {
    $other = User::factory()->create();
    $other->assignRole('admin');

    $this->actingAs($this->admin)
        ->patch(route('users.status', $other), ['is_active' => false])
        ->assertSessionHasNoErrors();

    expect($other->refresh()->is_active)->toBeFalse();
});

test('the last active admin cannot be demoted to another role', function () {
    $this->actingAs($this->admin)
        ->patch(route('users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'finance',
        ])
        ->assertSessionHasErrors(['role' => 'You cannot remove the last active Admin.']);

    expect($this->admin->refresh()->hasRole('admin'))->toBeTrue();
});

test('an admin can be demoted while another active admin remains', function () {
    $other = User::factory()->create();
    $other->assignRole('admin');

    $this->actingAs($this->admin)
        ->patch(route('users.update', $other), [
            'name' => $other->name,
            'email' => $other->email,
            'role' => 'finance',
        ])
        ->assertSessionHasNoErrors();

    expect($other->refresh()->hasRole('finance'))->toBeTrue();
});

test('changing a user email keeps the account verified', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole('sales_executive');

    $this->actingAs($this->admin)
        ->patch(route('users.update', $user), [
            'name' => $user->name,
            'email' => 'updated@qms.test',
            'role' => 'sales_executive',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('non-admin users are forbidden from every management route', function () {
    $member = User::factory()->create();
    $member->assignRole('sales_manager');
    $target = User::factory()->create();

    $this->actingAs($member)->get(route('users.index'))->assertForbidden();
    $this->actingAs($member)->post(route('users.store'), [])->assertForbidden();
    $this->actingAs($member)->patch(route('users.update', $target), [])->assertForbidden();
    $this->actingAs($member)->patch(route('users.status', $target), [])->assertForbidden();
    $this->actingAs($member)->patch(route('users.password', $target), [])->assertForbidden();
});

test('the admin menu flag is only shared with admins', function () {
    $this->actingAs($this->admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.canManageUsers', true));

    $member = User::factory()->create();
    $member->assignRole('sales_executive');

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.canManageUsers', false));
});

test('user management validates unique email, password length and role', function () {
    User::factory()->create(['email' => 'taken@qms.test']);

    $this->actingAs($this->admin)
        ->post(route('users.store'), [
            'name' => 'Bad Input',
            'email' => 'taken@qms.test',
            'password' => 'short',
            'password_confirmation' => 'short',
            'role' => 'not-a-role',
        ])
        ->assertSessionHasErrors(['email', 'password', 'role']);
});
