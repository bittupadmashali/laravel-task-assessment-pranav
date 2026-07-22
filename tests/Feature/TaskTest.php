<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_returns_only_the_authenticated_users_tasks(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(3)->for($user)->create();
        Task::factory()->count(5)->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('message', 'Tasks retrieved successfully.')
            ->assertJsonPath('errors', null);
    }

    public function test_listing_is_paginated_at_ten_per_page(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(12)->for($user)->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_listing_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        Task::factory()->count(2)->for($user)->create(['status' => TaskStatus::Pending]);
        Task::factory()->count(3)->for($user)->create(['status' => TaskStatus::Completed]);

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks?status=pending')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_listing_can_be_filtered_by_a_one_sided_date_range(): void
    {
        $user = User::factory()->create();
        Task::factory()->for($user)->create(['due_date' => now()->addDays(2)->toDateString()]);
        Task::factory()->for($user)->create(['due_date' => now()->addDays(20)->toDateString()]);

        Sanctum::actingAs($user);

        // `from` alone must narrow the results, not be silently ignored.
        $this->getJson('/api/tasks?from='.now()->addDays(10)->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_listing_rejects_an_invalid_filter(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/tasks?status=not-a-status')
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');
    }

    public function test_a_task_can_be_created(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/tasks', [
            'title' => 'Learn Laravel 11',
            'description' => 'Study the service container',
            'status' => 'in_progress',
            'due_date' => now()->addWeek()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Learn Laravel 11')
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('tasks', [
            'title' => 'Learn Laravel 11',
            'user_id' => $user->id,
        ]);
    }

    public function test_creating_a_task_rejects_a_past_due_date(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/tasks', [
            'title' => 'Late task',
            'due_date' => now()->subDay()->toDateString(),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('due_date');
    }

    public function test_a_task_can_be_updated_by_its_owner(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create(['status' => TaskStatus::Pending]);

        Sanctum::actingAs($user);

        $this->putJson('/api/tasks/'.$task->id, [
            'title' => 'Updated task',
            'status' => 'completed',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated task')
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_a_task_can_be_deleted_by_its_owner(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson('/api/tasks/'.$task->id)->assertOk();

        // DELETE soft-deletes: the row remains but is stamped with deleted_at.
        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_a_user_cannot_view_another_users_task(): void
    {
        $task = Task::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/tasks/'.$task->id)
            ->assertForbidden()
            ->assertJsonPath('message', 'This action is unauthorized.');
    }

    public function test_a_user_cannot_update_another_users_task(): void
    {
        $task = Task::factory()->create(['title' => 'Original']);

        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/tasks/'.$task->id, ['title' => 'Hijacked'])
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Original']);
    }

    public function test_a_user_cannot_delete_another_users_task(): void
    {
        $task = Task::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson('/api/tasks/'.$task->id)->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    public function test_guests_cannot_access_tasks(): void
    {
        $this->getJson('/api/tasks')->assertUnauthorized();
    }
}
