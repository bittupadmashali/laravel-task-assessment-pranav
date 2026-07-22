<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Symfony\Component\HttpFoundation\Response;

class TaskController extends Controller implements HasMiddleware
{
    /**
     * Ownership is enforced by TaskPolicy, which returns 403 for tasks
     * belonging to another user.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:view,task', only: ['show']),
            new Middleware('can:update,task', only: ['update']),
            new Middleware('can:delete,task', only: ['destroy']),
            new Middleware('can:restore,task', only: ['restore']),
            new Middleware('can:forceDelete,task', only: ['forceDestroy']),
        ];
    }

    /**
     * Display a listing of the authenticated user's tasks.
     */
    public function index(IndexTaskRequest $request): JsonResponse
    {
        $tasks = $request->user()
            ->tasks()
            ->filter($request->validated())
            ->latest()
            ->paginate(10);

        return $this->paginatedResponse(
            TaskResource::collection($tasks),
            'Tasks retrieved successfully.'
        );
    }

    /**
     * Store a newly created task.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $request->user()->tasks()->create(
            $request->validated()
        );

        return $this->successResponse(
            new TaskResource($task),
            'Task created successfully.',
            Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task): JsonResponse
    {
        return $this->successResponse(
            new TaskResource($task),
            'Task retrieved successfully.'
        );
    }

    /**
     * Update the specified task.
     */
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $task->update($request->validated());

        return $this->successResponse(
            new TaskResource($task),
            'Task updated successfully.'
        );
    }

    /**
     * Remove the specified task (soft delete).
     */
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return $this->successResponse(null, 'Task deleted successfully.');
    }

    /**
     * Display a listing of the authenticated user's soft-deleted tasks.
     */
    public function trashed(IndexTaskRequest $request): JsonResponse
    {
        $tasks = $request->user()
            ->tasks()
            ->onlyTrashed()
            ->filter($request->validated())
            ->latest('deleted_at')
            ->paginate(10);

        return $this->paginatedResponse(
            TaskResource::collection($tasks),
            'Trashed tasks retrieved successfully.'
        );
    }

    /**
     * Restore a soft-deleted task.
     */
    public function restore(Task $task): JsonResponse
    {
        if (! $task->trashed()) {
            return $this->errorResponse('Task is not deleted.', [], Response::HTTP_CONFLICT);
        }

        $task->restore();

        return $this->successResponse(
            new TaskResource($task),
            'Task restored successfully.'
        );
    }

    /**
     * Permanently delete a task.
     */
    public function forceDestroy(Task $task): JsonResponse
    {
        $task->forceDelete();

        return $this->successResponse(null, 'Task permanently deleted.');
    }
}
