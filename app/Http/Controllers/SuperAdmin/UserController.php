<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = in_array($request->input('role'), config('simfas.roles'), true)
            ? $request->input('role')
            : null;

        $users = User::query()
            ->with('roles')
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q')->toString();

                $query->where(function ($sub) use ($keyword) {
                    $sub->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%");
                });
            })
            ->when($roleFilter, fn($query) => $query->role($roleFilter))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $roles = Role::orderBy('id')->get();

        return view('super-admin.users.index', compact('users', 'roles'));
    }

    public function create(): View
    {
        $roles = $this->staffRoles();

        return view('super-admin.users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^62[0-9]{8,13}$/'],
            'nip_nik' => ['nullable', 'string', 'max:30'],
            'unit' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(config('simfas.staff_roles'))],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'phone.regex' => 'Nomor WhatsApp harus diawali 62 tanpa tanda +, contoh: 6281234567890.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'nip_nik' => $data['nip_nik'] ?? null,
            'unit' => $data['unit'] ?? null,
            'password' => $data['password'],
            'is_active' => $request->boolean('is_active'),
            'email_verified_at' => now(),
        ]);

        $user->assignRole($data['role']);

        return redirect()
            ->route('super-admin.users.index')
            ->with('status', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $roles = $this->staffRoles();

        return view('super-admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $isBorrower = $user->hasRole('peminjam');
        $isSelf = $user->id === Auth::id();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^62[0-9]{8,13}$/'],
            'nip_nik' => ['nullable', 'string', 'max:30'],
            'unit' => ['nullable', 'string', 'max:255'],
            'role' => ($isBorrower || $isSelf) ? ['nullable'] : ['required', Rule::in(config('simfas.staff_roles'))],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ], [
            'phone.regex' => 'Nomor WhatsApp harus diawali 62 tanpa tanda +, contoh: 6281234567890.',
        ]);

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'nip_nik' => $data['nip_nik'] ?? null,
            'unit' => $data['unit'] ?? null,
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        if (! $isSelf) {
            $user->is_active = $request->boolean('is_active');
        }

        $user->save();

        if (! $isBorrower && ! $isSelf) {
            $user->syncRoles($data['role']);
        }

        return redirect()
            ->route('super-admin.users.index')
            ->with('status', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return redirect()
                ->route('super-admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $user->forceDelete();

        return redirect()
            ->route('super-admin.users.index')
            ->with('status', 'Pengguna berhasil dihapus permanen.');
    }

    private function staffRoles()
    {
        return Role::whereIn('name', config('simfas.staff_roles'))->orderBy('id')->get();
    }
}
