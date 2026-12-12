@props(['water', 'density', 'details' => false])
@php
    $levels = \App\Support\Labels::LEVELS;
    $severity = ['unknown' => 0, 'safe' => 1, 'caution' => 2, 'danger' => 3];
    $waterLevel = $water?->level ?? 'unknown';
    $densityLevel = $density?->level ?? 'unknown';
    $highest = $severity[$waterLevel] >= $severity[$densityLevel] ? $waterLevel : $densityLevel;
    $safety = $highest === 'safe' && in_array('unknown', [$waterLevel, $densityLevel], true) ? 'unknown' : $highest;
@endphp
<div class="condition-grid">
    <article class="condition-item">
        <span class="icon-tile"><i data-lucide="droplets" aria-hidden="true"></i></span>
        <div><h3>Debit air</h3><strong>{{ $water?->flow !== null ? number_format((float) $water->flow, 2, ',', '.') . ' m³/detik' : ($levels[$waterLevel]) }}</strong>
        @if($details)
            @if($water?->flow !== null)<x-status :value="$waterLevel" :label="$levels[$waterLevel]" />@endif
            <p>{{ $water?->note ?: 'Belum ada keterangan dari pengelola.' }}</p>
            @if($water)<small>Diperbarui {{ $water->created_at->format('d/m/Y H:i') }} WIB</small>@endif
        @endif</div>
    </article>
    <article class="condition-item">
        <span class="icon-tile"><i data-lucide="users-round" aria-hidden="true"></i></span>
        <div><h3>Kepadatan pengunjung</h3><strong>{{ $density?->visitors !== null ? number_format($density->visitors, 0, ',', '.') . ' orang' : $levels[$densityLevel] }}</strong>
        @if($details)
            @if($density?->visitors !== null)<x-status :value="$densityLevel" :label="$levels[$densityLevel]" />@endif
            @if($density?->capacity)<p>Kapasitas {{ number_format($density->capacity, 0, ',', '.') }} orang</p>@endif
            <p>{{ $density?->note ?: 'Belum ada keterangan dari pengelola.' }}</p>
            @if($density)<small>Diperbarui {{ $density->created_at->format('d/m/Y H:i') }} WIB</small>@endif
        @endif</div>
    </article>
    <article class="condition-item">
        <span class="icon-tile"><i data-lucide="cloud-sun" aria-hidden="true"></i></span>
        <div><h3>Cuaca</h3><strong>{{ $water?->weather ?: 'Belum tersedia' }}</strong>
        @if($details && $water?->weather)<p>Catatan pengelola · {{ $water->created_at->format('d/m/Y H:i') }} WIB</p>@endif</div>
    </article>
    <article class="condition-item">
        <span class="icon-tile"><i data-lucide="shield-check" aria-hidden="true"></i></span>
        <div><h3>Status keamanan</h3><x-status :value="$safety" :label="$levels[$safety]" />
        @if($details)<p>Ringkasan dari kondisi debit air dan kepadatan pengunjung.</p>@endif</div>
    </article>
</div>