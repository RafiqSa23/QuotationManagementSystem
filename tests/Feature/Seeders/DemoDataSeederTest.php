<?php

use App\Enums\QuotationStatus;
use App\Models\CompanyProfile;
use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\Storage;

it('seeds complete, idempotent demo data for manual verification', function () {
    Storage::fake('public');

    $this->seed(DemoDataSeeder::class);
    $this->seed(DemoDataSeeder::class);

    expect(User::query()->where('email', 'sales.executive@example.test')->value('is_active'))->toBeTrue()
        ->and(User::query()->where('email', 'inactive.sales@example.test')->value('is_active'))->toBeFalse()
        ->and(CompanyProfile::query()->find(1)?->logo_path)->toBe('logos/demo-logo.png');

    Storage::disk('public')->assertExists('logos/demo-logo.png');

    $statuses = Quotation::query()
        ->pluck('status')
        ->map(fn (QuotationStatus $status) => $status->value)
        ->unique()
        ->sort()
        ->values()
        ->all();

    expect($statuses)->toBe([
        'accepted',
        'approved',
        'declined',
        'draft',
        'expired',
        'rejected',
        'sent',
        'submitted',
    ])
        ->and(Quotation::query()->count())->toBe(13)
        ->and(Quotation::query()->where('status', QuotationStatus::Draft)->count())->toBe(3)
        ->and(Quotation::query()->where('status', QuotationStatus::Approved)->count())->toBe(4)
        ->and(Quotation::query()->where('revision_number', 2)->where('is_latest', true)->where('status', QuotationStatus::Draft)->exists())->toBeTrue()
        ->and(Quotation::query()->where('revision_number', 0)->where('is_latest', false)->where('status', QuotationStatus::Approved)->exists())->toBeTrue()
        ->and(Quotation::query()->where('quotation_number', 'like', '%-Rev1')->where('is_latest', false)->where('status', QuotationStatus::Approved)->exists())->toBeTrue()
        ->and(Quotation::query()->has('items', '>=', 35)->where('status', QuotationStatus::Approved)->exists())->toBeTrue()
        ->and(Quotation::query()->where('status', QuotationStatus::Expired)->first()?->logs()->where('action', 'expired')->whereNull('user_id')->exists())->toBeTrue();
});
