<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_renders(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
    }

    public function test_valid_registration_creates_hashed_user_and_logs_in(): void
    {
        $this->post(route('register'), [
            'name' => 'Jane Doe', 'email' => 'jane@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('tasks.index'));

        $this->assertAuthenticated();
        $user = User::where('email', 'jane@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertStringStartsNotWith('password123', $user->password);
    }

    public function test_registration_rejects_invalid_input(): void
    {
        $this->from(route('register'))->post(route('register'), [
            'name' => '', 'email' => 'not-an-email',
            'password' => 'short', 'password_confirmation' => 'different',
        ])->assertRedirect(route('register'))->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from(route('register'))->post(route('register'), [
            'name' => 'Jane Doe', 'email' => 'taken@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }
    public function test_login_page_renders(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Welcome back');
    }

    public function test_valid_login_authenticates_and_redirects(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret123'])
            ->assertRedirect(route('tasks.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_remember_me_succeeds(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret123', 'remember' => '1'])
            ->assertRedirect(route('tasks.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_show_generic_error_and_stay_guest(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
    public function test_logout_via_post_invalidates_session(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logout_via_get_is_not_allowed(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('logout'))->assertStatus(405);
    }

    public function test_guests_are_redirected_from_all_task_routes(): void
    {
        $task = Task::create([
            'title' => 'Guarded', 'description' => null,
            'status' => 'pending', 'priority' => 'medium', 'due_date' => null,
        ]);

        $this->get(route('tasks.index'))->assertRedirect(route('login'));
        $this->get(route('tasks.create'))->assertRedirect(route('login'));
        $this->get(route('tasks.show', $task))->assertRedirect(route('login'));
        $this->get(route('tasks.edit', $task))->assertRedirect(route('login'));
        $this->post(route('tasks.store'), [])->assertRedirect(route('login'));
        $this->put(route('tasks.update', $task), [])->assertRedirect(route('login'));
        $this->delete(route('tasks.destroy', $task))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_access_tasks_and_see_logout(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Jane Doe']))
            ->get(route('tasks.index'))->assertOk()->assertSee('Jane Doe')->assertSee('Log out');
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_register(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('login'))->assertRedirect('/');
        $this->get(route('register'))->assertRedirect('/');
    }
}
