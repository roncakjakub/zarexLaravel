<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JsonNegotiationTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_errors_are_json_even_without_an_accept_header(): void
    {
        $this->post('/api/devices', ['name' => 'Sensor 01'])
            ->assertUnprocessable()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonValidationErrors('uuid');
    }

    public function test_unknown_api_route_returns_json_even_without_an_accept_header(): void
    {
        $this->get('/api/does-not-exist')
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('message', 'Endpoint not found.');
    }

    public function test_root_endpoint_describes_the_api(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['name', 'status', 'endpoints']);
    }
}
