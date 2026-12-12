<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    private function makeTask(array $overrides = []): Task
    {
        return $this->user->tasks()->create(array_merge([
            'title' => 'Sample task',
            'description' => 'Sample description',
            'status' => 'in_progress',
            'priority' => 'high',
            'due_date' => '2026-12-20',
        ], $overrides));
    }

    public function test_create_page_loads_with_store_form(): void
    {
        $this->get(route('tasks.create'))
            ->assertOk()
            ->assertSee('Create New Task')
            ->assertSee('Save Task', false)
            ->assertDontSee('name="_method"', false);
    }

    public function test_show_page_displays_task_with_badges_and_dates(): void
    {
        $task = $this->makeTask();

        $this->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Sample task')
            ->assertSee('Sample description')
            ->assertSee('In Progress')
            ->assertSee('High')
            ->assertSee('2026-12-20')
            ->assertSee('Edit Task')
            ->assertSee('Back to Tasks');
    }

    public function test_show_page_handles_empty_description(): void
    {
        $task = $this->makeTask(['description' => null]);

        $this->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('No description');
    }

    public function test_edit_page_prefills_task_and_spoofs_put(): void
    {
        $task = $this->makeTask();

        $this->get(route('tasks.edit', $task))
            ->assertOk()
            ->assertSee('Sample task')
            ->assertSee('Sample description')
            ->assertSee('2026-12-20')
            ->assertSee('Update Task', false)
            ->assertSee('View Details')
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_validation_failure_preserves_status_and_priority_on_create(): void
    {
        $this->from(route('tasks.create'))
            ->post(route('tasks.store'), [
                'title' => '',
                'description' => 'Keep me',
                'status' => 'completed',
                'priority' => 'low',
                'due_date' => '2026-12-25',
            ])
            ->assertRedirect(route('tasks.create'))
            ->assertSessionHasErrors('title');

        $this->assertSame('completed', session('_old_input.status'));
        $this->assertSame('low', session('_old_input.priority'));

        $this->get(route('tasks.create'))
            ->assertSee('Keep me')
            ->assertSee('2026-12-25');
    }
}
