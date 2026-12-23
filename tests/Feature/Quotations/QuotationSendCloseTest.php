<?php

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function deliveryActor(string $role): User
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
function deliveryQuotation(User $owner, array $attributes = []): Quotation
{
    static $sequence = 1000;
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

test('allowed actors can send an approved quotation and write the sent log', function () {
    foreach ([
        ['sales_executive', true],
        ['sales_admin', true],
        ['sales_manager', false],
        ['admin', false],
    ] as [$role, $owns]) {
        $actor = deliveryActor($role);
        $owner = $owns ? $actor : deliveryActor('sales_executive');
        $quotation = deliveryQuotation($owner, [
            'status' => QuotationStatus::Approved,
        ]);

        $this->actingAs($actor)
            ->post(route('quotations.send', $quotation))
            ->assertRedirect(route('quotations.show', $quotation))
            ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Quotation berhasil ditandai terkirim.']);

        $quotation->refresh();
        $log = $quotation->logs()->sole();

        expect($quotation->status)->toBe(QuotationStatus::Sent)
            ->and($quotation->sent_at)->not->toBeNull()
            ->and($quotation->accepted_at)->toBeNull()
            ->and($log->action)->toBe('sent')
            ->and($log->from_status)->toBe('approved')
            ->and($log->to_status)->toBe('sent')
            ->and($log->notes)->toBeNull()
            ->and($log->user_id)->toBe($actor->id)
            ->and($log->ip_address)->toBe('127.0.0.1');
    }
});

test('unauthorized actors cannot send an approved quotation', function () {
    foreach ([
        ['sales_executive', false],
        ['sales_admin', false],
        ['director', false],
        ['finance', false],
        ['no-role', false],
    ] as [$role, $owns]) {
        $actor = deliveryActor($role);
        $owner = $owns ? $actor : deliveryActor('sales_executive');
        $quotation = deliveryQuotation($owner, [
            'status' => QuotationStatus::Approved,
        ]);

        $this->actingAs($actor)
            ->post(route('quotations.send', $quotation))
            ->assertForbidden();

        $quotation->refresh();

        expect($quotation->status)->toBe(QuotationStatus::Approved)
            ->and($quotation->sent_at)->toBeNull()
            ->and($quotation->logs()->count())->toBe(0);
    }
});

test('send is rejected for every status other than approved without changing data or logs', function () {
    $owner = deliveryActor('sales_executive');

    foreach ([
        QuotationStatus::Draft,
        QuotationStatus::Submitted,
        QuotationStatus::Rejected,
        QuotationStatus::Sent,
        QuotationStatus::Accepted,
        QuotationStatus::Declined,
        QuotationStatus::Expired,
    ] as $status) {
        $quotation = deliveryQuotation($owner, ['status' => $status]);

        $this->actingAs($owner)
            ->post(route('quotations.send', $quotation))
            ->assertForbidden();

        $quotation->refresh();

        expect($quotation->status)->toBe($status)
            ->and($quotation->sent_at)->toBeNull()
            ->and($quotation->logs()->count())->toBe(0);
    }
});

test('allowed actors can close a sent quotation as accepted or declined and set accepted_at only for accepted', function () {
    foreach ([
        ['accept', QuotationStatus::Accepted, true],
        ['decline', QuotationStatus::Declined, false],
    ] as [$action, $expectedStatus, $fillsAcceptedAt]) {
        foreach ([
            ['sales_executive', true],
            ['sales_manager', false],
            ['admin', false],
        ] as [$role, $owns]) {
            $actor = deliveryActor($role);
            $owner = $owns ? $actor : deliveryActor('sales_executive');
            $quotation = deliveryQuotation($owner, [
                'status' => QuotationStatus::Sent,
            ]);

            $this->actingAs($actor)
                ->post(route("quotations.{$action}", $quotation))
                ->assertRedirect(route('quotations.show', $quotation))
                ->assertInertiaFlash('toast', [
                    'type' => 'success',
                    'message' => $expectedStatus === QuotationStatus::Accepted
                        ? 'Quotation berhasil ditandai diterima.'
                        : 'Quotation berhasil ditandai ditolak.',
                ]);

            $quotation->refresh();
            $log = $quotation->logs()->sole();

            expect($quotation->status)->toBe($expectedStatus)
                ->and($quotation->accepted_at !== null)->toBe($fillsAcceptedAt)
                ->and($log->action)->toBe($expectedStatus->value)
                ->and($log->from_status)->toBe('sent')
                ->and($log->to_status)->toBe($expectedStatus->value)
                ->and($log->notes)->toBeNull()
                ->and($log->user_id)->toBe($actor->id)
                ->and($log->ip_address)->toBe('127.0.0.1');
        }
    }
});

test('unauthorized actors cannot close a sent quotation', function () {
    foreach ([
        ['sales_executive', false],
        ['sales_admin', true],
        ['director', false],
        ['finance', false],
        ['no-role', false],
    ] as [$role, $owns]) {
        $actor = deliveryActor($role);
        $owner = $owns ? $actor : deliveryActor('sales_executive');
        $quotation = deliveryQuotation($owner, [
            'status' => QuotationStatus::Sent,
        ]);

        foreach (['accept', 'decline'] as $action) {
            $this->actingAs($actor)
                ->post(route("quotations.{$action}", $quotation))
                ->assertForbidden();
        }

        $quotation->refresh();

        expect($quotation->status)->toBe(QuotationStatus::Sent)
            ->and($quotation->accepted_at)->toBeNull()
            ->and($quotation->logs()->count())->toBe(0);
    }
});

test('close is rejected for every status other than sent without changing data or logs', function () {
    $owner = deliveryActor('sales_executive');

    foreach ([
        QuotationStatus::Draft,
        QuotationStatus::Submitted,
        QuotationStatus::Approved,
        QuotationStatus::Rejected,
        QuotationStatus::Accepted,
        QuotationStatus::Declined,
        QuotationStatus::Expired,
    ] as $status) {
        $quotation = deliveryQuotation($owner, ['status' => $status]);

        foreach (['accept', 'decline'] as $action) {
            $this->actingAs($owner)
                ->post(route("quotations.{$action}", $quotation))
                ->assertForbidden();
        }

        $quotation->refresh();

        expect($quotation->status)->toBe($status)
            ->and($quotation->accepted_at)->toBeNull()
            ->and($quotation->logs()->count())->toBe(0);
    }
});

test('archived quotations cannot be sent or closed', function () {
    $actor = deliveryActor('sales_executive');
    $archivedApproved = deliveryQuotation($actor, [
        'status' => QuotationStatus::Approved,
        'is_latest' => false,
    ]);
    $archivedSent = deliveryQuotation($actor, [
        'status' => QuotationStatus::Sent,
        'is_latest' => false,
    ]);

    $this->actingAs($actor)
        ->post(route('quotations.send', $archivedApproved))
        ->assertForbidden();

    foreach (['accept', 'decline'] as $action) {
        $this->actingAs($actor)
            ->post(route("quotations.{$action}", $archivedSent))
            ->assertForbidden();
    }

    $archivedApproved->refresh();
    $archivedSent->refresh();

    expect($archivedApproved->status)->toBe(QuotationStatus::Approved)
        ->and($archivedApproved->sent_at)->toBeNull()
        ->and($archivedApproved->logs()->count())->toBe(0)
        ->and($archivedSent->status)->toBe(QuotationStatus::Sent)
        ->and($archivedSent->accepted_at)->toBeNull()
        ->and($archivedSent->logs()->count())->toBe(0);
});

test('detail page exposes send and close action flags and logs sent and accepted transitions', function () {
    $owner = deliveryActor('sales_executive');
    $manager = deliveryActor('sales_manager');
    $director = deliveryActor('director');
    $salesAdmin = deliveryActor('sales_admin');
    $approved = deliveryQuotation($owner, [
        'status' => QuotationStatus::Approved,
    ]);

    $this->actingAs($owner)
        ->get(route('quotations.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSend', true)
            ->where('canClose', false)
        );

    $this->actingAs($director)
        ->get(route('quotations.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSend', false)
            ->where('canClose', false)
        );

    $this->actingAs($owner)
        ->post(route('quotations.send', $approved))
        ->assertRedirect(route('quotations.show', $approved));

    $this->actingAs($owner)
        ->get(route('quotations.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSend', false)
            ->where('canClose', true)
            ->has('quotation.logs', 1)
            ->where('quotation.logs.0.action', 'sent')
            ->where('quotation.logs.0.from_status', 'approved')
            ->where('quotation.logs.0.to_status', 'sent')
            ->where('quotation.logs.0.user_name', $owner->name)
        );

    $this->actingAs($manager)
        ->get(route('quotations.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('canClose', true));

    $salesAdminSent = deliveryQuotation($salesAdmin, [
        'status' => QuotationStatus::Sent,
    ]);

    $this->actingAs($salesAdmin)
        ->get(route('quotations.show', $salesAdminSent))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSend', false)
            ->where('canClose', false)
        );

    $this->actingAs($owner)
        ->post(route('quotations.accept', $approved))
        ->assertRedirect(route('quotations.show', $approved));

    $this->actingAs($owner)
        ->get(route('quotations.show', $approved))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canSend', false)
            ->where('canClose', false)
            ->has('quotation.logs', 2)
            ->where('quotation.logs.1.action', 'accepted')
            ->where('quotation.logs.1.from_status', 'sent')
            ->where('quotation.logs.1.to_status', 'accepted')
            ->where('quotation.logs.1.user_name', $owner->name)
        );
});
