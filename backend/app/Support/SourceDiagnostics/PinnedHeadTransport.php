<?php

namespace App\Support\SourceDiagnostics;

use RuntimeException;
use Symfony\Component\Process\Process;

class PinnedHeadTransport
{
    public function resolve(string $host, int $milliseconds): array
    {
        $code = <<<'PHP'
            $rows = @dns_get_record($argv[1], DNS_A | DNS_AAAA);
            echo json_encode(array_values(array_filter(array_map(fn ($row) => $row['ip'] ?? $row['ipv6'] ?? null, $rows ?: []))));
            PHP;
        $process = new Process([PHP_BINDIR.'/php', '-n', '-r', $code, '--', $host], timeout: $milliseconds / 1000);
        $process->mustRun();

        return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function head(string $url, array $destination, string $address, int $milliseconds): array
    {
        $target = str_contains($address, ':') ? '['.$address.']' : $address;
        $curl = curl_init($url);
        $location = null;
        $headerBytes = 0;
        $configured = curl_setopt_array($curl, [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => [sprintf('%s:%d:%s', $destination['host'], $destination['port'], $target)],
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_NETRC => CURL_NETRC_IGNORED,
            CURLOPT_FRESH_CONNECT => true,
            CURLOPT_PROXY => '',
            CURLOPT_NOPROXY => '*',
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => min(1500, $milliseconds),
            CURLOPT_TIMEOUT_MS => $milliseconds,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'JobsMitra-Connectivity/1.0',
            CURLOPT_HEADERFUNCTION => function ($handle, string $header) use (&$location, &$headerBytes) {
                $headerBytes += strlen($header);
                if ($headerBytes > 16384) {
                    return 0;
                }
                if (str_starts_with($header, 'HTTP/')) {
                    $location = null;
                } elseif (strncasecmp($header, 'Location:', 9) === 0) {
                    $location = trim(substr($header, 9));
                }

                return strlen($header);
            },
        ]);

        try {
            if (! $configured || curl_exec($curl) === false || inet_pton((string) curl_getinfo($curl, CURLINFO_PRIMARY_IP)) !== inet_pton($address)) {
                throw new RuntimeException('The diagnostic transport could not complete.');
            }

            return [
                'status_code' => (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
                'content_type' => curl_getinfo($curl, CURLINFO_CONTENT_TYPE) ?: null,
                'location' => $location,
            ];
        } finally {
            curl_close($curl);
        }
    }
}
