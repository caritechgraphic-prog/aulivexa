<?php

namespace App\Modules\Communication\Http\Controllers;

use App\Modules\Communication\Models\Announcement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'type' => 'sometimes|string',
            'priority' => 'sometimes|string',
            'published' => 'sometimes|boolean',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parâmetros inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Announcement::query()
            ->with('author')
            ->where('tenant_id', $request->user()->tenant_id);

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->priority) {
            $query->where('priority', $request->priority);
        }

        if ($request->has('published')) {
            if ($request->published) {
                $query->published();
            } else {
                $query->where(function ($q) {
                    $q->whereNull('published_at')
                        ->orWhere('published_at', '>', now());
                });
            }
        }

        // Para usuários não-admin, filtrar pelo público-alvo
        if (!$request->user()->hasRole('super-admin') && !$request->user()->hasRole('admin-institucional')) {
            $query->forUser($request->user());
        }

        $query->orderBy('is_pinned', 'desc')
            ->orderBy('published_at', 'desc');

        $perPage = $request->per_page ?? 20;
        $announcements = $query->paginate($perPage);

        return response()->json($announcements);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'summary' => 'nullable|string|max:500',
            'type' => 'sometimes|string|max:50',
            'priority' => 'sometimes|in:low,normal,high,urgent',
            'target_audience' => 'sometimes|in:all,roles,branches,class_groups',
            'target_roles' => 'sometimes|array',
            'target_branches' => 'sometimes|array',
            'target_class_groups' => 'sometimes|array',
            'published_at' => 'sometimes|date',
            'expires_at' => 'nullable|date|after:published_at',
            'is_pinned' => 'sometimes|boolean',
            'allow_comments' => 'sometimes|boolean',
            'attachments' => 'sometimes|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $announcement = Announcement::create([
            'tenant_id' => $request->user()->tenant_id,
            'author_id' => $request->user()->id,
            'title' => $request->title,
            'content' => $request->content,
            'summary' => $request->summary,
            'type' => $request->type ?? 'general',
            'priority' => $request->priority ?? 'normal',
            'target_audience' => $request->target_audience ?? 'all',
            'target_roles' => $request->target_roles,
            'target_branches' => $request->target_branches,
            'target_class_groups' => $request->target_class_groups,
            'published_at' => $request->published_at ?? now(),
            'expires_at' => $request->expires_at,
            'is_pinned' => $request->is_pinned ?? false,
            'allow_comments' => $request->allow_comments ?? false,
            'attachments' => $request->attachments,
        ]);

        return response()->json($announcement->load('author'), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $query = Announcement::where('tenant_id', $request->user()->tenant_id)
            ->with('author');

        if (!$request->user()->hasRole('super-admin') && !$request->user()->hasRole('admin-institucional')) {
            $query->forUser($request->user());
        }

        $announcement = $query->findOrFail($id);

        return response()->json($announcement);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $announcement = Announcement::where('tenant_id', $request->user()->tenant_id)
            ->where('author_id', $request->user()->id)
            ->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|string|max:255',
            'content' => 'sometimes|string',
            'summary' => 'nullable|string|max:500',
            'type' => 'sometimes|string|max:50',
            'priority' => 'sometimes|in:low,normal,high,urgent',
            'target_audience' => 'sometimes|in:all,roles,branches,class_groups',
            'target_roles' => 'sometimes|array',
            'target_branches' => 'sometimes|array',
            'target_class_groups' => 'sometimes|array',
            'published_at' => 'sometimes|date',
            'expires_at' => 'nullable|date|after:published_at',
            'is_pinned' => 'sometimes|boolean',
            'allow_comments' => 'sometimes|boolean',
            'attachments' => 'sometimes|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $announcement->update($request->only([
            'title', 'content', 'summary', 'type', 'priority',
            'target_audience', 'target_roles', 'target_branches', 'target_class_groups',
            'published_at', 'expires_at', 'is_pinned', 'allow_comments', 'attachments',
        ]));

        return response()->json($announcement->load('author'));
    }

    public function publish(Request $request, string $id): JsonResponse
    {
        $announcement = Announcement::where('tenant_id', $request->user()->tenant_id)
            ->where('author_id', $request->user()->id)
            ->findOrFail($id);

        $announcement->update([
            'published_at' => now(),
        ]);

        return response()->json($announcement->load('author'));
    }

    public function unpublish(Request $request, string $id): JsonResponse
    {
        $announcement = Announcement::where('tenant_id', $request->user()->tenant_id)
            ->where('author_id', $request->user()->id)
            ->findOrFail($id);

        $announcement->update([
            'published_at' => null,
        ]);

        return response()->json($announcement->load('author'));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $announcement = Announcement::where('tenant_id', $request->user()->tenant_id)
            ->where('author_id', $request->user()->id)
            ->findOrFail($id);

        $announcement->delete();

        return response()->json(['message' => 'Comunicado removido com sucesso']);
    }
}
