<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWebsiteRequest;
use App\Models\Website;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WebsiteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Website::class);

        $user = $request->user();

        $websites = Website::query()
            ->with([
                'department:id,name',
                'user:id,name,email',
            ])
            ->when(
                $user->role?->name !== 'admin',
                fn ($query) => $query->where(
                    'department_id',
                    $user->department_id
                )
            )
            ->latest()
            ->get()
            ->map(
                fn (Website $website) => $this->formatWebsite(
                    $website
                )
            )
            ->values();

        return response()->json([
            'websites' => $websites,
        ]);
    }

    public function store(
        StoreWebsiteRequest $request
    ): JsonResponse {
        Gate::authorize('create', Website::class);

        $user = $request->user();

        if ($user->department_id === null) {
            return response()->json([
                'message' => (
                    'Site eklemek için kullanıcıya bir kurum '
                    .'atanmış olmalıdır.'
                ),
            ], 422);
        }

        $website = Website::query()->create(
            array_merge(
                $request->validated(),
                [
                    'department_id' => $user->department_id,
                    'user_id' => $user->id,
                ]
            )
        );

        $website->refresh()->load([
            'department:id,name',
            'user:id,name,email',
        ]);

        return response()->json([
            'message' => 'Website başarıyla eklendi.',
            'website' => $this->formatWebsite($website),
        ], 201);
    }

    private function formatWebsite(Website $website): array
    {
        return [
            'id' => $website->id,
            'name' => $website->name,
            'base_url' => $website->base_url,
            'max_pages' => $website->max_pages,
            'request_delay_ms' => $website->request_delay_ms,
            'timeout_seconds' => $website->timeout_seconds,
            'is_active' => $website->is_active,
            'department' => [
                'id' => $website->department?->id,
                'name' => $website->department?->name,
            ],
            'created_by' => [
                'id' => $website->user?->id,
                'name' => $website->user?->name,
                'email' => $website->user?->email,
            ],
            'created_at' => $website->created_at?->toISOString(),
        ];
    }
}
