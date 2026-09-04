<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardSummaryService;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(
        DashboardSummaryService $summaryService
    ): View {
        $summary = $summaryService->get();

        return view(
            'admin.dashboard',
            compact('summary')
        );
    }
}
