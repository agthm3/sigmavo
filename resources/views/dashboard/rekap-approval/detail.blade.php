<table class="w-full text-left text-sm text-gray-700">
    <thead class="bg-gray-100 text-gray-800">
        <tr>
            <th scope="col" class="p-3">Tanggal</th>
            <th scope="col" class="p-3">Kegiatan</th>
            <th scope="col" class="p-3">Status</th>
            <th scope="col" class="p-3">Catatan {{ $roleLabel }}</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
        @forelse($entries as $entry)
            <tr>
                <td class="p-3 whitespace-nowrap align-top">{{ $entry->tanggal?->format('d/m/Y') }}</td>
                <td class="p-3 align-top whitespace-pre-line break-words">{{ $entry->uraian_kegiatan }}</td>
                <td class="p-3 align-top">{{ $statusLabels[$entry->{$statusColumn}] ?? '—' }}</td>
                <td class="p-3 align-top whitespace-pre-line break-words">{{ $entry->{$catatanColumn} ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="p-3">Mahasiswa ini belum memiliki logbook.</td></tr>
        @endforelse
    </tbody>
</table>
