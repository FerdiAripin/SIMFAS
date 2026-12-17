@php
    $isEdit = isset($user);
    $isBorrower = $isEdit && $user->hasRole('peminjam');
    $isSelf = $isEdit && $user->id === auth()->id();
    $currentRole = $isEdit ? $user->roles->first()->name ?? null : null;
@endphp

<div>
    <x-input-label for="name" value="Nama" />
    <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $user->name ?? '')" required
        autofocus />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="email" value="Email" />
    <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $user->email ?? '')" required />
    <x-input-error :messages="$errors->get('email')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="phone" value="Nomor WhatsApp (contoh: 6281234567890)" />
    <x-text-input id="phone" class="block mt-1 w-full" type="text" name="phone" :value="old('phone', $user->phone ?? '')" />
    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="nip_nik" value="NIP / NIK" />
    <x-text-input id="nip_nik" class="block mt-1 w-full" type="text" name="nip_nik" :value="old('nip_nik', $user->nip_nik ?? '')" />
    <x-input-error :messages="$errors->get('nip_nik')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="unit" value="Unit / Divisi" />
    <x-text-input id="unit" class="block mt-1 w-full" type="text" name="unit" :value="old('unit', $user->unit ?? '')" />
    <x-input-error :messages="$errors->get('unit')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="role" value="Role" />
    @if ($isBorrower)
        <p class="mt-1 text-sm text-gray-700">Peminjam</p>
    @elseif ($isSelf)
        <p class="mt-1 text-sm text-gray-700">{{ ucwords(str_replace('_', ' ', $currentRole)) }} (akun sendiri, tidak
            dapat diubah)</p>
    @else
        <select id="role" name="role"
            class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
            required>
            <option value="">Pilih role</option>
            @foreach ($roles as $role)
                <option value="{{ $role->name }}" @selected(old('role', $currentRole) === $role->name)>
                    {{ ucwords(str_replace('_', ' ', $role->name)) }}
                </option>
            @endforeach
        </select>
    @endif
    <x-input-error :messages="$errors->get('role')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="password" :value="$isEdit ? 'Password baru (kosongkan jika tidak diubah)' : 'Password'" />
    <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" :required="!$isEdit"
        autocomplete="new-password" />
    <x-input-error :messages="$errors->get('password')" class="mt-2" />
</div>

<div class="mt-4">
    <x-input-label for="password_confirmation" value="Konfirmasi Password" />
    <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation"
        autocomplete="new-password" />
</div>

@unless ($isSelf)
    <div class="mt-4">
        <label for="is_active" class="inline-flex items-center">
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" type="checkbox" name="is_active" value="1"
                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                @checked(old('is_active', $isEdit ? $user->is_active : true))>
            <span class="ms-2 text-sm text-gray-600">Akun aktif</span>
        </label>
    </div>
@endunless

<div class="flex items-center justify-end mt-6 gap-3">
    <a href="{{ route('super-admin.users.index') }}"
        class="text-sm text-gray-600 underline hover:text-gray-900">Batal</a>
    <x-primary-button>Simpan</x-primary-button>
</div>
