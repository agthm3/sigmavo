<table class="w-full text-left text-sm text-gray-700">
    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-600">
        <tr>
            <th scope="col" class="px-5 py-3.5">Tanggal</th>
            <th scope="col" class="px-4 py-3.5">Kegiatan</th>
            <th scope="col" class="px-4 py-3.5">Status</th>
            <th scope="col" class="px-5 py-3.5">Catatan {{ $roleLabel }}</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
        @forelse($entries as $entry)
            @php
                $statusValue = $entry->{$statusColumn};
                $badgeClasses = match ($statusValue) {
                    'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                    'revisi' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                    default => 'bg-gray-100 text-gray-700 ring-gray-500/20',
                };
            @endphp
            <tr class="transition hover:bg-gray-50/80">
                <td class="px-5 py-3.5 whitespace-nowrap align-top font-medium text-gray-900">
                    {{ $entry->tanggal?->format('d/m/Y') }}
                </td>
                <td class="px-4 py-3.5 align-top whitespace-pre-line break-words text-gray-700">
                    {{ $entry->uraian_kegiatan }}
                </td>
                <td class="px-4 py-3.5 align-top whitespace-nowrap">
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badgeClasses }}">
                        {{ $statusLabels[$statusValue] ?? '—' }}
                    </span>
                </td>
                <td class="px-5 py-3.5 align-top whitespace-pre-line break-words text-gray-600">
                    {{ $entry->{$catatanColumn} ?: '—' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="px-5 py-8 text-center text-sm text-gray-500">
                    Mahasiswa ini belum memiliki logbook.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
