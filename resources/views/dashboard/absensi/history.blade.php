@extends('layouts.dashboard')

@section('content')
<main class="flex-1 overflow-y-auto bg-gray-50 p-4 lg:p-6">
    <div class="mx-auto max-w-6xl space-y-5">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold text-gray-900">Log Absensi</h1>
            @if ($riwayats->total())
                <a href="{{ route('dashboard-mahasiswa-log-absensi-pdf', $filters) }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-vokasi-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-vokasi-dark">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i> Unduh PDF
                </a>
            @endif
        </header>

        <form method="GET" action="{{ route('dashboard-mahasiswa-log-absensi') }}"
              class="rounded-xl border border-gray-200 bg-white p-4">
            <div class="flex flex-wrap items-end gap-3">
                @foreach (['dari' => 'Dari tanggal', 'sampai' => 'Sampai tanggal'] as $field => $label)
                    <label class="text-sm font-medium text-gray-700">
                        {{ $label }}
                        <input type="date" name="{{ $field }}" value="{{ old($field, $filters[$field] ?? '') }}"
                               class="mt-1 block rounded-lg border-gray-300 text-sm">
                    </label>
                @endforeach
                <button type="submit" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Filter
                </button>
                @if ($filters)
                    <a href="{{ route('dashboard-mahasiswa-log-absensi') }}" class="px-2 py-2 text-sm font-medium text-vokasi-primary">Reset</a>
                @endif
            </div>
            @foreach ($errors->all() as $error)
                <p class="mt-2 text-sm text-red-700">{{ $error }}</p>
            @endforeach
        </form>

        @forelse ($riwayats as $absensi)
            <article class="rounded-xl border border-gray-200 bg-white p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                    <h2 class="font-semibold text-gray-900">{{ $absensi->tanggal->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</h2>
                    <div class="flex flex-wrap gap-2 text-xs font-medium">
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">{{ ucfirst($absensi->tipe_kehadiran) }}</span>
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">@include('dashboard.absensi.verification-label')</span>
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-gray-700">{{ $absensi->jam_diperoleh }} jam tercatat</span>
                    </div>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach (['masuk' => 'Masuk', 'pulang' => 'Pulang'] as $tipe => $label)
                        @php
                            $foto = $absensi->{"foto_$tipe"};
                            $fotoTersedia = $foto && $disk->exists($foto);
                            $latitude = $absensi->{"latitude_$tipe"};
                            $longitude = $absensi->{"longitude_$tipe"};
                        @endphp
                        <section class="flex gap-4 rounded-lg border border-gray-100 bg-gray-50 p-3">
                            @if ($fotoTersedia)
                                <a href="{{ asset('storage/'.$foto) }}" target="_blank" rel="noopener" class="shrink-0">
                                    <img src="{{ asset('storage/'.$foto) }}" alt="Foto absen {{ $tipe }}"
                                         loading="lazy" class="h-20 w-20 rounded-lg object-cover">
                                </a>
                            @endif
                            <div class="min-w-0 space-y-1 text-sm text-gray-600">
                                <h3 class="font-semibold text-gray-900">{{ $label }}</h3>
                                <p>{{ $absensi->{"waktu_$tipe"} ?? 'Waktu belum tercatat' }} {{ $absensi->{"zona_waktu_$tipe"} }}</p>
                                @if (is_numeric($latitude) && is_numeric($longitude))
                                    <a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($latitude.','.$longitude) }}"
                                       target="_blank" rel="noopener noreferrer" class="block break-words font-medium text-vokasi-primary hover:underline">
                                        {{ $latitude }}, {{ $longitude }} <span class="block">Buka peta</span>
                                    </a>
                                @else
                                    <p>Lokasi belum tercatat</p>
                                @endif
                                @unless ($fotoTersedia)
                                    <p>Foto belum tersedia</p>
                                @endunless
                            </div>
                        </section>
                    @endforeach
                </div>

                @if ($absensi->alasan_izin || $absensi->surat_izin)
                    <div class="mt-3 space-y-1 text-sm text-gray-700">
                        @if ($absensi->alasan_izin)
                            <p class="whitespace-pre-line break-words"><span class="font-semibold">Alasan</span> {{ $absensi->alasan_izin }}</p>
                        @endif
                        @if ($absensi->surat_izin && $disk->exists($absensi->surat_izin))
                            <a href="{{ asset('storage/'.$absensi->surat_izin) }}" target="_blank" rel="noopener"
                               class="font-medium text-vokasi-primary hover:underline">Lihat surat pendukung</a>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <p class="rounded-xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-600">
                {{ $filters ? 'Tidak ada catatan absensi pada rentang tanggal ini.' : 'Belum ada catatan absensi.' }}
            </p>
        @endforelse

        {{ $riwayats->links() }}
    </div>
</main>
@endsection
