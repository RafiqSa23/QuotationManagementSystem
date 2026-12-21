<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * List the product catalog, masking cost price when not permitted.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Product::class);

        $search = trim((string) $request->query('q', ''));
        $pattern = '%'.addcslashes($search, '%_\\').'%';
        $activeInput = (string) $request->query('active', '');
        $active = in_array($activeInput, ['0', '1'], true) ? $activeInput : '';
        $canViewCostPrice = Gate::allows('viewCost', Product::class);
        $canManageProducts = Gate::allows('create', Product::class);

        $products = Product::query()
            ->when(
                $search !== '',
                fn ($query) => $query->where(fn ($query) => $query
                    ->where('sku', 'ilike', $pattern)
                    ->orWhere('name', 'ilike', $pattern)),
            )
            ->when(
                $active !== '',
                fn ($query) => $query->where('is_active', $active === '1'),
            )
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'description' => $product->description,
                'type' => $product->type,
                'unit' => $product->unit,
                'base_price' => $product->base_price,
                'is_taxable' => $product->is_taxable,
                'is_active' => $product->is_active,
                ...($canViewCostPrice ? ['cost_price' => $product->cost_price] : []),
            ])
            ->values();

        return Inertia::render('products/index', [
            'products' => $products,
            'filters' => ['q' => $search, 'active' => $active],
            'canManageProducts' => $canManageProducts,
            'canViewCostPrice' => $canViewCostPrice,
        ]);
    }

    /**
     * Store a new product or service.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        Product::create($this->validatedProduct($request));

        return $this->back('Produk ditambahkan.');
    }

    /**
     * Update a product or service.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->update($this->validatedProduct($request, $product));

        return $this->back('Produk diperbarui.');
    }

    /**
     * Soft delete a product or service.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();

        return $this->back('Produk dihapus.');
    }

    /**
     * Validate product input, accepting cost_price only from permitted users.
     *
     * @return array<string, mixed>
     */
    protected function validatedProduct(Request $request, ?Product $product = null): array
    {
        $rules = $this->rules($product);

        if (! Gate::allows('viewCost', Product::class)) {
            unset($rules['cost_price']);
        }

        return $request->validate($rules);
    }

    /**
     * Validation rules for product data.
     *
     * @return array<string, mixed>
     */
    protected function rules(?Product $product = null): array
    {
        return [
            'sku' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->withoutTrashed()->ignore($product),
            ],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'type' => ['required', Rule::in(['goods', 'service'])],
            'unit' => ['required', Rule::in(['pcs', 'unit', 'paket', 'mandays'])],
            'base_price' => ['required', 'numeric', 'min:0', 'max:999999999999999.9999'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:999999999999999.9999'],
            'is_taxable' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Flash a success message and return to the product list.
     */
    protected function back(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('products.index');
    }
}
