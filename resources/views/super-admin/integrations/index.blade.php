<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Integrasi API
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-md text-sm">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="p-4 bg-red-100 text-red-800 rounded-md text-sm">{{ session('error') }}</div>
            @endif

            @foreach ($groups as $group => $definition)
                @php
                    $saved = $stored[$group] ?? [];
                    $configured = collect(array_keys($definition['fields']))->every(fn ($key) => ! empty($saved[$key]));
                    $isActive = old('_group') === $group;
                    $result = session('test_result');
                @endphp

                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-900">{{ $definition['label'] }}</h3>
                        @if ($configured)
                            <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Terkonfigurasi</span>
                        @else
                            <span class="px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-700">Belum lengkap</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('super-admin.integrations.update', $group) }}" class="mt-2">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_group" value="{{ $group }}">

                        @foreach ($definition['fields'] as $key => $field)
                            @php
                                $isSecret = ! empty($field['secret']);
                                $value = $isSecret ? '' : old($key, $saved[$key] ?? ($field['default'] ?? ''));
                                $placeholder = ($isSecret && ! empty($saved[$key])) ? 'Tersimpan. Kosongkan jika tidak diubah.' : '';
                            @endphp

                            <div class="mt-4">
                                <x-input-label :for="$group.'_'.$key" :value="$field['label']" />

                                @if (! empty($field['textarea']))
                                    <textarea id="{{ $group.'_'.$key }}" name="{{ $key }}" rows="6"
                                              placeholder="{{ $placeholder }}"
                                              class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm font-mono text-xs">{{ $value }}</textarea>
                                @else
                                    <x-text-input :id="$group.'_'.$key" class="block mt-1 w-full"
                                                  :type="$isSecret ? 'password' : 'text'"
                                                  :name="$key" :value="$value" :placeholder="$placeholder"
                                                  autocomplete="off" />
                                @endif

                                @if ($isActive)
                                    <x-input-error :messages="$errors->get($key)" class="mt-2" />
                                @endif
                            </div>
                        @endforeach

                        <div class="flex justify-end mt-4">
                            <x-primary-button>Simpan</x-primary-button>
                        </div>
                    </form>

                    <hr class="my-4">

                    <form method="POST" action="{{ route('super-admin.integrations.test', $group) }}" class="flex flex-col gap-2 sm:flex-row sm:items-start">
                        @csrf
                        <input type="hidden" name="_group" value="{{ $group }}">

                        @if ($group === 'whatsapp' || $group === 'email')
                            <div class="w-full sm:w-80">
                                <x-text-input class="block w-full" type="text" name="test_to"
                                              :value="$isActive ? old('test_to') : ''"
                                              :placeholder="$group === 'whatsapp' ? 'Nomor tujuan: 6281234567890' : 'Email tujuan'" />
                                @if ($isActive)
                                    <x-input-error :messages="$errors->get('test_to')" class="mt-2" />
                                @endif
                            </div>
                        @endif

                        <x-secondary-button type="submit">Tes Koneksi</x-secondary-button>
                    </form>

                    @if ($result && $result['group'] === $group)
                        <div class="mt-4 p-3 rounded-md text-sm {{ $result['ok'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $result['message'] }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
