<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('roles')->orderBy('name');

        if ($request->filled('search')) {
            $term = '%'.$request->string('search').'%';
            $query->where(fn ($q) => $q->whereLike('name', $term)->orWhereLike('email', $term));
        }

        if ($request->filled('role_id')) {
            $roleId = $request->integer('role_id');
            $query->whereHas('roles', fn ($q) => $q->where('roles.id', $roleId));
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = Role::with('permissions')->withCount('users')->orderBy('name')->get();
        $permissions = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');

        return view('users.index', compact('users', 'roles', 'permissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);
        $user->roles()->sync([$data['role_id']]);

        ActivityLogger::log('user.created', "Created user {$user->email}", $user);

        return back()->with('success', "User {$user->name} created.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'is_active' => $user->id === Auth::id() ? true : $request->boolean('is_active'),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);
        $user->roles()->sync([$data['role_id']]);

        ActivityLogger::log('user.updated', "Updated user {$user->email}", $user);

        return back()->with('success', "User {$user->name} updated.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot delete your own active account.']);
        }

        $user->update(['is_active' => false]);
        $user->delete();
        ActivityLogger::log('user.deleted', "Archived user {$user->email}", $user);

        return back()->with('success', "User {$user->name} archived.");
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $slug = Str::slug($data['name'], '_');
        if (Role::where('slug', $slug)->exists()) {
            return back()->withErrors(['error' => 'A role with this name already exists.']);
        }

        $role = Role::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
        ]);

        ActivityLogger::log('role.created', "Created role {$role->name}", $role);

        return back()->with('success', "Role {$role->name} created.");
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $role->update($data);
        ActivityLogger::log('role.updated', "Updated role {$role->name}", $role);

        return back()->with('success', "Role {$role->name} updated.");
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        if ($role->slug === 'admin') {
            return back()->withErrors(['error' => 'The core Admin role cannot be deleted.']);
        }

        if ($role->users()->exists()) {
            return back()->withErrors(['error' => 'Cannot delete a role assigned to existing users.']);
        }

        $roleName = $role->name;
        $role->permissions()->detach();
        $role->delete();
        ActivityLogger::log('role.deleted', "Deleted role {$roleName}");

        return back()->with('success', "Role {$roleName} deleted.");
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);
        ActivityLogger::log('role.permissions', "Updated permissions for role {$role->name}", $role);

        return back()->with('success', "Permissions updated for {$role->name}.");
    }
}
