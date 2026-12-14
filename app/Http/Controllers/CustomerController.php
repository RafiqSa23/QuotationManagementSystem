<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * List customers the signed-in user is allowed to see.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless(
            $user->hasAnyPermission(['customers.view.own', 'customers.view.all']),
            403,
        );

        $search = trim((string) $request->query('q', ''));

        $customers = Customer::query()
            ->with('salesOwner:id,name')
            ->when(
                ! $user->hasPermissionTo('customers.view.all'),
                fn ($query) => $query->where('sales_owner_id', $user->id),
            )
            ->when(
                $search !== '',
                fn ($query) => $query->where('company_name', 'ilike', "%{$search}%"),
            )
            ->orderBy('company_name')
            ->get()
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'company_name' => $customer->company_name,
                'pic_name' => $customer->pic_name,
                'phone' => $customer->phone,
                'default_payment_terms' => $customer->default_payment_terms,
                'sales_owner' => $customer->salesOwner?->name,
            ])
            ->values();

        return Inertia::render('customers/index', [
            'customers' => $customers,
            'filters' => ['q' => $search],
            'canManageCustomers' => $user->hasAnyPermission([
                'customers.manage.own',
                'customers.manage.all',
            ]),
        ]);
    }
}
