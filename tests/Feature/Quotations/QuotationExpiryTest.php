<?php

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-30 17:30:00', 'UTC'));
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function expiryQuotation(User $owner, array $attributes = []): Quotation
{
    static $sequence = 3000;
    $sequence++;

    return Quotation::factory()->create([
        'created_by' => $owner->id,
        'quotation_number' => sprintf('QT/2026/12/%04d', $sequence),
        'quotation_date' => '2026-12-01',
        'valid_until' => '2026-12-30',
        ...$attributes,
    ]);
}

test('command expires only sent quotations with valid_until before today in WIB', function () {
    $owner = User::factory()->create();

    $expired = expiryQuotation($owner, [
        'status' => QuotationStatus::Sent,
        'valid_until' => '2026-12-30',
    ]);
    $today = expiryQuotation($owner, [
        'status' => QuotationStatus::Sent,
        'valid_until' => '2026-12-31',
    ]);
    $tomorrow = expiryQuotation($owner, [
        'status' => QuotationStatus::Sent,
        'valid_until' => '2027-01-01',
    ]);
    $others = [];

    foreach ([
        QuotationStatus::Draft,
        QuotationStatus::Submitted,
        QuotationStatus::Approved,
        QuotationStatus::Rejected,
        QuotationStatus::Accepted,
        QuotationStatus::Declined,
        QuotationStatus::Expired,
    ] as $status) {
        $others[] = expiryQuotation($owner, [
            'status' => $status,
            'valid_until' => '2026-12-01',
        ]);
    }

    $this->artisan('quotations:expire')->assertSuccessful();

    $expired->refresh();
    $log = $expired->logs()->sole();

    expect($expired->status)->toBe(QuotationStatus::Expired)
        ->and($log->action)->toBe('expired')
        ->and($log->from_status)->toBe('sent')
        ->and($log->to_status)->toBe('expired')
        ->and($log->notes)->toBeNull()
        ->and($log->user_id)->toBeNull()
        ->and($log->ip_address)->toBeNull()
        ->and($today->fresh()->status)->toBe(QuotationStatus::Sent)
        ->and($today->fresh()->logs()->count())->toBe(0)
        ->and($tomorrow->fresh()->status)->toBe(QuotationStatus::Sent)
        ->and($tomorrow->fresh()->logs()->count())->toBe(0);

    foreach ($others as $quotation) {
        expect($quotation->fresh()->status)->toBe($quotation->status)
            ->and($quotation->fresh()->logs()->count())->toBe(0);
    }
});

test('expire command is idempotent', function () {
    $owner = User::factory()->create();
    $quotation = expiryQuotation($owner, [
        'status' => QuotationStatus::Sent,
        'valid_until' => '2026-12-30',
    ]);

    $this->artisan('quotations:expire')->assertSuccessful();
    $this->artisan('quotations:expire')->assertSuccessful();

    expect($quotation->fresh()->status)->toBe(QuotationStatus::Expired)
        ->and($quotation->logs()->count())->toBe(1);
});

test('expire command is registered on the daily WIB scheduler', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'quotations:expire'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 0 * * *')
        ->and($event->timezone)->toBe('Asia/Jakarta');
});
