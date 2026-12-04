<?php

namespace App\Support\SourceDiagnostics;

use InvalidArgumentException;

class DestinationPolicy
{
    public function destination(string $url, array $allowedDomains): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        $port = $scheme === 'https' ? 443 : 80;

        if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]|%0[ad]/i', $url)
            || ! in_array($scheme, ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])
            || ($parts['port'] ?? $port) !== $port
            || ! preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,62}$/D', $host)
            || ! in_array($host, array_map('strtolower', array_filter($allowedDomains, 'is_string')), true)) {
            throw new InvalidArgumentException('The destination is outside the approved source scope.');
        }

        return ['host' => $host, 'port' => $port, 'https' => $scheme === 'https'];
    }

    public function publicAddresses(array $addresses): array
    {
        if ($addresses === [] || count($addresses) > 32) {
            throw new InvalidArgumentException('DNS did not return a usable public destination.');
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
                throw new InvalidArgumentException('DNS returned a restricted network destination.');
            }

            $bytes = inet_pton($address);
            if (strlen($bytes) === 16) {
                $first = unpack('n', $bytes)[1];
                $second = ord($bytes[2]);
                if (($first & 0xE000) !== 0x2000 || $first === 0x2002
                    || ($first === 0x2001 && $second <= 1)
                    || ($first === 0x3FFF && $second <= 15)) {
                    throw new InvalidArgumentException('DNS returned a restricted network destination.');
                }
            } elseif (ord($bytes[0]) >= 224) {
                throw new InvalidArgumentException('DNS returned a restricted network destination.');
            }
        }

        return array_values(array_unique($addresses));
    }
}
