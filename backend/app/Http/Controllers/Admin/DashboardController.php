<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $summary = [
            'documents' => 128,
            'ai_questions' => 64,
            'websites' => 12,
            'audits' => 37,
        ];

        return view('admin.dashboard', compact('summary'));
    }
}
