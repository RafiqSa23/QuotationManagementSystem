<?php

use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\DocumentSequence;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function revisionActor(string $role): User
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
function revisionQuotation(User $owner, array $attributes = []): Quotation
{
    static $sequence = 2000;
    $sequence++;

    return Quotation::factory()->create([
        'created_by' => $owner->id,
        'quotation_number' => sprintf('QT/2026/12/%04d', $sequence),
        'quotation_date' => '2026-12-20',
        'valid_until' => '2027-01-19',
        'payment_terms' => 'Net 45',
        'terms_and_conditions' => 'Syarat sumber.',
        'rejection_reason' => null,
        'subtotal' => '1.0000',
        'discount_type' => 'percentage',
        'discount_value' => '10.0000',
        'discount_amount' => '1.0000',
        'dpp_amount' => '1.0000',
        'tax_rate' => '11.00',
        'tax_amount' => '1.0000',
        'grand_total' => '1.0000',
        ...$attributes,
    ]);
}

function revisionAddItems(Quotation $quotation): void
{
    QuotationItem::factory()->create([
        'quotation_id' => $quotation->id,
        'product_id' => null,
        'sort_order' => 1,
        'item_name' => 'Jasa',
        'description' => 'Deskripsi snapshot',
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
        'product_id' => null,
        'sort_order' => 2,
        'item_name' => 'Ongkir',
        'description' => null,
        'unit' => 'paket',
        'quantity' => '1.00',
        'unit_price' => '100000.0000',
        'discount_type' => 'fixed',
        'discount_value' => '0.0000',
        'discount_amount' => '1.0000',
        'is_taxable' => false,
        'line_total' => '1.0000',
    ]);
}

test('owner can revise a quotation from every allowed status with copied header, snapshots, recalculated totals, archive flag, and log', function (QuotationStatus $status) {
    $owner = revisionActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);
    $source = revisionQuotation($owner, [
        'customer_id' => $customer->id,
        'quotation_number' => 'QT/2026/12/0001',
        'status' => $status,
        'rejection_reason' => $status === QuotationStatus::Rejected ? 'Harga tinggi' : null,
    ]);
    revisionAddItems($source);

    $this->actingAs($owner)
        ->post(route('quotations.revise', $source))
        ->assertRedirect();

    $revision = Quotation::query()->where('parent_quotation_id', $source->id)->sole();
    $items = $revision->items()->orderBy('sort_order')->get();
    $log = $revision->logs()->sole();
    $source->refresh();

    expect($revision->uuid)->not->toBe($source->uuid)
        ->and($revision->quotation_number)->toBe('QT/2026/12/0001-Rev1')
        ->and($revision->status)->toBe(QuotationStatus::Draft)
        ->and($revision->is_latest)->toBeTrue()
        ->and($revision->revision_number)->toBe(1)
        ->and($revision->root_quotation_id)->toBe($source->id)
        ->and($revision->parent_quotation_id)->toBe($source->id)
        ->and($revision->created_by)->toBe($owner->id)
        ->and($revision->customer_id)->toBe($customer->id)
        ->and($revision->quotation_date->toDateString())->toBe('2026-12-20')
        ->and($revision->valid_until->toDateString())->toBe('2027-01-19')
        ->and($revision->payment_terms)->toBe('Net 45')
        ->and($revision->terms_and_conditions)->toBe('Syarat sumber.')
        ->and($revision->discount_type)->toBe('percentage')
        ->and($revision->discount_value)->toBe('10.0000')
        ->and($revision->tax_rate)->toBe('11.00')
        ->and($revision->rejection_reason)->toBeNull()
        ->and($revision->subtotal)->toBe('1050000.0000')
        ->and($revision->discount_amount)->toBe('105000.0000')
        ->and($revision->dpp_amount)->toBe('855000.0000')
        ->and($revision->tax_amount)->toBe('94050.0000')
        ->and($revision->grand_total)->toBe('1039050.0000')
        ->and($items)->toHaveCount(2)
        ->and($items[0]->item_name)->toBe('Jasa')
        ->and($items[0]->description)->toBe('Deskripsi snapshot')
        ->and($items[0]->quantity)->toBe('2.00')
        ->and($items[0]->unit_price)->toBe('500000.0000')
        ->and($items[0]->discount_type)->toBe('fixed')
        ->and($items[0]->discount_value)->toBe('50000.0000')
        ->and($items[0]->discount_amount)->toBe('50000.0000')
        ->and($items[0]->is_taxable)->toBeTrue()
        ->and($items[0]->line_total)->toBe('950000.0000')
        ->and($items[1]->item_name)->toBe('Ongkir')
        ->and($items[1]->is_taxable)->toBeFalse()
        ->and($items[1]->line_total)->toBe('100000.0000')
        ->and($source->is_latest)->toBeFalse()
        ->and($source->status)->toBe($status)
        ->and($source->logs()->count())->toBe(0)
        ->and($log->action)->toBe('revised')
        ->and($log->from_status)->toBe($status->value)
        ->and($log->to_status)->toBe('draft')
        ->and($log->notes)->toBeNull()
        ->and($log->user_id)->toBe($owner->id)
        ->and($log->ip_address)->toBe('127.0.0.1')
        ->and(DocumentSequence::query()->count())->toBe(0);
})->with([
    QuotationStatus::Rejected,
    QuotationStatus::Approved,
    QuotationStatus::Sent,
    QuotationStatus::Expired,
]);

test('allowed roles can revise a latest quotation and archived quotations cannot be revised, edited, or submitted', function (string $role, bool $owns) {
    $actor = revisionActor($role);
    $owner = $owns ? $actor : revisionActor('sales_executive');
    $source = revisionQuotation($owner, [
        'status' => QuotationStatus::Approved,
        'quotation_number' => 'QT/2026/12/0101',
    ]);
    revisionAddItems($source);

    $response = $this->actingAs($actor)
        ->post(route('quotations.revise', $source));

    $revision = Quotation::query()->where('parent_quotation_id', $source->id)->sole();

    $response
        ->assertRedirect(route('quotations.edit', $revision))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Revisi Quotation berhasil dibuat.']);

    expect($revision->created_by)->toBe($actor->id)
        ->and($revision->quotation_number)->toBe('QT/2026/12/0101-Rev1')
        ->and($source->fresh()->is_latest)->toBeFalse()
        ->and($source->fresh()->status)->toBe(QuotationStatus::Approved);

    $this->actingAs($actor)
        ->get(route('quotations.edit', $source))
        ->assertForbidden();
    $this->actingAs($actor)
        ->put(route('quotations.update', $source), [])
        ->assertForbidden();
    $this->actingAs($actor)
        ->post(route('quotations.submit', $source))
        ->assertForbidden();
    $this->actingAs($actor)
        ->post(route('quotations.revise', $source))
        ->assertForbidden();

    expect(Quotation::query()->where('parent_quotation_id', $source->id)->count())->toBe(1)
        ->and($source->fresh()->status)->toBe(QuotationStatus::Approved)
        ->and($source->fresh()->is_latest)->toBeFalse();
})->with([
    ['sales_executive', true],
    ['sales_admin', true],
    ['sales_manager', false],
    ['admin', false],
]);

test('other roles and other owners cannot revise, and owners cannot revise draft or submitted quotations', function (string $role, bool $owns) {
    $actor = revisionActor($role);
    $owner = $owns ? $actor : revisionActor('sales_executive');
    $source = revisionQuotation($owner, [
        'status' => QuotationStatus::Approved,
    ]);
    revisionAddItems($source);

    $this->actingAs($actor)
        ->post(route('quotations.revise', $source))
        ->assertForbidden();

    expect(Quotation::query()->count())->toBe(1)
        ->and($source->fresh()->is_latest)->toBeTrue()
        ->and($source->fresh()->logs()->count())->toBe(0);
})->with([
    ['sales_executive', false],
    ['sales_admin', false],
    ['director', false],
    ['finance', false],
    ['no-role', false],
]);

test('owners cannot revise draft or submitted quotations', function (QuotationStatus $status) {
    $owner = revisionActor('sales_executive');
    $source = revisionQuotation($owner, [
        'status' => $status,
        'quotation_number' => 'QT/2026/12/0201',
    ]);
    revisionAddItems($source);

    $this->actingAs($owner)
        ->post(route('quotations.revise', $source))
        ->assertForbidden();

    expect(Quotation::query()->count())->toBe(1)
        ->and($source->fresh()->status)->toBe($status)
        ->and($source->fresh()->is_latest)->toBeTrue()
        ->and($source->fresh()->logs()->count())->toBe(0)
        ->and(DocumentSequence::query()->count())->toBe(0);
})->with([
    QuotationStatus::Draft,
    QuotationStatus::Submitted,
]);

test('consecutive revisions increment the root suffix without touching document sequences', function () {
    $owner = revisionActor('sales_executive');
    $root = revisionQuotation($owner, [
        'status' => QuotationStatus::Approved,
        'quotation_number' => 'QT/2026/12/0200',
    ]);
    revisionAddItems($root);

    $this->actingAs($owner)
        ->post(route('quotations.revise', $root))
        ->assertRedirect();

    $rev1 = Quotation::query()->where('parent_quotation_id', $root->id)->sole();
    $rev1->update(['status' => QuotationStatus::Approved]);

    $this->actingAs($owner)
        ->post(route('quotations.revise', $rev1))
        ->assertRedirect();

    $rev2 = Quotation::query()->where('parent_quotation_id', $rev1->id)->sole();

    expect($rev2->quotation_number)->toBe('QT/2026/12/0200-Rev2')
        ->and($rev2->revision_number)->toBe(2)
        ->and($rev2->root_quotation_id)->toBe($root->id)
        ->and($rev2->parent_quotation_id)->toBe($rev1->id)
        ->and($rev2->is_latest)->toBeTrue()
        ->and($rev2->status)->toBe(QuotationStatus::Draft)
        ->and($rev2->logs()->sole()->action)->toBe('revised')
        ->and($rev2->logs()->sole()->from_status)->toBe('approved')
        ->and($rev1->fresh()->is_latest)->toBeFalse()
        ->and($root->fresh()->is_latest)->toBeFalse()
        ->and(DocumentSequence::query()->count())->toBe(0);
});

test('allowed actors can clone a viewable quotation into a new draft with a generated number', function (string $role, bool $owns) {
    $actor = revisionActor($role);
    $owner = $owns ? $actor : revisionActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);
    $source = revisionQuotation($owner, [
        'customer_id' => $customer->id,
        'quotation_number' => 'QT/2026/11/0001',
        'status' => QuotationStatus::Sent,
        'is_latest' => true,
        'rejection_reason' => 'Alasan lama',
    ]);
    revisionAddItems($source);

    $response = $this->actingAs($actor)
        ->post(route('quotations.clone', $source), [
            'quotation_date' => '2026-12-25',
        ]);

    $clone = Quotation::query()->where('id', '!=', $source->id)->sole();

    $response
        ->assertRedirect(route('quotations.show', $clone))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Quotation berhasil di-clone.']);

    $items = $clone->items()->orderBy('sort_order')->get();
    $log = $clone->logs()->sole();

    expect($clone->uuid)->not->toBe($source->uuid)
        ->and($clone->quotation_number)->toBe('QT/2026/12/0001')
        ->and($clone->status)->toBe(QuotationStatus::Draft)
        ->and($clone->revision_number)->toBe(0)
        ->and($clone->root_quotation_id)->toBeNull()
        ->and($clone->parent_quotation_id)->toBeNull()
        ->and($clone->is_latest)->toBeTrue()
        ->and($clone->created_by)->toBe($actor->id)
        ->and($clone->customer_id)->toBe($customer->id)
        ->and($clone->quotation_date->toDateString())->toBe('2026-12-25')
        ->and($clone->valid_until->toDateString())->toBe('2027-01-19')
        ->and($clone->payment_terms)->toBe('Net 45')
        ->and($clone->terms_and_conditions)->toBe('Syarat sumber.')
        ->and($clone->discount_type)->toBe('percentage')
        ->and($clone->discount_value)->toBe('10.0000')
        ->and($clone->tax_rate)->toBe('11.00')
        ->and($clone->rejection_reason)->toBeNull()
        ->and($clone->subtotal)->toBe('1050000.0000')
        ->and($clone->discount_amount)->toBe('105000.0000')
        ->and($clone->dpp_amount)->toBe('855000.0000')
        ->and($clone->tax_amount)->toBe('94050.0000')
        ->and($clone->grand_total)->toBe('1039050.0000')
        ->and($items)->toHaveCount(2)
        ->and($items[0]->item_name)->toBe('Jasa')
        ->and($items[0]->discount_amount)->toBe('50000.0000')
        ->and($items[0]->line_total)->toBe('950000.0000')
        ->and($items[1]->item_name)->toBe('Ongkir')
        ->and($items[1]->line_total)->toBe('100000.0000')
        ->and($log->action)->toBe('cloned')
        ->and($log->from_status)->toBeNull()
        ->and($log->to_status)->toBe('draft')
        ->and($log->notes)->toBeNull()
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->ip_address)->toBe('127.0.0.1')
        ->and($source->fresh()->status)->toBe(QuotationStatus::Sent)
        ->and($source->fresh()->is_latest)->toBeTrue()
        ->and($source->fresh()->logs()->count())->toBe(0)
        ->and(DocumentSequence::query()->where('prefix', 'QT')->where('year', 2026)->where('month', 12)->value('last_sequence'))->toBe(1);
})->with([
    ['sales_executive', true],
    ['sales_admin', true],
    ['sales_manager', false],
    ['admin', false],
]);

test('clone can switch to a viewable customer and rejects unauthorized actors or customers', function () {
    $owner = revisionActor('sales_executive');
    $otherOwner = revisionActor('sales_executive');
    $ownCustomer = Customer::factory()->create(['sales_owner_id' => $owner->id]);
    $secondCustomer = Customer::factory()->create(['sales_owner_id' => $owner->id]);
    $foreignCustomer = Customer::factory()->create(['sales_owner_id' => $otherOwner->id]);
    $source = revisionQuotation($owner, [
        'customer_id' => $ownCustomer->id,
        'status' => QuotationStatus::Approved,
        'quotation_number' => 'QT/2026/12/0300',
    ]);
    revisionAddItems($source);

    $this->actingAs($owner)
        ->post(route('quotations.clone', $source), [
            'customer_id' => $secondCustomer->id,
            'quotation_date' => '2026-12-26',
        ])
        ->assertRedirect();

    $clone = Quotation::query()->where('id', '!=', $source->id)->sole();

    expect($clone->customer_id)->toBe($secondCustomer->id)
        ->and($clone->quotation_date->toDateString())->toBe('2026-12-26');

    $this->actingAs($owner)
        ->post(route('quotations.clone', $source), [
            'customer_id' => $foreignCustomer->id,
        ])
        ->assertSessionHasErrors('customer_id');

    $otherQuotation = revisionQuotation($otherOwner, [
        'status' => QuotationStatus::Approved,
        'quotation_number' => 'QT/2026/12/0301',
    ]);

    $this->actingAs($owner)
        ->post(route('quotations.clone', $otherQuotation))
        ->assertForbidden();

    foreach (['director', 'finance', 'no-role'] as $role) {
        $this->actingAs(revisionActor($role))
            ->post(route('quotations.clone', $source))
            ->assertForbidden();
    }

    expect(Quotation::query()->count())->toBe(3);
});

test('revision chain only includes quotations visible to the viewer', function () {
    $owner = revisionActor('sales_executive');
    $manager = revisionActor('sales_manager');
    $source = revisionQuotation($owner, [
        'status' => QuotationStatus::Approved,
        'quotation_number' => 'QT/2026/12/0450',
    ]);
    revisionAddItems($source);

    $this->actingAs($manager)
        ->post(route('quotations.revise', $source))
        ->assertRedirect();

    $revision = Quotation::query()->where('parent_quotation_id', $source->id)->sole();

    $this->actingAs($owner)
        ->get(route('quotations.show', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('quotation.revision_chain', 1)
            ->where('quotation.revision_chain.0.uuid', $source->uuid)
            ->where('quotation.revision_chain.0.is_latest', false)
        );

    $this->actingAs($manager)
        ->get(route('quotations.show', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('quotation.revision_chain', 2)
            ->where('quotation.revision_chain.0.uuid', $source->uuid)
            ->where('quotation.revision_chain.1.uuid', $revision->uuid)
        );
});

test('clone rejects a source customer the actor may no longer view', function () {
    $owner = revisionActor('sales_executive');
    $otherOwner = revisionActor('sales_executive');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);
    $source = revisionQuotation($owner, [
        'customer_id' => $customer->id,
        'status' => QuotationStatus::Approved,
        'quotation_number' => 'QT/2026/12/0460',
    ]);
    $customer->update(['sales_owner_id' => $otherOwner->id]);

    $this->actingAs($owner)
        ->post(route('quotations.clone', $source))
        ->assertSessionHasErrors('customer_id');

    expect(Quotation::query()->count())->toBe(1)
        ->and(DocumentSequence::query()->count())->toBe(0);
});

test('detail and list expose revision and clone flags, revision markers, and the revision chain', function () {
    $owner = revisionActor('sales_executive');
    $manager = revisionActor('sales_manager');
    $customer = Customer::factory()->create(['sales_owner_id' => $owner->id]);
    $source = revisionQuotation($owner, [
        'customer_id' => $customer->id,
        'status' => QuotationStatus::Approved,
        'quotation_number' => 'QT/2026/12/0400',
    ]);
    revisionAddItems($source);

    $this->actingAs($owner)
        ->get(route('quotations.show', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canRevise', true)
            ->where('canClone', true)
            ->where('quotation.revision_number', 0)
            ->where('quotation.is_latest', true)
            ->has('quotation.revision_chain', 1)
            ->where('quotation.revision_chain.0.uuid', $source->uuid)
        );

    $this->actingAs($owner)
        ->post(route('quotations.revise', $source))
        ->assertRedirect();

    $revision = Quotation::query()->where('parent_quotation_id', $source->id)->sole();

    $this->actingAs($owner)
        ->get(route('quotations.show', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canRevise', false)
            ->where('canClone', true)
            ->where('quotation.is_latest', false)
            ->has('quotation.revision_chain', 2)
            ->where('quotation.revision_chain.0.uuid', $source->uuid)
            ->where('quotation.revision_chain.0.is_latest', false)
            ->where('quotation.revision_chain.1.uuid', $revision->uuid)
            ->where('quotation.revision_chain.1.quotation_number', 'QT/2026/12/0400-Rev1')
            ->where('quotation.revision_chain.1.is_latest', true)
        );

    $this->actingAs($owner)
        ->get(route('quotations.show', $revision))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canRevise', false)
            ->where('canClone', true)
            ->where('quotation.revision_number', 1)
            ->where('quotation.is_latest', true)
            ->where('quotation.root_quotation.uuid', $source->uuid)
            ->where('quotation.parent_quotation.uuid', $source->uuid)
        );

    $this->actingAs($manager)
        ->get(route('quotations.show', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canRevise', false)
            ->where('canClone', true)
        );

    $this->actingAs(revisionActor('director'))
        ->get(route('quotations.show', $source))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canRevise', false)
            ->where('canClone', false)
        );

    $latest = revisionQuotation($manager, [
        'customer_id' => $customer->id,
        'status' => QuotationStatus::Approved,
        'quotation_number' => 'QT/2026/12/0401',
    ]);

    $this->actingAs($manager)
        ->get(route('quotations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('quotations', 3)
            ->where('quotations.0.uuid', $latest->uuid)
            ->where('quotations.0.canRevise', true)
            ->where('quotations.0.canClone', true)
            ->where('quotations.0.revision_number', 0)
            ->where('quotations.0.is_latest', true)
            ->where('quotations.1.uuid', $revision->uuid)
            ->where('quotations.1.canRevise', false)
            ->where('quotations.1.canClone', true)
            ->where('quotations.1.revision_number', 1)
            ->where('quotations.2.uuid', $source->uuid)
            ->where('quotations.2.canRevise', false)
            ->where('quotations.2.canClone', true)
            ->where('quotations.2.is_latest', false)
        );
});
