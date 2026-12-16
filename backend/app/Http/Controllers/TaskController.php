<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TaskController extends Controller
{
    public function index(Request $request, string $client, string $project): JsonResponse
    {
        $board = $this->ownedProject($request, $client, $project)->firstOrFail();
        $tasks = $board->tasks()->orderBy('position')->orderBy('id')->get()->groupBy('status');
        $columns = [];
        foreach (Task::STATUSES as $status) {
            $columns[$status] = $tasks->get($status, []);
        }

        return response()->json(['data' => $columns]);
    }

    public function store(Request $request, string $client, string $project): JsonResponse
    {
        return DB::transaction(function () use ($request, $client, $project) {
            // Lock the project even when the destination column has no tasks yet.
            $board = $this->ownedProject($request, $client, $project)->lockForUpdate()->firstOrFail();
            $input = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
                'status' => ['sometimes', 'required', Rule::in(Task::STATUSES)],
                'position' => ['missing'],
                'project_id' => ['missing'],
            ]);
            $input['status'] ??= 'todo';
            $input['position'] = $board->tasks()->where('status', $input['status'])->count();
            $task = $board->tasks()->create($input);

            return response()->json(['data' => $task->refresh()], 201);
        }, 3);
    }

    public function move(Request $request, string $client, string $project, string $task): JsonResponse
    {
        return DB::transaction(function () use ($request, $client, $project, $task) {
            $board = $this->ownedProject($request, $client, $project)->lockForUpdate()->firstOrFail();
            $card = $board->tasks()->findOrFail($task);
            $input = $request->validate([
                'status' => ['required', Rule::in(Task::STATUSES)],
                'position' => ['required', 'integer', 'min:0'],
                'project_id' => ['missing'],
            ]);
            $status = $input['status'];
            $position = (int) $input['position'];
            $destination = $board->tasks()->where('status', $status)->whereKeyNot($card->id);
            if ($position > $destination->count()) {
                throw ValidationException::withMessages(['position' => 'The position is beyond the end of the column.']);
            }

            if ($card->status !== $status || $card->position !== $position) {
                $board->tasks()->where('status', $card->status)->where('position', '>', $card->position)
                    ->decrement('position');
                $destination->where('position', '>=', $position)->increment('position');
                $card->update(['status' => $status, 'position' => $position]);
            }

            return response()->json(['data' => $card]);
        }, 3);
    }

    private function ownedProject(Request $request, string $client, string $project): Builder
    {
        return Project::whereKey($project)->where('client_id', $client)
            ->whereIn('client_id', $request->user()->clients()->select('clients.id'));
    }
}
