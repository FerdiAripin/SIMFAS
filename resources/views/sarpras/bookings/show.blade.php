<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detail Peminjaman {{ $booking->booking_code }}
        </h2>
    </x-slot>

    @php
        $awaitingFinal = fn ($part) => $part->status === 'pending'
            && $part->approvals->firstWhere('step', 'officer')?->status === 'approved'
            && $part->approvals->firstWhere('step', 'admin')?->status === 'pending';
    @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-700 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-gray-900">Status</span>
                    <x-status-badge :status="$booking->status" :label="\App\Models\Booking::STATUS_LABELS[$booking->status] ?? $booking->status" />
                </div>
                <div><span class="text-gray-500">Peminjam:</span> {{ $booking->borrower_name }}</div>
                @if ($booking->user)
                    <div><span class="text-gray-500">Kontak:</span> {{ $booking->user->email }}{{ $booking->user->phone ? ' / '.$booking->user->phone : '' }}</div>
                    <div><span class="text-gray-500">Unit:</span> {{ $booking->user->unit ?? '-' }}</div>
                @endif
                <div><span class="text-gray-500">Mulai:</span> {{ $booking->start_at->format('d/m/Y H:i') }}</div>
                <div><span class="text-gray-500">Selesai:</span> {{ $booking->end_at->format('d/m/Y H:i') }}</div>
                <div><span class="text-gray-500">Keperluan:</span> {{ $booking->purpose }}</div>
                <div><span class="text-gray-500">Diajukan:</span> {{ $booking->created_at->format('d/m/Y H:i') }}</div>
            </div>

            @foreach ($booking->rooms as $bookingRoom)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-gray-900">Ruangan: {{ $bookingRoom->room->name }}</span>
                        <x-status-badge :status="$bookingRoom->status" :label="\App\Models\Booking::STATUS_LABELS[$bookingRoom->status] ?? $bookingRoom->status" />
                    </div>
                    <ul class="mt-3 space-y-2 text-gray-600">
                        @foreach ($bookingRoom->approvals as $approval)
                            <li>
                                <div class="flex items-center justify-between">
                                    <span>
                                        {{ \App\Models\BookingApproval::STEP_LABELS[$approval->step] ?? $approval->step }}
                                        @if ($approval->approver)
                                            ({{ $approval->approver->name }})
                                        @endif
                                    </span>
                                    <x-status-badge :status="$approval->status" :label="\App\Models\BookingApproval::STATUS_LABELS[$approval->status] ?? $approval->status" />
                                </div>
                                @if ($approval->note)
                                    <div class="text-xs text-gray-500">Catatan: {{ $approval->note }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @can('bookings.approve')
                        @if ($awaitingFinal($bookingRoom))
                            <a href="{{ route('sarpras.approvals.show', ['type' => 'room', 'id' => $bookingRoom->id]) }}"
                               class="mt-3 inline-block text-indigo-600 hover:text-indigo-900">Proses persetujuan akhir</a>
                        @endif
                    @endcan
                </div>
            @endforeach

            @foreach ($booking->items as $bookingItem)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-gray-900">
                            Barang: {{ $bookingItem->item->name }} ({{ $bookingItem->quantity }} {{ $bookingItem->item->unit }})
                        </span>
                        <x-status-badge :status="$bookingItem->status" :label="\App\Models\Booking::STATUS_LABELS[$bookingItem->status] ?? $bookingItem->status" />
                    </div>
                    <ul class="mt-3 space-y-2 text-gray-600">
                        @foreach ($bookingItem->approvals as $approval)
                            <li>
                                <div class="flex items-center justify-between">
                                    <span>
                                        {{ \App\Models\BookingApproval::STEP_LABELS[$approval->step] ?? $approval->step }}
                                        @if ($approval->approver)
                                            ({{ $approval->approver->name }})
                                        @endif
                                    </span>
                                    <x-status-badge :status="$approval->status" :label="\App\Models\BookingApproval::STATUS_LABELS[$approval->status] ?? $approval->status" />
                                </div>
                                @if ($approval->note)
                                    <div class="text-xs text-gray-500">Catatan: {{ $approval->note }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @can('bookings.approve')
                        @if ($awaitingFinal($bookingItem))
                            <a href="{{ route('sarpras.approvals.show', ['type' => 'item', 'id' => $bookingItem->id]) }}"
                               class="mt-3 inline-block text-indigo-600 hover:text-indigo-900">Proses persetujuan akhir</a>
                        @endif
                    @endcan
                </div>
            @endforeach

            <a href="{{ route('sarpras.bookings.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Kembali</a>
        </div>
    </div>
</x-app-layout>
