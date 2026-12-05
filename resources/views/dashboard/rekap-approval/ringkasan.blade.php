<table class="w-full text-left text-sm text-gray-700">
    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-600">
        <tr>
            <th scope="col" class="px-5 py-3.5">Mahasiswa</th>
            <th scope="col" class="px-4 py-3.5">NIM</th>
            <th scope="col" class="px-4 py-3.5 text-right">Total Aktivitas</th>
            <th scope="col" class="px-4 py-3.5 text-right">Disetujui</th>
            <th scope="col" class="px-4 py-3.5 text-right">Revisi</th>
            <th scope="col" class="px-5 py-3.5 text-right">Menunggu</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-100">
        @forelse($rekap as $row)
            <tr class="transition hover:bg-gray-50/80">
                <td class="px-5 py-3.5">
                    @if($selected || !$mahasiswa)
                        <span class="font-semibold text-gray-900">{{ $row->name }}</span>
                    @else
                        <a class="font-semibold text-vokasi-dark hover:underline"
                           href="{{ route('dashboard-rekap-approval', ['mahasiswa_id' => $row->id]) }}">
                            {{ $row->name }}
                        </a>
                    @endif
                    @include('dashboard.rekap-approval.penempatan', ['assignments' => $placements->get($row->id, collect())])
                </td>
                <td class="px-4 py-3.5 font-mono text-xs text-gray-600">{{ $row->mahasiswaProfile?->nim ?? '—' }}</td>
                <td class="px-4 py-3.5 text-right font-semibold text-gray-900">{{ $row->total ?? 0 }}</td>
                <td class="px-4 py-3.5 text-right">
                    <span class="inline-flex min-w-[2rem] justify-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                        {{ $row->disetujui ?? 0 }}
                    </span>
                </td>
                <td class="px-4 py-3.5 text-right">
                    <span class="inline-flex min-w-[2rem] justify-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                        {{ $row->revisi ?? 0 }}
                    </span>
                </td>
                <td class="px-5 py-3.5 text-right">
                    <span class="inline-flex min-w-[2rem] justify-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-700">
                        {{ $row->menunggu ?? 0 }}
                    </span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="px-5 py-8 text-center text-sm text-gray-500">
                    Belum ada mahasiswa bimbingan.
                </td>
            </tr>
        @endforelse
    </tbody>
    @if(!$selected && $rekap->isNotEmpty())
        <tfoot class="border-t border-gray-200 bg-gray-50 font-semibold text-gray-900">
            <tr>
                <th scope="row" colspan="2" class="px-5 py-3.5 text-left text-xs uppercase tracking-wider text-gray-600">
                    Total ({{ $rekap->count() }} mahasiswa)
                </th>
                <td class="px-4 py-3.5 text-right">{{ $rekap->sum('total') }}</td>
                <td class="px-4 py-3.5 text-right text-emerald-700">{{ $rekap->sum('disetujui') }}</td>
                <td class="px-4 py-3.5 text-right text-amber-700">{{ $rekap->sum('revisi') }}</td>
                <td class="px-5 py-3.5 text-right text-gray-700">{{ $rekap->sum('menunggu') }}</td>
            </tr>
        </tfoot>
    @endif
</table>
