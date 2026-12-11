<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    use PasswordValidationRules;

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
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($data['role']);

        return $this->back(__('User created.'));
    }

    /**
     * Update a user's name, email, and role.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate($this->profileRules($user));

        if ($user->is_active && $user->hasRole('admin') && $data['role'] !== 'admin'
            && $this->activeAdminCount() <= 1) {
            throw ValidationException::withMessages([
                'role' => __('You cannot remove the last active Admin.'),
            ]);
        }

        $user->update(['name' => $data['name'], 'email' => $data['email']]);
        $user->syncRoles([$data['role']]);

        return $this->back(__('User updated.'));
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

        return $this->back(
            $activate ? __('User activated.') : __('User deactivated.'),
        );
    }

    /**
     * Reset another user's password.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => $this->passwordRules(),
        ]);

        $user->update(['password' => $data['password']]);

        return $this->back(__('Password reset.'));
    }

    /**
     * Validation rules for name, unique email, and role.
     *
     * @return array<string, mixed>
     */
    protected function profileRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user?->id)],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
        ];
    }

    /**
     * Flash a success message and return to the user list.
     */
    protected function back(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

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
