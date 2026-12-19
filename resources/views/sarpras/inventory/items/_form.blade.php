@php
    $isEdit = isset($item);
    $assigned = old('officers', $isEdit ? $item->officers->pluck('id')->all() : []);
@endphp

<div>
    <x-input-label for="code" value="Kode Barang" />
    <x-text-input id="code" class="block mt-1 w-full" type="text" name="code" :value="old('code', $item->code ?? '')" required
        autofocus />
    <x-input-error :messages="$errors->get('code')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="name" value="Nama Barang" />
    <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $item->name ?? '')" required />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="inventory_category_id" value="Kategori" />
    <select id="inventory_category_id" name="inventory_category_id"
        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
        <option value="">Tanpa kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected((string) old('inventory_category_id', $item->inventory_category_id ?? '') === (string) $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('inventory_category_id')" class="mt-2" />
</div>

<div class="mt-4 grid grid-cols-2 gap-4">
    <div>
        <x-input-label for="total_stock" value="Stok Total" />
        <x-text-input id="total_stock" class="block mt-1 w-full" type="number" min="0" name="total_stock"
            :value="old('total_stock', $item->total_stock ?? 0)" required />
        <x-input-error :messages="$errors->get('total_stock')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="unit" value="Satuan" />
        <x-text-input id="unit" class="block mt-1 w-full" type="text" name="unit" :value="old('unit', $item->unit ?? 'unit')"
            required />
        <x-input-error :messages="$errors->get('unit')" class="mt-2" />
    </div>
</div>

<div class="mt-4">
    <x-input-label for="status" value="Status" />
    <select id="status" name="status"
        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
        required>
        @foreach (\App\Models\InventoryItem::STATUS_LABELS as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $item->status ?? 'active') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('status')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="description" value="Deskripsi" />
    <textarea id="description" name="description" rows="3"
        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description', $item->description ?? '') }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="photo" value="Foto (opsional, maks. 2 MB)" />
    @if ($isEdit && $item->photoUrl())
        <img src="{{ $item->photoUrl() }}" alt="Foto {{ $item->name }}" class="mt-2 h-24 rounded-md object-cover">
    @endif
    <input id="photo" type="file" name="photo" accept="image/*"
        class="block mt-2 w-full text-sm text-gray-600">
    <x-input-error :messages="$errors->get('photo')" class="mt-2" />
</div>

<div class="mt-4 space-y-2">
    <label class="flex items-center">
        <input type="checkbox" name="is_high_value" value="1"
            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
            @checked(old('is_high_value', $item->is_high_value ?? false))>
        <span class="ms-2 text-sm text-gray-700">Barang bernilai tinggi</span>
    </label>
    <label class="flex items-center">
        <input type="checkbox" name="requires_admin_approval" value="1"
            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
            @checked(old('requires_admin_approval', $item->requires_admin_approval ?? false))>
        <span class="ms-2 text-sm text-gray-700">Berukuran besar / perlu pengawasan khusus</span>
    </label>
    <p class="text-xs text-gray-500">Salah satu dicentang berarti peminjaman butuh persetujuan tambahan Admin Sarpras.
    </p>
</div>

<div class="mt-4">
    <x-input-label value="Petugas Inventaris yang bertanggung jawab" />
    <div class="mt-2 space-y-2">
        @forelse ($officers as $officer)
            <label class="flex items-center">
                <input type="checkbox" name="officers[]" value="{{ $officer->id }}"
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                    @checked(in_array($officer->id, $assigned))>
                <span class="ms-2 text-sm text-gray-700">{{ $officer->name }} ({{ $officer->email }})</span>
            </label>
        @empty
            <p class="text-sm text-gray-500">Belum ada akun Petugas Inventaris aktif. Minta Super Admin membuatnya.</p>
        @endforelse
    </div>
    <x-input-error :messages="$errors->get('officers')" class="mt-2" />
</div>

<div class="flex items-center justify-end mt-6 gap-3">
    <a href="{{ route('sarpras.inventory-items.index') }}"
        class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
    <x-primary-button>Simpan</x-primary-button>
</div>
