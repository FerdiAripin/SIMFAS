<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Super Admin
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($roles as $role)
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-sm text-gray-500">{{ str_replace('_', ' ', ucfirst($role->name)) }}</div>
                        <div class="mt-2 text-3xl font-semibold text-gray-900">{{ $role->users_count }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
