@props(['name', 'label', 'hint' => null, 'type' => 'text', 'optional' => false, 'value' => null])
<div>
    <label class="label" for="{{ $name }}">{{ $label }} @if ($optional)<span class="font-normal text-soft">(opsional)</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="3" {{ $attributes->merge(['class' => 'field']) }} @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $name }}" name="{{ $name }}" {{ $attributes->merge(['class' => 'field']) }} @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>{{ $slot }}</select>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ old($name, $value) }}" @endif {{ $attributes->merge(['class' => 'field']) }} @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    @endif
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-error" class="error">{{ $message }}</p>@enderror
</div>
