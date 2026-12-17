<button {{ $attributes->merge(['type' => 'submit', 'class' => 'w-full rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700']) }}>
    {{ $slot }}
</button>
