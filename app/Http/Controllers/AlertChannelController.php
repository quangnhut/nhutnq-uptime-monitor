<?php

namespace App\Http\Controllers;

use App\Enums\AlertChannelType;
use App\Http\Requests\AlertChannelRequest;
use App\Models\AlertChannel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlertChannelController extends Controller
{
    public function index(Request $request): View
    {
        return view('alert-channels.index', [
            'channels' => $request->user()->currentTeam()->alertChannels()->orderBy('id')->get(),
        ]);
    }

    public function store(AlertChannelRequest $request): RedirectResponse
    {
        $request->user()->currentTeam()->alertChannels()->create([
            'type' => AlertChannelType::Email,
            'config' => $request->safe()->only('email'),
        ]);

        return to_route('alert-channels.index')->with('status', 'Address added.');
    }

    public function destroy(AlertChannel $alertChannel): RedirectResponse
    {
        $alertChannel->delete();

        return to_route('alert-channels.index')->with('status', 'Address removed.');
    }
}
