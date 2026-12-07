<?php

return [
    'auto_queue_enabled' => env('OPENROUTER_AUTO_QUEUE_ENABLED', false),
    'execution_enabled' => env('OPENROUTER_EXECUTION_ENABLED', false),
    'detail_sources' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('OPENROUTER_DETAIL_SOURCES', '')),
    ))),
];
