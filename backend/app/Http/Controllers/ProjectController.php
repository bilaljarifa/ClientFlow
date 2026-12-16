<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request, string $client): JsonResponse
    {
        return response()->json($this->projects($request, $client)->orderBy('id')->paginate(25));
    }

    public function store(Request $request, string $client): JsonResponse
    {
        return DB::transaction(function () use ($request, $client) {
            $parent = $request->user()->clients()->lockForUpdate()->findOrFail($client);
            $project = $parent->projects()->create($this->attributes($request));

            return response()->json(['data' => $project->refresh()], 201);
        });
    }

    public function show(Request $request, string $client, string $project): JsonResponse
    {
        return response()->json(['data' => $this->projects($request, $client)->findOrFail($project)]);
    }

    public function update(Request $request, string $client, string $project): JsonResponse
    {
        $record = $this->projects($request, $client)->findOrFail($project);
        $record->update($this->attributes($request));

        return response()->json(['data' => $record]);
    }

    private function projects(Request $request, string $client): HasMany
    {
        return $request->user()->clients()->findOrFail($client)->projects();
    }

    private function attributes(Request $request): array
    {
        return $request->validate([
            'name' => [$request->isMethod('patch') ? 'sometimes' : 'required', 'filled', 'string', 'max:255'],
            'status' => ['sometimes', 'required', Rule::in(['planned', 'in_progress', 'completed'])],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'client_id' => ['missing'],
            'owner_id' => ['missing'],
        ]);
    }
}
