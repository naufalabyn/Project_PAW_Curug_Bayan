@extends('layouts.dashboard')
@section('title', 'Komentar')
@section('content')
<x-heading title="Komentar dan keluhan" description="Sampaikan pengalaman, saran, atau keluhan kepada pengelola." />
<form class="surface stack content-narrow" method="post" action="{{ route('pengunjung.comments.store') }}">
    @csrf
    <h2>Kirim komentar</h2>
    <div><label class="form-label" for="category">Kategori</label><select class="form-select" id="category" name="category">@foreach(\App\Support\Labels::COMMENTS as $value => $label)<option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>@endforeach</select></div>
    <div><label class="form-label" for="body">Isi komentar</label><textarea class="form-control" id="body" name="body" rows="4" minlength="5" maxlength="2000" required>{{ old('body') }}</textarea></div>
    <div><button class="btn btn-primary" type="submit">Kirim komentar</button></div>
</form>
<section class="surface stack mt-4">
    <h2>Riwayat komentar</h2>
    @forelse($comments as $comment)<x-comment-thread :comment="$comment" />@empty<x-empty message="Anda belum mengirim komentar." icon="message-square" />@endforelse
    {{ $comments->links() }}
</section>
@endsection
