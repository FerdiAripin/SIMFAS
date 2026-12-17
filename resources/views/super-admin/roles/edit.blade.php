<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Permission: {{ ucwords(str_replace('_', ' ', $role->name)) }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('super-admin.roles.update', $role) }}">
                    @csrf
                    @method('PUT')

                    @forelse ($groups as $group => $permissions)
                        <div class="mb-6">
                            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-2">
                                {{ $group }}</h3>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($permissions as $permission)
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                            @checked(in_array($permission->name, old('permissions', $assigned)))>
                                        <span class="ms-2 text-sm text-gray-700">{{ $permission->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada permission.</p>
                    @endforelse

                    <x-input-error :messages="$errors->get('permissions')" class="mt-2" />

                    <div class="flex items-center justify-end mt-6 gap-3">
                        <a href="{{ route('super-admin.roles.index') }}"
                            class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
                        <x-primary-button>Simpan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
