<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatusPageRequest;
use App\Models\StatusPage;
use App\Services\StatusReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StatusPageController extends Controller
{
    public function index(Request $request): View
    {
        return view('status-pages.index', [
            'statusPages' => $request->user()->currentTeam()->statusPages()->withCount('monitors')->orderBy('title')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('status-pages.create', [
            'statusPage' => new StatusPage,
            'monitors' => $request->user()->currentTeam()->monitors()->orderBy('name')->get(),
            'positions' => [],
        ]);
    }

    public function store(StatusPageRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $request->user()->currentTeam()->statusPages()
                ->create($request->safe()->only('title', 'slug'))
                ->monitors()->sync($request->monitorsToSync());
        });

        return to_route('status-pages.index')->with('status', 'Status page added.');
    }

    public function edit(StatusPage $statusPage): View
    {
        return view('status-pages.edit', [
            'statusPage' => $statusPage,
            'monitors' => $statusPage->team->monitors()->orderBy('name')->get(),
            'positions' => $statusPage->monitors->pluck('pivot.position', 'id')->all(),
        ]);
    }

    public function update(StatusPageRequest $request, StatusPage $statusPage, StatusReport $report): RedirectResponse
    {
        DB::transaction(function () use ($request, $statusPage) {
            $statusPage->update($request->safe()->only('title', 'slug'));
            $statusPage->monitors()->sync($request->monitorsToSync());
        });

        $report->forget($statusPage);

        return to_route('status-pages.index')->with('status', 'Status page saved.');
    }

    public function destroy(StatusPage $statusPage): RedirectResponse
    {
        $statusPage->delete();

        return to_route('status-pages.index')->with('status', 'Status page deleted.');
    }
}
