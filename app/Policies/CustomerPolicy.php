<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    /**
     * Determine if the user can view the customer.
     */
    public function view(User $user, Customer $customer): bool
    {
        return $this->canAccessCustomer($user, $customer);
    }

    /**
     * Determine if the user can create customers.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['sales_manager', 'admin', 'director', 'finance']);
    }

    /**
     * Determine if the user can update the customer.
     */
    public function update(User $user, Customer $customer): bool
    {
        return $this->canAccessCustomer($user, $customer);
    }

    /**
     * Determine if the user can delete the customer.
     */
    public function delete(User $user, Customer $customer): bool
    {
        return $user->hasAnyRole(['admin', 'director']);
    }

    /**
     * Check if user can access customer based on role.
     */
    protected function canAccessCustomer(User $user, Customer $customer): bool
    {
        // Sales Executive can only view their own customers.
        if ($user->hasRole('sales_executive')) {
            return $customer->sales_owner_id === $user->id;
        }

        // Sales Manager, Admin, Director, Finance, and Sales Admin can view all.
        return $user->hasAnyRole(['sales_manager', 'admin', 'director', 'finance', 'sales_admin']);
    }
}
