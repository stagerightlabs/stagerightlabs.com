<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PurgeCommandTest extends TestCase
{
    #[Test]
    public function it_fails_without_credentials(): void
    {
        config([
            'services.cloudflare.api_token' => null,
            'services.cloudflare.zone_id' => null,
        ]);
        Http::fake();

        $this->artisan('purge')
            ->expectsOutputToContain('Cloudflare API credentials not configured')
            ->assertFailed();

        Http::assertNothingSent();
    }

    #[Test]
    public function it_purges_the_zone_cache(): void
    {
        config([
            'services.cloudflare.api_token' => 'test-token',
            'services.cloudflare.zone_id' => 'test-zone',
        ]);
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->artisan('purge')
            ->expectsOutputToContain('Cloudflare cache purged successfully')
            ->assertSuccessful();

        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://api.cloudflare.com/client/v4/zones/test-zone/purge_cache'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['purge_everything'] === true);
    }

    #[Test]
    public function it_reports_api_errors(): void
    {
        config([
            'services.cloudflare.api_token' => 'test-token',
            'services.cloudflare.zone_id' => 'test-zone',
        ]);
        Http::fake(['api.cloudflare.com/*' => Http::response([
            'success' => false,
            'errors' => [
                ['code' => 10000, 'message' => 'Authentication error'],
                ['code' => 7003, 'message' => 'Could not route to zone'],
            ],
        ], 403)]);

        $this->artisan('purge')
            ->expectsOutputToContain('Failed to purge Cloudflare cache: Authentication error, Could not route to zone')
            ->assertFailed();
    }
}
