<?php

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function lifecycleActor(string $role): User
{
    $user = User::factory()->create();

    if ($role !== 'no-role') {
        $user->assignRole($role);
    }

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function lifecycleDraft(User $owner, array $attributes = []): Quotation
{
    static $sequence = 0;
    $sequence++;

    return Quotation::factory()->create([
        'created_by' => $owner->id,
        'quotation_number' => sprintf('QT/2026/12/%04d', $sequence),
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
        'subtotal' => '1000000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'dpp_amount' => '1000000.0000',
        'tax_rate' => '11.00',
        'tax_amount' => '110000.0000',
        'grand_total' => '1110000.0000',
        ...$attributes,
    ]);
}

/**
 * @return array<string, mixed>
 */
function lifecycleRejectPayload(string $reason = 'Harga terlalu tinggi'): array
{
    return ['rejection_reason' => $reason];
}

test('allowed actors submit a latest draft, recalculate stored totals, and write the submitted log', function (string $role, bool $owns) {
    $actor = lifecycleActor($role);
    $owner = $owns ? $actor : lifecycleActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);
    $quotation = lifecycleDraft($owner, [
        'customer_id' => $customer->id,
        'subtotal' => '1.0000',
        'discount_type' => 'percentage',
        'discount_value' => '10.0000',
        'discount_amount' => '1.0000',
        'dpp_amount' => '1.0000',
        'tax_rate' => '11.00',
        'tax_amount' => '1.0000',
        'grand_total' => '1.0000',
    ]);

    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'sort_order' => 1,
        'item_name' => 'Jasa',
        'unit' => 'paket',
        'quantity' => '2.00',
        'unit_price' => '500000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '50000.0000',
        'discount_amount' => '1.0000',
        'is_taxable' => true,
        'line_total' => '1.0000',
    ]);
    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'sort_order' => 2,
        'item_name' => 'Ongkir',
        'unit' => 'paket',
        'quantity' => '1.00',
        'unit_price' => '100000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '0.0000',
        'is_taxable' => false,
        'line_total' => '1.0000',
    ]);

    $this->actingAs($actor)
        ->post(route('quotations.submit', $quotation))
        ->assertRedirect(route('quotations.show', $quotation));

    $quotation->refresh();
    $items = $quotation->items()->orderBy('sort_order')->get();
    $log = $quotation->logs()->sole();

    expect($quotation->status)->toBe(QuotationStatus::Submitted)
        ->and($quotation->submitted_at)->not->toBeNull()
        ->and($quotation->subtotal)->toBe('1050000.0000')
        ->and($quotation->discount_amount)->toBe('105000.0000')
        ->and($quotation->dpp_amount)->toBe('855000.0000')
        ->and($quotation->tax_amount)->toBe('94050.0000')
        ->and($quotation->grand_total)->toBe('1039050.0000')
        ->and($items[0]->discount_amount)->toBe('50000.0000')
        ->and($items[0]->line_total)->toBe('950000.0000')
        ->and($items[1]->discount_amount)->toBe('0.0000')
        ->and($items[1]->line_total)->toBe('100000.0000')
        ->and($log->action)->toBe('submitted')
        ->and($log->from_status)->toBe('draft')
        ->and($log->to_status)->toBe('submitted')
        ->and($log->notes)->toBeNull()
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->ip_address)->toBe('127.0.0.1');
})->with([
    ['sales_executive', true],
    ['sales_admin', true],
    ['sales_manager', false],
    ['admin', false],
]);

test('archived quotations cannot be edited or submitted', function (string $role, bool $owns) {
    $actor = lifecycleActor($role);
    $owner = $owns ? $actor : lifecycleActor('sales_executive');
    $quotation = lifecycleDraft($owner, ['is_latest' => false]);
    $originalUpdatedAt = $quotation->updated_at?->toDateTimeString();

    $this->actingAs($actor)
        ->get(route('quotations.edit', $quotation))
        ->assertForbidden();

    $this->actingAs($actor)
        ->put(route('quotations.update', $quotation), [])
        ->assertForbidden();

    $this->actingAs($actor)
        ->post(route('quotations.submit', $quotation))
        ->assertForbidden();

    $this->actingAs($actor)
        ->get(route('quotations.show', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canUpdate', false)
            ->where('canSubmit', false)
            ->where('canApprove', false)
        );

    $quotation->refresh();

    expect($quotation->status)->toBe(QuotationStatus::Draft)
        ->and($quotation->submitted_at)->toBeNull()
        ->and($quotation->updated_at?->toDateTimeString())->toBe($originalUpdatedAt)
        ->and($quotation->logs()->count())->toBe(0);
})->with([
    ['sales_executive', true],
    ['sales_manager', false],
    ['admin', false],
]);

test('unauthorized users and non-draft submissions are rejected without changing data or logs', function () {
    $owner = lifecycleActor('sales_executive');
    $quotation = lifecycleDraft($owner);

    $forbiddenActors = [
        User::factory()->create(),
        lifecycleActor('sales_executive'),
        lifecycleActor('sales_admin'),
        lifecycleActor('director'),
        lifecycleActor('finance'),
    ];

    foreach ($forbiddenActors as $actor) {
        $this->actingAs($actor)
            ->post(route('quotations.submit', $quotation))
            ->assertForbidden();
    }

    $quotation->refresh();

    expect($quotation->status)->toBe(QuotationStatus::Draft)
        ->and($quotation->submitted_at)->toBeNull()
        ->and($quotation->logs()->count())->toBe(0);

    foreach ([
        QuotationStatus::Submitted,
        QuotationStatus::Approved,
        QuotationStatus::Rejected,
        QuotationStatus::Sent,
        QuotationStatus::Accepted,
        QuotationStatus::Declined,
        QuotationStatus::Expired,
    ] as $status) {
        $existing = lifecycleDraft($owner, ['status' => $status]);

        $this->actingAs($owner)
            ->post(route('quotations.submit', $existing))
            ->assertForbidden();

        $existing->refresh();

        expect($existing->status)->toBe($status)
            ->and($existing->logs()->count())->toBe(0);
    }
});

test('manager and admin can approve a submitted quotation and log the approver', function (string $role) {
    $owner = lifecycleActor('sales_executive');
    $actor = lifecycleActor($role);
    $quotation = lifecycleDraft($owner, ['status' => QuotationStatus::Submitted]);

    $this->actingAs($actor)
        ->post(route('quotations.approve', $quotation))
        ->assertRedirect(route('quotations.show', $quotation));

    $quotation->refresh();
    $log = $quotation->logs()->sole();

    expect($quotation->status)->toBe(QuotationStatus::Approved)
        ->and($quotation->approved_by)->toBe($actor->id)
        ->and($quotation->approved_at)->not->toBeNull()
        ->and($quotation->rejection_reason)->toBeNull()
        ->and($log->action)->toBe('approved')
        ->and($log->from_status)->toBe('submitted')
        ->and($log->to_status)->toBe('approved')
        ->and($log->notes)->toBeNull()
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->ip_address)->toBe('127.0.0.1');
})->with(['sales_manager', 'admin']);

test('other roles cannot approve submitted quotations', function (string $role, bool $owns) {
    $actor = lifecycleActor($role);
    $owner = $owns ? $actor : lifecycleActor('sales_executive');
    $quotation = lifecycleDraft($owner, ['status' => QuotationStatus::Submitted]);

    $this->actingAs($actor)
        ->post(route('quotations.approve', $quotation))
        ->assertForbidden();

    $quotation->refresh();

    expect($quotation->status)->toBe(QuotationStatus::Submitted)
        ->and($quotation->approved_by)->toBeNull()
        ->and($quotation->approved_at)->toBeNull()
        ->and($quotation->logs()->count())->toBe(0);
})->with([
    ['sales_executive', true],
    ['sales_admin', true],
    ['director', false],
    ['finance', false],
    ['no-role', false],
]);

test('manager and admin can reject a submitted quotation with a reason', function (string $role) {
    $owner = lifecycleActor('sales_executive');
    $actor = lifecycleActor($role);
    $quotation = lifecycleDraft($owner, ['status' => QuotationStatus::Submitted]);

    $this->actingAs($actor)
        ->post(route('quotations.reject', $quotation), lifecycleRejectPayload())
        ->assertRedirect(route('quotations.show', $quotation));

    $quotation->refresh();
    $log = $quotation->logs()->sole();

    expect($quotation->status)->toBe(QuotationStatus::Rejected)
        ->and($quotation->rejection_reason)->toBe('Harga terlalu tinggi')
        ->and($quotation->approved_by)->toBeNull()
        ->and($quotation->approved_at)->toBeNull()
        ->and($log->action)->toBe('rejected')
        ->and($log->from_status)->toBe('submitted')
        ->and($log->to_status)->toBe('rejected')
        ->and($log->notes)->toBe('Harga terlalu tinggi')
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->ip_address)->toBe('127.0.0.1');
})->with(['sales_manager', 'admin']);

test('reject requires a rejection reason', function (array $payload) {
    $actor = lifecycleActor('sales_manager');
    $quotation = lifecycleDraft(lifecycleActor('sales_executive'), [
        'status' => QuotationStatus::Submitted,
    ]);

    $this->actingAs($actor)
        ->post(route('quotations.reject', $quotation), $payload)
        ->assertSessionHasErrors('rejection_reason');

    $quotation->refresh();

    expect($quotation->status)->toBe(QuotationStatus::Submitted)
        ->and($quotation->rejection_reason)->toBeNull()
        ->and($quotation->logs()->count())->toBe(0);
})->with([
    [[]],
    [['rejection_reason' => '']],
    [['rejection_reason' => '   ']],
]);

test('other roles cannot reject submitted quotations', function (string $role, bool $owns) {
    $actor = lifecycleActor($role);
    $owner = $owns ? $actor : lifecycleActor('sales_executive');
    $quotation = lifecycleDraft($owner, ['status' => QuotationStatus::Submitted]);

    $this->actingAs($actor)
        ->post(route('quotations.reject', $quotation), lifecycleRejectPayload())
        ->assertForbidden();

    $quotation->refresh();

    expect($quotation->status)->toBe(QuotationStatus::Submitted)
        ->and($quotation->rejection_reason)->toBeNull()
        ->and($quotation->logs()->count())->toBe(0);
})->with([
    ['sales_executive', true],
    ['sales_admin', true],
    ['director', false],
    ['finance', false],
    ['no-role', false],
]);

test('invalid transitions are rejected without changing status or writing logs', function () {
    $owner = lifecycleActor('sales_executive');
    $manager = lifecycleActor('sales_manager');

    $draft = lifecycleDraft($owner);

    $this->actingAs($manager)
        ->post(route('quotations.approve', $draft))
        ->assertForbidden();

    $this->actingAs($manager)
        ->post(route('quotations.reject', $draft), lifecycleRejectPayload())
        ->assertForbidden();

    $draft->refresh();

    expect($draft->status)->toBe(QuotationStatus::Draft)
        ->and($draft->approved_by)->toBeNull()
        ->and($draft->rejection_reason)->toBeNull()
        ->and($draft->logs()->count())->toBe(0);

    foreach ([QuotationStatus::Approved, QuotationStatus::Rejected] as $status) {
        $quotation = lifecycleDraft($owner, ['status' => $status]);

        $this->actingAs($manager)
            ->post(route('quotations.approve', $quotation))
            ->assertForbidden();

        $this->actingAs($manager)
            ->post(route('quotations.reject', $quotation), lifecycleRejectPayload())
            ->assertForbidden();

        $quotation->refresh();

        expect($quotation->status)->toBe($status)
            ->and($quotation->approved_by)->toBeNull()
            ->and($quotation->rejection_reason)->toBeNull()
            ->and($quotation->logs()->count())->toBe(0);
    }
});

test('detail page exposes action permissions and transition log history', function () {
    $owner = lifecycleActor('sales_executive');
    $manager = lifecycleActor('sales_manager');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);

    $this->actingAs($owner)
        ->post(route('quotations.store'), [
            'customer_id' => $customer->id,
            'quotation_date' => '2026-12-20',
            'valid_until' => '2027-01-19',
            'payment_terms' => 'Net 30',
            'terms_and_conditions' => null,
            'items' => [
                [
                    'product_id' => null,
                    'item_name' => 'Jasa',
                    'unit' => 'paket',
                    'quantity' => '1',
                    'unit_price' => '1000000',
                    'is_taxable' => true,
                ],
            ],
        ])
        ->assertRedirect();

    $quotation = Quotation::query()->sole();

    $this->actingAs($owner)
        ->get(route('quotations.show', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canUpdate', true)
            ->where('canSubmit', true)
            ->where('canApprove', false)
            ->has('quotation.logs', 1)
            ->where('quotation.logs.0.action', 'created')
            ->where('quotation.logs.0.user_name', $owner->name)
        );

    $this->actingAs($owner)
        ->post(route('quotations.submit', $quotation))
        ->assertRedirect();

    $this->actingAs($owner)
        ->get(route('quotations.show', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canUpdate', false)
            ->where('canSubmit', false)
            ->where('canApprove', false)
            ->has('quotation.logs', 2)
            ->where('quotation.logs.1.action', 'submitted')
            ->where('quotation.logs.1.from_status', 'draft')
            ->where('quotation.logs.1.to_status', 'submitted')
            ->where('quotation.logs.1.user_name', $owner->name)
            ->where('quotation.logs.1.ip_address', '127.0.0.1')
        );

    $this->actingAs($manager)
        ->get(route('quotations.show', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canUpdate', false)
            ->where('canSubmit', false)
            ->where('canApprove', true)
        );

    $this->actingAs($manager)
        ->post(route('quotations.reject', $quotation), lifecycleRejectPayload('Margin kurang'))
        ->assertRedirect();

    $this->actingAs($manager)
        ->get(route('quotations.show', $quotation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canApprove', false)
            ->has('quotation.logs', 3)
            ->where('quotation.logs.2.action', 'rejected')
            ->where('quotation.logs.2.notes', 'Margin kurang')
            ->where('quotation.logs.2.user_name', $manager->name)
        );
});
