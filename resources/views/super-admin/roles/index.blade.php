<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Manajemen Role
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Role</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Jumlah Pengguna</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Jumlah Permission</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($roles as $role)
                            <tr>
                                <td class="px-4 py-3 text-gray-900">{{ ucwords(str_replace('_', ' ', $role->name)) }}
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $role->users_count }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $role->permissions_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($role->name === 'super_admin')
                                        <span class="text-gray-400">Terkunci</span>
                                    @else
                                        <a href="{{ route('super-admin.roles.edit', $role) }}"
                                            class="text-indigo-600 hover:text-indigo-900">Atur Permission</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
