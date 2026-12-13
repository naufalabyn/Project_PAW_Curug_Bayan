@extends($dashboard ? 'layouts.dashboard' : 'layouts.public')
@section('title', 'Kondisi Curug')
@section('content')
<div @class(['site-container public-page' => !$dashboard])>
    <x-heading title="Kondisi Curug Bayan" description="Pembaruan manual dari pengelola wisata. Periksa tanggal dan waktu pencatatan sebelum berkunjung." />
    <div class="surface callout">
        <i data-lucide="clock-3" aria-hidden="true"></i>
        <strong>Status operasional</strong>
        <x-status :value="$settings->operating_status" :label="\App\Support\Labels::OPERATING[$settings->operating_status]" />
        @if($settings->hours)<span>{{ $settings->hours }}</span>@endif
    </div>
    <div class="surface condition-detail">
        <x-conditions :water="$water" :density="$density" :details="true" />
    </div>
</div>
@endsection