<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->get();

        return view('super-admin.roles.index', compact('roles'));
    }

    public function edit(Role $role): View
    {
        $groups = Permission::orderBy('name')
            ->get()
            ->groupBy(fn($permission) => Str::before($permission->name, '.'));

        $assigned = $role->permissions->pluck('name')->all();

        return view('super-admin.roles.edit', compact('role', 'groups', 'assigned'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->name === 'super_admin', 403);

        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()
            ->route('super-admin.roles.index')
            ->with('status', 'Permission role berhasil diperbarui.');
    }
}
