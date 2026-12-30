<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Canonical roles and the exact permissions granted to each.
     *
     * @var array<string, list<string>>
     */
    protected array $rolePermissions = [
        'sales_executive' => [
            'customers.view.own', 'customers.manage.own',
            'products.view',
            'quotations.view.own', 'quotations.manage.own', 'quotations.submit',
            'quotations.revise', 'quotations.export', 'quotations.close',
        ],
        'sales_manager' => [
            'customers.view.all', 'customers.manage.all', 'customers.transfer',
            'products.view', 'products.manage', 'products.view_cost',
            'quotations.view.all', 'quotations.manage.all', 'quotations.submit',
            'quotations.approve', 'quotations.revise', 'quotations.export', 'quotations.close',
            'logs.view',
        ],
        'admin' => [
            'customers.view.all', 'customers.manage.all', 'customers.transfer',
            'products.view', 'products.manage', 'products.view_cost',
            'quotations.view.all', 'quotations.manage.all', 'quotations.submit',
            'quotations.approve', 'quotations.revise', 'quotations.export', 'quotations.close',
            'company_profile.manage', 'users.manage', 'logs.view',
        ],
        'director' => [
            'customers.view.all',
            'products.view', 'products.view_cost',
            'quotations.view.all', 'quotations.export',
            'logs.view',
        ],
        'finance' => [
            'customers.view.all',
            'products.view', 'products.view_cost',
            'quotations.view.all', 'quotations.export',
            'logs.view',
        ],
        'sales_admin' => [
            'customers.view.all',
            'products.view',
            'quotations.view.own', 'quotations.manage.own', 'quotations.submit',
            'quotations.revise', 'quotations.export',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->createPermissions();
        $this->createRoles();
        $this->ensureSingleRolePerUser();
    }

    /**
     * Create every granular permission.
     */
    protected function createPermissions(): void
    {
        $names = collect($this->rolePermissions)->flatten()->unique();

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }
    }

    /**
     * Create the six canonical roles and grant their permissions.
     */
    protected function createRoles(): void
    {
        foreach ($this->rolePermissions as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }
    }

    /**
     * Keep a single role per user (defensive data cleanup).
     */
    protected function ensureSingleRolePerUser(): void
    {
        foreach (User::all() as $user) {
            $roleIds = DB::table('model_has_roles')
                ->where('model_id', $user->id)
                ->where('model_type', $user->getMorphClass())
                ->orderBy('role_id')
                ->pluck('role_id');

            if ($roleIds->count() <= 1) {
                continue;
            }

            DB::table('model_has_roles')
                ->where('model_id', $user->id)
                ->where('model_type', $user->getMorphClass())
                ->where('role_id', '!=', $roleIds->first())
                ->delete();
        }
    }
}
