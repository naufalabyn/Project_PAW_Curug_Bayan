@props(['inverse' => false])
<a href="{{ route('landing') }}" class="brand {{ $inverse ? 'brand-inverse' : '' }}" aria-label="Curug Bayan, beranda">
    <span class="brand-mark"><i data-lucide="waves" aria-hidden="true"></i></span>
    <span>Curug Bayan<small>BATURRADEN</small></span>
</a>
