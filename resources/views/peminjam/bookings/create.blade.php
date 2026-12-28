<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Ajukan Peminjaman
        </h2>
    </x-slot>

    @php
        $selectedRooms = array_map('intval', old('rooms', request()->filled('room') ? [(int) request('room')] : []));
    @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="mb-4 p-3 bg-blue-50 text-blue-800 rounded-md text-sm">
                    Pengajuan pada jadwal yang sama dengan peminjam lain tetap diterima. Admin Sarpras yang menentukan
                    pengajuan mana yang disetujui.
                    Lihat <a href="{{ route('peminjam.calendar.index') }}" class="underline">kalender ketersediaan</a>
                    untuk memilih waktu.
                </div>

                <form method="POST" action="{{ route('peminjam.bookings.store') }}">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="start_at" value="Waktu Mulai" />
                            <x-text-input id="start_at" class="block mt-1 w-full" type="datetime-local" name="start_at"
                                :value="old('start_at', request('start_at'))" required />
                            <x-input-error :messages="$errors->get('start_at')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="end_at" value="Waktu Selesai" />
                            <x-text-input id="end_at" class="block mt-1 w-full" type="datetime-local" name="end_at"
                                :value="old('end_at', request('end_at'))" required />
                            <x-input-error :messages="$errors->get('end_at')" class="mt-2" />
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-input-label for="purpose" value="Keperluan Peminjaman" />
                        <textarea id="purpose" name="purpose" rows="3" required
                            class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('purpose') }}</textarea>
                        <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
                    </div>

                    <div class="mt-6">
                        <x-input-label value="Ruangan" />
                        <div class="mt-2 space-y-2">
                            @forelse ($rooms as $room)
                                <label class="flex items-center" data-room-row="{{ $room->id }}">
                                    <input type="checkbox" name="rooms[]" value="{{ $room->id }}" data-room-checkbox
                                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        @checked(in_array($room->id, $selectedRooms))>
                                    <span class="ms-2 text-sm text-gray-700">
                                        {{ $room->name }}
                                        <span class="text-gray-500">(kapasitas
                                            {{ $room->capacity }}{{ $room->location ? ', ' . $room->location : '' }})</span>
                                        <span class="ms-1 text-xs" data-room-note></span>
                                    </span>
                                </label>
                            @empty
                                <p class="text-sm text-gray-500">Belum ada ruangan yang tersedia.</p>
                            @endforelse
                        </div>
                        <x-input-error :messages="$errors->get('rooms')" class="mt-2" />
                    </div>

                    <div class="mt-6">
                        <x-input-label value="Barang Inventaris (isi jumlah, kosongkan atau 0 jika tidak dipinjam)" />
                        <div class="mt-2 space-y-2">
                            @forelse ($items as $item)
                                <div class="flex items-center justify-between gap-4" data-item-row="{{ $item->id }}"
                                    data-stock="{{ $item->available_stock }}" data-unit="{{ $item->unit }}">
                                    <span class="text-sm text-gray-700">
                                        {{ $item->name }}
                                        <span class="text-gray-500" data-item-note>(stok {{ $item->available_stock }}
                                            {{ $item->unit }}, pilih jadwal untuk melihat ketersediaan)</span>
                                    </span>
                                    <input type="number" min="0" max="{{ $item->available_stock }}"
                                        data-item-input name="items[{{ $item->id }}]"
                                        value="{{ old('items.' . $item->id, (int) request('item') === $item->id ? 1 : 0) }}"
                                        class="w-24 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">Belum ada barang yang tersedia.</p>
                            @endforelse
                        </div>
                        <x-input-error :messages="$errors->get('items')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end mt-6 gap-3">
                        <a href="{{ route('peminjam.bookings.index') }}"
                            class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
                        <x-primary-button>Kirim Pengajuan</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const url = @json(route('peminjam.bookings.availability'));
            const startEl = document.getElementById('start_at');
            const endEl = document.getElementById('end_at');

            const roomRows = document.querySelectorAll('[data-room-row]');
            const itemRows = document.querySelectorAll('[data-item-row]');

            function setNote(el, text, colorClass) {
                el.textContent = text;
                el.className = el.className.replace(/\btext-(gray|red|green|yellow)-\d+\b/g, '').trim() + ' ' +
                    colorClass;
            }

            function reset() {
                roomRows.forEach((row) => {
                    const box = row.querySelector('[data-room-checkbox]');
                    box.disabled = false;
                    setNote(row.querySelector('[data-room-note]'), '', 'text-gray-500');
                });

                itemRows.forEach((row) => {
                    const input = row.querySelector('[data-item-input]');
                    const stock = row.dataset.stock;
                    input.disabled = false;
                    input.max = stock;
                    setNote(
                        row.querySelector('[data-item-note]'),
                        '(stok ' + stock + ' ' + row.dataset.unit +
                        ', pilih jadwal untuk melihat ketersediaan)',
                        'text-gray-500'
                    );
                });
            }

            async function refresh() {
                if (!startEl.value || !endEl.value || endEl.value <= startEl.value) {
                    reset();
                    return;
                }

                const params = new URLSearchParams({
                    start_at: startEl.value,
                    end_at: endEl.value
                });

                try {
                    const response = await fetch(url + '?' + params.toString(), {
                        headers: {
                            'Accept': 'application/json'
                        },
                    });

                    if (!response.ok) {
                        reset();
                        return;
                    }

                    const data = await response.json();

                    roomRows.forEach((row) => {
                        const state = data.rooms[row.dataset.roomRow];
                        const box = row.querySelector('[data-room-checkbox]');
                        const note = row.querySelector('[data-room-note]');

                        if (state === 'booked') {
                            box.checked = false;
                            box.disabled = true;
                            setNote(note, 'sudah terisi pada jadwal ini', 'text-red-600');
                        } else if (state === 'mine') {
                            box.checked = false;
                            box.disabled = true;
                            setNote(note, 'kamu sudah mengajukan ruangan ini pada jadwal ini',
                                'text-yellow-600');
                        } else {
                            box.disabled = false;
                            setNote(note, 'tersedia pada jadwal ini', 'text-green-600');
                        }
                    });

                    itemRows.forEach((row) => {
                        const free = data.items[row.dataset.itemRow];
                        const input = row.querySelector('[data-item-input]');
                        const note = row.querySelector('[data-item-note]');
                        const unit = row.dataset.unit;

                        if (free === undefined) {
                            return;
                        }

                        if (free <= 0) {
                            input.value = 0;
                            input.disabled = true;
                            setNote(note, '(habis pada jadwal ini)', 'text-red-600');
                        } else {
                            input.disabled = false;
                            input.max = free;
                            setNote(note, '(tersedia ' + free + ' ' + unit + ' pada jadwal ini)',
                                'text-green-600');
                        }
                    });
                } catch (error) {
                    reset();
                }
            }

            startEl.addEventListener('change', refresh);
            endEl.addEventListener('change', refresh);

            refresh();
        });
    </script>
</x-app-layout>
