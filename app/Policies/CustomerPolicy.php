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
        if ($user->hasPermissionTo('customers.view.all')) {
            return true;
        }

        return $user->hasPermissionTo('customers.view.own')
            && $customer->sales_owner_id === $user->id;
    }

    /**
     * Determine if the user can create customers.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyPermission(['customers.manage.own', 'customers.manage.all']);
    }

    /**
     * Determine if the user can update the customer.
     */
    public function update(User $user, Customer $customer): bool
    {
        if ($user->hasPermissionTo('customers.manage.all')) {
            return true;
        }

        return $user->hasPermissionTo('customers.manage.own')
            && $customer->sales_owner_id === $user->id;
    }

    /**
     * Determine if the user can delete the customer.
     */
    public function delete(User $user, Customer $customer): bool
    {
        return $this->update($user, $customer);
    }

    /**
     * Determine if the user can transfer customer ownership.
     */
    public function transfer(User $user): bool
    {
        return $user->hasPermissionTo('customers.transfer');
    }
}
