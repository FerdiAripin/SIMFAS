<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Manajemen Inventaris
            </h2>
            <a href="{{ route('sarpras.inventory-items.create') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                Tambah Barang
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif

            <form method="GET" class="flex flex-col gap-2 sm:flex-row">
                <input type="text" name="q" value="{{ request('q') }}"
                    placeholder="Cari nama atau kode barang"
                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full sm:w-72">
                <select name="category"
                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <x-primary-button>Cari</x-primary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Kode</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Nama</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Kategori</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Stok (tersedia / total)</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Persetujuan</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Petugas</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($items as $item)
                            <tr>
                                <td class="px-4 py-3 text-gray-600">{{ $item->code }}</td>
                                <td class="px-4 py-3 text-gray-900">{{ $item->name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $item->category->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $item->available_stock }} /
                                    {{ $item->total_stock }} {{ $item->unit }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $item->is_high_value || $item->requires_admin_approval ? 'Perlu Admin Sarpras' : 'Petugas saja' }}
                                </td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $item->officers->pluck('name')->implode(', ') ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="px-2 py-1 text-xs rounded-full {{ $item->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                        {{ \App\Models\InventoryItem::STATUS_LABELS[$item->status] ?? $item->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('sarpras.inventory-items.edit', $item) }}"
                                        class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                    <form method="POST" action="{{ route('sarpras.inventory-items.destroy', $item) }}"
                                        class="inline" onsubmit="return confirm('Hapus barang ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="ms-3 text-red-600 hover:text-red-900">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-6 text-center text-gray-500">Belum ada barang
                                    inventaris.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $items->links() }}
        </div>
    </div>
</x-app-layout>
