@extends('layouts.base')
@section('title', $title)
@section('body')
<main id="main" class="site-container public-page">
    <section class="surface stack content-narrow">
        <x-brand />
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
        <div><a class="btn btn-primary" href="{{ url('/') }}">Kembali ke beranda</a></div>
    </section>
</main>
@endsection