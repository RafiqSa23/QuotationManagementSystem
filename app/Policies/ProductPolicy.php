<?php

namespace App\Policies;

use App\Models\User;

class ProductPolicy
{
    /**
     * Determine if the user can browse the product catalog.
     */
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('products.view');
    }

    /**
     * Determine if the user may read product cost price.
     */
    public function viewCost(User $user): bool
    {
        return $user->checkPermissionTo('products.view_cost');
    }
}
