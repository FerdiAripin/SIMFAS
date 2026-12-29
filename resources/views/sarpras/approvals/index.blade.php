<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Persetujuan Akhir
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 font-semibold text-gray-800">Ruangan (sudah disetujui Petugas Ruangan)</div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Kode</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Peminjam</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Ruangan</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Jadwal</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Disetujui Petugas</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($rooms as $row)
                            <tr>
                                <td class="px-4 py-3 text-gray-900 whitespace-nowrap">{{ $row->booking->booking_code }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $row->booking->borrower_name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $row->room->name }}</td>
                                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                    {{ $row->booking->start_at->format('d/m/Y H:i') }}<br>
                                    <span class="text-xs">s.d. {{ $row->booking->end_at->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $row->approvals->firstWhere('step', 'officer')?->approver?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('sarpras.approvals.show', ['type' => 'room', 'id' => $row->id]) }}" class="text-indigo-600 hover:text-indigo-900">Proses</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada ruangan yang menunggu persetujuan akhir.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $rooms->links() }}

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <div class="px-4 py-3 font-semibold text-gray-800">Barang bernilai tinggi / pengawasan khusus (sudah disetujui Petugas Inventaris)</div>
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Kode</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Peminjam</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Barang</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Jadwal</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Disetujui Petugas</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($items as $row)
                            <tr>
                                <td class="px-4 py-3 text-gray-900 whitespace-nowrap">{{ $row->booking->booking_code }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $row->booking->borrower_name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $row->item->name }} ({{ $row->quantity }} {{ $row->item->unit }})</td>
                                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                    {{ $row->booking->start_at->format('d/m/Y H:i') }}<br>
                                    <span class="text-xs">s.d. {{ $row->booking->end_at->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $row->approvals->firstWhere('step', 'officer')?->approver?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('sarpras.approvals.show', ['type' => 'item', 'id' => $row->id]) }}" class="text-indigo-600 hover:text-indigo-900">Proses</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada barang yang menunggu persetujuan akhir.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $items->links() }}
        </div>
    </div>
</x-app-layout>
