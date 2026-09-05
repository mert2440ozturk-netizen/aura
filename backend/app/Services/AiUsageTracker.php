<?php

namespace App\Services;

use App\Models\AiUsageLog;
use App\Models\User;
use Illuminate\Support\Str;

class AiUsageTracker
{
    public function track(
        ?User $user,
        string $feature,
        string $input,
        string $output,
        ?string $model = null,
        array $context = []
    ): ?AiUsageLog {
        if (
            ! config(
                'observability.ai_usage_tracking_enabled',
                true
            )
        ) {
            return null;
        }

        $inputTokens = $this->estimateTokens($input);
        $outputTokens = $this->estimateTokens($output);

        $inputRate = (float) config(
            'observability.input_cost_per_million',
            0
        );

        $outputRate = (float) config(
            'observability.output_cost_per_million',
            0
        );

        $estimatedCost = (
                ($inputTokens * $inputRate)
                + ($outputTokens * $outputRate)
            ) / 1_000_000;

        return AiUsageLog::create([
            'user_id' => $user?->id,
            'feature' => $feature,
            'model' => $model
                ?? (string) config(
                    'observability.default_ai_model',
                    'local-rag'
                ),
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'estimated_cost' => round(
                $estimatedCost,
                8
            ),
            'context' => $context,
        ]);
    }

    private function estimateTokens(string $text): int
    {
        $text = trim($text);

        if ($text === '') {
            return 0;
        }

        return max(
            1,
            (int) ceil(Str::length($text) / 4)
        );
    }
}
