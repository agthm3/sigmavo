@extends('layouts.dashboard')

@section('content')
<main class="flex-1 overflow-y-auto bg-gray-50 p-4 lg:p-6">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Rekap Approval Logbook</h1>
                <p class="mt-1 text-sm text-gray-600">Status verifikasi logbook oleh {{ $roleLabel }}.</p>
            </div>
            <a href="{{ route('dashboard-rekap-approval-pdf', $selected ? ['mahasiswa_id' => $selected->id] : []) }}"
               class="rounded-lg bg-vokasi-dark px-4 py-2 text-sm font-semibold text-white">
                Ekspor PDF
            </a>
        </header>

        <form method="GET" action="{{ route('dashboard-rekap-approval') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4">
            @php
                $studentOptions = $mahasiswa->map(fn ($student) => [
                    'id' => (string) $student->id,
                    'label' => $student->name.($student->mahasiswaProfile?->nim ? ' · '.$student->mahasiswaProfile->nim : ''),
                ])->prepend(['id' => '', 'label' => 'Semua mahasiswa bimbingan'])->values();
                $currentOption = $studentOptions->firstWhere('id', (string) $selected?->id);
            @endphp
            <div class="relative w-full sm:w-80"
                 x-data="{ open: false, search: '', options: @js($studentOptions), selected: @js($currentOption),
                     get filtered() {
                         const query = this.search.trim().toLowerCase();
                         return this.options.filter(option => !option.id || option.label.toLowerCase().includes(query));
                     }
                 }"
                 @click.outside="open = false"
                 @keydown.escape="if (open) { open = false; $refs.trigger.focus(); }">
                <label for="mahasiswa-picker" class="mb-1 block text-sm font-medium text-gray-700">Mahasiswa</label>
                <input type="hidden" name="mahasiswa_id" value="{{ $selected?->id }}" :value="selected.id">
                <button type="button" id="mahasiswa-picker" x-ref="trigger" aria-controls="mahasiswa-options"
                        :aria-expanded="open.toString()"
                        @click="open = !open; if (open) { search = ''; $nextTick(() => $refs.search.focus()); }"
                        class="flex w-full items-center justify-between gap-2 rounded-lg border border-gray-300 px-3 py-2 text-left text-sm">
                    <span class="truncate" x-text="selected.label">{{ $currentOption['label'] }}</span>
                    <i class="fas fa-chevron-down text-xs text-gray-500" aria-hidden="true"></i>
                </button>
                <div id="mahasiswa-options" x-show="open" x-cloak
                     class="absolute z-30 mt-1 w-full rounded-xl border border-gray-200 bg-white p-2 shadow-lg">
                    <input type="search" x-ref="search" x-model="search" aria-label="Cari mahasiswa berdasarkan nama atau NIM"
                           @keydown.enter.prevent
                           placeholder="Cari nama atau NIM…" class="mb-2 w-full rounded-lg border-gray-300 text-sm">
                    <div class="max-h-56 overflow-y-auto">
                        <template x-for="option in filtered" :key="option.id">
                            <button type="button" :aria-pressed="(selected.id === option.id).toString()"
                                    @click="selected = option; open = false; $refs.trigger.focus()"
                                    :class="{ 'bg-teal-50 font-semibold': selected.id === option.id }"
                                    class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-gray-100"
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
            <button type="submit" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Tampilkan
            </button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
            @include('dashboard.rekap-approval.ringkasan')
        </div>

        @if($selected)
            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-gray-800">Detail Logbook {{ $selected->name }}</h2>
                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
                    @include('dashboard.rekap-approval.detail')
                </div>
                {{ $entries->links() }}
            </section>
        @endif
    </div>
</main>
@endsection
