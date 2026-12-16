<?php

namespace App\Http\Controllers;

use App\Models\InboxNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->account_status === 'active', 403);

        return response()->json(InboxNotification::where('recipient_id', $user->id)->orderByDesc('id')->paginate(25));
    }
}
