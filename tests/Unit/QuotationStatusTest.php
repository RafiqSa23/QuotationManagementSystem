<?php

use App\Enums\QuotationStatus;

dataset('allowed transitions', [
    ['draft', 'submitted'],
    ['submitted', 'approved'],
    ['submitted', 'rejected'],
    ['approved', 'sent'],
    ['approved', 'draft'],
    ['rejected', 'draft'],
    ['sent', 'accepted'],
    ['sent', 'declined'],
    ['sent', 'expired'],
    ['sent', 'draft'],
    ['expired', 'draft'],
]);

it('allows the documented transitions', function (string $from, string $to) {
    expect(QuotationStatus::from($from)->canTransitionTo(QuotationStatus::from($to)))->toBeTrue();
})->with('allowed transitions');

it('rejects transitions outside the documented table', function (string $from, string $to) {
    expect(QuotationStatus::from($from)->canTransitionTo(QuotationStatus::from($to)))->toBeFalse();
})->with([
    ['draft', 'approved'],
    ['draft', 'sent'],
    ['submitted', 'draft'],
    ['submitted', 'sent'],
    ['approved', 'accepted'],
    ['rejected', 'submitted'],
    ['sent', 'approved'],
    ['expired', 'sent'],
]);

it('refuses to leave a terminal status', function (QuotationStatus $status) {
    foreach (QuotationStatus::cases() as $target) {
        expect($status->canTransitionTo($target))->toBeFalse();
    }
})->with([QuotationStatus::Accepted, QuotationStatus::Declined]);

it('lets expired documents be revised, and nothing else', function () {
    foreach (QuotationStatus::cases() as $target) {
        expect(QuotationStatus::Expired->canTransitionTo($target))
            ->toBe($target === QuotationStatus::Draft);
    }
});

it('exposes a display label for all eight statuses', function () {
    expect(QuotationStatus::cases())->toHaveCount(8)
        ->and(QuotationStatus::Draft->label())->toBe('Draft');
});
