@props(['icon', 'title', 'value'])
<article class="surface stat">
    <span class="icon-tile"><x-icon :name="$icon" size="23" /></span>
    <div><span>{{ $title }}</span><strong>{{ $value }}</strong></div>
</article>
