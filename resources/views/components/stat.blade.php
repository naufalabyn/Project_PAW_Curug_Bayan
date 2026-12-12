@props(['icon', 'title', 'value'])
<article class="surface stat">
    <span class="icon-tile"><i data-lucide="{{ $icon }}" aria-hidden="true"></i></span>
    <div><span>{{ $title }}</span><strong>{{ $value }}</strong></div>
</article>