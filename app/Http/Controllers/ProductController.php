<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        ]);
    }
}
