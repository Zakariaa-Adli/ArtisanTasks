<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $victim;

    private User $attacker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->victim = User::factory()->create(['email' => 'victim@example.com']);
        $this->attacker = User::factory()->create();
    }

    public function test_web_forms_require_a_valid_csrf_token(): void
    {
        // Laravel's test client bypasses CSRF verification, so we assert
        // the mechanism directly: every state-changing form renders a
        // _token field, and the ValidateCsrfToken middleware is in the
        // web middleware group. (A real token-less browser POST returns
        // 419 — that behavior is framework-provided, not app logic.)
        $this->actingAs($this->victim);

        $this->get(route('tasks.create'))->assertOk()->assertSee('name="_token"', false);
        $this->get(route('tasks.index'))->assertOk()->assertSee('name="_token"', false);

        $webMiddleware = $this->app['router']->getMiddlewareGroups()['web'] ?? [];
        // Laravel 13 renamed the CSRF middleware to PreventRequestForgery.
        $this->assertContains(
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
            array_map(fn ($m) => is_string($m) ? $m : get_class($m), $webMiddleware)
        );
    }

    public function test_guest_cannot_create_task_via_web(): void
    {
        $this->post(route('tasks.store'), [
            'title' => 'Guest task', 'status' => 'pending', 'priority' => 'low',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('tasks', ['title' => 'Guest task']);
    }

    public function test_web_login_throttle_unifies_email_casing(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => 'Victim@Example.COM',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        // Same bucket regardless of casing: the generic message is
        // replaced by the throttle message (asserted via session content).
        $this->post(route('login'), [
            'email' => 'victim@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('email')
        );
    }

    public function test_api_login_throttle_unifies_email_casing(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'VICTIM@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email' => 'victim@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_registration_rejects_weak_password(): void
    {
        $this->post(route('register'), [
            'name' => 'Weak', 'email' => 'weak@example.com',
            'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
    }

    public function test_passwords_are_stored_hashed(): void
    {
        $user = User::factory()->create(['password' => 'my-secret-password']);
        $this->assertNotSame('my-secret-password', $user->password);
        $this->assertTrue(str_starts_with($user->password, '$2y$'));
    }

    public function test_forged_user_id_ignored_on_web_create_and_update(): void
    {
        $this->actingAs($this->attacker);

        $this->post(route('tasks.store'), [
            'title' => 'Forged web', 'description' => null,
            'status' => 'pending', 'priority' => 'medium', 'due_date' => null,
            'user_id' => $this->victim->id,
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['title' => 'Forged web', 'user_id' => $this->attacker->id]);
        $this->assertDatabaseMissing('tasks', ['title' => 'Forged web', 'user_id' => $this->victim->id]);

        $task = Task::factory()->create(['user_id' => $this->attacker->id]);
        $this->put(route('tasks.update', $task), [
            'title' => 'Forged web', 'description' => null,
            'status' => 'pending', 'priority' => 'medium', 'due_date' => null,
            'user_id' => $this->victim->id,
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'user_id' => $this->attacker->id]);
    }

    public function test_web_invalid_sort_and_per_page_fall_back_safely(): void
    {
        Task::factory()->create(['user_id' => $this->victim->id, 'title' => 'Only mine']);

        $response = $this->actingAs($this->victim)
            ->get(route('tasks.index', ['sort' => 'password; DROP TABLE tasks', 'direction' => 'sideways', 'per_page' => '999999']))
            ->assertOk();

        $this->assertCount(1, $response->viewData('tasks'));

        $this->assertDatabaseHas('tasks', ['title' => 'Only mine', 'user_id' => $this->victim->id]);
    }

    public function test_api_invalid_pagination_params_are_safe(): void
    {
        Sanctum::actingAs($this->victim);
        Task::factory()->create(['user_id' => $this->victim->id, 'title' => 'API safe']);

        $this->getJson('/api/tasks?per_page=abc&sort=nonexistent_column')->assertOk()
            ->assertJsonPath('data.0.title', 'API safe')
            ->assertJsonPath('meta.per_page', 10);
    }
}
