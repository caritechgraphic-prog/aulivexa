<?php

namespace App\Modules\Communication\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Announcement extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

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
        $studentIds = \App\Modules\Students\Support\StudentVisibility::ids($user) ?? [];
        $targets = [
            'roles' => $user->getRoleNames()->all(),
            'branches' => array_filter([$user->branch_id]),
            'class_groups' => \App\Modules\Students\Models\Student::whereIn('id', $studentIds)
                ->whereNotNull('class_group_id')
                ->pluck('class_group_id')
                ->all(),
        ];

        return $query->published()->where(function ($q) use ($targets) {
            $q->where('target_audience', 'all');

            foreach ($targets as $audience => $values) {
                foreach ($values as $value) {
                    $q->orWhere(fn ($match) => $match->where('target_audience', $audience)
                        ->whereJsonContains("target_{$audience}", $value));
                }
            }
        });
    }
}
