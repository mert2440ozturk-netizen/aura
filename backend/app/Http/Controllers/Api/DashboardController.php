<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Dashboard kartları için özet verileri döndürür.
     */
    public function summary(): JsonResponse
    {
        return response()->json([
            'documents' => 128,
            'ai_questions' => 64,
            'websites' => 12,
            'audits' => 37,
        ]);
    }
}
