<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * List every user with role and active status.
     */
    public function index(): Response
    {
        return Inertia::render('users/index', [
            'users' => User::with('roles')->orderBy('name')->get()->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'role' => $user->getRoleNames()->first(),
            ])->values(),
            'roles' => Role::orderBy('name')->pluck('name')->values(),
        ]);
    }

    /**
     * Create a new team member with exactly one role.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($data['role']);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('users.index');
    }

    /**
     * Update a user's name, email, and role.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
        ]);

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
        $user->syncRoles([$data['role']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('users.index');
    }

    /**
     * Activate or deactivate a user.
     */
    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $activate = (bool) $data['is_active'];

        if (! $activate) {
            $targetIsActiveAdmin = $user->is_active && $user->hasRole('admin');

            if ($targetIsActiveAdmin && $this->activeAdminCount() <= 1) {
                throw ValidationException::withMessages([
                    'is_active' => __('You cannot deactivate the last active Admin.'),
                ]);
            }

            if ($user->id === $request->user()->id) {
                throw ValidationException::withMessages([
                    'is_active' => __('You cannot deactivate your own account.'),
                ]);
            }
        }

        $user->update(['is_active' => $activate]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $activate ? __('User activated.') : __('User deactivated.'),
        ]);

        return to_route('users.index');
    }

    /**
     * Reset another user's password.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', Password::default(), 'confirmed'],
        ]);

        $user->update(['password' => $data['password']]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password reset.')]);

        return to_route('users.index');
    }

    /**
     * Count users that are active and hold the admin role.
     */
    protected function activeAdminCount(): int
    {
        return User::where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', 'admin'))
            ->count();
    }
}
