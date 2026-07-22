<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Seed 15 tasks for the first user.
     *
     * The spread of statuses and due dates gives the listing endpoint enough
     * data to demonstrate pagination (2 pages) and both filters.
     */
    public function run(): void
    {
        $user = User::findOrFail(1);

        $statuses = [
            TaskStatus::Pending,
            TaskStatus::InProgress,
            TaskStatus::Completed,
        ];

        foreach (range(1, 15) as $index) {
            Task::factory()->for($user)->create([
                'title' => "Task {$index}",
                'status' => $statuses[$index % 3],
                'due_date' => now()->addDays($index)->toDateString(),
            ]);
        }
    }
}
