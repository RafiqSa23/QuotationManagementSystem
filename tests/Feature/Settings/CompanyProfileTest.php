<?php

use App\Models\CompanyProfile;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->profile = CompanyProfile::create([
        'name' => 'PT Contoh',
        'code' => 'KREV',
        'address' => 'Jl. Contoh No. 1',
        'phone' => '+62 21 0000 0000',
        'email' => 'info@example.test',
        'default_tax_rate' => 11.00,
    ]);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

test('admin sees the current company profile', function () {
    $this->actingAs($this->admin)
        ->get(route('company-profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/company-profile')
            ->where('profile.name', 'PT Contoh')
            ->where('profile.address', 'Jl. Contoh No. 1')
        );
});

test('admin updates the single company profile row', function () {
    $this->actingAs($this->admin)
        ->patch(route('company-profile.update'), [
            'name' => 'PT Baru',
            'code' => 'KREV',
            'address' => 'Jl. Baru No. 2',
            'phone' => '+62 21 1111 1111',
            'email' => 'info@example.test',
            'default_tax_rate' => 12,
        ])
        ->assertRedirect(route('company-profile.edit'));

    expect(CompanyProfile::count())->toBe(1)
        ->and($this->profile->fresh())
        ->name->toBe('PT Baru')
        ->address->toBe('Jl. Baru No. 2')
        ->default_tax_rate->toBe('12.00');
});

test('tax rate outside 0 to 100 is rejected', function () {
    $this->actingAs($this->admin)
        ->patch(route('company-profile.update'), [
            'name' => 'PT Contoh',
            'code' => 'KREV',
            'address' => 'Jl. Contoh No. 1',
            'phone' => '+62 21 0000 0000',
            'email' => 'info@example.test',
            'default_tax_rate' => 150,
        ])
        ->assertSessionHasErrors('default_tax_rate');
});

test('non-admin cannot view or update the company profile', function () {
    $member = User::factory()->create();
    $member->assignRole('sales_executive');

    $this->actingAs($member)
        ->get(route('company-profile.edit'))
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('company-profile.update'), [])
        ->assertForbidden();
});
