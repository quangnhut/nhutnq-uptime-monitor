<?php

namespace App\Http\Controllers;

use App\Enums\AlertChannelType;
use App\Http\Requests\AlertChannelRequest;
use App\Models\AlertChannel;
use App\Services\Telegram;
use App\Services\TelegramException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function store(AlertChannelRequest $request, Telegram $telegram): RedirectResponse
    {
        $type = $request->enum('type', AlertChannelType::class);
        $config = $request->config();

        if ($type === AlertChannelType::Telegram) {
            // Find wrong settings now, instead of during the first outage.
            try {
                $telegram->send($config['bot_token'], $config['chat_id'], config('app.name').' will send alerts to this chat.');
            } catch (TelegramException $exception) {
                throw ValidationException::withMessages(['chat_id' => $exception->getMessage()]);
            }
        }

        $request->user()->currentTeam()->alertChannels()->create(['type' => $type, 'config' => $config]);

        return to_route('alert-channels.index')->with('status', 'Alerts added.');
    }

    public function destroy(AlertChannel $alertChannel): RedirectResponse
    {
        $alertChannel->delete();

        return to_route('alert-channels.index')->with('status', 'Alerts removed.');
    }
}
