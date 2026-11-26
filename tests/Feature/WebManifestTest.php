<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebManifestTest extends TestCase
{
    public function test_manifest_returns_json_with_required_fields(): void
    {
        $response = $this->get('/site.webmanifest');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/manifest+json; charset=UTF-8');

        $response->assertJsonStructure([
            'name',
            'short_name',
            'start_url',
            'icons',
        ]);
    }
}