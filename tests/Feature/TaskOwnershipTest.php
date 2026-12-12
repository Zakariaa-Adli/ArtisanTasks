<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;
    private User $userB;
    private Task $taskA;
    private Task $taskB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::factory()->create(['name' => 'User A']);
        $this->userB = User::factory()->create(['name' => 'User B']);

        $this->taskA = $this->userA->tasks()->create([
            'title' => 'Alpha secret plan', 'description' => 'A only',
            'status' => 'pending', 'priority' => 'high', 'due_date' => '2026-12-01',
        ]);
        $this->taskB = $this->userB->tasks()->create([
            'title' => 'Beta secret plan', 'description' => 'B only',
            'status' => 'completed', 'priority' => 'low', 'due_date' => '2026-12-02',
        ]);

        $this->actingAs($this->userA);
    }

    // ---------- Relationships ----------

    public function test_user_has_many_tasks_and_task_belongs_to_user(): void
    {
        $this->assertTrue($this->userA->tasks->contains($this->taskA));
        $this->assertTrue($this->taskA->user->is($this->userA));
        $this->assertSame($this->userA->id, $this->taskA->user_id);
    }

    public function test_newly_created_task_via_app_gets_authenticated_owner(): void
    {
        $this->post(route('tasks.store'), [
            'title' => 'Owned by A', 'description' => null,
            'status' => 'pending', 'priority' => 'medium', 'due_date' => null,
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['title' => 'Owned by A', 'user_id' => $this->userA->id]);
    }

    // ---------- Isolation: listing / stats / search / sort / pagination ----------

    public function test_user_a_sees_only_own_tasks_and_stats(): void
    {
        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertViewHas('stats', ['total' => 1, 'pending' => 1, 'in_progress' => 0, 'completed' => 0])
            ->assertSee('Alpha secret plan')
            ->assertDontSee('Beta secret plan');
    }

    public function test_user_b_sees_only_own_tasks_and_stats(): void
    {
        $this->actingAs($this->userB);

        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertViewHas('stats', ['total' => 1, 'pending' => 0, 'in_progress' => 0, 'completed' => 1])
            ->assertSee('Beta secret plan')
            ->assertDontSee('Alpha secret plan');
    }

    public function test_search_never_returns_other_users_tasks(): void
    {
        // "secret" matches BOTH titles in the DB, but A must only get A's.
        $this->get(route('tasks.index', ['search' => 'secret']))
            ->assertOk()->assertSee('Alpha secret plan')->assertDontSee('Beta secret plan');
    }

    public function test_sorting_never_exposes_other_users_tasks(): void
    {
        $titles = $this->get(route('tasks.index', ['sort' => 'title', 'direction' => 'asc']))
            ->assertOk()->viewData('tasks')->pluck('title')->all();

        $this->assertSame(['Alpha secret plan'], $titles);
    }

    public function test_pagination_never_mixes_users_tasks(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->userB->tasks()->create([
                'title' => sprintf('B task %02d', $i), 'description' => null,
                'status' => 'pending', 'priority' => 'medium', 'due_date' => null,
            ]);
        }

        $page = $this->get(route('tasks.index', ['per_page' => 10, 'page' => 1]));
        $page->assertOk()->assertViewHas('tasks', fn ($p) => $p->total() === 1);
        $this->assertStringNotContainsString('B task', $page->getContent());
    }

    // ---------- Authorization: cross-user access is denied (403) ----------

    public function test_user_a_cannot_view_user_b_task(): void
    {
        $this->get(route('tasks.show', $this->taskB))->assertForbidden();
    }

    public function test_user_a_cannot_open_edit_for_user_b_task(): void
    {
        $this->get(route('tasks.edit', $this->taskB))->assertForbidden();
    }

    public function test_user_a_cannot_update_user_b_task(): void
    {
        $this->put(route('tasks.update', $this->taskB), [
            'title' => 'Hijacked', 'description' => null,
            'status' => 'pending', 'priority' => 'low', 'due_date' => null,
        ])->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $this->taskB->id, 'title' => 'Beta secret plan']);
        $this->assertDatabaseMissing('tasks', ['id' => $this->taskB->id, 'title' => 'Hijacked']);
    }

    public function test_user_a_cannot_delete_user_b_task(): void
    {
        $this->delete(route('tasks.destroy', $this->taskB))->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $this->taskB->id]);
    }

    public function test_user_b_cannot_access_user_a_task(): void
    {
        $this->actingAs($this->userB);

        $this->get(route('tasks.show', $this->taskA))->assertForbidden();
        $this->get(route('tasks.edit', $this->taskA))->assertForbidden();
        $this->delete(route('tasks.destroy', $this->taskA))->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $this->taskA->id]);
    }

    public function test_owner_can_still_view_edit_update_and_delete_own_task(): void
    {
        $this->get(route('tasks.show', $this->taskA))->assertOk()->assertSee('Alpha secret plan');
        $this->get(route('tasks.edit', $this->taskA))->assertOk();

        $this->put(route('tasks.update', $this->taskA), [
            'title' => 'Alpha updated', 'description' => 'new',
            'status' => 'in_progress', 'priority' => 'medium', 'due_date' => '2026-12-09',
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['id' => $this->taskA->id, 'title' => 'Alpha updated', 'user_id' => $this->userA->id]);

        $this->delete(route('tasks.destroy', $this->taskA))->assertRedirect(route('tasks.index'));
        $this->assertDatabaseMissing('tasks', ['id' => $this->taskA->id]);
    }

    // ---------- Ownership manipulation is impossible ----------

    public function test_submitted_user_id_is_ignored_on_create(): void
    {
        $this->post(route('tasks.store'), [
            'title' => 'Sneaky ownership', 'description' => null,
            'status' => 'pending', 'priority' => 'medium', 'due_date' => null,
            'user_id' => $this->userB->id, // attacker-controlled; must be ignored
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['title' => 'Sneaky ownership', 'user_id' => $this->userA->id]);
        $this->assertDatabaseMissing('tasks', ['title' => 'Sneaky ownership', 'user_id' => $this->userB->id]);
    }

    public function test_submitted_user_id_is_ignored_on_update(): void
    {
        $this->put(route('tasks.update', $this->taskA), [
            'title' => 'Alpha secret plan', 'description' => 'A only',
            'status' => 'pending', 'priority' => 'high', 'due_date' => '2026-12-01',
            'user_id' => $this->userB->id, // must be ignored
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', ['id' => $this->taskA->id, 'user_id' => $this->userA->id]);
    }

    // ---------- Legacy unassigned tasks ----------

    public function test_legacy_unassigned_task_is_preserved_but_inaccessible(): void
    {
        // Simulate a pre-authentication record: insert directly, bypassing fillable.
        $legacy = new Task([
            'title' => 'Legacy pre-auth task', 'description' => 'old',
            'status' => 'pending', 'priority' => 'medium', 'due_date' => null,
        ]);
        $legacy->forceFill(['user_id' => null])->save();

        // Record still exists in the database (not deleted, not backfilled).
        $this->assertDatabaseHas('tasks', ['id' => $legacy->id, 'user_id' => null]);

        // Invisible in A's dashboard/stats.
        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee('Legacy pre-auth task')
            ->assertViewHas('stats.total', 1);

        // Not viewable/editable by any ordinary user.
        $this->get(route('tasks.show', $legacy))->assertForbidden();
        $this->get(route('tasks.edit', $legacy))->assertForbidden();
        $this->delete(route('tasks.destroy', $legacy))->assertForbidden();
        $this->assertDatabaseHas('tasks', ['id' => $legacy->id]);
    }
}
