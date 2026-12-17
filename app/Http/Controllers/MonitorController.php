<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonitorRequest;
use App\Models\Monitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitorController extends Controller
{
    public function index(Request $request): View
    {
        $team = $request->user()->currentTeam();

        return view('monitors.index', [
            'team' => $team,
            'monitors' => $team->monitors()->orderBy('name')->orderBy('id')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('monitors.create', ['monitor' => new Monitor]);
    }

    public function store(MonitorRequest $request): RedirectResponse
    {
        $request->user()->currentTeam()->monitors()->create($request->validated());

        return to_route('monitors.index')->with('status', 'Monitor added.');
    }

    public function edit(Monitor $monitor): View
    {
        return view('monitors.edit', ['monitor' => $monitor]);
    }

    public function update(MonitorRequest $request, Monitor $monitor): RedirectResponse
    {
        // Check again right away, so a new URL or shorter interval takes effect now.
        $monitor->update([...$request->validated(), 'next_check_at' => now()]);

        return to_route('monitors.index')->with('status', 'Monitor saved.');
    }

    public function destroy(Monitor $monitor): RedirectResponse
    {
        $monitor->delete();

        return to_route('monitors.index')->with('status', 'Monitor deleted.');
    }
}
