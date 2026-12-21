<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detail Pengajuan {{ $booking->booking_code }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif

            @if ($alreadyBooked && $canDecide)
                <div class="p-4 bg-red-100 text-red-800 rounded-md text-sm">
                    Ruangan ini sudah disetujui untuk peminjam lain pada jadwal yang beririsan, jadi pengajuan ini tidak
                    dapat disetujui. Silakan tolak dengan catatan.
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-700 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-gray-900">Ruangan: {{ $bookingRoom->room->name }}</span>
                    <x-status-badge :status="$bookingRoom->status" :label="\App\Models\Booking::STATUS_LABELS[$bookingRoom->status] ?? $bookingRoom->status" />
                </div>
                <div><span class="text-gray-500">Peminjam:</span> {{ $booking->borrower_name }}</div>
                @if ($booking->user)
                    <div><span class="text-gray-500">Kontak:</span>
                        {{ $booking->user->email }}{{ $booking->user->phone ? ' / ' . $booking->user->phone : '' }}
                    </div>
                    <div><span class="text-gray-500">Unit:</span> {{ $booking->user->unit ?? '-' }}</div>
                @endif
                <div><span class="text-gray-500">Mulai:</span> {{ $booking->start_at->format('d/m/Y H:i') }}</div>
                <div><span class="text-gray-500">Selesai:</span> {{ $booking->end_at->format('d/m/Y H:i') }}</div>
                <div><span class="text-gray-500">Keperluan:</span> {{ $booking->purpose }}</div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm">
                <div class="font-semibold text-gray-900">Langkah Persetujuan</div>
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
                                <x-status-badge :status="$approval->status" :label="\App\Models\BookingApproval::STATUS_LABELS[$approval->status] ??
                                    $approval->status" />
                            </div>
                            @if ($approval->note)
                                <div class="text-xs text-gray-500">Catatan: {{ $approval->note }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm">
                <div class="font-semibold text-gray-900">Pengajuan Lain yang Bersaing</div>
                @forelse ($competing as $other)
                    <div class="mt-2 text-gray-600">
                        {{ $other->booking->booking_code }}, {{ $other->booking->borrower_name }}:
                        {{ $other->booking->start_at->format('d/m/Y H:i') }} s.d.
                        {{ $other->booking->end_at->format('d/m/Y H:i') }}
                    </div>
                @empty
                    <p class="mt-2 text-gray-500">Tidak ada pengajuan lain pada jadwal yang beririsan.</p>
                @endforelse
            </div>

            @if ($canDecide)
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <form method="POST" action="{{ route('petugas-ruangan.requests.approve', $bookingRoom) }}">
                        @csrf
                        <x-input-label for="note" value="Catatan (wajib jika menolak)" />
                        <textarea id="note" name="note" rows="3"
                            class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('note') }}</textarea>
                        <x-input-error :messages="$errors->get('note')" class="mt-2" />

                        <div class="flex items-center justify-end mt-4 gap-3">
                            <a href="{{ route('petugas-ruangan.requests.index') }}"
                                class="text-sm text-gray-600 underline hover:text-gray-900">Kembali</a>
                            <x-danger-button type="submit"
                                formaction="{{ route('petugas-ruangan.requests.reject', $bookingRoom) }}"
                                onclick="return confirm('Tolak pengajuan ini?')">
                                Tolak
                            </x-danger-button>
                            <x-primary-button :disabled="$alreadyBooked">Setujui</x-primary-button>
                        </div>
                    </form>
                </div>
            @else
                <a href="{{ route('petugas-ruangan.requests.index') }}"
                    class="text-sm text-gray-600 underline hover:text-gray-900">Kembali</a>
            @endif
        </div>
    </div>
</x-app-layout>
