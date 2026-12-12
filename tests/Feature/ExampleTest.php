<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_redirects_to_tasks(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/tasks');
    }

    public function test_tasks_page_loads_successfully(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/tasks');

        $response->assertOk();
    }
}
