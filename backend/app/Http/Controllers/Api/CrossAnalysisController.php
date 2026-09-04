<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrossAnalysisRequest;
use App\Models\Document;
use App\Models\Website;
use App\Services\CrossIntelligenceService;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class CrossAnalysisController extends Controller
{
    public function store(
        CrossAnalysisRequest $request,
        Website $website,
        CrossIntelligenceService $service
    ): JsonResponse {
        Gate::authorize('view', $website);

        $validated = $request->validated();

        $scanId = isset($validated['scan_id'])
            ? (int) $validated['scan_id']
            : null;

        $documentCategory = (
            $validated['document_category']
            ?? Document::CATEGORY_WEB_STANDARDS
        );

        try {
            $result = $service->analyze(
                $request->user(),
                $website,
                $scanId,
                $documentCategory
            );
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        } catch (
        ConnectionException
        | RequestException
        | RuntimeException $exception
        ) {
            report($exception);

            return response()->json([
                'message' => (
                    'Çapraz analiz işlemi sırasında '
                    .'yapay zekâ servisine erişilemedi.'
                ),
            ], 502);
        }

        return response()->json($result);
    }
}
