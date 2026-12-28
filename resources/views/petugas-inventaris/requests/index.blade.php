<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Pengajuan Peminjaman Barang
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif

            <div class="flex gap-2 text-sm">
                <a href="{{ route('petugas-inventaris.requests.index', ['tab' => 'pending']) }}"
                   class="px-3 py-2 rounded-md {{ $tab === 'pending' ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-300' }}">
                    Menunggu
                </a>
                <a href="{{ route('petugas-inventaris.requests.index', ['tab' => 'processed']) }}"
                   class="px-3 py-2 rounded-md {{ $tab === 'processed' ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-300' }}">
                    Sudah Diproses
                </a>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Kode</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Peminjam</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Barang</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Jadwal</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Status Saya</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($requests as $row)
                            @php
                                $officerApproval = $row->approvals->firstWhere('step', 'officer');
                            @endphp
                            <tr>
                                <td class="px-4 py-3 text-gray-900 whitespace-nowrap">{{ $row->booking->booking_code }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $row->booking->borrower_name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $row->item->name }} ({{ $row->quantity }} {{ $row->item->unit }})</td>
                                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                    {{ $row->booking->start_at->format('d/m/Y H:i') }}<br>
                                    <span class="text-xs">s.d. {{ $row->booking->end_at->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <x-status-badge :status="$officerApproval->status ?? 'pending'"
                                                    :label="\App\Models\BookingApproval::STATUS_LABELS[$officerApproval->status ?? 'pending']" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('petugas-inventaris.requests.show', $row) }}" class="text-indigo-600 hover:text-indigo-900">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada pengajuan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $requests->links() }}
        </div>
    </div>
</x-app-layout>
