<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->clients()->orderBy('id')->paginate(25));
    }

    public function store(Request $request): JsonResponse
    {
        $client = $request->user()->clients()->create($this->attributes($request));

        return response()->json(['data' => $client->refresh()], 201);
    }

    public function show(Request $request, string $client): JsonResponse
    {
        return response()->json(['data' => $this->ownedClient($request, $client)]);
    }

    public function update(Request $request, string $client): JsonResponse
    {
        $record = $this->ownedClient($request, $client);
        $record->update($this->attributes($request));

        return response()->json(['data' => $record]);
    }

    public function destroy(Request $request, string $client): Response
    {
        $record = $this->ownedClient($request, $client);
        try {
            $record->delete();
        } catch (QueryException $error) {
            if (in_array($error->errorInfo[1] ?? null, [19, 1451], true)
                && str_contains(strtolower($error->getMessage()), 'foreign key')) {
                abort(409, 'This client has related records and cannot be deleted.');
            }

            throw $error;
        }

        return response()->noContent();
    }

    private function ownedClient(Request $request, string $id): Client
    {
        return $request->user()->clients()->findOrFail($id);
    }

    private function attributes(Request $request): array
    {
        return $request->validate([
            'display_name' => [$request->isMethod('patch') ? 'sometimes' : 'required', 'filled', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'billing_address' => ['nullable', 'string', 'max:4000'],
            'owner_id' => ['prohibited'],
            'portal_user_id' => ['prohibited'],
        ]);
    }
}
