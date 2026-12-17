<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    public function index(): View
    {
        $groups = Permission::orderBy('name')
            ->get()
            ->groupBy(fn($permission) => Str::before($permission->name, '.'));

        return view('super-admin.permissions.index', compact('groups'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_-]+(\.[a-z0-9_-]+)*$/',
                'unique:permissions,name',
            ],
        ], [
            'name.regex' => 'Gunakan huruf kecil, angka, tanda - atau _, dipisah titik. Contoh: rooms.manage',
        ]);

        $permission = Permission::create([
            'name' => $data['name'],
            'guard_name' => 'web',
        ]);

        Role::findByName('super_admin', 'web')->givePermissionTo($permission);

        return redirect()
            ->route('super-admin.permissions.index')
            ->with('status', 'Permission berhasil ditambahkan.');
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        if (in_array($permission->name, config('simfas.core_permissions'), true)) {
            return redirect()
                ->route('super-admin.permissions.index')
                ->with('error', 'Permission inti sistem tidak dapat dihapus.');
        }

        $permission->delete();

        return redirect()
            ->route('super-admin.permissions.index')
            ->with('status', 'Permission berhasil dihapus.');
    }
}
