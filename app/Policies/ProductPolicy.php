<?php

namespace App\Policies;

use App\Models\Product;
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

    /**
     * Determine if the user can add products.
     */
    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    /**
     * Determine if the user can edit the product.
     */
    public function update(User $user, Product $product): bool
    {
        return $this->manage($user);
    }

    /**
     * Determine if the user can soft delete the product.
     */
    public function delete(User $user, Product $product): bool
    {
        return $this->manage($user);
    }

    protected function manage(User $user): bool
    {
        return $user->checkPermissionTo('products.manage');
    }
}
