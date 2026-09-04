<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardSummaryService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function summary(
        DashboardSummaryService $summaryService
    ): JsonResponse {
        return response()->json(
            $summaryService->get()
        );
    }
}
