<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Manajemen Permission
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="p-4 bg-red-100 text-red-800 rounded-md text-sm">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('super-admin.permissions.store') }}"
                    class="flex flex-col gap-2 sm:flex-row sm:items-start">
                    @csrf
                    <div class="w-full sm:w-80">
                        <x-text-input class="block w-full" type="text" name="name" :value="old('name')"
                            placeholder="contoh: rooms.manage" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <x-primary-button>Tambah Permission</x-primary-button>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Grup</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Permission</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($groups as $group => $permissions)
                            @foreach ($permissions as $permission)
                                <tr>
                                    <td class="px-4 py-3 text-gray-500">{{ $group }}</td>
                                    <td class="px-4 py-3 text-gray-900">{{ $permission->name }}</td>
                                    <td class="px-4 py-3 text-right">
                                        @if (in_array($permission->name, config('simfas.core_permissions'), true))
                                            <span class="text-gray-400">Inti sistem</span>
                                        @else
                                            <form method="POST"
                                                action="{{ route('super-admin.permissions.destroy', $permission) }}"
                                                class="inline" onsubmit="return confirm('Hapus permission ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-600 hover:text-red-900">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
