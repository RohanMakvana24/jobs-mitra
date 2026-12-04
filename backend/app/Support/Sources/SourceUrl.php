<?php

namespace App\Support\Sources;

final class SourceUrl
{
    public static function host(string $value): ?string
    {
        $host = strtolower(rtrim($value, '.'));
        if (str_contains($host, '.') && ! str_contains($host, ':') && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && ! preg_match('/(?:^|\.)(?:localhost|local|internal|home|lan|test|invalid)$/D', $host)
            && ! preg_match('/^[0-9.]+$/D', $host)) {
            return $host;
        }

        return null;
    }

    public static function normalize(string $value): ?string
    {
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $value) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($value);
        $scheme = strtolower($parts['scheme'] ?? '');
        if (! in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $host = self::host($parts['host'] ?? '');
        $defaultPort = $scheme === 'https' ? 443 : 80;
        if ($host === null || ($parts['port'] ?? $defaultPort) !== $defaultPort) {
            return null;
        }

        $query = $parts['query'] ?? '';
        if ($query !== '' && preg_match('/(?:^|[&;])[^&;=]*(?:password|token|api[_-]?key|secret|credential|signature)[^&;=]*=/i', urldecode($query))) {
            return null;
        }

        $path = $parts['path'] ?? '/';

        return $scheme.'://'.$host.($path !== '' ? $path : '/').($query !== '' ? '?'.$query : '');
    }
}
