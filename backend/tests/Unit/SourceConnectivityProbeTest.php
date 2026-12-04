<?php

namespace Tests\Unit;

use App\Support\SourceDiagnostics\ConnectivityProbe;
use App\Support\SourceDiagnostics\DestinationPolicy;
use App\Support\SourceDiagnostics\PinnedHeadTransport;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SourceConnectivityProbeTest extends TestCase
{
    public function test_redirects_are_resolved_again_and_pinned_before_each_request(): void
    {
        $transport = $this->createMock(PinnedHeadTransport::class);
        $transport->expects($this->exactly(2))->method('resolve')->willReturnOnConsecutiveCalls(['8.8.8.8'], ['8.8.4.4']);
        $seen = [];
        $transport->expects($this->exactly(2))->method('head')->willReturnCallback(function ($url, $destination, $address, $milliseconds) use (&$seen) {
            $seen[] = [$url, $destination['host'], $address];
            $this->assertLessThanOrEqual(5000, $milliseconds);

            return count($seen) === 1
                ? ['status_code' => 302, 'content_type' => null, 'location' => 'https://files.example/notice']
                : ['status_code' => 200, 'content_type' => 'application/pdf; charset=utf-8', 'location' => null];
        });

        $probe = new ConnectivityProbe(new DestinationPolicy, $transport);
        $result = $probe->check('https://public.example/', ['public.example', 'files.example']);
        $this->assertSame([
            ['https://public.example/', 'public.example', '8.8.8.8'],
            ['https://files.example/notice', 'files.example', '8.8.4.4'],
        ], $seen);
        $this->assertSame('application/pdf', $result['content_type']);
        $this->assertSame(1, $result['redirects']);
    }

    public function test_a_rebound_address_on_same_host_is_never_contacted(): void
    {
        $transport = $this->createMock(PinnedHeadTransport::class);
        $transport->expects($this->exactly(2))->method('resolve')->willReturnOnConsecutiveCalls(['8.8.8.8'], ['127.0.0.1']);
        $transport->expects($this->once())->method('head')->willReturn(['status_code' => 302, 'content_type' => null, 'location' => '/next']);

        $this->expectException(InvalidArgumentException::class);
        (new ConnectivityProbe(new DestinationPolicy, $transport))->check('https://public.example/', ['public.example']);
    }

    public function test_external_redirect_is_denied_before_dns(): void
    {
        $transport = $this->createMock(PinnedHeadTransport::class);
        $transport->expects($this->once())->method('resolve')->willReturn(['8.8.8.8']);
        $transport->expects($this->once())->method('head')->willReturn(['status_code' => 301, 'content_type' => null, 'location' => 'https://elsewhere.example/']);

        $this->expectException(InvalidArgumentException::class);
        (new ConnectivityProbe(new DestinationPolicy, $transport))->check('https://public.example/', ['public.example']);
    }
}
