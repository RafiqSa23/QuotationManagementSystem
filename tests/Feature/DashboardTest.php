<?php

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('sales roles only see summary and workspace for their own quotations', function () {
    $this->seed(RolePermissionSeeder::class);

    $owner = User::factory()->create();
    $owner->assignRole('sales_executive');
    $other = User::factory()->create();
    $other->assignRole('sales_executive');
    $customer = Customer::factory()->create();

    $draft = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $owner->id,
        'quotation_number' => 'QT/2026/12/0001',
        'status' => QuotationStatus::Draft,
        'grand_total' => '1000000.0000',
    ]);
    $sent = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $owner->id,
        'quotation_number' => 'QT/2026/12/0002',
        'status' => QuotationStatus::Sent,
        'grand_total' => '2000000.0000',
    ]);
    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $other->id,
        'quotation_number' => 'QT/2026/12/0003',
        'status' => QuotationStatus::Submitted,
        'grand_total' => '5000000.0000',
    ]);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('roleLabel', 'Sales Executive')
            ->where('summary.total_quotations', 2)
            ->where('summary.draft', 1)
            ->where('summary.submitted', 0)
            ->where('summary.sent', 1)
            ->where('summary.pipeline_value', '2000000.0000')
            ->where('workspace.title', 'Perlu ditindaklanjuti')
            ->where('workspace.total', 2)
            ->has('workspace.items', 2)
            ->where('recent.0.quotation_number', $sent->quotation_number)
            ->where('recent.1.quotation_number', $draft->quotation_number)
            ->has('recent', 2)
        );
});

test('manager workspace shows all quotations with the approval queue', function () {
    $this->seed(RolePermissionSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole('sales_manager');
    $executive = User::factory()->create();
    $executive->assignRole('sales_executive');
    $customer = Customer::factory()->create(['company_name' => 'PT Contoh Jaya']);

    $submitted = Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $executive->id,
        'quotation_number' => 'QT/2026/12/0010',
        'status' => QuotationStatus::Submitted,
        'grand_total' => '3000000.0000',
    ]);
    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $executive->id,
        'quotation_number' => 'QT/2026/12/0011',
        'status' => QuotationStatus::Draft,
        'grand_total' => '1000000.0000',
    ]);
    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $executive->id,
        'quotation_number' => 'QT/2026/12/0012',
        'status' => QuotationStatus::Approved,
        'grand_total' => '2000000.0000',
    ]);

    $this->actingAs($manager)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('roleLabel', 'Sales Manager')
            ->where('summary.total_quotations', 3)
            ->where('summary.submitted', 1)
            ->where('workspace.title', 'Antrean approval')
            ->where('workspace.total', 1)
            ->has('workspace.items', 1)
            ->where('workspace.items.0.uuid', $submitted->uuid)
            ->where('workspace.items.0.customer_name', 'PT Contoh Jaya')
            ->where('workspace.items.0.status', 'submitted')
            ->has('recent', 3)
        );
});

test('director and finance workspace lists quotations ready to export', function (string $role) {
    $this->seed(RolePermissionSeeder::class);

    $viewer = User::factory()->create();
    $viewer->assignRole($role);
    $executive = User::factory()->create();
    $executive->assignRole('sales_executive');
    $customer = Customer::factory()->create();

    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $executive->id,
        'quotation_number' => 'QT/2026/12/0020',
        'status' => QuotationStatus::Approved,
    ]);
    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $executive->id,
        'quotation_number' => 'QT/2026/12/0021',
        'status' => QuotationStatus::Sent,
    ]);
    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $executive->id,
        'quotation_number' => 'QT/2026/12/0022',
        'status' => QuotationStatus::Draft,
    ]);

    $this->actingAs($viewer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('roleLabel', $role === 'director' ? 'Director' : 'Finance')
            ->where('workspace.title', 'Siap diekspor')
            ->where('workspace.total', 2)
            ->has('workspace.items', 2)
            ->has('recent', 3)
        );
})->with(['director', 'finance']);

test('admin workspace includes approval queue and team account summary', function () {
    $this->seed(RolePermissionSeeder::class);

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    User::factory()->count(2)->create();
    User::factory()->create(['is_active' => false]);
    $customer = Customer::factory()->create([
        'sales_owner_id' => $admin->id,
    ]);

    Quotation::factory()->create([
        'customer_id' => $customer->id,
        'created_by' => $admin->id,
        'status' => QuotationStatus::Submitted,
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('summary.users_active', 3)
            ->where('summary.users_inactive', 1)
            ->where('workspace.total', 1)
        );
});
