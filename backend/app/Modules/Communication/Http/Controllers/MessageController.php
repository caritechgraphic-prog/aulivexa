<?php

namespace App\Modules\Communication\Http\Controllers;

use App\Modules\Communication\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Modules\Core\Support\TenantContext;
use App\Http\Controllers\Controller;

class MessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'folder' => 'sometimes|in:inbox,sent',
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
        $tenantId = TenantContext::id();

        $query = Message::query()
            ->with(['sender:id,name,email,avatar', 'recipient:id,name,email,avatar', 'replies' => fn ($q) => $q->visibleTo($userId)])
            ->where('tenant_id', $tenantId);

        $query->whereNull('parent_id');

        if ($folder === 'inbox') {
            // Inclui conversas iniciadas por mim que receberam resposta.
            $query->where(fn ($q) => $q
                ->where(fn ($root) => $root->where('recipient_id', $userId)->whereNull('recipient_deleted_at'))
                ->orWhereHas('replies', fn ($reply) => $reply->where('recipient_id', $userId)->whereNull('recipient_deleted_at')));
        } elseif ($folder === 'sent') {
            $query->where('sender_id', $userId)->whereNull('sender_deleted_at');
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
        $messages->getCollection()->each->redactFor($userId);

        return response()->json($messages);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'recipient_id' => 'required|uuid|tenant_exists:users',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'parent_id' => 'nullable|uuid|tenant_exists:messages',
            'attachments' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $userId = $request->user()->id;
        $parentId = null;

        if ($request->parent_id) {
            // Só os participantes respondem, e a resposta fica sempre na raiz da conversa.
            $parent = Message::query()
                ->where(fn ($q) => $q->where('sender_id', $userId)->orWhere('recipient_id', $userId))
                ->findOrFail($request->parent_id);
            abort_unless(in_array($request->recipient_id, [$parent->sender_id, $parent->recipient_id], true), 422, 'O destinatário não participa nesta conversa');
            $parentId = $parent->parent_id ?? $parent->id;
        } else {
            abort_unless($request->user()->can('communication.send'), 403, 'Não tem permissão para enviar mensagens');
        }

        $message = Message::create([
            'tenant_id' => TenantContext::id(),
            'sender_id' => $request->user()->id,
            'recipient_id' => $request->recipient_id,
            'subject' => $request->subject,
            'body' => $request->body,
            'parent_id' => $parentId,
            'attachments' => $request->attachments,
        ]);

        return response()->json($message->load(['sender:id,name,email,avatar', 'recipient:id,name,email,avatar']), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $userId = $request->user()->id;
        $tenantId = TenantContext::id();

        $message = Message::where('tenant_id', $tenantId)
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)
                    ->orWhere('recipient_id', $userId);
            })
            ->where(fn ($q) => $q->visibleTo($userId)->orWhereHas('replies', fn ($reply) => $reply->visibleTo($userId)))
            ->with([
                'sender:id,name,email,avatar',
                'recipient:id,name,email,avatar',
                'replies' => fn ($q) => $q->visibleTo($userId)->with(['sender:id,name,email,avatar', 'recipient:id,name,email,avatar']),
            ])
            ->findOrFail($id);

        // Abrir a conversa marca como lidas todas as mensagens recebidas nela.
        Message::query()
            ->where(fn ($q) => $q->whereKey($message->id)->orWhere('parent_id', $message->id))
            ->where('recipient_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json($message->redactFor($userId));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $message = Message::query()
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

        return response()->json($message->load(['sender:id,name,email,avatar', 'recipient:id,name,email,avatar']));
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $message = Message::query()
            ->where('recipient_id', $request->user()->id)
            ->findOrFail($id);

        $message->markAsRead();

        return response()->json($message);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $userId = $request->user()->id;
        $tenantId = TenantContext::id();

        $message = Message::where('tenant_id', $tenantId)
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)
                    ->orWhere('recipient_id', $userId);
            })
            ->findOrFail($id);

        // Remove a conversa só da caixa de quem pede; o outro participante mantém a sua.
        DB::transaction(function () use ($message, $userId) {
            foreach (['sender', 'recipient'] as $side) {
                Message::query()
                    ->where(fn ($q) => $q->whereKey($message->id)->orWhere('parent_id', $message->id))
                    ->where("{$side}_id", $userId)
                    ->whereNull("{$side}_deleted_at")
                    ->update(["{$side}_deleted_at" => now()]);
            }
        });

        return response()->json(['message' => 'Conversa removida da sua caixa']);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = Message::query()
            ->where('recipient_id', $request->user()->id)
            ->whereNull('recipient_deleted_at')
            ->whereNull('read_at')
            ->count();

        return response()->json(['unread_count' => $count]);
    }
}
