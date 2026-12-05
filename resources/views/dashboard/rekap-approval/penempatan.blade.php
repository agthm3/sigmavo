@foreach($assignments->filter()->unique(fn ($assignment) => [$assignment->nama_perusahaan, $assignment->lowongan?->spv_id]) as $assignment)
    <div class="placement-details mt-1 text-xs text-gray-600">
        <div>Instansi &middot; {{ $assignment->nama_perusahaan }}</div>
        <div>SPV &middot; {{ $assignment->lowongan?->spv?->name ?? 'Belum ditetapkan' }}</div>
    </div>
@endforeach
