<?php

namespace App\Support\SourceDiagnostics;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;

class ConnectivityProbe
{
    public function __construct(private DestinationPolicy $policy, private PinnedHeadTransport $transport) {}

    public function check(string $url, array $allowedDomains): array
    {
        $started = hrtime(true);
        for ($redirects = 0; $redirects <= 2; $redirects++) {
            $destination = $this->policy->destination($url, $allowedDomains);
            $addresses = $this->policy->publicAddresses($this->transport->resolve($destination['host'], min(1500, $this->remaining($started))));
            $result = $this->transport->head($url, $destination, $addresses[0], $this->remaining($started));

            if (! in_array($result['status_code'], [301, 302, 303, 307, 308], true) || ! $result['location']) {
                $mime = strtolower(trim(explode(';', $result['content_type'] ?? '', 2)[0]));

                return [
                    'status_code' => $result['status_code'],
                    'content_type' => preg_match('~^[a-z0-9.+-]+/[a-z0-9.+-]+$~D', $mime) ? substr($mime, 0, 100) : null,
                    'elapsed_ms' => (int) round((hrtime(true) - $started) / 1e6),
                    'redirects' => $redirects,
                    'https' => $destination['https'],
                ];
            }

            $redirect = $result['location'];
            if (preg_match('/[\x00-\x20\x7f\\\\]/', $redirect)) {
                throw new InvalidArgumentException('The source returned an invalid redirect.');
            }
            $url = (string) UriResolver::resolve(new Uri($url), new Uri($redirect));
            if ($destination['https'] && ! str_starts_with(strtolower($url), 'https://')) {
                throw new InvalidArgumentException('The source attempted to downgrade its HTTPS connection.');
            }
        }

        throw new InvalidArgumentException('The source exceeded the diagnostic redirect limit.');
    }

    private function remaining(int $started): int
    {
        $remaining = 5000 - (int) ((hrtime(true) - $started) / 1e6);
        if ($remaining <= 0) {
            throw new InvalidArgumentException('The connectivity check timed out.');
        }

        return $remaining;
    }
}
