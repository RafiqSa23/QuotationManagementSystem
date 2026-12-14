<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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
                'pic_title' => $customer->pic_title,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'npwp' => $customer->npwp,
                'billing_address' => $customer->billing_address,
                'default_payment_terms' => $customer->default_payment_terms,
                'sales_owner_id' => $customer->sales_owner_id,
                'sales_owner' => $customer->salesOwner?->name,
            ])
            ->values();

        $canChooseOwner = $user->hasPermissionTo('customers.manage.all');
        $canTransferCustomers = $user->can('transfer', Customer::class);

        return Inertia::render('customers/index', [
            'customers' => $customers,
            'filters' => ['q' => $search],
            'canManageCustomers' => $user->hasAnyPermission([
                'customers.manage.own',
                'customers.manage.all',
            ]),
            'canChooseOwner' => $canChooseOwner,
            'canTransferCustomers' => $canTransferCustomers,
            'owners' => ($canChooseOwner || $canTransferCustomers) ? $this->ownerOptions() : [],
        ]);
    }

    /**
     * Store a new customer owned by the creator or chosen by a manager.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Customer::class);

        $user = $request->user();
        $canChooseOwner = $user->hasPermissionTo('customers.manage.all');

        $rules = $this->rules();

        if ($canChooseOwner) {
            $rules['sales_owner_id'] = $this->ownerRule();
        }

        $data = $request->validate($rules);

        if (! $canChooseOwner) {
            $data['sales_owner_id'] = $user->id;
        }

        Customer::create($data);

        return $this->back('Pelanggan ditambahkan.');
    }

    /**
     * Update a customer the user is allowed to manage.
     */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('update', $customer);

        $customer->update($request->validate($this->rules()));

        return $this->back('Pelanggan diperbarui.');
    }

    /**
     * Transfer a customer to another active sales owner.
     */
    public function transfer(Request $request, Customer $customer): RedirectResponse
    {
        Gate::authorize('transfer', Customer::class);

        $data = $request->validate([
            'sales_owner_id' => $this->ownerRule(),
        ]);

        $customer->update(['sales_owner_id' => $data['sales_owner_id']]);

        return $this->back('Kepemilikan pelanggan dipindahkan.');
    }

    /**
     * Soft delete a customer the user is allowed to manage.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        Gate::authorize('delete', $customer);

        $customer->delete();

        return $this->back('Pelanggan dihapus.');
    }

    /**
     * Validation rules for customer data.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:200'],
            'pic_name' => ['required', 'string', 'max:150'],
            'pic_title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'billing_address' => ['required', 'string'],
            'default_payment_terms' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Validation rule for choosing a customer owner.
     *
     * @return array<int, mixed>
     */
    protected function ownerRule(): array
    {
        return ['required', Rule::in(array_column($this->ownerOptions(), 'id'))];
    }

    /**
     * Active sales users who can own a customer.
     *
     * @return list<array{id: int, name: string}>
     */
    protected function ownerOptions(): array
    {
        return array_values(
            User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn ($query) => $query->whereIn('name', ['sales_executive', 'sales_manager']))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name])
                ->all(),
        );
    }

    /**
     * Flash a success message and return to the customer list.
     */
    protected function back(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('customers.index');
    }
}
