<x-public-layout>
    <header class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('landing') }}" class="text-xl font-bold text-gray-900">SIMFAS</a>

            <nav class="flex flex-wrap items-center gap-4 text-sm">
                <a href="#ruangan" class="text-gray-600 hover:text-gray-900">Ruangan</a>
                <a href="#inventaris" class="text-gray-600 hover:text-gray-900">Inventaris</a>
                <a href="#panduan" class="text-gray-600 hover:text-gray-900">Panduan</a>

                @auth
                    <a href="{{ route('dashboard') }}"
                        class="px-4 py-2 bg-gray-800 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-700">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="text-gray-600 hover:text-gray-900">Login Peminjam</a>
                    <a href="{{ route('staff.login') }}" class="text-gray-600 hover:text-gray-900">Login Staf</a>
                    <a href="{{ route('register') }}"
                        class="px-4 py-2 bg-gray-800 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-gray-700">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    <section class="bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900">Sistem Informasi Manajemen Fasilitas</h1>
            <p class="mt-4 max-w-2xl mx-auto text-gray-600">
                Kelola peminjaman ruangan dan inventaris secara terintegrasi, terstruktur, dan terdokumentasi:
                dari pengajuan, persetujuan, penggunaan, hingga pengembalian.
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                        class="px-6 py-3 bg-gray-800 text-white rounded-md text-sm font-semibold hover:bg-gray-700">Buka
                        Dashboard</a>
                @else
                    <a href="{{ route('register') }}"
                        class="px-6 py-3 bg-gray-800 text-white rounded-md text-sm font-semibold hover:bg-gray-700">Daftar
                        Sebagai Peminjam</a>
                    <a href="{{ route('login') }}"
                        class="px-6 py-3 bg-white border border-gray-300 text-gray-700 rounded-md text-sm font-semibold hover:bg-gray-50">Masuk</a>
                @endauth
            </div>
        </div>
    </section>

    <section id="ruangan" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <h2 class="text-2xl font-semibold text-gray-900">Daftar Ruangan</h2>
        <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($rooms as $room)
                <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                    @if ($room->photoUrl())
                        <img src="{{ $room->photoUrl() }}" alt="{{ $room->name }}" class="h-40 w-full object-cover">
                    @else
                        <div class="h-40 w-full bg-gray-200 flex items-center justify-center text-gray-400 text-sm">
                            Tanpa foto</div>
                    @endif
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900">{{ $room->name }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ $room->location ?? 'Lokasi belum diisi' }}</p>
                        <p class="mt-1 text-sm text-gray-600">Kapasitas {{ $room->capacity }} orang</p>
                    </div>
                </div>
            @empty
                <p class="text-gray-500">Belum ada ruangan yang tersedia.</p>
            @endforelse
        </div>
    </section>

    <section id="inventaris" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <h2 class="text-2xl font-semibold text-gray-900">Daftar Inventaris</h2>
        <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($items as $item)
                <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                    @if ($item->photoUrl())
                        <img src="{{ $item->photoUrl() }}" alt="{{ $item->name }}" class="h-40 w-full object-cover">
                    @else
                        <div class="h-40 w-full bg-gray-200 flex items-center justify-center text-gray-400 text-sm">
                            Tanpa foto</div>
                    @endif
                    <div class="p-4">
                        <h3 class="font-semibold text-gray-900">{{ $item->name }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ $item->category->name ?? 'Tanpa kategori' }}</p>
                        <p class="mt-1 text-sm text-gray-600">Stok {{ $item->available_stock }} {{ $item->unit }}
                        </p>
                    </div>
                </div>
            @empty
                <p class="text-gray-500">Belum ada inventaris yang tersedia.</p>
            @endforelse
        </div>
    </section>

    <section id="panduan" class="bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <h2 class="text-2xl font-semibold text-gray-900">Panduan Peminjaman</h2>
            <ol class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5 text-sm text-gray-700">
                <li class="p-4 bg-gray-50 rounded-lg"><strong>1. Daftar dan login.</strong> Buat akun peminjam dan
                    verifikasi email.</li>
                <li class="p-4 bg-gray-50 rounded-lg"><strong>2. Ajukan peminjaman.</strong> Pilih ruangan atau barang,
                    tentukan tanggal, waktu, dan keperluan.</li>
                <li class="p-4 bg-gray-50 rounded-lg"><strong>3. Tunggu persetujuan.</strong> Petugas dan Admin Sarpras
                    memeriksa pengajuanmu.</li>
                <li class="p-4 bg-gray-50 rounded-lg"><strong>4. Terima Booking Pass.</strong> Dokumen PDF dengan QR
                    Code dikirim lewat email dan WhatsApp.</li>
                <li class="p-4 bg-gray-50 rounded-lg"><strong>5. Gunakan dan kembalikan.</strong> Tunjukkan QR Code ke
                    petugas, lalu kembalikan fasilitas dalam kondisi baik.</li>
            </ol>
        </div>
    </section>

    <footer class="py-6 text-center text-sm text-gray-500">
        &copy; {{ date('Y') }} SIMFAS
    </footer>
</x-public-layout>
