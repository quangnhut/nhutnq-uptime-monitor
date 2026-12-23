<x-layout title="Alerts">
    <h1 class="text-2xl font-semibold">Alerts</h1>
    <p class="mt-2 text-slate-600">Your team gets a message here when a monitor goes down and when it recovers.</p>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if (session('signing_secret'))
        <div class="mt-4 rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-medium">Signing secret for this webhook</p>
            <p class="mt-1">Copy it now. It is not shown again. To get a new one, remove the webhook and add it again.</p>
            <input type="text" readonly value="{{ session('signing_secret') }}" aria-label="Signing secret" onfocus="this.select()" class="mt-2 w-full rounded-md border border-amber-300 bg-white px-3 py-2 font-mono text-sm">
        </div>
    @endif

    @if ($channels->whereNotNull('confirmed_at')->isEmpty())
        <p class="mt-6 rounded-md bg-amber-50 p-3 text-sm text-amber-800">Nobody receives alerts. Add an email address, a Telegram chat or a webhook below, and confirm it.</p>
    @endif

    @if ($channels->isNotEmpty())
        <ul class="mt-6 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
            @foreach ($channels as $channel)
                <li class="flex items-center justify-between gap-4 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate">{{ $channel->destination() }}</p>
                        <p class="text-sm text-slate-600">{{ $channel->type->name }}</p>
                        @unless ($channel->confirmed_at)
                            <p class="text-sm text-amber-800">Waiting for confirmation. The link works for {{ App\Models\AlertChannel::DAYS_TO_CONFIRM }} days. To send a new one, remove this address and add it again.</p>
                        @endunless
                    </div>
                    <form method="POST" action="{{ route('alert-channels.destroy', $channel) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" aria-label="Remove {{ $channel->destination() }}" class="text-sm font-medium text-red-700 hover:underline">Remove</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-8 grid gap-6 md:grid-cols-2">
        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="mb-4 font-semibold">Add an email address</h2>
            <form method="POST" action="{{ route('alert-channels.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="type" value="email">
                <x-field label="Email" name="email" type="email" required maxlength="255" />
                <x-button>Add email</x-button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="mb-4 font-semibold">Add a Telegram chat</h2>
            <ol class="mb-4 list-decimal space-y-1 pl-5 text-sm text-slate-600">
                <li>Create a bot with @BotFather and copy its token.</li>
                <li>Send your bot a message, or add it to your group.</li>
                <li>Enter the token and the chat ID. We will send a test message.</li>
            </ol>
            <form method="POST" action="{{ route('alert-channels.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="type" value="telegram">
                <x-field label="Bot token" name="bot_token" type="password" required autocomplete="off" />
                <x-field label="Chat ID" name="chat_id" required autocomplete="off" />
                <x-button>Add Telegram</x-button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="mb-4 font-semibold">Add a webhook</h2>
            <p class="mb-4 text-sm text-slate-600">We post JSON to this URL. Slack incoming webhooks show the <code>text</code> field as the message. We will send a test message.</p>
            <p class="mb-4 text-sm text-slate-600">Messages are signed as the <a href="https://www.standardwebhooks.com" class="font-medium text-emerald-700 hover:underline">Standard Webhooks</a> specification describes, so you can check that they come from us.</p>
            <form method="POST" action="{{ route('alert-channels.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="type" value="webhook">
                <x-field label="Webhook URL" name="webhook_url" type="password" required maxlength="2048" autocomplete="off" placeholder="https://hooks.slack.com/services/..." />
                <x-button>Add webhook</x-button>
            </form>
        </section>
    </div>
</x-layout>
