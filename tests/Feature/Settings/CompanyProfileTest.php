<?php

use App\Models\CompanyProfile;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    Storage::fake('public');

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

test('admin uploads a logo and replacing it removes the old file', function () {
    $first = UploadedFile::fake()->image('first.png');

    $this->actingAs($this->admin)
        ->patch(route('company-profile.update'), [
            'name' => 'PT Contoh',
            'code' => 'KREV',
            'address' => 'Jl. Contoh No. 1',
            'phone' => '+62 21 0000 0000',
            'email' => 'info@example.test',
            'default_tax_rate' => 11,
            'logo' => $first,
        ])
        ->assertRedirect(route('company-profile.edit'));

    $oldPath = $this->profile->fresh()->logo_path;

    expect($oldPath)->not->toBeNull();
    Storage::disk('public')->assertExists($oldPath);

    $this->actingAs($this->admin)
        ->patch(route('company-profile.update'), [
            'name' => 'PT Contoh',
            'code' => 'KREV',
            'address' => 'Jl. Contoh No. 1',
            'phone' => '+62 21 0000 0000',
            'email' => 'info@example.test',
            'default_tax_rate' => 11,
            'logo' => UploadedFile::fake()->image('second.png'),
        ])
        ->assertRedirect(route('company-profile.edit'));

    $newPath = $this->profile->fresh()->logo_path;

    expect($newPath)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);
});

test('admin can remove the logo', function () {
    $path = UploadedFile::fake()->image('logo.png')->store('logos', 'public');
    $this->profile->update(['logo_path' => $path]);

    $this->actingAs($this->admin)
        ->delete(route('company-profile.logo.destroy'))
        ->assertRedirect(route('company-profile.edit'));

    expect($this->profile->fresh()->logo_path)->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('logo must be an image within the size limit', function () {
    $this->actingAs($this->admin)
        ->patch(route('company-profile.update'), [
            'name' => 'PT Contoh',
            'code' => 'KREV',
            'address' => 'Jl. Contoh No. 1',
            'phone' => '+62 21 0000 0000',
            'email' => 'info@example.test',
            'default_tax_rate' => 11,
            'logo' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('logo');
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

    $this->actingAs($member)
        ->delete(route('company-profile.logo.destroy'))
        ->assertForbidden();
});
