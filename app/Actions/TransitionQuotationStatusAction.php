<?php

namespace App\Actions;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransitionQuotationStatusAction
{
    /**
     * Move a quotation to an allowed status and record the transition log atomically.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function execute(
        Quotation $quotation,
        QuotationStatus $toStatus,
        ?User $actor = null,
        ?string $notes = null,
        array $attributes = [],
        ?string $ipAddress = null,
    ): Quotation {
        return DB::transaction(function () use (
            $quotation,
            $toStatus,
            $actor,
            $notes,
            $attributes,
            $ipAddress,
        ) {
            $locked = Quotation::query()
                ->whereKey($quotation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $fromStatus = $locked->status;

            abort_unless(
                $fromStatus->canTransitionTo($toStatus),
                403,
                'Transisi status quotation tidak diizinkan.',
            );

            $statusAttributes = match ($toStatus) {
                QuotationStatus::Submitted => [
                    'submitted_at' => now(),
                ],
                QuotationStatus::Approved => [
                    'approved_by' => $actor?->id,
                    'approved_at' => now(),
                    'rejection_reason' => null,
                ],
                QuotationStatus::Rejected => [
                    'approved_by' => null,
                    'approved_at' => null,
                    'rejection_reason' => $notes,
                ],
                QuotationStatus::Sent => [
                    'sent_at' => now(),
                ],
                QuotationStatus::Accepted => [
                    'accepted_at' => now(),
                ],
                QuotationStatus::Declined => [
                    'accepted_at' => null,
                ],
                default => [],
            };

            $locked->update([
                ...$attributes,
                ...$statusAttributes,
                'status' => $toStatus,
            ]);

            $locked->logs()->create([
                'user_id' => $actor?->id,
                'action' => $toStatus->value,
                'from_status' => $fromStatus->value,
                'to_status' => $toStatus->value,
                'notes' => $notes,
                'ip_address' => $ipAddress,
            ]);

            return $locked;
        });
    }
}
