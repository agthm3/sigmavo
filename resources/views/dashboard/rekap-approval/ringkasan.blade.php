<table class="w-full text-left text-sm text-gray-700">
    <thead class="bg-gray-100 text-gray-800">
        <tr>
            <th scope="col" class="p-3">Mahasiswa</th>
            <th scope="col" class="p-3">NIM</th>
            <th scope="col" class="p-3 text-right">Total Aktivitas/Kehadiran</th>
            <th scope="col" class="p-3 text-right">Disetujui</th>
            <th scope="col" class="p-3 text-right">Revisi</th>
            <th scope="col" class="p-3 text-right">Menunggu</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
        @forelse($rekap as $row)
            <tr>
                <td class="p-3">
                    @if($selected || !$mahasiswa)
                        {{ $row->name }}
                    @else
                        <a class="font-medium text-vokasi-dark underline" href="{{ route('dashboard-rekap-approval', ['mahasiswa_id' => $row->id]) }}">
                            {{ $row->name }}
                        </a>
                    @endif
                    @include('dashboard.rekap-approval.penempatan', ['assignments' => $placements->get($row->id, collect())])
                </td>
                <td class="p-3">{{ $row->mahasiswaProfile?->nim ?? '—' }}</td>
                <td class="p-3 text-right">{{ $row->total ?? 0 }}</td>
                <td class="p-3 text-right">{{ $row->disetujui ?? 0 }}</td>
                <td class="p-3 text-right">{{ $row->revisi ?? 0 }}</td>
                <td class="p-3 text-right">{{ $row->menunggu ?? 0 }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-3">Belum ada mahasiswa bimbingan.</td></tr>
        @endforelse
    </tbody>
    @if(!$selected && $rekap->isNotEmpty())
        <tfoot class="border-t border-gray-200 bg-gray-50 font-semibold">
            <tr>
                <th scope="row" colspan="2" class="p-3">Total ({{ $rekap->count() }} mahasiswa)</th>
                <td class="p-3 text-right">{{ $rekap->sum('total') }}</td>
                <td class="p-3 text-right">{{ $rekap->sum('disetujui') }}</td>
                <td class="p-3 text-right">{{ $rekap->sum('revisi') }}</td>
                <td class="p-3 text-right">{{ $rekap->sum('menunggu') }}</td>
            </tr>
        </tfoot>
    @endif
</table>
