@props(['message', 'icon' => 'inbox'])
<div class="empty"><i data-lucide="{{ $icon }}" aria-hidden="true"></i><p>{{ $message }}</p>{{ $slot }}</div>
