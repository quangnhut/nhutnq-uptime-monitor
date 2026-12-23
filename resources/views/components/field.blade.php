@props(['label', 'name', 'type' => 'text', 'value' => null, 'id' => null, 'bag' => 'default'])

@php($id ??= $name)

<div>
    <label for="{{ $id }}" class="mb-1 block text-sm font-medium">{{ $label }}</label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name, $bag) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
        {{ $attributes->merge(['class' => 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:outline-2 focus:outline-emerald-600']) }}
    >
    @error($name, $bag)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
