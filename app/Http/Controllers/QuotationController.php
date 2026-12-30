<?php

namespace App\Http\Controllers;

use App\Actions\CloneQuotationAction;
use App\Actions\CreateQuotationRevisionAction;
use App\Actions\TransitionQuotationStatusAction;
use App\Enums\QuotationStatus;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\QuotationLog;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use App\Services\QuotationCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

class QuotationController extends Controller
{
    public function __construct(
        private DocumentNumberGenerator $numbers,
        private QuotationCalculatorService $calculator,
        private TransitionQuotationStatusAction $transitions,
        private CreateQuotationRevisionAction $revisions,
        private CloneQuotationAction $clones,
    ) {}

    /**
     * List quotations the signed-in user is allowed to see.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Quotation::class);

        $user = $request->user();
        $canCreate = $user->can('create', Quotation::class);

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
                'revision_number' => $quotation->revision_number,
                'is_latest' => $quotation->is_latest,
                'canUpdate' => $user->can('update', $quotation),
                'canRevise' => $user->can('revise', $quotation),
                'canClone' => $canCreate && $user->can('view', $quotation),
            ])
            ->values();

        return Inertia::render('quotations/index', [
            'quotations' => $quotations,
            'canCreateQuotations' => Gate::allows('create', Quotation::class),
        ]);
    }

    /**
     * Show the form for a new draft quotation.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Quotation::class);

        $user = $request->user();
        $profile = CompanyProfile::query()->first();

        return Inertia::render('quotations/create', [
            'customers' => $this->customersForForm($user),
            'products' => $this->productsForForm(),
            'defaultTerms' => $profile?->default_terms,
            'taxRate' => $this->numericString($profile instanceof CompanyProfile ? $profile->default_tax_rate : '11.00'),
        ]);
    }

    /**
     * Show the form for editing an existing draft quotation.
     */
    public function edit(Request $request, Quotation $quotation): Response
    {
        Gate::authorize('update', $quotation);

        $quotation->load([
            'items' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
        ]);

        return Inertia::render('quotations/edit', [
            'quotation' => [
                'uuid' => $quotation->uuid,
                'quotation_number' => $quotation->quotation_number,
                'customer_id' => $quotation->customer_id,
                'quotation_date' => $quotation->quotation_date->toDateString(),
                'valid_until' => $quotation->valid_until->toDateString(),
                'payment_terms' => $quotation->payment_terms,
                'terms_and_conditions' => $quotation->terms_and_conditions ?? '',
                'discount_type' => $quotation->discount_type,
                'discount_value' => $quotation->discount_value,
                'items' => $quotation->items->map(fn (QuotationItem $item) => [
                    'product_id' => $item->product_id,
                    'item_name' => $item->item_name,
                    'description' => $item->description ?? '',
                    'unit' => $item->unit,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_type' => $item->discount_type,
                    'discount_value' => $item->discount_value,
                    'is_taxable' => $item->is_taxable,
                ])->values(),
            ],
            'customers' => $this->customersForForm($request->user()),
            'products' => $this->productsForForm(),
            'taxRate' => $this->numericString($quotation->tax_rate),
        ]);
    }

    /**
     * Replace a draft quotation's editable fields and all of its item rows.
     */
    public function update(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('update', $quotation);

        $existingItems = $quotation->items()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $data = $request->validate($this->rules($request, $existingItems));
        $customer = Customer::query()->whereKey($data['customer_id'])->first();

        if (! $customer instanceof Customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'Customer tidak ditemukan.',
            ]);
        }

        if ($request->user()->cannot('view', $customer)) {
            throw ValidationException::withMessages([
                'customer_id' => 'Customer tidak dapat dipilih.',
            ]);
        }

        $taxRate = $this->numericString($quotation->tax_rate);
        $snapshots = $existingItems
            ->filter(fn (QuotationItem $item) => $item->product_id !== null)
            ->keyBy('product_id')
            ->map(fn (QuotationItem $item) => [
                'name' => $item->item_name,
                'description' => $item->description,
                'unit' => $item->unit,
                'base_price' => $item->unit_price,
                'is_taxable' => $item->is_taxable,
            ])
            ->all();
        $resolvedItems = $this->resolveItems($data['items'], $this->productsForItems($data['items']), $snapshots);
        $discountType = (string) ($data['discount_type'] ?? 'fixed');
        $discountValue = $this->numericString($data['discount_value'] ?? '0');
        $calculated = $this->calculator->calculate($resolvedItems, $discountType, $discountValue, $taxRate);
        $preparedItems = [];

        foreach ($resolvedItems as $index => $item) {
            $preparedItems[] = [
                ...$item,
                ...$calculated['items'][$index],
            ];
        }

        DB::transaction(function () use (
            $request,
            $quotation,
            $customer,
            $data,
            $preparedItems,
            $discountType,
            $discountValue,
            $calculated,
        ) {
            $quotation->update([
                'customer_id' => $customer->id,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'],
                'payment_terms' => $data['payment_terms'],
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
                'subtotal' => $calculated['subtotal'],
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $calculated['discount_amount'],
                'dpp_amount' => $calculated['dpp_amount'],
                'tax_amount' => $calculated['tax_amount'],
                'grand_total' => $calculated['grand_total'],
            ]);

            $quotation->items()->delete();

            foreach ($preparedItems as $item) {
                $quotation->items()->create($item);
            }

            $quotation->logs()->create([
                'user_id' => $request->user()->id,
                'action' => 'updated',
                'from_status' => QuotationStatus::Draft->value,
                'to_status' => QuotationStatus::Draft->value,
                'ip_address' => $request->ip(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil diperbarui.']);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Recalculate the draft totals on the server and submit it for approval.
     */
    public function submit(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('submit', $quotation);

        DB::transaction(function () use ($request, $quotation) {
            $locked = Quotation::query()
                ->whereKey($quotation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $items = $locked->items()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
            $calculated = $this->calculator->calculate(
                $this->storedItemsForCalculation($items),
                $locked->discount_type,
                $this->numericString($locked->discount_value),
                $this->numericString($locked->tax_rate),
            );

            foreach ($items as $index => $item) {
                $item->update($calculated['items'][$index]);
            }

            $this->transitions->execute(
                $locked,
                QuotationStatus::Submitted,
                $request->user(),
                null,
                [
                    'subtotal' => $calculated['subtotal'],
                    'discount_amount' => $calculated['discount_amount'],
                    'dpp_amount' => $calculated['dpp_amount'],
                    'tax_amount' => $calculated['tax_amount'],
                    'grand_total' => $calculated['grand_total'],
                ],
                $request->ip(),
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil diajukan.']);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Approve a submitted quotation.
     */
    public function approve(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('approve', $quotation);

        $this->transitions->execute(
            $quotation,
            QuotationStatus::Approved,
            $request->user(),
            null,
            [],
            $request->ip(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil disetujui.']);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Reject a submitted quotation with a required reason.
     */
    public function reject(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('approve', $quotation);

        $data = $request->validate([
            'rejection_reason' => ['required', 'string'],
        ]);

        $this->transitions->execute(
            $quotation,
            QuotationStatus::Rejected,
            $request->user(),
            $data['rejection_reason'],
            [],
            $request->ip(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil ditolak.']);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Mark an approved quotation as sent to the customer.
     */
    public function send(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('send', $quotation);

        $this->transitions->execute(
            $quotation,
            QuotationStatus::Sent,
            $request->user(),
            null,
            [],
            $request->ip(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil ditandai terkirim.']);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Mark a sent quotation as accepted by the customer.
     */
    public function accept(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('close', $quotation);

        $this->transitions->execute(
            $quotation,
            QuotationStatus::Accepted,
            $request->user(),
            null,
            [],
            $request->ip(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil ditandai diterima.']);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Mark a sent quotation as declined by the customer.
     */
    public function decline(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('close', $quotation);

        $this->transitions->execute(
            $quotation,
            QuotationStatus::Declined,
            $request->user(),
            null,
            [],
            $request->ip(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil ditandai ditolak.']);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Create a new draft revision from the latest eligible quotation.
     */
    public function revise(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('revise', $quotation);

        $revision = $this->revisions->execute(
            $quotation,
            $request->user(),
            $request->ip(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Revisi Quotation berhasil dibuat.']);

        return to_route('quotations.edit', $revision);
    }

    /**
     * Clone a visible quotation into a new draft with a fresh document number.
     */
    public function clone(Request $request, Quotation $quotation): RedirectResponse
    {
        Gate::authorize('create', Quotation::class);
        Gate::authorize('view', $quotation);

        $data = $request->validate([
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->whereNull('deleted_at'),
            ],
            'quotation_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $customerId = isset($data['customer_id'])
            ? (int) $data['customer_id']
            : $quotation->customer_id;
        $customer = Customer::query()->find($customerId);

        if (! $customer instanceof Customer || $request->user()->cannot('view', $customer)) {
            throw ValidationException::withMessages([
                'customer_id' => 'Customer tidak dapat dipilih.',
            ]);
        }

        $clone = $this->clones->execute(
            $quotation,
            $request->user(),
            $customer->id,
            $data['quotation_date'] ?? null,
            $request->ip(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil di-clone.']);

        return to_route('quotations.show', $clone);
    }

    /**
     * Store a new draft quotation with an automatic document number.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Quotation::class);

        $data = $request->validate($this->rules($request));
        $customer = Customer::query()->whereKey($data['customer_id'])->first();

        if (! $customer instanceof Customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'Customer tidak ditemukan.',
            ]);
        }

        if ($request->user()->cannot('view', $customer)) {
            throw ValidationException::withMessages([
                'customer_id' => 'Customer tidak dapat dipilih.',
            ]);
        }

        $profile = CompanyProfile::query()->first();
        $taxRate = $this->numericString($profile instanceof CompanyProfile ? $profile->default_tax_rate : '11.00');
        $resolvedItems = $this->resolveItems($data['items'], $this->productsForItems($data['items']));
        $discountType = (string) ($data['discount_type'] ?? 'fixed');
        $discountValue = $this->numericString($data['discount_value'] ?? '0');
        $calculated = $this->calculator->calculate($resolvedItems, $discountType, $discountValue, $taxRate);
        $preparedItems = [];

        foreach ($resolvedItems as $index => $item) {
            $preparedItems[] = [
                ...$item,
                ...$calculated['items'][$index],
            ];
        }

        [$year, $month] = array_map('intval', explode('-', $data['quotation_date']));

        $quotation = DB::transaction(function () use (
            $request,
            $customer,
            $data,
            $preparedItems,
            $discountType,
            $discountValue,
            $calculated,
            $taxRate,
            $year,
            $month,
        ) {
            $quotation = Quotation::create([
                'uuid' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'created_by' => $request->user()->id,
                'quotation_number' => $this->numbers->next('QT', $year, $month),
                'revision_number' => 0,
                'is_latest' => true,
                'status' => QuotationStatus::Draft,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'],
                'payment_terms' => $data['payment_terms'],
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
                'subtotal' => $calculated['subtotal'],
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $calculated['discount_amount'],
                'dpp_amount' => $calculated['dpp_amount'],
                'tax_rate' => $taxRate,
                'tax_amount' => $calculated['tax_amount'],
                'grand_total' => $calculated['grand_total'],
            ]);

            foreach ($preparedItems as $item) {
                $quotation->items()->create($item);
            }

            $quotation->logs()->create([
                'user_id' => $request->user()->id,
                'action' => 'created',
                'from_status' => null,
                'to_status' => QuotationStatus::Draft->value,
                'ip_address' => $request->ip(),
            ]);

            return $quotation;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Quotation berhasil dibuat.']);

        return to_route('quotations.show', $quotation);
    }

    /**
     * Show a read-only quotation with its snapshot items and stored totals.
     */
    public function show(Request $request, Quotation $quotation): Response
    {
        Gate::authorize('view', $quotation);

        $quotation->load([
            'customer',
            'root',
            'parent',
            'items' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'logs' => fn ($query) => $query->with('user:id,name')->orderBy('id'),
        ]);

        $canClone = Gate::allows('create', Quotation::class)
            && Gate::allows('view', $quotation);
        $rootId = $quotation->root_quotation_id ?? $quotation->id;
        $revisionChain = Quotation::query()
            ->where('id', $rootId)
            ->orWhere('root_quotation_id', $rootId)
            ->orderBy('revision_number')
            ->orderBy('id')
            ->get()
            ->filter(fn (Quotation $member) => $request->user()->can('view', $member))
            ->map(fn (Quotation $member) => [
                'uuid' => $member->uuid,
                'quotation_number' => $member->quotation_number,
                'revision_number' => $member->revision_number,
                'status' => $member->status->value,
                'status_label' => $member->status->label(),
                'is_latest' => $member->is_latest,
            ])
            ->values();
        $customers = $canClone ? $this->customersForForm($request->user()) : [];

        if ($canClone && ! collect($customers)->contains('id', $quotation->customer_id)) {
            array_unshift($customers, [
                'id' => $quotation->customer_id,
                'company_name' => $quotation->customer->company_name ?? '-',
                'default_payment_terms' => $quotation->customer->default_payment_terms ?? null,
            ]);
        }

        return Inertia::render('quotations/show', [
            'canUpdate' => Gate::allows('update', $quotation),
            'canSubmit' => Gate::allows('submit', $quotation),
            'canApprove' => Gate::allows('approve', $quotation),
            'canSend' => Gate::allows('send', $quotation),
            'canClose' => Gate::allows('close', $quotation),
            'canRevise' => Gate::allows('revise', $quotation),
            'canClone' => $canClone,
            'canExport' => Gate::allows('export', $quotation),
            'customers' => $customers,
            'quotation' => [
                'uuid' => $quotation->uuid,
                'quotation_number' => $quotation->quotation_number,
                'revision_number' => $quotation->revision_number,
                'is_latest' => $quotation->is_latest,
                'root_quotation_id' => $quotation->root_quotation_id,
                'parent_quotation_id' => $quotation->parent_quotation_id,
                'root_quotation' => $quotation->root && $request->user()->can('view', $quotation->root) ? [
                    'uuid' => $quotation->root->uuid,
                    'quotation_number' => $quotation->root->quotation_number,
                ] : null,
                'parent_quotation' => $quotation->parent && $request->user()->can('view', $quotation->parent) ? [
                    'uuid' => $quotation->parent->uuid,
                    'quotation_number' => $quotation->parent->quotation_number,
                ] : null,
                'revision_chain' => $revisionChain,
                'status' => $quotation->status->value,
                'status_label' => $quotation->status->label(),
                'quotation_date' => $quotation->quotation_date->toDateString(),
                'valid_until' => $quotation->valid_until->toDateString(),
                'payment_terms' => $quotation->payment_terms,
                'terms_and_conditions' => $quotation->terms_and_conditions,
                'customer_id' => $quotation->customer_id,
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
                'logs' => $quotation->logs->map(fn (QuotationLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'from_status' => $log->from_status,
                    'to_status' => $log->to_status,
                    'notes' => $log->notes,
                    'ip_address' => $log->ip_address,
                    'user_name' => $log->user?->name,
                    'created_at' => $log->created_at->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    /**
     * Download an approved or sent quotation as an A4 PDF.
     */
    public function export(Quotation $quotation): PdfBuilder
    {
        Gate::authorize('export', $quotation);

        $quotation->load([
            'customer',
            'items' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
        ]);
        $profile = CompanyProfile::query()->first();
        $logoPath = $profile?->logo_path && Storage::disk('public')->exists($profile->logo_path)
            ? Storage::disk('public')->path($profile->logo_path)
            : null;
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $quotation->quotation_number).'.pdf';

        return Pdf::view('pdfs.quotation', [
            'quotation' => $quotation,
            'profile' => $profile,
            'terms' => filled($quotation->terms_and_conditions)
                ? $quotation->terms_and_conditions
                : $profile?->default_terms,
            'logoPath' => $logoPath,
        ])
            ->format('a4')
            ->name($filename)
            ->download();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function customersForForm(User $user): array
    {
        return Customer::query()
            ->when(
                ! $user->hasPermissionTo('customers.view.all'),
                fn ($query) => $query->where('sales_owner_id', $user->id),
            )
            ->orderBy('company_name')
            ->get()
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'company_name' => $customer->company_name,
                'default_payment_terms' => $customer->default_payment_terms,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function productsForForm(): array
    {
        return Product::query()
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'description' => $product->description,
                'unit' => $product->unit,
                'base_price' => $product->base_price,
                'is_taxable' => $product->is_taxable,
            ])
            ->values()
            ->all();
    }

    /**
     * Validation rules for creating or updating a draft quotation.
     *
     * @param  Collection<int, QuotationItem>|null  $existingItems
     * @return array<string, mixed>
     */
    protected function rules(Request $request, $existingItems = null): array
    {
        $existingProductCounts = [];

        if ($existingItems !== null) {
            foreach ($existingItems as $existingItem) {
                if ($existingItem->product_id !== null) {
                    $id = (int) $existingItem->product_id;
                    $existingProductCounts[$id] = ($existingProductCounts[$id] ?? 0) + 1;
                }
            }
        }
        $quantityRules = [
            'required',
            'numeric',
            'gt:0',
            'regex:/^\d+(\.\d{1,2})?$/',
        ];
        $unitPriceRules = [
            'numeric',
            'min:0',
            'max:999999999999999.9999',
            'regex:/^\d+(\.\d{1,4})?$/',
        ];
        $discountValueRules = [
            'numeric',
            'min:0',
            'max:999999999999999.9999',
            'regex:/^\d+(\.\d{1,4})?$/',
        ];
        $discountTypeRules = ['required', Rule::in(['percentage', 'fixed'])];
        $globalDiscountValueRules = $discountValueRules;
        if ($request->input('discount_type', 'fixed') === 'percentage') {
            $globalDiscountValueRules[] = 'max:100';
        }

        $rules = [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->whereNull('deleted_at'),
            ],
            'quotation_date' => ['required', 'date_format:Y-m-d'],
            'valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:quotation_date'],
            'payment_terms' => ['required', 'string', 'max:150'],
            'terms_and_conditions' => ['nullable', 'string'],
            'discount_type' => ['sometimes', ...$discountTypeRules],
            'discount_value' => ['sometimes', 'required', ...$globalDiscountValueRules],
            'items' => ['required', 'array', 'list', 'min:1'],
        ];

        $items = $request->input('items');
        if (! is_array($items)) {
            return $rules;
        }

        $seenProductCounts = [];

        foreach ($items as $index => $item) {
            $prefix = "items.{$index}.";
            $productId = is_array($item) ? ($item['product_id'] ?? null) : null;
            $isCatalogItem = $productId !== null && $productId !== '';
            $itemDiscountType = is_array($item) ? ($item['discount_type'] ?? 'fixed') : 'fixed';
            $itemDiscountValueRules = $discountValueRules;
            if ($itemDiscountType === 'percentage') {
                $itemDiscountValueRules[] = 'max:100';
            }

            $canUseSnapshot = false;
            if ($isCatalogItem) {
                $productKey = (int) $productId;
                $seenProductCounts[$productKey] = ($seenProductCounts[$productKey] ?? 0) + 1;
                $canUseSnapshot = $seenProductCounts[$productKey] <= ($existingProductCounts[$productKey] ?? 0);
            }

            $rules[$prefix.'product_id'] = $canUseSnapshot
                ? ['nullable', 'integer']
                : [
                    'nullable',
                    'integer',
                    Rule::exists('products', 'id')
                        ->whereNull('deleted_at')
                        ->where('is_active', true),
                ];
            $rules[$prefix.'quantity'] = $quantityRules;
            $rules[$prefix.'discount_type'] = ['sometimes', ...$discountTypeRules];
            $rules[$prefix.'discount_value'] = ['sometimes', 'required', ...$itemDiscountValueRules];

            if ($isCatalogItem) {
                $rules[$prefix.'item_name'] = ['nullable', 'string', 'max:200'];
                $rules[$prefix.'description'] = ['nullable', 'string'];
                $rules[$prefix.'unit'] = ['nullable', 'string', 'max:30'];
                $rules[$prefix.'unit_price'] = ['nullable', ...$unitPriceRules];
                $rules[$prefix.'is_taxable'] = ['nullable', 'boolean'];

                continue;
            }

            $rules[$prefix.'item_name'] = ['required', 'string', 'max:200'];
            $rules[$prefix.'description'] = ['nullable', 'string'];
            $rules[$prefix.'unit'] = ['required', 'string', 'max:30'];
            $rules[$prefix.'unit_price'] = ['required', ...$unitPriceRules];
            $rules[$prefix.'is_taxable'] = ['required', 'boolean'];
        }

        return $rules;
    }

    /**
     * Load the active products referenced by the submitted item rows.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, Product>
     */
    protected function productsForItems(array $items): array
    {
        $productIds = [];

        foreach ($items as $item) {
            $productId = $item['product_id'] ?? null;
            if ($productId !== null && $productId !== '') {
                $productIds[] = (int) $productId;
            }
        }

        if ($productIds === []) {
            return [];
        }

        return Product::query()
            ->whereIn('id', array_values(array_unique($productIds)))
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->get()
            ->keyBy('id')
            ->all();
    }

    /**
     * Prepare stored quotation item rows for server-side recalculation.
     *
     * @param  Collection<int, QuotationItem>  $items
     * @return array<int, array{quantity: numeric-string, unit_price: numeric-string, discount_type: string, discount_value: numeric-string, is_taxable: bool}>
     */
    protected function storedItemsForCalculation(Collection $items): array
    {
        $prepared = [];

        foreach ($items as $item) {
            $prepared[] = [
                'quantity' => $this->numericString($item->quantity),
                'unit_price' => $this->numericString($item->unit_price),
                'discount_type' => $item->discount_type,
                'discount_value' => $this->numericString($item->discount_value),
                'is_taxable' => $item->is_taxable,
            ];
        }

        return $prepared;
    }

    /**
     * Resolve submitted item rows into snapshot fields ready for calculation.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, Product>  $products
     * @param  array<int, array{name: string, description: string|null, unit: string, base_price: string, is_taxable: bool}>  $snapshots
     * @return array<int, array{
     *     product_id: int|null,
     *     sort_order: int,
     *     item_name: string,
     *     description: string|null,
     *     unit: string,
     *     quantity: numeric-string,
     *     unit_price: numeric-string,
     *     discount_type: string,
     *     discount_value: numeric-string,
     *     is_taxable: bool
     * }>
     */
    protected function resolveItems(array $items, array $products, array $snapshots = []): array
    {
        $resolved = [];

        foreach ($items as $index => $item) {
            $productId = $item['product_id'] ?? null;

            if ($productId !== null && $productId !== '') {
                $snapshot = $snapshots[(int) $productId] ?? null;
                $product = $products[(int) $productId] ?? null;

                if (is_array($snapshot)) {
                    $snapshotProductId = (int) $productId;
                    $itemName = $snapshot['name'];
                    $description = $snapshot['description'];
                    $unit = $snapshot['unit'];
                    $unitPrice = $this->numericString($snapshot['base_price']);
                    $isTaxable = $snapshot['is_taxable'];
                } elseif ($product instanceof Product) {
                    $snapshotProductId = $product->id;
                    $itemName = $product->name;
                    $description = $product->description;
                    $unit = $product->unit;
                    $unitPrice = $this->numericString($product->base_price);
                    $isTaxable = $product->is_taxable;
                } else {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'Produk tidak dapat dipilih.',
                    ]);
                }
            } else {
                $snapshotProductId = null;
                $itemName = (string) ($item['item_name'] ?? '');
                $rawDescription = $item['description'] ?? null;
                $description = is_string($rawDescription) ? $rawDescription : null;
                $unit = (string) ($item['unit'] ?? '');
                $unitPrice = $this->numericString($item['unit_price'] ?? null);
                $isTaxable = filter_var($item['is_taxable'] ?? false, FILTER_VALIDATE_BOOLEAN);
            }

            $resolved[] = [
                'product_id' => $snapshotProductId,
                'sort_order' => $index + 1,
                'item_name' => $itemName,
                'description' => $description,
                'unit' => $unit,
                'quantity' => $this->numericString($item['quantity'] ?? null),
                'unit_price' => $unitPrice,
                'discount_type' => (string) ($item['discount_type'] ?? 'fixed'),
                'discount_value' => $this->numericString($item['discount_value'] ?? '0'),
                'is_taxable' => $isTaxable,
            ];
        }

        return $resolved;
    }

    /**
     * Normalize a validated numeric input into a BCMath-compatible string.
     *
     * @return numeric-string
     */
    protected function numericString(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            if (! is_finite((float) $value)) {
                throw ValidationException::withMessages([
                    'items' => 'Nilai numerik tidak valid.',
                ]);
            }

            $value = (string) $value;
        }

        if (! is_string($value) || ! is_numeric($value)) {
            throw ValidationException::withMessages([
                'items' => 'Nilai numerik tidak valid.',
            ]);
        }

        return $value;
    }
}
