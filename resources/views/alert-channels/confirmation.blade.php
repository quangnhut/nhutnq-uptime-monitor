<x-auth-card :title="$channel->confirmed_at ? 'You will receive alerts' : 'Do you want to receive alerts?'">
    <div class="space-y-4 text-sm text-slate-600">
        <p>We will email <strong class="break-all text-slate-900">{{ $channel->destination() }}</strong> when a website goes down and when it recovers.</p>

        @unless ($channel->confirmed_at)
            {{-- Post to the same signed address. --}}
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                <x-button>Yes, send me alerts</x-button>
            </form>

            <p>If you did not expect this, close this page. You will not receive any alerts.</p>
        @endunless
    </div>
</x-auth-card>
