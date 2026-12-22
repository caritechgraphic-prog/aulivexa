<?php

namespace App\Modules\Communication\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'author_id',
        'title',
        'content',
        'summary',
        'type',
        'priority',
        'target_audience',
        'target_roles',
        'target_branches',
        'target_class_groups',
        'published_at',
        'expires_at',
        'is_pinned',
        'allow_comments',
        'attachments',
        'settings',
    ];

    protected $casts = [
        'target_roles' => 'array',
        'target_branches' => 'array',
        'target_class_groups' => 'array',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_pinned' => 'boolean',
        'allow_comments' => 'boolean',
        'attachments' => 'array',
        'settings' => 'array',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('published_at', '<=', now())
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function scopeForUser($query, \App\Models\User $user)
    {
        return $query->published()->where(function ($q) use ($user) {
            $q->where('target_audience', 'all')
                ->orWhere(function ($q2) use ($user) {
                    $q2->where('target_audience', 'roles')
                        ->whereJsonContains('target_roles', $user->getRoleNames()->first() ?? '');
                })
                ->orWhere(function ($q2) use ($user) {
                    $q2->where('target_audience', 'branches')
                        ->whereJsonContains('target_branches', $user->branch_id ?? '');
                })
                ->orWhere(function ($q2) use ($user) {
                    $q2->where('target_audience', 'class_groups')
                        ->whereJsonContains('target_class_groups', $user->studentEnrollments->pluck('class_group_id')->toArray() ?? []);
                });
        });
    }
}
