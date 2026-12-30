<?php

namespace App\Policies;

use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;

class QuotationPolicy
{
    /**
     * Determine if the user can browse quotations.
     */
    public function viewAny(User $user): bool
    {
        return $this->viewAll($user) || $user->checkPermissionTo('quotations.view.own');
    }

    /**
     * Determine if the user can view every quotation regardless of creator.
     */
    public function viewAll(User $user): bool
    {
        return $user->checkPermissionTo('quotations.view.all');
    }

    /**
     * Determine if the user can view the quotation.
     */
    public function view(User $user, Quotation $quotation): bool
    {
        if ($this->viewAll($user)) {
            return true;
        }

        return $user->checkPermissionTo('quotations.view.own')
            && $quotation->created_by === $user->id;
    }

    /**
     * Determine if the user can create quotations.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyPermission(['quotations.manage.own', 'quotations.manage.all']);
    }

    /**
     * Determine if the user can edit the quotation draft.
     */
    public function update(User $user, Quotation $quotation): bool
    {
        return $quotation->status === QuotationStatus::Draft
            && $quotation->is_latest
            && $this->ownsOrManagesAll($user, $quotation)
            && $user->hasAnyPermission(['quotations.manage.own', 'quotations.manage.all']);
    }

    /**
     * Determine if the user can submit the quotation to a manager.
     */
    public function submit(User $user, Quotation $quotation): bool
    {
        return $quotation->status === QuotationStatus::Draft
            && $quotation->is_latest
            && $user->hasPermissionTo('quotations.submit')
            && $this->ownsOrManagesAll($user, $quotation);
    }

    /**
     * Determine if the user can approve the quotation (single-tier MVP).
     */
    public function approve(User $user, Quotation $quotation): bool
    {
        return $quotation->status === QuotationStatus::Submitted
            && $user->hasPermissionTo('quotations.approve');
    }

    /**
     * Determine if the user can create a revision of the quotation.
     */
    public function revise(User $user, Quotation $quotation): bool
    {
        return in_array($quotation->status, [
            QuotationStatus::Rejected,
            QuotationStatus::Approved,
            QuotationStatus::Sent,
            QuotationStatus::Expired,
        ], true)
            && $quotation->is_latest
            && $user->hasPermissionTo('quotations.revise')
            && $this->ownsOrManagesAll($user, $quotation);
    }

    /**
     * Determine if the user can export the quotation to PDF.
     */
    public function export(User $user, Quotation $quotation): bool
    {
        return in_array($quotation->status, [
            QuotationStatus::Approved,
            QuotationStatus::Sent,
        ], true)
            && $user->hasPermissionTo('quotations.export')
            && $this->view($user, $quotation);
    }

    /**
     * Determine if the user can mark the approved quotation as sent.
     */
    public function send(User $user, Quotation $quotation): bool
    {
        return $quotation->status === QuotationStatus::Approved
            && $quotation->is_latest
            && $user->hasAnyPermission(['quotations.manage.own', 'quotations.manage.all'])
            && $this->ownsOrManagesAll($user, $quotation);
    }

    /**
     * Determine if the user can mark the quotation as accepted or declined.
     */
    public function close(User $user, Quotation $quotation): bool
    {
        return $quotation->status === QuotationStatus::Sent
            && $quotation->is_latest
            && $user->hasPermissionTo('quotations.close')
            && $this->ownsOrManagesAll($user, $quotation);
    }

    /**
     * Whether the user owns the quotation or may manage every quotation.
     */
    protected function ownsOrManagesAll(User $user, Quotation $quotation): bool
    {
        return $user->hasPermissionTo('quotations.manage.all')
            || $quotation->created_by === $user->id;
    }
}
