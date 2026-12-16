<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index(Request $request, string $client, string $project): JsonResponse
    {
        $parent = Project::ownedByClient($request->user(), $client, $project)->firstOrFail();

        return response()->json($parent->invoices()->with('items')->orderBy('id')->paginate(25));
    }

    public function store(Request $request, string $client, string $project): JsonResponse
    {
        return DB::transaction(function () use ($request, $client, $project) {
            $parent = Project::ownedByClient($request->user(), $client, $project)->lockForUpdate()->firstOrFail();
            $input = $this->attributes($request);
            $draft = $parent->invoices()->create([
                'invoice_number' => 'INV-'.Str::ulid(),
                'currency' => config('billing.currency'),
                'due_date' => $input['due_date'] ?? null,
            ]);
            $draft->items()->createMany($input['items'] ?? []);

            return response()->json(['data' => $draft->refresh()->load('items')], 201);
        }, 3);
    }

    public function show(Request $request, string $client, string $project, string $invoice): JsonResponse
    {
        $parent = Project::ownedByClient($request->user(), $client, $project)->firstOrFail();

        return response()->json(['data' => $parent->invoices()->with('items')->findOrFail($invoice)]);
    }

    public function update(Request $request, string $client, string $project, string $invoice): JsonResponse
    {
        return DB::transaction(function () use ($request, $client, $project, $invoice) {
            $parent = Project::ownedByClient($request->user(), $client, $project)->lockForUpdate()->firstOrFail();
            $draft = $parent->invoices()->lockForUpdate()->findOrFail($invoice);
            abort_unless($draft->issue_state === 'draft', 409, 'Issued invoices cannot be edited.');

            $input = $this->attributes($request);
            if (array_key_exists('due_date', $input)) {
                $draft->update(['due_date' => $input['due_date']]);
            }
            if (array_key_exists('items', $input)) {
                $draft->items()->delete();
                $draft->items()->createMany($input['items']);
            }

            return response()->json(['data' => $draft->load('items')]);
        }, 3);
    }

    private function attributes(Request $request): array
    {
        return $request->validate([
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'items' => ['sometimes', 'array', 'list'],
            'items.*' => ['required', 'array:description,quantity,unit_price'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295', 'regex:/^[1-9][0-9]*$/D'],
            'items.*.unit_price' => ['required', 'regex:/^[1-9][0-9]{0,9}(?:\.0{1,2})?$/D'],
            'project_id' => ['missing'],
            'currency' => ['missing'],
            'invoice_number' => ['missing'],
            'issue_state' => ['missing'],
            'total' => ['missing'],
        ]);
    }
}
