<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detail Peminjaman {{ $booking->booking_code }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="p-4 bg-red-100 text-red-800 rounded-md text-sm">{{ session('error') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-700 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-gray-900">Status</span>
                    <x-status-badge :status="$booking->status" :label="\App\Models\Booking::STATUS_LABELS[$booking->status] ?? $booking->status" />
                </div>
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
                    @php
                        $officerDone = $bookingRoom->approvals->firstWhere('step', 'officer')?->status === 'approved';
                    @endphp
                    <ul class="mt-3 space-y-1 text-gray-600">
                        @foreach ($bookingRoom->approvals as $approval)
                            @php
                                $waiting =
                                    $approval->step === 'admin' && $approval->status === 'pending' && !$officerDone;
                            @endphp
                            <li>
                                <div class="flex items-center justify-between">
                                    <span>{{ \App\Models\BookingApproval::STEP_LABELS[$approval->step] ?? $approval->step }}</span>
                                    <x-status-badge :status="$approval->status" :label="$waiting
                                        ? 'Menunggu tahap Petugas'
                                        : \App\Models\BookingApproval::STATUS_LABELS[$approval->status] ??
                                            $approval->status" />
                                </div>
                                @if ($approval->note)
                                    <div class="text-xs text-gray-500">Catatan: {{ $approval->note }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            @foreach ($booking->items as $bookingItem)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-gray-900">
                            Barang: {{ $bookingItem->item->name }} ({{ $bookingItem->quantity }}
                            {{ $bookingItem->item->unit }})
                        </span>
                        <x-status-badge :status="$bookingItem->status" :label="\App\Models\Booking::STATUS_LABELS[$bookingItem->status] ?? $bookingItem->status" />
                    </div>
                    @php
                        $officerDone = $bookingItem->approvals->firstWhere('step', 'officer')?->status === 'approved';
                    @endphp
                    <ul class="mt-3 space-y-1 text-gray-600">
                        @foreach ($bookingItem->approvals as $approval)
                            @php
                                $waiting =
                                    $approval->step === 'admin' && $approval->status === 'pending' && !$officerDone;
                            @endphp
                            <li>
                                <div class="flex items-center justify-between">
                                    <span>{{ \App\Models\BookingApproval::STEP_LABELS[$approval->step] ?? $approval->step }}</span>
                                    <x-status-badge :status="$approval->status" :label="$waiting
                                        ? 'Menunggu tahap Petugas'
                                        : \App\Models\BookingApproval::STATUS_LABELS[$approval->status] ??
                                            $approval->status" />
                                </div>
                                @if ($approval->note)
                                    <div class="text-xs text-gray-500">Catatan: {{ $approval->note }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach

            <div class="flex items-center justify-between">
                <a href="{{ route('peminjam.bookings.index') }}"
                    class="text-sm text-gray-600 underline hover:text-gray-900">Kembali</a>

                @if (in_array($booking->status, ['pending', 'approved'], true) && $booking->start_at->isFuture())
                    <form method="POST" action="{{ route('peminjam.bookings.cancel', $booking) }}"
                        onsubmit="return confirm('Batalkan peminjaman ini?')">
                        @csrf
                        <x-danger-button type="submit">Batalkan Peminjaman</x-danger-button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
