<?php

namespace App\Support\Crawler;

final class PublicRss
{
    public const MINIMUM_INTERVAL = 60;

    public static function eligible(string $url, ?string $adapter, ?array $review, int $interval): bool
    {
        return $review === null
            && $adapter === 'rss'
            && str_starts_with($url, 'https://')
            && $interval >= self::MINIMUM_INTERVAL
            && in_array($url, config('crawler_worker.public_rss_urls', []), true);
    }
}
