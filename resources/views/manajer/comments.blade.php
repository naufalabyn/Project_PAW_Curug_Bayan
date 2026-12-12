@extends('layouts.dashboard')
@section('title', 'Komentar Pengunjung')
@section('content')
<x-heading title="Komentar pengunjung" description="Baca pesan dan kirim balasan ke pengunjung yang bersangkutan." />
<section class="surface stack">
    @forelse($comments as $comment)
        <x-comment-thread :comment="$comment" :manager="true">
            <details class="mt-3">
                <summary>Balas komentar</summary>
                <form class="stack mt-3" method="post" action="{{ route('manajer.comments.reply', $comment) }}">
                    @csrf
                    <x-field name="body" label="Isi balasan" :id="'reply-'.$comment->id" :use-old="false" type="textarea" rows="3" minlength="3" maxlength="2000" required />
                    <div><button class="btn btn-primary" type="submit">Kirim balasan</button></div>
                </form>
            </details>
        </x-comment-thread>
    @empty
        <x-empty message="Belum ada komentar pengunjung." icon="message-square" />
    @endforelse
    {{ $comments->links() }}
</section>
@endsection
