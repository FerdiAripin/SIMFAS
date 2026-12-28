<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Petugas Inventaris
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ($stats as $label => $value)
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-sm text-gray-500">{{ $label }}</div>
                        <div class="mt-2 text-3xl font-semibold text-gray-900">{{ $value }}</div>
                    </div>
                @endforeach
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="font-semibold text-gray-800">Barang yang Saya Kelola</div>
                <ul class="mt-3 space-y-1 text-sm text-gray-600">
                    @forelse ($items as $item)
                        <li>{{ $item->code }}: {{ $item->name }} (tersedia {{ $item->available_stock }} / {{ $item->total_stock }} {{ $item->unit }})</li>
                    @empty
                        <li class="text-gray-500">Belum ada barang yang ditugaskan. Hubungi Admin Sarpras.</li>
                    @endforelse
                </ul>
            </div>

            <a href="{{ route('petugas-inventaris.requests.index') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                Lihat Pengajuan
            </a>
        </div>
    </div>
</x-app-layout>
