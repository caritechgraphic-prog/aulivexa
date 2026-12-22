<?php

namespace App\Modules\Communication\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Modules\Communication\Models\Announcement::class);
    }

    public function rules(): array
    {
        return [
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
        ];
    }
}
