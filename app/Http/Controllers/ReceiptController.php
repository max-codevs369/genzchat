<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Receipts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Facades\Wirechat;

class ReceiptController extends Controller
{
    public function delivered(Request $request): JsonResponse
    {
        Receipts::markAllDelivered($request->user());

        return response()->json(['ok' => true]);
    }

    public function push(User $user, int $message): JsonResponse
    {
        $conversationId = Wirechat::messageModelClass()::whereKey($message)->value('conversation_id');

        $participant = $conversationId ? Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversationId)
            ->where('participantable_id', $user->getKey())
            ->where('participantable_type', $user->getMorphClass())
            ->first() : null;

        if ($participant) {
            Receipts::markDelivered($participant);
        }

        return response()->json(['ok' => true]);
    }
}
