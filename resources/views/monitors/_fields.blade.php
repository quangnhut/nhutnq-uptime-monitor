<x-field label="Name" name="name" :value="$monitor->name" required maxlength="255" />
<x-field label="URL" name="url" type="url" :value="$monitor->url" required maxlength="2048" placeholder="https://example.com" />

<div>
    <label for="interval_seconds" class="mb-1 block text-sm font-medium">Check interval</label>
    <select id="interval_seconds" name="interval_seconds" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-600 focus:outline-2 focus:outline-emerald-600">
        @foreach (App\Http\Requests\MonitorRequest::INTERVALS as $seconds => $label)
            <option value="{{ $seconds }}" @selected(old('interval_seconds', $monitor->interval_seconds) == $seconds)>{{ $label }}</option>
        @endforeach
    </select>
    @error('interval_seconds')
        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>

<x-field label="Timeout (seconds)" name="timeout_seconds" type="number" :value="$monitor->timeout_seconds" required min="1" max="30" />
<x-field label="Expected status code" name="expected_status" type="number" :value="$monitor->expected_status" required min="200" max="599" />

<div>
    <x-field label="Keyword (optional)" name="keyword" :value="$monitor->keyword" maxlength="255" />
    <p class="mt-1 text-sm text-slate-600">The page must contain this text, in any letter case. Only the first megabyte of the page is searched.</p>
</div>

<div>
    <input type="hidden" name="is_active" value="0">
    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" class="accent-emerald-700" @checked(old('is_active', $monitor->is_active))>
        Check this monitor automatically
    </label>
</div>
