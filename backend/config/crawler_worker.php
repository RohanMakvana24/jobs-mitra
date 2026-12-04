<?php

return [
    'token' => env('CRAWLER_WORKER_TOKEN', ''),
    'execution_enabled' => env('CRAWLER_EXECUTION_ENABLED', false),
    'public_rss_urls' => array_values(array_filter(array_map('trim', explode(',', (string) env('CRAWLER_PUBLIC_RSS_URLS', ''))))),
];
