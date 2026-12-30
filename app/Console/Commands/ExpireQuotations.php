<?php

namespace App\Console\Commands;

use App\Actions\TransitionQuotationStatusAction;
use App\Enums\QuotationStatus;
use App\Models\Quotation;
use Illuminate\Console\Command;

class ExpireQuotations extends Command
{
    protected $signature = 'quotations:expire';

    protected $description = 'Mark sent quotations past valid_until as expired (WIB)';

    public function handle(TransitionQuotationStatusAction $transitions): int
    {
        $today = now('Asia/Jakarta')->toDateString();

        Quotation::query()
            ->where('status', QuotationStatus::Sent->value)
            ->whereDate('valid_until', '<', $today)
            ->lazyById()
            ->each(function (Quotation $quotation) use ($transitions) {
                $transitions->execute(
                    $quotation,
                    QuotationStatus::Expired,
                    null,
                    null,
                    [],
                    null,
                );
            });

        return self::SUCCESS;
    }
}
