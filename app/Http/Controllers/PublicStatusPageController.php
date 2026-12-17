<?php

namespace App\Http\Controllers;

use App\Models\StatusPage;
use App\Services\StatusReport;
use Illuminate\Http\Response;

class PublicStatusPageController extends Controller
{
    public function __invoke(string $slug, StatusReport $report): Response
    {
        $statusPage = StatusPage::where('slug', $slug)->firstOrFail();

        return response()
            ->view('status-pages.public', [
                'title' => $statusPage->title,
                'report' => $report->for($statusPage),
            ])
            ->header('Cache-Control', 'public, max-age=30');
    }
}
