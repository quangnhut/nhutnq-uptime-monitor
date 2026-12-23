<?php

namespace App\Http\Controllers;

use App\Http\Requests\MaintenanceWindowRequest;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use Illuminate\Http\RedirectResponse;

class MaintenanceWindowController extends Controller
{
    public function store(MaintenanceWindowRequest $request, Monitor $monitor): RedirectResponse
    {
        $monitor->maintenanceWindows()->create($request->validated());

        return to_route('monitors.show', $monitor)->with('status', 'Maintenance scheduled.');
    }

    public function destroy(Monitor $monitor, MaintenanceWindow $maintenanceWindow): RedirectResponse
    {
        $maintenanceWindow->delete();

        return to_route('monitors.show', $monitor)->with('status', 'Maintenance removed.');
    }
}
