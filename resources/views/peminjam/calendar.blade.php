<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Kalender Ketersediaan
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <label for="facility" class="block text-sm font-medium text-gray-700">Fasilitas</label>
                        <select id="facility"
                            class="mt-1 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <option value="">Semua ruangan dan barang</option>
                            <optgroup label="Ruangan">
                                @foreach ($rooms as $room)
                                    <option value="room:{{ $room->id }}">{{ $room->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Barang">
                                @foreach ($items as $item)
                                    <option value="item:{{ $item->id }}">{{ $item->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-sm text-gray-600">
                        <span class="inline-flex items-center"><span class="inline-block w-3 h-3 rounded-sm mr-2"
                                style="background:#dc2626"></span>Terisi</span>
                        <span class="inline-flex items-center"><span class="inline-block w-3 h-3 rounded-sm mr-2"
                                style="background:#f59e0b"></span>Diajukan (belum disetujui)</span>
                        <span class="inline-flex items-center"><span class="inline-block w-3 h-3 rounded-sm mr-2"
                                style="background:#2563eb"></span>Milikmu</span>
                    </div>
                </div>

                <p class="mt-3 text-xs text-gray-500">
                    Klik atau drag pada slot kosong untuk mengajukan peminjaman. Slot kuning masih bersaing, Admin
                    Sarpras yang menentukan pengajuan mana yang disetujui.
                </p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div id="calendar"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/locales-all.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const eventsUrl = @json(route('peminjam.calendar.events'));
            const createUrl = @json(route('peminjam.bookings.create'));
            const facility = document.getElementById('facility');

            const pad = (n) => String(n).padStart(2, '0');
            const toLocalInput = (d) =>
                d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) +
                'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());

            const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
                locale: 'id',
                initialView: 'timeGridWeek',
                height: 'auto',
                nowIndicator: true,
                slotMinTime: '06:00:00',
                slotMaxTime: '22:00:00',
                allDaySlot: false,
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay',
                },
                selectable: true,
                selectMirror: true,
                selectAllow: (info) => info.start >= new Date(),
                events: {
                    url: eventsUrl,
                    extraParams: () => ({
                        facility: facility.value
                    }),
                    failure: () => alert('Gagal memuat jadwal. Coba muat ulang halaman.'),
                },
                select: function(info) {
                    let start = info.start;
                    let end = info.end;

                    if (info.allDay) {
                        start = new Date(info.start.getFullYear(), info.start.getMonth(), info.start
                            .getDate(), 8, 0);
                        end = new Date(info.start.getFullYear(), info.start.getMonth(), info.start
                            .getDate(), 17, 0);
                    }

                    const params = new URLSearchParams({
                        start_at: toLocalInput(start),
                        end_at: toLocalInput(end),
                    });

                    if (facility.value.startsWith('room:')) {
                        params.set('room', facility.value.split(':')[1]);
                    } else if (facility.value.startsWith('item:')) {
                        params.set('item', facility.value.split(':')[1]);
                    }

                    window.location.href = createUrl + '?' + params.toString();
                },
            });

            calendar.render();

            facility.addEventListener('change', () => calendar.refetchEvents());
        });
    </script>
</x-app-layout>
