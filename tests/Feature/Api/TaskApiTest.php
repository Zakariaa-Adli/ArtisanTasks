<?php

namespace Tests\Feature\Api;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->other = User::factory()->create();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'New task',
            'description' => 'Something to do',
            'status' => 'pending',
            'priority' => 'medium',
            'due_date' => '2026-12-20',
        ], $overrides);
    }

    public function test_login_succeeds_with_valid_credentials_and_returns_token(): void
    {
        $response = $this->postJson('/api/login', ['email' => $this->user->email, 'password' => 'password']);
        $response->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'user' => ['id', 'name', 'email']]);
        $this->assertSame('Bearer', $response->json('token_type'));
        $this->assertNotEmpty($response->json('access_token'));
    }

    public function test_login_rejects_invalid_credentials_without_token(): void
    {
        $this->postJson('/api/login', ['email' => $this->user->email, 'password' => 'wrong-password'])
            ->assertStatus(422)->assertJsonMissing(['access_token']);
    }

    public function test_login_for_unknown_email_returns_generic_error(): void
    {
        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'password'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'The provided credentials do not match our records.');
    }

    public function test_login_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $this->user->email, 'password' => 'wrong-password'])
                ->assertStatus(422);
        }
        $this->postJson('/api/login', ['email' => $this->user->email, 'password' => 'wrong-password'])
            ->assertStatus(429);
    }

    public function test_missing_token_returns_401(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->postJson('/api/tasks', $this->validPayload())->assertUnauthorized();
    }

    public function test_invalid_token_returns_401(): void
    {
        $this->withHeader('Authorization', 'Bearer invalid-token')->getJson('/api/tasks')->assertUnauthorized();
    }

    public function test_logout_revokes_current_token(): void
    {
        $token = $this->user->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/logout')->assertOk();

        // Revocation is proven against the database plus a fresh guard
        // state: within one test the resolved guard caches the user.
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => 1]);
        Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/tasks')->assertUnauthorized();
    }

    public function test_list_returns_only_authenticated_users_tasks(): void
    {
        $mine = Task::factory()->create(['user_id' => $this->user->id, 'title' => 'Mine']);
        Task::factory()->create(['user_id' => $this->other->id, 'title' => 'Theirs']);
        Task::factory()->create(['user_id' => null, 'title' => 'Legacy']);
        Sanctum::actingAs($this->user);
        $this->getJson('/api/tasks')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonMissing(['title' => 'Theirs'])
            ->assertJsonMissing(['title' => 'Legacy']);
    }

    public function test_create_returns_201_and_assigns_authenticated_owner(): void
    {
        Sanctum::actingAs($this->user);
        $this->postJson('/api/tasks', $this->validPayload())->assertStatus(201)
            ->assertJsonPath('data.title', 'New task')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.priority', 'medium')
            ->assertJsonMissingPath('data.user_id');
        $this->assertDatabaseHas('tasks', ['title' => 'New task', 'user_id' => $this->user->id]);
    }

    public function test_show_returns_own_task(): void
    {
        $task = Task::factory()->create(['user_id' => $this->user->id]);
        Sanctum::actingAs($this->user);
        $this->getJson('/api/tasks/'.$task->id)->assertOk()->assertJsonPath('data.id', $task->id);
    }

    public function test_update_changes_only_owners_task(): void
    {
        $task = Task::factory()->create(['user_id' => $this->user->id, 'title' => 'Before']);
        Sanctum::actingAs($this->user);
        $this->putJson('/api/tasks/'.$task->id, $this->validPayload(['title' => 'After']))
            ->assertOk()->assertJsonPath('data.title', 'After');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'After']);
    }

    public function test_patch_allows_partial_update(): void
    {
        $task = Task::factory()->create(['user_id' => $this->user->id, 'title' => 'Keep me', 'status' => 'pending']);
        Sanctum::actingAs($this->user);
        $this->patchJson('/api/tasks/'.$task->id, ['status' => 'completed'])
            ->assertOk()->assertJsonPath('data.title', 'Keep me')->assertJsonPath('data.status', 'completed');
    }

    public function test_delete_removes_only_owners_task(): void
    {
        $task = Task::factory()->create(['user_id' => $this->user->id]);
        Sanctum::actingAs($this->user);
        $this->deleteJson('/api/tasks/'.$task->id)->assertStatus(204);
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_missing_task_returns_404(): void
    {
        Sanctum::actingAs($this->user);
        $this->getJson('/api/tasks/999999')->assertNotFound();
    }

    public function test_create_validation_errors_return_422(): void
    {
        Sanctum::actingAs($this->user);
        $this->postJson('/api/tasks', [])->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'status', 'priority']);
    }

    public function test_create_rejects_invalid_status_and_priority(): void
    {
        Sanctum::actingAs($this->user);
        $this->postJson('/api/tasks', $this->validPayload(['status' => 'doing', 'priority' => 'urgent']))
            ->assertStatus(422)->assertJsonValidationErrors(['status', 'priority']);
    }

    public function test_user_cannot_view_another_users_task(): void
    {
        $otherTask = Task::factory()->create(['user_id' => $this->other->id]);
        Sanctum::actingAs($this->user);
        $this->getJson('/api/tasks/'.$otherTask->id)->assertForbidden();
    }

    public function test_user_cannot_update_another_users_task(): void
    {
        $otherTask = Task::factory()->create(['user_id' => $this->other->id, 'title' => 'Original']);
        Sanctum::actingAs($this->user);
        $this->putJson('/api/tasks/'.$otherTask->id, $this->validPayload(['title' => 'Hijacked']))->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $otherTask->id, 'title' => 'Original']);
    }

    public function test_user_cannot_delete_another_users_task(): void
    {
        $otherTask = Task::factory()->create(['user_id' => $this->other->id]);
        Sanctum::actingAs($this->user);
        $this->deleteJson('/api/tasks/'.$otherTask->id)->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $otherTask->id]);
    }

    public function test_unassigned_legacy_task_is_inaccessible(): void
    {
        $legacy = Task::factory()->create(['user_id' => null]);
        Sanctum::actingAs($this->user);
        $this->getJson('/api/tasks/'.$legacy->id)->assertForbidden();
    }

    public function test_forged_user_id_is_ignored_on_create_and_update(): void
    {
        Sanctum::actingAs($this->user);
        $this->postJson('/api/tasks', $this->validPayload(['user_id' => $this->other->id]))->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'New task', 'user_id' => $this->user->id]);
        $this->assertDatabaseMissing('tasks', ['title' => 'New task', 'user_id' => $this->other->id]);

        $task = Task::factory()->create(['user_id' => $this->user->id]);
        $this->putJson('/api/tasks/'.$task->id, $this->validPayload(['user_id' => $this->other->id]))->assertOk();
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'user_id' => $this->user->id]);
    }

    public function test_search_filter_sort_and_pagination_never_leak_other_users_tasks(): void
    {
        Task::factory()->create(['user_id' => $this->user->id, 'title' => 'Alpha report', 'status' => 'pending']);
        Task::factory()->create(['user_id' => $this->user->id, 'title' => 'Beta report', 'status' => 'completed']);
        Task::factory()->create(['user_id' => $this->other->id, 'title' => 'Alpha secret', 'status' => 'pending']);
        Sanctum::actingAs($this->user);

        $this->getJson('/api/tasks?search=Alpha')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Alpha report');
        $this->getJson('/api/tasks?status=completed')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Beta report');
        $this->getJson('/api/tasks?sort=title&direction=asc')->assertOk()
            ->assertJsonPath('data.0.title', 'Alpha report')->assertJsonPath('data.1.title', 'Beta report');
        $this->getJson('/api/tasks?per_page=10')->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'per_page', 'total']]);
    }

    public function test_invalid_sort_values_fall_back_safely(): void
    {
        Task::factory()->create(['user_id' => $this->user->id]);
        Sanctum::actingAs($this->user);
        $this->getJson('/api/tasks?sort=password&direction=sideways')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_api_responses_do_not_expose_sensitive_fields(): void
    {
        $task = Task::factory()->create(['user_id' => $this->user->id]);
        Sanctum::actingAs($this->user);
        $this->getJson('/api/tasks/'.$task->id)->assertOk()
            ->assertJsonMissingPath('data.user_id')->assertJsonMissingPath('data.password');

        $this->postJson('/api/login', ['email' => $this->user->email, 'password' => 'password'])
            ->assertOk()->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.remember_token');
    }

    // ---------- Batch 9: token lifecycle ----------

    public function test_expired_token_cannot_authenticate(): void
    {
        $token = $this->user->createToken('expiring');
        // Backdate the token well beyond the configured expiration.
        $token->accessToken->forceFill(['created_at' => now()->subDays(30)])->save();

        Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->getJson('/api/tasks')->assertUnauthorized();
    }

    public function test_logout_revokes_only_the_current_token_other_tokens_still_work(): void
    {
        $current = $this->user->createToken('current')->plainTextToken;
        $other = $this->user->createToken('other-device')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$current)->postJson('/api/logout')->assertOk();

        // Revoked token rejected; the user's other token still works.
        Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$current)->getJson('/api/tasks')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$other)->getJson('/api/tasks')->assertOk();
    }

    public function test_prune_expired_removes_expired_tokens_and_keeps_valid_ones(): void
    {
        $expired = $this->user->createToken('old');
        $expired->accessToken->forceFill(['expires_at' => now()->subDay()])->save();
        $valid = $this->user->createToken('fresh');
        $valid->accessToken->forceFill(['expires_at' => now()->addDay()])->save();

        // --hours=0: prune anything already past its expires_at.
        $this->artisan('sanctum:prune-expired --hours=0')->assertSuccessful();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $expired->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $valid->accessToken->id]);
    }
}
