@extends('layouts.dashboard')

@section('content')
<main class="flex-1 overflow-y-auto bg-gray-50 p-4 lg:p-8">
    <div class="mx-auto max-w-7xl space-y-6">
        {{-- Header --}}
        <header class="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 rounded-full bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700">
                    <i class="fas fa-clipboard-check" aria-hidden="true"></i>
                    <span>Verifikasi {{ $roleLabel }}</span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900">Rekap Approval Logbook</h1>
                <p class="text-sm text-gray-600">
                    Pantau progres verifikasi aktivitas magang mahasiswa bimbingan oleh {{ $roleLabel }}.
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <a id="export-pdf-btn"
                   href="{{ route('dashboard-rekap-approval-pdf', $selected ? ['mahasiswa_id' => $selected->id] : []) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-vokasi-dark px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:opacity-95 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i>
                    <span>Ekspor PDF</span>
                </a>
            </div>
        </header>

        {{-- Summary KPI Cards --}}
        @php
            $totalAktivitas = $rekap->sum('total');
            $totalDisetujui = $rekap->sum('disetujui');
            $totalRevisi = $rekap->sum('revisi');
            $totalMenunggu = $rekap->sum('menunggu');
        @endphp
        <section aria-label="Ringkasan Statistik" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Aktivitas</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        <i class="fas fa-list-ul text-xs" aria-hidden="true"></i>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $totalAktivitas }}</p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Disetujui</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <i class="fas fa-check text-xs" aria-hidden="true"></i>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $totalDisetujui }}</p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Revisi</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <i class="fas fa-rotate-left text-xs" aria-hidden="true"></i>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold text-amber-700">{{ $totalRevisi }}</p>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Menunggu</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100 text-gray-600">
                        <i class="fas fa-clock text-xs" aria-hidden="true"></i>
                    </span>
                </div>
                <p class="mt-2 text-2xl font-bold text-gray-700">{{ $totalMenunggu }}</p>
            </div>
        </section>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('dashboard-rekap-approval') }}"
              class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
            @php
                $studentOptions = $mahasiswa->map(fn ($student) => [
                    'id' => (string) $student->id,
                    'label' => $student->name.($student->mahasiswaProfile?->nim ? ' · '.$student->mahasiswaProfile->nim : ''),
                ])->prepend(['id' => '', 'label' => 'Semua mahasiswa bimbingan'])->values();
                $currentOption = $studentOptions->firstWhere('id', (string) $selected?->id);
            @endphp
            <div class="relative w-full sm:w-96"
                 x-data="{ open: false, search: '', options: @js($studentOptions), selected: @js($currentOption),
                     get filtered() {
                         const query = this.search.trim().toLowerCase();
                         return this.options.filter(option => !option.id || option.label.toLowerCase().includes(query));
                     }
                 }"
                 @click.outside="open = false"
                 @keydown.escape="if (open) { open = false; $refs.trigger.focus(); }">
                <label for="mahasiswa-picker" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-gray-600">
                    Filter Mahasiswa
                </label>
                <input type="hidden" name="mahasiswa_id" value="{{ $selected?->id }}" :value="selected.id">
                <button type="button" id="mahasiswa-picker" x-ref="trigger" aria-controls="mahasiswa-options"
                        :aria-expanded="open.toString()"
                        @click="open = !open; if (open) { search = ''; $nextTick(() => $refs.search.focus()); }"
                        class="flex w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3.5 py-2.5 text-left text-sm text-gray-800 transition hover:border-gray-400 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <span class="truncate" x-text="selected.label">{{ $currentOption['label'] }}</span>
                    <i class="fas fa-chevron-down text-xs text-gray-400" aria-hidden="true"></i>
                </button>
                <div id="mahasiswa-options" x-show="open" x-cloak
                     class="absolute z-30 mt-1.5 w-full rounded-xl border border-gray-200 bg-white p-2 shadow-xl">
                    <input type="search" x-ref="search" x-model="search" aria-label="Cari mahasiswa berdasarkan nama atau NIM"
                           @keydown.enter.prevent
                           placeholder="Cari nama atau NIM…"
                           class="mb-2 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/20">
                    <div class="max-h-56 overflow-y-auto space-y-0.5">
                        <template x-for="option in filtered" :key="option.id">
                            <button type="button" :aria-pressed="(selected.id === option.id).toString()"
                                    @click="selected = option; open = false; $refs.trigger.focus()"
                                    :class="{ 'bg-teal-50 text-teal-800 font-semibold': selected.id === option.id }"
                                    class="block w-full rounded-lg px-3 py-2 text-left text-sm text-gray-700 transition hover:bg-gray-100"
                                    x-text="option.label"></button>
                        </template>
                        <p x-show="search.trim() && filtered.length === 1" class="px-3 py-2 text-sm text-gray-500">
                            Mahasiswa tidak ditemukan.
                        </p>
                    </div>
                </div>
                @error('mahasiswa_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2">
                    Tampilkan
                </button>
                @if($selected)
                    <a href="{{ route('dashboard-rekap-approval') }}"
                       class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Ringkasan Table --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 bg-gray-50/60 px-5 py-3.5">
                <h2 class="text-sm font-semibold text-gray-800">
                    {{ $selected ? 'Ringkasan Mahasiswa Terpilih' : 'Ringkasan Seluruh Mahasiswa Bimbingan' }}
                </h2>
            </div>
            <div class="overflow-x-auto">
                @include('dashboard.rekap-approval.ringkasan')
            </div>
        </section>

        {{-- Detail Logbook --}}
        @if($selected)
            <section class="space-y-3">
                <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 bg-gray-50/60 px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-gray-800">
                            Detail Logbook &mdash; {{ $selected->name }}
                        </h2>
                        <span class="text-xs text-gray-500">
                            Menampilkan {{ $entries->count() }} dari {{ $entries->total() }} entri
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        @include('dashboard.rekap-approval.detail')
                    </div>
                </div>
                <div>
                    {{ $entries->links() }}
                </div>
            </section>
        @endif
    </div>
</main>

{{-- Modal Loading Ekspor PDF --}}
<div id="pdf-loading-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pdf-loading-title">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-xl">
        <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-600">
            <svg class="h-6 w-6 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>
        <h3 id="pdf-loading-title" class="text-base font-semibold text-gray-900">Sedang Memproses PDF</h3>
        <p class="mt-1.5 text-sm text-gray-600">
            Mohon tunggu, sistem sedang menyiapkan file rekap logbook. Jangan tutup halaman ini.
        </p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const exportBtn = document.getElementById('export-pdf-btn');
    const modal = document.getElementById('pdf-loading-modal');
    if (!exportBtn || !modal) return;

    exportBtn.addEventListener('click', async function (e) {
        e.preventDefault();

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        exportBtn.classList.add('pointer-events-none', 'opacity-60');

        try {
            const response = await fetch(exportBtn.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!response.ok) {
                throw new Error('Gagal membuat PDF (HTTP ' + response.status + ')');
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'rekap-approval-logbook.pdf';
            document.body.appendChild(a);
            a.click();
            a.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            alert(err.message || 'Terjadi kesalahan saat mengekspor PDF. Silakan coba lagi.');
        } finally {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            exportBtn.classList.remove('pointer-events-none', 'opacity-60');
        }
    });
});
</script>
@endsection
