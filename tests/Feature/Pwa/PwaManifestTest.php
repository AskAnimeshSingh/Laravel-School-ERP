<?php

namespace Tests\Feature\Pwa;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_returns_json_with_name_and_start_url(): void
    {
        $response = $this->get(route('manifest'));

        $response->assertOk();
        $response->assertJsonFragment(['name' => 'MAPMV School ERP', 'short_name' => 'MAPMV']);
        $this->assertNotEmpty($response->json('start_url'));
    }

    public function test_service_worker_is_reachable(): void
    {
        $response = $this->get('/sw.js');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/javascript');
    }
}
