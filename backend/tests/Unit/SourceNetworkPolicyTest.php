<?php

namespace Tests\Unit;

use App\Support\SourceDiagnostics\DestinationPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SourceNetworkPolicyTest extends TestCase
{
    #[DataProvider('unsafeUrls')]
    public function test_administrative_urls_must_stay_inside_the_approved_scope(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new DestinationPolicy)->destination($url, ['public.example']);
    }

    public static function unsafeUrls(): array
    {
        return [
            ['file:///etc/passwd'], ['http://localhost'], ['http://169.254.169.254/'],
            ['http://[::1]/'], ['http://user:secret@public.example/'],
            ['http://public.example:8080/'], ['http://public.example.evil.test/'],
            ['https://public.example\\@evil.test/'], ['https://public.example/%0Ax'],
        ];
    }

    #[DataProvider('unsafeAddresses')]
    public function test_mixed_dns_results_are_rejected(string $ip): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new DestinationPolicy)->publicAddresses(['8.8.8.8', $ip]);
    }

    public static function unsafeAddresses(): array
    {
        return [
            ['127.0.0.1'], ['10.1.1.1'], ['169.254.169.254'], ['100.64.0.1'],
            ['::1'], ['fc00::1'], ['fe80::1'], ['::ffff:8.8.8.8'], ['2002:7f00:1::'],
            ['2001:0000::1'], ['3fff::1'], ['224.0.0.1'],
        ];
    }

    public function test_public_ipv4_and_ipv6_addresses_are_eligible(): void
    {
        $policy = new DestinationPolicy;
        $this->assertSame(['8.8.8.8', '2606:4700:4700::1111'], $policy->publicAddresses(['8.8.8.8', '2606:4700:4700::1111']));
        $this->assertSame(['host' => 'public.example', 'port' => 443, 'https' => true],
            $policy->destination('https://public.example/notice', ['public.example']));
    }
}
