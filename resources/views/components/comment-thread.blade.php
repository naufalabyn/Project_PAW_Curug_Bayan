@props(['comment', 'manager' => false])
<article class="thread">
    <header class="section-line">
        <h3>{{ \App\Support\Labels::COMMENTS[$comment->category] }}@if($manager) · {{ $comment->user->name }}@endif</h3>
        <x-status :value="$comment->status" :label="$comment->status === 'answered' ? 'Dibalas' : 'Menunggu balasan'" />
    </header>
    <p class="preline">{{ $comment->body }}</p><small>{{ $comment->created_at->format('d/m/Y H:i') }} WIB</small>
    @foreach($comment->replies as $reply)
        <div class="reply"><strong>Balasan pengelola</strong><p class="preline">{{ $reply->body }}</p><small>{{ $reply->created_at->format('d/m/Y H:i') }} WIB</small></div>
    @endforeach
    {{ $slot }}
</article>
