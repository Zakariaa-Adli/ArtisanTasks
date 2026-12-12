<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskDashboardTest extends TestCase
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
            'title' => 'Task',
            'description' => null,
            'status' => 'pending',
            'priority' => 'medium',
            'due_date' => null,
        ], $overrides));
    }

    private function seedMixedTasks(): void
    {
        $this->makeTask(['title' => 'Alpha report', 'status' => 'pending', 'priority' => 'low', 'due_date' => '2026-12-01']);
        $this->makeTask(['title' => 'Beta fix', 'status' => 'in_progress', 'description' => 'Fix the Alpha bug', 'priority' => 'high', 'due_date' => '2026-12-10']);
        $this->makeTask(['title' => 'Gamma docs', 'status' => 'completed', 'priority' => 'medium']);
        $this->makeTask(['title' => 'Delta review', 'status' => 'pending', 'priority' => 'high', 'due_date' => '2026-12-05']);
    }

    public function test_global_statistics_are_independent_of_filters(): void
    {
        $this->seedMixedTasks();

        $this->get(route('tasks.index', ['status' => 'pending', 'search' => 'Alpha']))
            ->assertOk()
            ->assertViewHas('stats', ['total' => 4, 'pending' => 2, 'in_progress' => 1, 'completed' => 1])
            ->assertSee('Alpha report')
            ->assertDontSee('Beta fix');

        $this->get(route('tasks.index', ['sort' => 'title', 'direction' => 'asc', 'per_page' => 10]))
            ->assertViewHas('stats.total', 4);
    }

    public function test_search_and_status_filters_still_work(): void
    {
        $this->seedMixedTasks();

        $this->get(route('tasks.index', ['search' => 'Alpha']))
            ->assertOk()->assertSee('Alpha report')->assertSee('Beta fix')->assertDontSee('Gamma docs');

        $this->get(route('tasks.index', ['status' => 'completed']))
            ->assertOk()->assertSee('Gamma docs')->assertDontSee('Alpha report');
    }

    public function test_pagination_returns_expected_records_and_preserves_filters(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->makeTask(['title' => sprintf('Pending %02d', $i)]);
        }
        $this->makeTask(['title' => 'Other status task', 'status' => 'completed']);

        $page1 = $this->get(route('tasks.index', ['status' => 'pending', 'per_page' => 10]));
        $page1->assertOk()->assertViewHas('tasks', fn ($p) => $p->total() === 12 && $p->count() === 10 && $p->currentPage() === 1);
        $this->assertStringContainsString('status=pending', $page1->getContent());
        $this->assertStringContainsString('Showing 1', $page1->getContent());

        $page2 = $this->get(route('tasks.index', ['status' => 'pending', 'per_page' => 10, 'page' => 2]));
        $page2->assertOk()->assertViewHas('tasks', fn ($p) => $p->count() === 2 && $p->currentPage() === 2);
        $this->assertStringContainsString('Showing 11', $page2->getContent());
    }

    public function test_sorting_by_title_asc_and_desc(): void
    {
        $this->seedMixedTasks();

        $asc = $this->get(route('tasks.index', ['sort' => 'title', 'direction' => 'asc']))
            ->assertOk()->assertViewHas('sort', 'title')->assertViewHas('direction', 'asc')
            ->viewData('tasks')->pluck('title')->all();
        $this->assertSame(['Alpha report', 'Beta fix', 'Delta review', 'Gamma docs'], $asc);

        $desc = $this->get(route('tasks.index', ['sort' => 'title', 'direction' => 'desc']))
            ->assertOk()->viewData('tasks')->pluck('title')->all();
        $this->assertSame(['Gamma docs', 'Delta review', 'Beta fix', 'Alpha report'], $desc);
    }

    public function test_sorting_by_priority_is_semantic_not_alphabetical(): void
    {
        $this->seedMixedTasks();

        $titles = $this->get(route('tasks.index', ['sort' => 'priority', 'direction' => 'asc']))
            ->assertOk()->viewData('tasks')->pluck('title')->all();

        $this->assertSame('Alpha report', $titles[0]); // low
        $this->assertSame('Gamma docs', $titles[1]);   // medium
        $this->assertContains('Beta fix', $titles);    // high
        $this->assertContains('Delta review', $titles); // high
    }

    public function test_sorting_by_due_date_puts_nulls_last(): void
    {
        $this->seedMixedTasks();

        $tasks = $this->get(route('tasks.index', ['sort' => 'due_date', 'direction' => 'asc']))
            ->assertOk()->viewData('tasks');

        $this->assertSame('Alpha report', $tasks[0]->title);
        $this->assertSame('Delta review', $tasks[1]->title);
        $this->assertSame('Beta fix', $tasks[2]->title);
        $this->assertNull($tasks[3]->due_date);
    }

    public function test_sorting_preserves_active_filters_in_links(): void
    {
        $this->seedMixedTasks();

        $html = $this->get(route('tasks.index', ['search' => 'Alpha', 'status' => 'pending', 'sort' => 'title', 'direction' => 'asc']))
            ->assertOk()->getContent();

        $this->assertStringContainsString('search=Alpha', $html);
        $this->assertStringContainsString('status=pending', $html);
    }

    public function test_invalid_sort_and_direction_fall_back_safely(): void
    {
        $this->seedMixedTasks();

        $this->get(route('tasks.index', ['sort' => 'title; DROP TABLE tasks; --', 'direction' => 'desc; DELETE']))
            ->assertOk()
            ->assertViewHas('sort', 'created_at')
            ->assertViewHas('direction', 'desc');

        $this->assertDatabaseCount('tasks', 4);
    }
}
