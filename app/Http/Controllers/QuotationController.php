<?php

namespace App\Http\Controllers;

use App\Enums\QuotationStatus;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Services\DocumentNumberGenerator;
use App\Services\QuotationCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function __construct(
        private DocumentNumberGenerator $numbers,
        private QuotationCalculatorService $calculator,
    ) {}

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

        $customers = Customer::query()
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
            ->values();

        $products = Product::query()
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
            ->values();

        return Inertia::render('quotations/create', [
            'customers' => $customers,
            'products' => $products,
            'defaultTerms' => $profile?->default_terms,
            'taxRate' => $this->numericString($profile instanceof CompanyProfile ? $profile->default_tax_rate : '11.00'),
        ]);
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

    /**
     * Validation rules for creating a draft quotation.
     *
     * @return array<string, mixed>
     */
    protected function rules(Request $request): array
    {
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

        foreach ($items as $index => $item) {
            $prefix = "items.{$index}.";
            $productId = is_array($item) ? ($item['product_id'] ?? null) : null;
            $isCatalogItem = $productId !== null && $productId !== '';
            $itemDiscountType = is_array($item) ? ($item['discount_type'] ?? 'fixed') : 'fixed';
            $itemDiscountValueRules = $discountValueRules;
            if ($itemDiscountType === 'percentage') {
                $itemDiscountValueRules[] = 'max:100';
            }

            $rules[$prefix.'product_id'] = [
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
     * Resolve submitted item rows into snapshot fields ready for calculation.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<int, Product>  $products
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
    protected function resolveItems(array $items, array $products): array
    {
        $resolved = [];

        foreach ($items as $index => $item) {
            $productId = $item['product_id'] ?? null;

            if ($productId !== null && $productId !== '') {
                $product = $products[(int) $productId] ?? null;

                if (! $product instanceof Product) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'Produk tidak dapat dipilih.',
                    ]);
                }

                $snapshotProductId = $product->id;
                $itemName = $product->name;
                $description = $product->description;
                $unit = $product->unit;
                $unitPrice = $this->numericString($product->base_price);
                $isTaxable = $product->is_taxable;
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
