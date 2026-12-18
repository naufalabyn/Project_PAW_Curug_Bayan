@props(['name', 'label', 'id' => null, 'value' => null, 'type' => 'text', 'options' => [], 'useOld' => true])
@php
    $id ??= $name;
    $value = $useOld ? old($name, $value) : $value;
@endphp
<div>
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    @if($type === 'select')
        <select {{ $attributes->class('form-select') }} id="{{ $id }}" name="{{ $name }}">
            @foreach($options as $key => $text)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>@endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea {{ $attributes->class('form-control') }} name="{{ $name }}" id="{{ $id }}">{{ $value }}</textarea>
    @else
        <input {{ $attributes->class('form-control') }} id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'file') value="{{ $value }}" @endif>
    @endif
</div>
