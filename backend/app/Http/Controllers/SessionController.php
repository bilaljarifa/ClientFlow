<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class SessionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $input['email'])->first();
        abort_unless($user && $user->account_status === 'active'
            && Hash::check($input['password'], $user->password), 401, 'Invalid credentials.');

        $token = $user->createToken('clientflow', ['*'], now()->addDay());

        return response()->json(['token' => $token->plainTextToken])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
