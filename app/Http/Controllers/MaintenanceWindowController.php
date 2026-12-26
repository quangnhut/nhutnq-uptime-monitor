<?php

namespace App\Http\Controllers;

use App\Http\Requests\MaintenanceWindowRequest;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;

class MaintenanceWindowController extends Controller
{
    public function store(MaintenanceWindowRequest $request, Monitor $monitor): RedirectResponse
    {
        // People enter times in the display timezone; they are stored in UTC.
        $monitor->maintenanceWindows()->create(array_map(
            fn (string $time) => Date::parse($time, config('app.display_timezone'))->utc(),
            $request->validated(),
        ));

        return to_route('monitors.show', $monitor)->with('status', 'Maintenance scheduled.');
    }

    public function destroy(Monitor $monitor, MaintenanceWindow $maintenanceWindow): RedirectResponse
    {
        $maintenanceWindow->delete();

        return to_route('monitors.show', $monitor)->with('status', 'Maintenance removed.');
    }
}
