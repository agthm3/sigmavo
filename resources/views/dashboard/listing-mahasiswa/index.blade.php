@extends('layouts.dashboard')

@section('content')
    @php
        $convertGrade = function ($nilai) {
            if ($nilai === null) return ['-', '-', '-', false];
            if ($nilai >= 85.00) return ['A', '4,00', 'Lulus', true];
            if ($nilai >= 80.00) return ['A-', '3,75', 'Lulus', true];
            if ($nilai >= 75.00) return ['B+', '3,50', 'Lulus', true];
            if ($nilai >= 70.00) return ['B', '3,00', 'Lulus', true];
            if ($nilai >= 65.00) return ['B-', '2,75', 'Lulus', true];
            return ['E', '0,00', 'Tidak Lulus', false];
        };
    @endphp

    <div class="flex-1 flex flex-col h-screen overflow-hidden bg-gray-50"
         x-data="{ 
            openModal: false, 
            openExportModal: false, 
            activeMahasiswa: '', 
            activeInstansi: '',
            activeUrl: '',
            formScores: {},
            lockAfterSave: false
         }">
         
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 lg:p-6 flex flex-col relative custom-scrollbar">
            <div class="max-w-7xl mx-auto w-full flex-1 space-y-6">
                
                <!-- Page Header -->
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800 tracking-tight">
                            {{ $isDosenView ? 'Input & Riwayat Penilaian Magang' : 'Rekapitulasi Penilaian Akhir Magang' }}
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">
                            @if($isDosenView)
                                Pilih program studi, cari mahasiswa & instansi magang, lalu input nilai rubrik. Beberapa dosen dapat menilai mahasiswa yang sama (nilai akhir dirata-rata).
                            @else
                                Nilai akhir magang dihitung dari rata-rata evaluasi rubrik oleh seluruh Dosen Penilai.
                            @endif
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <button @click="openExportModal = true" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2 px-4 rounded-xl transition-colors shadow-sm flex items-center">
                            <i class="fas fa-file-pdf mr-2"></i> Export Berkas Lengkap (PDF)
                        </button>
                    </div>
                </div>

                @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex justify-between text-sm shadow-sm">
                    <div class="flex items-center gap-2"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900"><i class="fas fa-times"></i></button>
                </div>
                @endif
                
                @if(session('error'))
                <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-2xl flex justify-between text-sm shadow-sm">
                    <div class="flex items-center gap-2"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
                    <button onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-900"><i class="fas fa-times"></i></button>
                </div>
                @endif

                @if($isDosenView)
                    {{-- ============================================================ --}}
                    {{-- MODE DOSEN: FORM PILIH MAHASISWA + RIWAYAT PENILAIAN DOSEN   --}}
                    {{-- ============================================================ --}}
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6"
                         x-data="{
                            allOptions: @js($allMahasiswaOptions),
                            existingMap: @js($existingByPendaftaran),
                            selectedProdi: '',
                            searchQuery: '',
                            dropdownOpen: false,
                            selectedMhs: null,
                            get filteredOptions() {
                                return this.allOptions.filter(opt => {
                                    const matchProdi = !this.selectedProdi || String(opt.prodi_id) === String(this.selectedProdi);
                                    if (!matchProdi) return false;
                                    if (!this.searchQuery.trim()) return true;
                                    const q = this.searchQuery.toLowerCase();
                                    return (opt.nama && opt.nama.toLowerCase().includes(q))
                                        || (opt.nim && opt.nim.toLowerCase().includes(q))
                                        || (opt.instansi && opt.instansi.toLowerCase().includes(q));
                                });
                            },
                            selectMahasiswa(opt) {
                                this.selectedMhs = opt;
                                this.searchQuery = opt.nama + ' (' + opt.nim + ') — ' + opt.instansi;
                                this.dropdownOpen = false;
                            },
                            clearSelection() {
                                this.selectedMhs = null;
                                this.searchQuery = '';
                            },
                            openFormNilai() {
                                if (!this.selectedMhs) return;
                                const existing = this.existingMap[this.selectedMhs.id];
                                if (existing && existing.is_locked) {
                                    Swal.fire({
                                        icon: 'info',
                                        title: 'Penilaian Sudah Dikunci',
                                        text: 'Anda sudah menilai dan mengunci nilai untuk mahasiswa ini. Hubungi Admin jika perlu membuka kunci.',
                                        confirmButtonColor: '#0D9488'
                                    });
                                    return;
                                }
                                activeUrl = '{{ url('/penilaian/listing-mahasiswa') }}/' + this.selectedMhs.id + '/store';
                                activeMahasiswa = this.selectedMhs.nama + ' (' + this.selectedMhs.nim + ')';
                                activeInstansi = this.selectedMhs.instansi + ' • ' + this.selectedMhs.prodi_nama;
                                formScores = existing ? Object.assign({}, existing.scores) : {};
                                lockAfterSave = false;
                                openModal = true;
                            }
                         }">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-xl bg-vokasi-primary/10 text-vokasi-primary flex items-center justify-center shrink-0">
                                <i class="fas fa-clipboard-check text-lg"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-gray-800">Form Input Penilaian Mahasiswa</h3>
                                <p class="text-xs text-gray-500">Pilih Prodi lalu cari Nama / NIM / Instansi magang mahasiswa yang akan dinilai.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                            <!-- 1. Filter Prodi -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1.5">1. Program Studi</label>
                                <select x-model="selectedProdi" @change="clearSelection()" class="w-full px-3.5 py-2.5 text-xs bg-gray-50 border border-gray-300 rounded-xl focus:ring-2 focus:ring-vokasi-primary focus:outline-none">
                                    <option value="">-- Semua Program Studi --</option>
                                    @foreach($prodis as $prodi)
                                        <option value="{{ $prodi->id }}">{{ $prodi->nama_prodi }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- 2. Searchable Dropdown Mahasiswa & Instansi -->
                            <div class="md:col-span-6 relative" @click.away="dropdownOpen = false">
                                <label class="block text-xs font-bold text-gray-700 uppercase mb-1.5">2. Cari Nama / NIM / Instansi Magang</label>
                                <div class="relative">
                                    <i class="fas fa-search absolute left-3.5 top-3 text-gray-400 text-xs"></i>
                                    <input type="text"
                                           x-model="searchQuery"
                                           @focus="dropdownOpen = true"
                                           @input="dropdownOpen = true; selectedMhs = null"
                                           placeholder="Ketik nama mahasiswa, NIM, atau nama instansi..."
                                           class="w-full pl-9 pr-8 py-2.5 text-xs bg-white border border-gray-300 rounded-xl focus:ring-2 focus:ring-vokasi-primary focus:outline-none">
                                    <button type="button" x-show="searchQuery" @click="clearSelection(); dropdownOpen = true" class="absolute right-3 top-2.5 text-gray-400 hover:text-gray-600">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                </div>

                                <!-- Dropdown List -->
                                <div x-show="dropdownOpen" x-cloak class="absolute z-30 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-lg max-h-64 overflow-y-auto custom-scrollbar">
                                    <template x-if="filteredOptions.length === 0">
                                        <div class="p-4 text-center text-xs text-gray-400">
                                            Tidak ada mahasiswa ditemukan.
                                        </div>
                                    </template>
                                    <template x-for="opt in filteredOptions.slice(0, 50)" :key="opt.id">
                                        <button type="button"
                                                @click="selectMahasiswa(opt)"
                                                class="w-full text-left px-4 py-2.5 hover:bg-vokasi-primary/10 border-b border-gray-100 last:border-b-0 transition-colors flex justify-between items-center gap-2">
                                            <div>
                                                <p class="text-xs font-bold text-gray-800" x-text="opt.nama + ' (' + opt.nim + ')'"></p>
                                                <p class="text-[11px] text-gray-500">
                                                    <span class="font-semibold text-vokasi-primary" x-text="opt.prodi_nama"></span>
                                                    <span> • </span>
                                                    <span x-text="opt.instansi"></span>
                                                </p>
                                            </div>
                                            <template x-if="existingMap[opt.id]">
                                                <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full"
                                                      :class="existingMap[opt.id].is_locked ? 'bg-gray-200 text-gray-600' : 'bg-emerald-100 text-emerald-700'"
                                                      x-text="existingMap[opt.id].is_locked ? 'Terkunci' : 'Sudah Dinilai'"></span>
                                            </template>
                                        </button>
                                    </template>
                                    <template x-if="filteredOptions.length > 50">
                                        <div class="p-2 text-center text-[10px] text-gray-400 bg-gray-50">
                                            Menampilkan 50 dari <span x-text="filteredOptions.length"></span> mahasiswa. Ketik lebih spesifik untuk mempersempit.
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- 3. Tombol Input Nilai -->
                            <div class="md:col-span-2">
                                <button type="button"
                                        @click="openFormNilai()"
                                        :disabled="!selectedMhs"
                                        :class="selectedMhs ? 'bg-vokasi-primary hover:bg-vokasi-dark text-white cursor-pointer' : 'bg-gray-200 text-gray-400 cursor-not-allowed'"
                                        class="w-full py-2.5 px-4 rounded-xl text-xs font-bold transition-colors shadow-sm flex items-center justify-center gap-1.5">
                                    <i class="fas fa-edit"></i> Input Nilai
                                </button>
                            </div>
                        </div>

                        <!-- Preview Mahasiswa Terpilih -->
                        <div x-show="selectedMhs" x-cloak class="mt-4 p-3.5 bg-teal-50/60 border border-teal-200 rounded-xl flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3">
                                <i class="fas fa-user-check text-vokasi-primary text-base"></i>
                                <div>
                                    <span class="font-bold text-gray-800" x-text="selectedMhs?.nama"></span>
                                    <span class="text-gray-500" x-text="' (' + (selectedMhs?.nim || '-') + ')'"></span>
                                    <span class="mx-1.5 text-gray-300">|</span>
                                    <span class="font-semibold text-gray-700" x-text="selectedMhs?.instansi"></span>
                                    <span class="text-gray-500" x-text="' • ' + (selectedMhs?.prodi_nama || '-')"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TABEL RIWAYAT PENILAIAN OLEH DOSEN INI -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                        <div class="p-5 border-b border-gray-100 flex flex-col lg:flex-row justify-between lg:items-center gap-4 bg-gray-50/50">
                            <div>
                                <h3 class="text-sm font-bold text-gray-800">Riwayat Penilaian yang Anda Input</h3>
                                <p class="text-xs text-gray-500">Total: {{ $myPenilaians->total() }} mahasiswa telah Anda nilai.</p>
                            </div>
                            <form action="{{ route('dashboard-penilaian-listing-mahasiswa') }}" method="GET" class="flex flex-wrap items-center gap-2">
                                <div class="relative w-full sm:w-64">
                                    <i class="fas fa-search absolute left-3.5 top-3 text-gray-400 text-xs"></i>
                                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIM, instansi..." class="w-full pl-9 pr-4 py-2 bg-white border border-gray-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-vokasi-primary">
                                </div>
                                <select name="prodi_id" onchange="this.form.submit()" class="bg-white border border-gray-300 text-gray-700 text-xs rounded-xl focus:ring-vokasi-primary outline-none px-3 py-2 shadow-sm">
                                    <option value="semua">Semua Program Studi</option>
                                    @foreach($prodis as $prodi)
                                        <option value="{{ $prodi->id }}" {{ request('prodi_id') == $prodi->id ? 'selected' : '' }}>{{ $prodi->nama_prodi }}</option>
                                    @endforeach
                                </select>
                                @if(request()->hasAny(['search', 'prodi_id']))
                                    <a href="{{ route('dashboard-penilaian-listing-mahasiswa') }}" class="px-3 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold text-xs rounded-xl" title="Reset Filter">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                @endif
                            </form>
                        </div>

                        <div class="overflow-x-auto custom-scrollbar">
                            <table class="w-full text-left border-collapse min-w-[900px]">
                                <thead>
                                    <tr class="bg-gray-100/60 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <th class="p-4 w-12 text-center">No</th>
                                        <th class="p-4 w-60">Mahasiswa & Prodi</th>
                                        <th class="p-4 w-52">Instansi Penempatan</th>
                                        <th class="p-4 w-28 text-center">Nilai Anda</th>
                                        <th class="p-4 w-28 text-center">Nilai Mutu</th>
                                        <th class="p-4 w-28 text-center">Status</th>
                                        <th class="p-4 w-44 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="text-sm divide-y divide-gray-100">
                                    @forelse($myPenilaians as $index => $pen)
                                        @php
                                            $item = $pen->pendaftaran;
                                            if (!$item || !$item->user) continue;
                                            $instansi = $item->lowongan?->perusahaan?->nama_perusahaan ?? $item->nama_instansi_mandiri ?? '-';
                                            [$hurufMutu, $nilaiKonversi, $statusLulus, $isLulus] = $convertGrade($pen->nilai_akhir);
                                            $existingScores = $pen->details->pluck('nilai_mentah', 'rubrik_id')->toArray();
                                            $color = in_array($hurufMutu, ['A', 'A-']) ? 'bg-emerald-100 text-emerald-800 border-emerald-300'
                                                : (in_array($hurufMutu, ['B+', 'B', 'B-']) ? 'bg-blue-100 text-blue-800 border-blue-300' : 'bg-rose-100 text-rose-800 border-rose-300');
                                        @endphp
                                        <tr class="hover:bg-gray-50 transition-colors">
                                            <td class="p-4 text-center text-gray-500 font-medium">{{ $myPenilaians->firstItem() + $index }}</td>
                                            <td class="p-4">
                                                <p class="font-bold text-gray-800 text-xs">{{ $item->user->name }}</p>
                                                <p class="text-[11px] text-gray-500">{{ $item->user->mahasiswaProfile->nim ?? '-' }}</p>
                                                <p class="text-[10px] font-semibold text-vokasi-primary mt-0.5">{{ $item->user->mahasiswaProfile->prodi->nama_prodi ?? '-' }}</p>
                                            </td>
                                            <td class="p-4">
                                                <p class="font-semibold text-gray-800 text-xs">{{ $instansi }}</p>
                                                <p class="text-[10px] text-gray-500 mt-0.5">{{ $item->lowongan->judul_posisi ?? 'Magang Mandiri' }}</p>
                                            </td>
                                            <td class="p-4 text-center">
                                                <span class="font-extrabold text-gray-800 text-base">{{ number_format($pen->nilai_akhir, 2) }}</span>
                                            </td>
                                            <td class="p-4 text-center">
                                                <div class="inline-flex flex-col items-center">
                                                    <span class="inline-block px-3 py-1 font-extrabold text-sm rounded-lg border {{ $color }}">{{ $hurufMutu }}</span>
                                                    <span class="text-[10px] text-gray-500 font-bold mt-1">Bobot: {{ $nilaiKonversi }}</span>
                                                </div>
                                            </td>
                                            <td class="p-4 text-center">
                                                @if($pen->is_locked)
                                                    <span class="inline-flex items-center px-2.5 py-1 bg-gray-100 text-gray-700 text-[10px] font-bold rounded-full border border-gray-300">
                                                        <i class="fas fa-lock mr-1"></i> Terkunci
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2.5 py-1 bg-emerald-50 text-emerald-700 text-[10px] font-bold rounded-full border border-emerald-200">
                                                        <i class="fas fa-unlock mr-1"></i> Bisa Diedit
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="p-4 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    @if(!$pen->is_locked)
                                                        <button type="button"
                                                                data-id="{{ $item->id }}"
                                                                data-nama="{{ addslashes($item->user->name . ' (' . ($item->user->mahasiswaProfile->nim ?? '-') . ')') }}"
                                                                data-instansi="{{ addslashes($instansi) }}"
                                                                data-scores="{{ json_encode($existingScores) }}"
                                                                @click="
                                                                    activeUrl = '{{ url('/penilaian/listing-mahasiswa') }}/' + $event.currentTarget.dataset.id + '/store';
                                                                    activeMahasiswa = $event.currentTarget.dataset.nama;
                                                                    activeInstansi = $event.currentTarget.dataset.instansi;
                                                                    formScores = JSON.parse($event.currentTarget.dataset.scores || '{}');
                                                                    lockAfterSave = false;
                                                                    openModal = true;
                                                                "
                                                                class="bg-vokasi-primary hover:bg-vokasi-dark text-white text-xs font-bold py-1.5 px-3 rounded-xl transition-colors shadow-sm">
                                                            <i class="fas fa-edit mr-1"></i> Edit
                                                        </button>

                                                        <form action="{{ route('dashboard-penilaian-toggle-lock', $pen->id) }}" method="POST" onsubmit="return confirm('Kunci penilaian ini? Setelah dikunci, nilai tidak dapat diedit lagi kecuali dibuka oleh Admin.')">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-300 text-xs font-bold py-1.5 px-2.5 rounded-xl transition-colors" title="Kunci Nilai (Opsional)">
                                                                <i class="fas fa-lock"></i>
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="text-[11px] text-gray-400 italic"><i class="fas fa-lock mr-1"></i> Final</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="p-8 text-center text-gray-400">
                                                <i class="fas fa-clipboard-list text-3xl mb-2 block"></i> Anda belum menginput penilaian mahasiswa. Gunakan form di atas untuk mulai menilai.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="p-4 border-t border-gray-100 bg-white">
                            {{ $myPenilaians->links() }}
                        </div>
                    </div>

                @else
                    {{-- ============================================================ --}}
                    {{-- MODE ADMIN / SUPERADMIN / ADMIN PRODI: REKAPITULASI RATA-RATA --}}
                    {{-- ============================================================ --}}
                    <!-- SUMMARY CARDS -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm flex items-center">
                            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-500 flex items-center justify-center mr-4 shrink-0">
                                <i class="fas fa-user-graduate text-lg"></i>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Total Mahasiswa</p>
                                <p class="text-xl font-bold text-gray-800 leading-none mt-1">{{ $pendaftarans->total() }}</p>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm flex items-center">
                            <div class="w-10 h-10 rounded-xl bg-green-50 text-green-600 flex items-center justify-center mr-4 shrink-0">
                                <i class="fas fa-check-circle text-lg"></i>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Input Selesai</p>
                                <p class="text-xl font-bold text-green-600 leading-none mt-1">
                                    {{ $pendaftarans->filter(fn($p) => $p->penilaians->where('tipe_penilai', 'dosen')->isNotEmpty())->count() }}
                                </p>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm flex items-center">
                            <div class="w-10 h-10 rounded-xl bg-yellow-50 text-yellow-600 flex items-center justify-center mr-4 shrink-0">
                                <i class="fas fa-clock text-lg"></i>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Belum Dinilai</p>
                                <p class="text-xl font-bold text-yellow-600 leading-none mt-1">
                                    {{ $pendaftarans->filter(fn($p) => $p->penilaians->where('tipe_penilai', 'dosen')->isEmpty())->count() }}
                                </p>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm flex items-center">
                            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center mr-4 shrink-0">
                                <i class="fas fa-chart-line text-lg"></i>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-500 uppercase">Metode Nilai</p>
                                <p class="text-[11px] font-bold text-purple-600 mt-1">Rata-Rata Dosen Penilai</p>
                            </div>
                        </div>
                    </div>

                    <!-- TABLE SECTION WITH FILTER TOOLBAR -->
                    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                        
                        <form action="{{ route('dashboard-penilaian-listing-mahasiswa') }}" method="GET" class="p-5 border-b border-gray-100 flex flex-col lg:flex-row justify-between lg:items-center gap-4 bg-gray-50/50">
                            <div class="relative w-full lg:w-80">
                                <i class="fas fa-search absolute left-3.5 top-3 text-gray-400 text-xs"></i>
                                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIM, instansi..." class="w-full pl-9 pr-4 py-2 bg-white border border-gray-300 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-vokasi-primary">
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if(!$currentUser->hasRole('admin_prodi'))
                                <select name="prodi_id" onchange="this.form.submit()" class="bg-white border border-gray-300 text-gray-700 text-xs rounded-xl focus:ring-vokasi-primary outline-none px-3 py-2 shadow-sm">
                                    <option value="semua">Semua Program Studi</option>
                                    @foreach($prodis as $prodi)
                                        <option value="{{ $prodi->id }}" {{ request('prodi_id') == $prodi->id ? 'selected' : '' }}>
                                            {{ $prodi->nama_prodi }}
                                        </option>
                                    @endforeach
                                </select>
                                @endif

                                <select name="status_nilai" onchange="this.form.submit()" class="bg-white border border-gray-300 text-gray-700 text-xs rounded-xl focus:ring-vokasi-primary outline-none px-3 py-2 shadow-sm">
                                    <option value="semua">Semua Status Penilaian</option>
                                    <option value="lengkap" {{ request('status_nilai') == 'lengkap' ? 'selected' : '' }}>Sudah Dinilai (Lengkap)</option>
                                    <option value="belum" {{ request('status_nilai') == 'belum' ? 'selected' : '' }}>Belum Dinilai</option>
                                </select>

                                <select name="status_jam" onchange="this.form.submit()" class="bg-white border border-gray-300 text-gray-700 text-xs rounded-xl focus:ring-vokasi-primary outline-none px-3 py-2 shadow-sm">
                                    <option value="semua">Semua Target Jam Magang</option>
                                    <option value="selesai" {{ request('status_jam') == 'selesai' ? 'selected' : '' }}>Memenuhi Target Jam</option>
                                    <option value="belum" {{ request('status_jam') == 'belum' ? 'selected' : '' }}>Belum Memenuhi Target</option>
                                </select>

                                @if(request()->hasAny(['search', 'prodi_id', 'status_nilai', 'status_jam']))
                                    <a href="{{ route('dashboard-penilaian-listing-mahasiswa') }}" class="px-3 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold text-xs rounded-xl transition-colors" title="Reset Filter">
                                        <i class="fas fa-undo"></i>
                                    </a>
                                @endif
                            </div>
                        </form>

                        <div class="overflow-x-auto custom-scrollbar">
                            <table class="w-full text-left border-collapse min-w-[1100px]">
                                <thead>
                                    <tr class="bg-gray-100/60 border-b border-gray-200 text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        <th class="p-4 w-12 text-center">No</th>
                                        <th class="p-4 w-56">Mahasiswa & Prodi</th>
                                        <th class="p-4 w-44">Instansi Penempatan</th>
                                        <th class="p-4 w-56">Dosen Penilai</th>
                                        <th class="p-4 w-28 text-center">Rata-Rata<br><span class="text-[10px] text-gray-400 font-normal">(Skala 100)</span></th>
                                        <th class="p-4 w-28 text-center">Nilai Mutu</th>
                                        <th class="p-4 w-28 text-center">Kelulusan</th>
                                        <th class="p-4 w-28 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="text-sm divide-y divide-gray-100">
                                    @forelse($pendaftarans as $index => $item)
                                        @php
                                            $penilaianDosens = $item->penilaians->where('tipe_penilai', 'dosen');
                                            $isDinilai = $penilaianDosens->isNotEmpty();
                                            $nilaiAkhir = $isDinilai ? $penilaianDosens->avg('nilai_akhir') : null;
                                            [$hurufMutu, $nilaiKonversi, $statusLulus, $isLulus] = $convertGrade($nilaiAkhir);

                                            $myOwnPenilaian = $penilaianDosens->where('penilai_id', $currentUser->id)->first();
                                            $existingScores = $myOwnPenilaian ? $myOwnPenilaian->details->pluck('nilai_mentah', 'rubrik_id')->toArray() : [];
                                            $instansi = $item->lowongan?->perusahaan?->nama_perusahaan ?? $item->nama_instansi_mandiri ?? '-';
                                        @endphp
                                    <tr class="hover:bg-gray-50 transition-colors {{ !$isDinilai ? 'bg-yellow-50/10' : '' }}">
                                        <td class="p-4 text-center text-gray-500 font-medium">{{ $pendaftarans->firstItem() + $index }}</td>
                                        <td class="p-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-full bg-vokasi-primary/10 text-vokasi-primary flex items-center justify-center font-bold text-xs shrink-0">
                                                    {{ substr($item->user->name, 0, 2) }}
                                                </div>
                                                <div>
                                                    <p class="font-bold text-gray-800 text-xs">{{ $item->user->name }}</p>
                                                    <p class="text-[11px] text-gray-500">{{ $item->user->mahasiswaProfile->nim ?? '-' }}</p>
                                                    <p class="text-[10px] font-semibold text-vokasi-primary mt-0.5">{{ $item->user->mahasiswaProfile->prodi->nama_prodi ?? '-' }}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="p-4">
                                            <p class="font-semibold text-gray-800 text-xs">{{ $instansi }}</p>
                                            <p class="text-[10px] text-gray-500 mt-0.5">{{ $item->lowongan->judul_posisi ?? 'Magang Mandiri' }}</p>
                                        </td>
                                        <td class="p-4">
                                            @if($isDinilai)
                                                <div class="space-y-1.5">
                                                    @foreach($penilaianDosens as $pd)
                                                        <div class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1 text-[11px]">
                                                            <div class="truncate">
                                                                <span class="font-semibold text-gray-700">{{ $pd->penilai->name ?? 'Dosen' }}</span>
                                                                <span class="text-vokasi-primary font-bold ml-1">({{ number_format($pd->nilai_akhir, 2) }})</span>
                                                            </div>
                                                            @if($currentUser->hasAnyRole(['admin', 'superadmin']))
                                                                <form action="{{ route('dashboard-penilaian-toggle-lock', $pd->id) }}" method="POST" class="shrink-0">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <button type="submit" class="text-[10px] {{ $pd->is_locked ? 'text-amber-600 hover:text-amber-800' : 'text-gray-400 hover:text-gray-600' }}" title="{{ $pd->is_locked ? 'Terkunci (Klik untuk buka kunci)' : 'Belum dikunci (Klik untuk kunci)' }}">
                                                                        <i class="fas {{ $pd->is_locked ? 'fa-lock' : 'fa-unlock' }}"></i>
                                                                    </button>
                                                                </form>
                                                            @elseif($pd->is_locked)
                                                                <i class="fas fa-lock text-amber-600 text-[10px] shrink-0" title="Terkunci"></i>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-400 italic">Belum ada penilai</span>
                                            @endif
                                        </td>
                                        <td class="p-4 text-center">
                                            @if($isDinilai)
                                                <span class="font-extrabold text-gray-800 text-base">{{ number_format($nilaiAkhir, 2) }}</span>
                                                @if($penilaianDosens->count() > 1)
                                                    <p class="text-[10px] text-gray-400">({{ $penilaianDosens->count() }} dosen)</p>
                                                @endif
                                            @else
                                                <span class="text-xs text-red-400 font-medium italic">Belum Dinilai</span>
                                            @endif
                                        </td>
                                        <td class="p-4 text-center">
                                            @if($isDinilai)
                                                @php
                                                    $color = 'bg-gray-100 text-gray-700';
                                                    if(in_array($hurufMutu, ['A', 'A-'])) $color = 'bg-emerald-100 text-emerald-800 border-emerald-300';
                                                    elseif(in_array($hurufMutu, ['B+', 'B', 'B-'])) $color = 'bg-blue-100 text-blue-800 border-blue-300';
                                                    else $color = 'bg-rose-100 text-rose-800 border-rose-300';
                                                @endphp
                                                <div class="inline-flex flex-col items-center">
                                                    <span class="inline-block px-3 py-1 font-extrabold text-sm rounded-lg border {{ $color }}">{{ $hurufMutu }}</span>
                                                    <span class="text-[10px] text-gray-500 font-bold mt-1">Bobot: {{ $nilaiKonversi }}</span>
                                                </div>
                                            @else
                                                <span class="text-xs text-gray-400 font-mono">--</span>
                                            @endif
                                        </td>
                                        <td class="p-4 text-center">
                                            @if($isDinilai)
                                                @if($isLulus)
                                                    <span class="inline-flex items-center px-2.5 py-1 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full border border-emerald-200">
                                                        <i class="fas fa-check-circle mr-1"></i> Lulus
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2.5 py-1 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-full border border-rose-200">
                                                        <i class="fas fa-times-circle mr-1"></i> Tidak Lulus
                                                    </span>
                                                @endif
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-1 bg-yellow-100 text-yellow-700 text-[10px] font-bold rounded-full border border-yellow-200">
                                                    <i class="fas fa-clock mr-1"></i> Menunggu
                                                </span>
                                            @endif
                                        </td>
                                        <td class="p-4 text-center">
                                            @if($currentUser->hasAnyRole(['admin_prodi', 'admin-prodi']))
                                                <button type="button" 
                                                        onclick="handleAdminProdiClick()"
                                                        class="bg-gray-100 hover:bg-gray-200 text-gray-400 border border-gray-300 text-xs font-bold py-1.5 px-3 rounded-xl transition-colors cursor-not-allowed flex items-center justify-center gap-1 mx-auto"
                                                        title="Hanya Dosen yang berhak menginput nilai">
                                                    <i class="fas fa-lock text-[10px]"></i> Input / Edit
                                                </button>
                                            @elseif($currentUser->hasAnyRole(['admin', 'superadmin']))
                                                <button type="button" 
                                                        data-id="{{ $item->id }}"
                                                        data-nama="{{ addslashes($item->user->name) }}"
                                                        data-instansi="{{ addslashes($instansi) }}"
                                                        data-scores="{{ json_encode($existingScores) }}"
                                                        @click="
                                                            activeUrl = '{{ url('/penilaian/listing-mahasiswa') }}/' + $event.currentTarget.dataset.id + '/store';
                                                            activeMahasiswa = $event.currentTarget.dataset.nama;
                                                            activeInstansi = $event.currentTarget.dataset.instansi;
                                                            formScores = JSON.parse($event.currentTarget.dataset.scores || '{}');
                                                            lockAfterSave = false;
                                                            openModal = true;
                                                        "
                                                        class="bg-vokasi-primary hover:bg-vokasi-dark text-white text-xs font-bold py-1.5 px-3 rounded-xl transition-colors shadow-sm">
                                                    <i class="fas fa-edit mr-1"></i> Input / Edit
                                                </button>
                                            @else
                                                <span class="text-[10px] text-gray-400 italic">Hak Akses Dosen</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="8" class="p-8 text-center text-gray-400">
                                            <i class="fas fa-users-slash text-3xl mb-2 block"></i> Belum ada mahasiswa magang aktif yang sesuai kriteria filter.
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="p-4 border-t border-gray-100 bg-white">
                            {{ $pendaftarans->links() }}
                        </div>
                    </div>
                @endif
            </div>

            <footer class="mt-8 py-4 text-center text-sm text-gray-500 border-t border-gray-200 bg-gray-50">
                Created with <i class="fas fa-heart text-red-500 mx-1"></i> from <span class="font-semibold text-gray-700">lagingodingdotcom</span> collaborate with <span class="font-semibold text-gray-700">Savages</span>
            </footer>

            <!-- MODAL INPUT RUBRIK PENILAIAN -->
            <div x-show="openModal" x-cloak class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <div @click.away="openModal = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-3xl overflow-hidden flex flex-col max-h-[90vh]">
                    <div class="bg-vokasi-primary px-6 py-4 text-white flex justify-between items-center shrink-0">
                        <h3 class="font-bold text-base"><i class="fas fa-star-half-alt mr-2"></i> Input Nilai Rubrik Akademik</h3>
                        <button type="button" @click="openModal = false" class="text-white/80 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>

                    <form :action="activeUrl" method="POST" class="flex flex-col flex-1 overflow-hidden">
                        @csrf
                        
                        <div class="p-5 bg-gray-50 border-b border-gray-200 shrink-0">
                            <p class="text-xs text-gray-500 uppercase font-bold tracking-wider">Mahasiswa yang Dinilai</p>
                            <h4 class="text-lg font-bold text-gray-800 mt-1" x-text="activeMahasiswa"></h4>
                            <p class="text-xs text-gray-500 mt-0.5" x-show="activeInstansi" x-text="activeInstansi"></p>
                        </div>

                        <!-- Area Scrollable Rubrik -->
                        <div class="p-5 overflow-y-auto flex-1 space-y-4 custom-scrollbar bg-white">
                            @if($rubriks->isEmpty())
                                <div class="p-4 bg-yellow-50 text-yellow-800 rounded-xl border border-yellow-200 text-sm">
                                    <i class="fas fa-exclamation-triangle mr-2"></i> Rubrik Penilaian belum diatur oleh Superadmin. Silakan hubungi Admin Fakultas.
                                </div>
                            @else
                                <p class="text-xs text-gray-500 mb-4 bg-blue-50 p-3 rounded-lg border border-blue-100">
                                    <i class="fas fa-info-circle text-blue-500 mr-1"></i> Masukkan <strong>Nilai Mentah (skala 0 - 100)</strong> pada setiap komponen. Sistem akan mengonversinya secara otomatis berdasarkan persentase bobot.
                                </p>

                                @foreach($rubriks as $rubrik)
                                <div class="p-4 rounded-xl border border-gray-200 hover:border-vokasi-primary/40 hover:bg-gray-50/50 transition-colors flex flex-col md:flex-row gap-4 items-start md:items-center">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="bg-gray-800 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">{{ $rubrik->no_urut }}</span>
                                            <h5 class="text-sm font-bold text-gray-800">{{ $rubrik->komponen }}</h5>
                                            <span class="text-xs font-extrabold text-vokasi-primary bg-vokasi-primary/10 px-2 py-0.5 rounded border border-vokasi-primary/20">Bobot: {{ floatval($rubrik->bobot) }}%</span>
                                        </div>
                                        <p class="text-xs text-gray-500 leading-relaxed">{{ $rubrik->indikator }}</p>
                                    </div>
                                    <div class="w-full md:w-32 shrink-0 relative">
                                        <input type="number" step="0.01" min="0" max="100" name="nilai[{{ $rubrik->id }}]" x-model="formScores[{{ $rubrik->id }}]" placeholder="0-100" required class="w-full px-3 py-2.5 text-center text-sm font-bold text-gray-800 bg-white border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-vokasi-primary focus:border-vokasi-primary">
                                        <span class="absolute right-3 top-2.5 text-xs text-gray-400 font-semibold pointer-events-none">/ 100</span>
                                    </div>
                                </div>
                                @endforeach

                                <!-- Opsi Lock Nilai (Opsional) -->
                                <label class="flex items-start gap-2.5 p-3.5 bg-amber-50/70 border border-amber-200 rounded-xl cursor-pointer">
                                    <input type="checkbox" name="lock_after_save" value="1" x-model="lockAfterSave" class="mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
                                    <span class="text-xs text-amber-900">
                                        <strong>Kunci penilaian setelah disimpan (opsional)</strong><br>
                                        <span class="text-[11px] text-amber-700">Jika dicentang, nilai tidak dapat diubah lagi oleh dosen kecuali dibuka kembali oleh Admin.</span>
                                    </span>
                                </label>
                            @endif
                        </div>

                        <!-- Footer Form Modal -->
                        <div class="p-4 bg-gray-50 border-t border-gray-200 flex justify-end gap-3 shrink-0">
                            <button type="button" @click="openModal = false" class="px-5 py-2.5 border border-gray-300 rounded-xl text-gray-700 bg-white hover:bg-gray-50 font-bold text-xs transition-colors shadow-sm">Batal</button>
                            <button type="submit" class="px-6 py-2.5 bg-vokasi-primary hover:bg-vokasi-dark text-white rounded-xl font-bold text-xs shadow-sm transition-colors flex items-center gap-2">
                                <i class="fas fa-save"></i> Simpan Penilaian Akhir
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL FILTER EXPORT PDF -->
            <div x-show="openExportModal" x-cloak class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4">
                <div @click.away="openExportModal = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md overflow-hidden">
                    <div class="bg-emerald-600 px-6 py-4 text-white flex justify-between items-center">
                        <h3 class="font-bold text-base"><i class="fas fa-filter mr-2"></i> Filter Export Berkas Laporan</h3>
                        <button type="button" @click="openExportModal = false" class="text-white/80 hover:text-white"><i class="fas fa-times"></i></button>
                    </div>

                    <form action="{{ route('dashboard-penilaian-listing-mahasiswa-export') }}" method="GET" target="_blank" class="p-6 space-y-4">
                        <input type="hidden" name="search" value="{{ request('search') }}">

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Pilih Program Studi</label>
                            <select name="prodi_id" class="w-full px-3.5 py-2 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:ring-vokasi-primary focus:outline-none">
                                <option value="semua">Semua Program Studi</option>
                                @foreach($prodis as $prodi)
                                    <option value="{{ $prodi->id }}" {{ request('prodi_id') == $prodi->id ? 'selected' : '' }}>
                                        {{ $prodi->nama_prodi }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Status Penilaian Dosen</label>
                            <select name="status_nilai" class="w-full px-3.5 py-2 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:ring-vokasi-primary focus:outline-none">
                                <option value="semua" {{ request('status_nilai') == 'semua' ? 'selected' : '' }}>Semua Status (Lengkap maupun Belum)</option>
                                <option value="lengkap" {{ request('status_nilai') == 'lengkap' ? 'selected' : '' }}>Hanya Mahasiswa yang Sudah Dinilai Selesai</option>
                                <option value="belum" {{ request('status_nilai') == 'belum' ? 'selected' : '' }}>Hanya Mahasiswa yang Belum Dinilai</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Syarat Jam Magang (Logbook)</label>
                            <select name="status_jam" class="w-full px-3.5 py-2 text-sm bg-gray-50 border border-gray-300 rounded-xl focus:ring-vokasi-primary focus:outline-none">
                                <option value="semua" {{ request('status_jam') == 'semua' ? 'selected' : '' }}>Abaikan Syarat Jam Magang</option>
                                <option value="selesai" {{ request('status_jam') == 'selesai' ? 'selected' : '' }}>Telah Memenuhi Target Minimal Jam Magang ({{ $minJamMagang }} Jam)</option>
                                <option value="belum" {{ request('status_jam') == 'belum' ? 'selected' : '' }}>Belum Memenuhi Target (Magang Belum Selesai)</option>
                            </select>
                        </div>

                        <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                            <button type="button" @click="openExportModal = false" class="px-4 py-2 border border-gray-300 rounded-xl text-gray-700 bg-white font-bold text-xs">Batal</button>
                            <button type="submit" @click="openExportModal = false" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs shadow-sm flex items-center gap-2">
                                <i class="fas fa-print"></i> Generate PDF
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- SCRIPT POPUP KHUSUS ADMIN PRODI -->
    <script>
        function handleAdminProdiClick() {
            Swal.fire({
                icon: 'warning',
                title: 'Akses Dibatasi',
                html: '<p class="text-xs text-gray-600 mt-1">Input dan perbaikan nilai akhir hanya dapat dilakukan oleh <strong>Dosen</strong>.<br><br>Akun <strong>Admin Prodi</strong> hanya memiliki hak akses untuk memantau rekapitulasi dan mengunduh berkas laporan.</p>',
                confirmButtonText: 'Mengerti',
                confirmButtonColor: '#0D9488',
                customClass: {
                    popup: 'rounded-2xl shadow-xl border border-gray-100'
                }
            });
        }
    </script>
@endsection
