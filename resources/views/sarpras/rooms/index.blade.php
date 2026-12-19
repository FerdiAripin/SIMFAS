<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Manajemen Ruangan
            </h2>
            <a href="{{ route('sarpras.rooms.create') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                Tambah Ruangan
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
                    placeholder="Cari nama atau kode ruangan"
                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full sm:w-72">
                <x-primary-button>Cari</x-primary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Kode</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Nama</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Lokasi</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Kapasitas</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Petugas</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($rooms as $room)
                            <tr>
                                <td class="px-4 py-3 text-gray-600">{{ $room->code }}</td>
                                <td class="px-4 py-3 text-gray-900">{{ $room->name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $room->location ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $room->capacity }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $room->officers->pluck('name')->implode(', ') ?: '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="px-2 py-1 text-xs rounded-full {{ $room->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                        {{ \App\Models\Room::STATUS_LABELS[$room->status] ?? $room->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('sarpras.rooms.edit', $room) }}"
                                        class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                    <form method="POST" action="{{ route('sarpras.rooms.destroy', $room) }}"
                                        class="inline" onsubmit="return confirm('Hapus ruangan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="ms-3 text-red-600 hover:text-red-900">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-gray-500">Belum ada ruangan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $rooms->links() }}
        </div>
    </div>
</x-app-layout>
