<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Log Aktivitas
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="flex flex-col gap-2 sm:flex-row">
                <input type="text" name="q" value="{{ request('q') }}"
                    placeholder="Cari aktivitas, aksi, atau nama pengguna"
                    class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm w-full sm:w-96">
                <x-primary-button>Cari</x-primary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Waktu</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Pengguna</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Aktivitas</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">IP</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($logs as $log)
                            <tr class="align-top">
                                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                    {{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="px-4 py-3 text-gray-900">{{ $log->user_name ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-900">
                                    {{ $log->description }}
                                    @if ($log->subject_type)
                                        <div class="text-xs text-gray-500">{{ class_basename($log->subject_type) }}
                                            #{{ $log->subject_id }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $log->ip_address }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    @if ($log->properties)
                                        <details>
                                            <summary class="cursor-pointer text-indigo-600">Lihat</summary>
                                            <pre class="mt-2 text-xs whitespace-pre-wrap">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </details>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada aktivitas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $logs->links() }}
        </div>
    </div>
</x-app-layout>
