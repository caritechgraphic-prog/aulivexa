<?php

namespace App\Modules\Communication\Http\Controllers;

use App\Modules\Communication\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class MessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'folder' => 'sometimes|in:inbox,sent,archived',
            'read' => 'sometimes|boolean',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parâmetros inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $folder = $request->folder ?? 'inbox';
        $userId = $request->user()->id;
        $tenantId = $request->user()->tenant_id;

        $query = Message::query()
            ->with(['sender', 'recipient', 'replies'])
            ->where('tenant_id', $tenantId);

        if ($folder === 'inbox') {
            $query->where('recipient_id', $userId)
                ->whereNull('parent_id');
        } elseif ($folder === 'sent') {
            $query->where('sender_id', $userId)
                ->whereNull('parent_id');
        }

        if ($request->has('read')) {
            if ($request->read) {
                $query->whereNotNull('read_at');
            } else {
                $query->whereNull('read_at');
            }
        }

        $query->orderBy('created_at', 'desc');

        $perPage = $request->per_page ?? 20;
        $messages = $query->paginate($perPage);

        return response()->json($messages);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'recipient_id' => 'required|uuid|exists:users,id',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'parent_id' => 'sometimes|uuid|exists:messages,id',
            'attachments' => 'sometimes|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $recipient = User::where('tenant_id', $request->user()->tenant_id)
            ->findOrFail($request->recipient_id);

        $message = Message::create([
            'tenant_id' => $request->user()->tenant_id,
            'sender_id' => $request->user()->id,
            'recipient_id' => $request->recipient_id,
            'subject' => $request->subject,
            'body' => $request->body,
            'parent_id' => $request->parent_id,
            'attachments' => $request->attachments,
        ]);

        return response()->json($message->load(['sender', 'recipient']), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $userId = $request->user()->id;
        $tenantId = $request->user()->tenant_id;

        $message = Message::where('tenant_id', $tenantId)
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)
                    ->orWhere('recipient_id', $userId);
            })
            ->with(['sender', 'recipient', 'replies.sender', 'replies.recipient'])
            ->findOrFail($id);

        // Marcar como lida se o usuário for o destinatário
        if ($message->recipient_id === $userId) {
            $message->markAsRead();
        }

        return response()->json($message);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $message = Message::where('tenant_id', $request->user()->tenant_id)
            ->where('sender_id', $request->user()->id)
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'subject' => 'sometimes|string|max:255',
            'body' => 'sometimes|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $message->update($request->only(['subject', 'body']));

        return response()->json($message->load(['sender', 'recipient']));
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $message = Message::where('tenant_id', $request->user()->tenant_id)
            ->where('recipient_id', $request->user()->id)
            ->findOrFail($id);

        $message->markAsRead();

        return response()->json($message);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $userId = $request->user()->id;
        $tenantId = $request->user()->tenant_id;

        $message = Message::where('tenant_id', $tenantId)
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)
                    ->orWhere('recipient_id', $userId);
            })
            ->findOrFail($id);

        $message->delete();

        return response()->json(['message' => 'Mensagem removida com sucesso']);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = Message::where('tenant_id', $request->user()->tenant_id)
            ->where('recipient_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['unread_count' => $count]);
    }
}
