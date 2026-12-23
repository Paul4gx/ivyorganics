{{-- Pass a slot to supply a custom control (select, textarea); it should use id="$id" and class="field-input". --}}
@props(['name', 'label', 'type' => 'text', 'id' => null, 'value' => null, 'hint' => null, 'required' => false])

@php
    $id ??= $name;
    $error = $errors->first($name);
    $describedBy = collect([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null])->filter()->join(' ');
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="field-label">
        {{ $label }}
        @unless($required)<span class="font-normal text-ink-muted">(optional)</span>@endunless
    </label>

    @if($slot->isEmpty())
        <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" value="{{ old($name, $value) }}"
               class="field-input" @required($required)
               @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
               @if($error) aria-invalid="true" @endif
               {{ $attributes->except('class') }}>
    @else
        {{ $slot }}
    @endif

    @if($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-sm text-ink-muted">{{ $hint }}</p>
    @endif
    @if($error)
        <p id="{{ $id }}-error" class="field-error">{{ $error }}</p>
    @endif
</div>
