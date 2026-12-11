<?php

namespace App\Policies;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;

class QuotationPolicy
{
    /**
     * Determine if the user can view the quotation.
     */
    public function view(User $user, Quotation $quotation): bool
    {
        return $this->canAccessQuotation($user, $quotation);
    }

    /**
     * Determine if the user can create quotations.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole([
            'sales_executive', 'sales_manager', 'admin', 'director', 'finance', 'sales_admin',
        ]);
    }

    /**
     * Determine if the user can update the quotation.
     */
    public function update(User $user, Quotation $quotation): bool
    {
        return $this->canAccessQuotation($user, $quotation);
    }

    /**
     * Determine if the user can submit the quotation.
     */
    public function submit(User $user, Quotation $quotation): bool
    {
        return $user->hasRole('sales_executive') ||
            ($user->hasRole('sales_manager') && $quotation->status === QuotationStatus::Draft);
    }

    /**
     * Determine if the user can approve the quotation.
     */
    public function approve(User $user, Quotation $quotation): bool
    {
        return $user->hasAnyRole(['sales_manager', 'admin', 'director']) &&
            $quotation->status === QuotationStatus::Submitted;
    }

    /**
     * Determine if the user can revise the quotation.
     */
    public function revise(User $user, Quotation $quotation): bool
    {
        return $user->hasAnyRole(['sales_executive', 'sales_manager']) &&
            in_array($quotation->status, [
                QuotationStatus::Rejected,
                QuotationStatus::Approved,
                QuotationStatus::Sent,
                QuotationStatus::Expired,
            ], true);
    }

    /**
     * Determine if the user can close the quotation.
     */
    public function close(User $user, Quotation $quotation): bool
    {
        return $user->hasAnyRole(['admin', 'director']) &&
            $quotation->status !== QuotationStatus::Draft;
    }

    /**
     * Check if user can access the quotation based on role ownership.
     */
    protected function canAccessQuotation(User $user, Quotation $quotation): bool
    {
        // Sales Executive can only view quotations they created.
        if ($user->hasRole('sales_executive')) {
            return $quotation->created_by === $user->id;
        }

        // Sales Manager, Admin, Director, Finance can view all.
        if ($user->hasAnyRole(['sales_manager', 'admin', 'director', 'finance'])) {
            return true;
        }

        // Sales Admin can only view drafts they created.
        if ($user->hasRole('sales_admin')) {
            return $quotation->status === QuotationStatus::Draft &&
                $quotation->created_by === $user->id;
        }

        return false;
    }
}
