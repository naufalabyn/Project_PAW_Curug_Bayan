@props(['message', 'icon' => 'inbox'])
<div class="empty"><x-icon :name="$icon" size="28" /><p>{{ $message }}</p>{{ $slot }}</div>
