@php
    $isEdit = isset($room);
    $assigned = old('officers', $isEdit ? $room->officers->pluck('id')->all() : []);
    $checklist = old(
        'checklist',
        $isEdit ? $room->checklistItems->pluck('name')->implode("\n") : "Meja\nKursi\nAC\nLampu",
    );
@endphp

<div>
    <x-input-label for="code" value="Kode Ruangan" />
    <x-text-input id="code" class="block mt-1 w-full" type="text" name="code" :value="old('code', $room->code ?? '')" required
        autofocus />
    <x-input-error :messages="$errors->get('code')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="name" value="Nama Ruangan" />
    <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $room->name ?? '')" required />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="location" value="Lokasi" />
    <x-text-input id="location" class="block mt-1 w-full" type="text" name="location" :value="old('location', $room->location ?? '')" />
    <x-input-error :messages="$errors->get('location')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="capacity" value="Kapasitas (orang)" />
    <x-text-input id="capacity" class="block mt-1 w-full" type="number" min="1" name="capacity"
        :value="old('capacity', $room->capacity ?? 1)" required />
    <x-input-error :messages="$errors->get('capacity')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="status" value="Status" />
    <select id="status" name="status"
        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        required>
        @foreach (\App\Models\Room::STATUS_LABELS as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $room->status ?? 'active') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('status')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="description" value="Deskripsi" />
    <textarea id="description" name="description" rows="3"
        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description', $room->description ?? '') }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="photo" value="Foto (opsional, maks. 2 MB)" />
    @if ($isEdit && $room->photoUrl())
        <img src="{{ $room->photoUrl() }}" alt="Foto {{ $room->name }}" class="mt-2 h-24 rounded-md object-cover">
    @endif
    <input id="photo" type="file" name="photo" accept="image/*"
        class="block mt-2 w-full text-sm text-gray-600">
    <x-input-error :messages="$errors->get('photo')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="checklist" value="Checklist pemeriksaan (satu item per baris)" />
    <textarea id="checklist" name="checklist" rows="5"
        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ $checklist }}</textarea>
    <x-input-error :messages="$errors->get('checklist')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label value="Petugas Ruangan yang bertanggung jawab" />
    <div class="mt-2 space-y-2">
        @forelse ($officers as $officer)
            <label class="flex items-center">
                <input type="checkbox" name="officers[]" value="{{ $officer->id }}"
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                    @checked(in_array($officer->id, $assigned))>
                <span class="ms-2 text-sm text-gray-700">{{ $officer->name }} ({{ $officer->email }})</span>
            </label>
        @empty
            <p class="text-sm text-gray-500">Belum ada akun Petugas Ruangan aktif. Minta Super Admin membuatnya.</p>
        @endforelse
    </div>
    <x-input-error :messages="$errors->get('officers')" class="mt-2" />
</div>

<div class="flex items-center justify-end mt-6 gap-3">
    <a href="{{ route('sarpras.rooms.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
    <x-primary-button>Simpan</x-primary-button>
</div>
