<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Edit Barang Inventaris
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('sarpras.inventory-items.update', $item) }}"
                    enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('sarpras.inventory.items._form')
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
