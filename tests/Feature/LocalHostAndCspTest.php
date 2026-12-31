<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Auth\HubSsoController;
use Illuminate\Http\Request;
use Tests\TestCase;

class LocalHostAndCspTest extends TestCase
{
    protected function tearDown(): void
    {
        $this->app->detectEnvironment(fn () => 'testing');
        parent::tearDown();
    }

    public function test_hub_url_adapts_to_request_host_in_local_and_testing(): void
    {
        config()->set('services.hub.url', 'http://localhost:8001');

        $request = Request::create('http://192.168.0.55:8006/login', 'GET');

        $this->assertSame('http://192.168.0.55:8001', HubSsoController::hubUrl($request));
    }

    public function test_hub_url_stays_configured_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config()->set('services.hub.url', 'https://hub.ligao.gov.ph');

        $request = Request::create('http://192.168.0.55:8006/login', 'GET');

        $this->assertSame('https://hub.ligao.gov.ph', HubSsoController::hubUrl($request));
    }

    public function test_hub_url_ignores_request_host_for_localhost_config_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config()->set('services.hub.url', 'http://localhost:8001');

        $request = Request::create('http://192.168.0.55:8006/login', 'GET');

        $this->assertSame('http://localhost:8001', HubSsoController::hubUrl($request));
    }

    public function test_csp_allows_request_host_reverb_in_local_only(): void
    {
        config()->set('services.hub.url', 'http://localhost:8001');
        $this->app->detectEnvironment(fn () => 'local');

        $localResponse = $this->get('http://192.168.0.55:8006/');
        $localCsp = (string) $localResponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('ws://192.168.0.55:8086', $localCsp);
        $this->assertStringContainsString('form-action \'self\' http://192.168.0.55:8001;', $localCsp);

        $this->app->detectEnvironment(fn () => 'production');
        config()->set('services.hub.url', 'https://hub.ligao.gov.ph');

        $prodResponse = $this->get('http://192.168.0.55:8006/');
        $prodCsp = (string) $prodResponse->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('ws://192.168.0.55:8086', $prodCsp);
        $this->assertStringContainsString('form-action \'self\' https://hub.ligao.gov.ph;', $prodCsp);
    }
}
