<?php

namespace App\Http\Controllers;

use App\Enums\AlertChannelType;
use App\Http\Requests\AlertChannelRequest;
use App\Models\AlertChannel;
use App\Models\Team;
use App\Notifications\ConfirmAlertAddress;
use App\Services\Telegram;
use App\Services\TelegramException;
use App\Services\Webhook;
use App\Services\WebhookException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AlertChannelController extends Controller
{
    public function index(Request $request): View
    {
        return view('alert-channels.index', [
            'channels' => $request->user()->currentTeam()->alertChannels()->orderBy('id')->get(),
        ]);
    }

    public function store(AlertChannelRequest $request, Telegram $telegram, Webhook $webhook): RedirectResponse
    {
        $type = $request->enum('type', AlertChannelType::class);
        $config = $request->config();

        // Find wrong settings now, instead of during the first outage.
        if ($type === AlertChannelType::Telegram) {
            try {
                $telegram->send($config['bot_token'], $config['chat_id'], config('app.name').' will send alerts to this chat.');
            } catch (TelegramException $exception) {
                throw ValidationException::withMessages(['chat_id' => $exception->getMessage()]);
            }
        }

        if ($type === AlertChannelType::Webhook) {
            $config['signing_secret'] = Webhook::generateSecret();

            try {
                $webhook->send(
                    $config['webhook_url'],
                    (string) Str::uuid(),
                    ['text' => config('app.name').' will send alerts here.', 'event' => 'test'],
                    $config['signing_secret'],
                );
            } catch (WebhookException $exception) {
                throw ValidationException::withMessages(['webhook_url' => $exception->getMessage()]);
            }
        }

        $needsConfirmation = $type === AlertChannelType::Email
            && strcasecmp($config['email'], $request->user()->email) !== 0;

        if ($needsConfirmation) {
            $this->limitConfirmationEmails($request->user()->currentTeam(), $config['email']);
        }

        $channel = $request->user()->currentTeam()->alertChannels()->create([
            'type' => $type,
            'config' => $config,
            'confirmed_at' => $needsConfirmation ? null : now(),
        ]);

        if ($needsConfirmation) {
            $channel->notify(new ConfirmAlertAddress($request->user()->email));
        }

        return to_route('alert-channels.index')
            ->with('status', $needsConfirmation ? 'We sent a confirmation link to this address.' : 'Alerts added.')
            // Shown once, on the next page only.
            ->with('signing_secret', $config['signing_secret'] ?? null);
    }

    public function destroy(AlertChannel $alertChannel): RedirectResponse
    {
        $alertChannel->delete();

        return to_route('alert-channels.index')->with('status', 'Alerts removed.');
    }

    /**
     * Strangers must not be flooded, not even by adding and removing them repeatedly.
     *
     * @throws ValidationException
     */
    private function limitConfirmationEmails(Team $team, string $email): void
    {
        $limits = [
            'alert-confirmation:address:'.sha1(Str::lower($email)) => 3,
            "alert-confirmation:team:{$team->id}" => 20,
        ];

        foreach ($limits as $key => $maxPerDay) {
            if (RateLimiter::tooManyAttempts($key, $maxPerDay)) {
                throw ValidationException::withMessages(['email' => 'Too many confirmation emails today. Try again tomorrow.']);
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, decaySeconds: 86400);
        }
    }
}
