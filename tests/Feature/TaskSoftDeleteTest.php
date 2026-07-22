<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_task_only_soft_deletes_it(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->deleteJson('/api/tasks/'.$task->id)->assertOk();

        // Row still exists, but is stamped with deleted_at.
        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_a_soft_deleted_task_is_hidden_from_the_main_listing(): void
    {
        $user = User::factory()->create();
        $active = Task::factory()->for($user)->create();
        $trashed = Task::factory()->for($user)->create();
        $trashed->delete();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    }

    public function test_a_user_can_list_only_their_own_trashed_tasks(): void
    {
        $user = User::factory()->create();
        $mine = Task::factory()->for($user)->create();
        $mine->delete();

        $others = Task::factory()->create();
        $others->delete();

        Sanctum::actingAs($user);

        $this->getJson('/api/tasks/trashed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.deleted_at', fn ($value) => $value !== null);
    }

    public function test_a_user_can_restore_their_trashed_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();
        $task->delete();

        Sanctum::actingAs($user);

        $this->patchJson('/api/tasks/'.$task->id.'/restore')
            ->assertOk()
            ->assertJsonPath('message', 'Task restored successfully.');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'deleted_at' => null]);
    }

    public function test_restoring_a_task_that_is_not_deleted_returns_409(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();

        Sanctum::actingAs($user);

        $this->patchJson('/api/tasks/'.$task->id.'/restore')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Task is not deleted.');
    }

    public function test_a_user_cannot_restore_another_users_task(): void
    {
        $task = Task::factory()->create();
        $task->delete();

        Sanctum::actingAs(User::factory()->create());

        $this->patchJson('/api/tasks/'.$task->id.'/restore')->assertForbidden();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_a_user_can_permanently_delete_their_trashed_task(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create();
        $task->delete();

        Sanctum::actingAs($user);

        $this->deleteJson('/api/tasks/'.$task->id.'/force')
            ->assertOk()
            ->assertJsonPath('message', 'Task permanently deleted.');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_a_user_cannot_force_delete_another_users_task(): void
    {
        $task = Task::factory()->create();
        $task->delete();

        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson('/api/tasks/'.$task->id.'/force')->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }
}
