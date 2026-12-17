@php
    // After a validation error, show what the user chose, even if that was nothing.
    $selected = session()->hasOldInput() ? old('monitors', []) : array_keys($positions);
@endphp

<x-field label="Title" name="title" :value="$statusPage->title" required maxlength="255" placeholder="Our shop status" />

<div>
    <x-field label="Address" name="slug" :value="$statusPage->slug" required maxlength="63" placeholder="our-shop" />
    <p class="mt-1 text-sm text-slate-600">The last part of the public link: {{ url('/status') }}/our-shop</p>
</div>

<fieldset>
    <legend class="mb-1 text-sm font-medium">Monitors to show</legend>
    <p class="mb-2 text-sm text-slate-600">Their names become public, but not their URLs. Lower numbers come first.</p>

    @forelse ($monitors as $monitor)
        <div class="flex items-center justify-between gap-4 py-1">
            <label class="flex min-w-0 items-center gap-2 text-sm">
                <input type="checkbox" name="monitors[]" value="{{ $monitor->id }}" class="accent-emerald-700" @checked(in_array($monitor->id, $selected))>
                <span class="truncate">{{ $monitor->name }}</span>
            </label>
            <input
                type="number"
                name="positions[{{ $monitor->id }}]"
                value="{{ old("positions.{$monitor->id}", $positions[$monitor->id] ?? 0) }}"
                min="0"
                max="999"
                aria-label="Position of {{ $monitor->name }}"
                class="w-20 rounded-md border border-slate-300 px-2 py-1 text-sm"
            >
        </div>
    @empty
        <p class="text-sm text-slate-600">You have no monitors yet.</p>
    @endforelse

    @foreach (['monitors', 'monitors.*', 'positions.*'] as $key)
        @error($key)
            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
        @enderror
    @endforeach
</fieldset>
