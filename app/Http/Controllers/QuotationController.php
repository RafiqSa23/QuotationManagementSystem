<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use App\Models\QuotationItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    /**
     * List quotations the signed-in user is allowed to see.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Quotation::class);

        $user = $request->user();

        $quotations = Quotation::query()
            ->with('customer')
            ->when(
                ! $user->can('viewAll', Quotation::class),
                fn ($query) => $query->where('created_by', $user->id),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Quotation $quotation) => [
                'uuid' => $quotation->uuid,
                'quotation_number' => $quotation->quotation_number,
                'customer' => [
                    'company_name' => $quotation->customer?->company_name,
                ],
                'quotation_date' => $quotation->quotation_date->toDateString(),
                'status' => $quotation->status->value,
                'status_label' => $quotation->status->label(),
                'grand_total' => $quotation->grand_total,
            ])
            ->values();

        return Inertia::render('quotations/index', [
            'quotations' => $quotations,
        ]);
    }

    /**
     * Show a read-only quotation with its snapshot items and stored totals.
     */
    public function show(Quotation $quotation): Response
    {
        Gate::authorize('view', $quotation);

        $quotation->load([
            'customer',
            'items' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
        ]);

        return Inertia::render('quotations/show', [
            'quotation' => [
                'uuid' => $quotation->uuid,
                'quotation_number' => $quotation->quotation_number,
                'status' => $quotation->status->value,
                'status_label' => $quotation->status->label(),
                'quotation_date' => $quotation->quotation_date->toDateString(),
                'valid_until' => $quotation->valid_until->toDateString(),
                'payment_terms' => $quotation->payment_terms,
                'terms_and_conditions' => $quotation->terms_and_conditions,
                'customer' => [
                    'company_name' => $quotation->customer?->company_name,
                    'pic_name' => $quotation->customer?->pic_name,
                    'pic_title' => $quotation->customer?->pic_title,
                    'email' => $quotation->customer?->email,
                    'phone' => $quotation->customer?->phone,
                    'npwp' => $quotation->customer?->npwp,
                    'billing_address' => $quotation->customer?->billing_address,
                ],
                'subtotal' => $quotation->subtotal,
                'discount_type' => $quotation->discount_type,
                'discount_value' => $quotation->discount_value,
                'discount_amount' => $quotation->discount_amount,
                'dpp_amount' => $quotation->dpp_amount,
                'tax_rate' => $quotation->tax_rate,
                'tax_amount' => $quotation->tax_amount,
                'grand_total' => $quotation->grand_total,
                'items' => $quotation->items->map(fn (QuotationItem $item) => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'sort_order' => $item->sort_order,
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'unit' => $item->unit,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_type' => $item->discount_type,
                    'discount_value' => $item->discount_value,
                    'discount_amount' => $item->discount_amount,
                    'is_taxable' => $item->is_taxable,
                    'line_total' => $item->line_total,
                ])->values(),
            ],
        ]);
    }
}
