<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiRouteTest extends TestCase
{
  public function test_api_data_route_returns_json_response(): void
  {
    $response = $this->postJson('/api/data_get', ['test' => true]);

    $response->assertStatus(200);
    $response->assertJsonStructure(['status', 'data']);
  }
}
