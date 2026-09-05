<?php

return [
    'activity_logging_enabled' => env(
        'ACTIVITY_LOGGING_ENABLED',
        true
    ),

    'ai_usage_tracking_enabled' => env(
        'AI_USAGE_TRACKING_ENABLED',
        true
    ),

    'default_ai_model' => env(
        'AI_USAGE_DEFAULT_MODEL',
        'local-rag'
    ),

    'input_cost_per_million' => (float) env(
        'AI_INPUT_COST_PER_MILLION',
        0
    ),

    'output_cost_per_million' => (float) env(
        'AI_OUTPUT_COST_PER_MILLION',
        0
    ),
];
