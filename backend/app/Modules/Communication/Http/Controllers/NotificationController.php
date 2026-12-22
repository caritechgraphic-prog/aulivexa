<?php

namespace App\Modules\Communication\Http\Controllers;

use App\Modules\Communication\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => 'sometimes|string',
            'read' => 'sometimes|boolean',
            'priority' => 'sometimes|string',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parâmetros inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Notification::query()
            ->where('tenant_id', $request->user()->tenant_id)
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc');

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->has('read')) {
            if ($request->read) {
                $query->whereNotNull('read_at');
            } else {
                $query->whereNull('read_at');
            }
        }

        if ($request->priority) {
            $query->where('priority', $request->priority);
        }

        $perPage = $request->per_page ?? 20;
        $notifications = $query->paginate($perPage);

        return response()->json($notifications);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $notification = Notification::where('tenant_id', $request->user()->tenant_id)
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json($notification);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = Notification::where('tenant_id', $request->user()->tenant_id)
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notification->markAsRead();

        return response()->json($notification);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('tenant_id', $request->user()->tenant_id)
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Todas as notificações marcadas como lidas']);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::where('tenant_id', $request->user()->tenant_id)
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['unread_count' => $count]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $notification = Notification::where('tenant_id', $request->user()->tenant_id)
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notification->delete();

        return response()->json(['message' => 'Notificação removida com sucesso']);
    }
}
