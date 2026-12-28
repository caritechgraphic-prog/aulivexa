<?php

namespace App\Modules\Communication\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'sender_id',
        'recipient_id',
        'subject',
        'body',
        'read_at',
        'parent_id',
        'attachments',
        'settings',
    ];

    protected $hidden = ['sender_deleted_at', 'recipient_deleted_at'];

    protected $casts = [
        'read_at' => 'datetime',
        'sender_deleted_at' => 'datetime',
        'recipient_deleted_at' => 'datetime',
        'attachments' => 'array',
        'settings' => 'array',
    ];

    /** Mensagens em que o utilizador participa e que não removeu da sua caixa. */
    public function scopeVisibleTo(Builder $query, string $userId): void
    {
        $query->where(fn ($q) => $q
            ->where(fn ($sent) => $sent->where('sender_id', $userId)->whereNull('sender_deleted_at'))
            ->orWhere(fn ($received) => $received->where('recipient_id', $userId)->whereNull('recipient_deleted_at')));
    }

    /**
     * Oculta o conteúdo da mensagem inicial a quem a removeu: a conversa pode
     * reaparecer com respostas posteriores, mas não o que já foi removido.
     */
    public function redactFor(string $userId): static
    {
        $visible = ($this->sender_id === $userId && !$this->sender_deleted_at)
            || ($this->recipient_id === $userId && !$this->recipient_deleted_at);

        if (!$visible) {
            $this->setAttribute('body', '');
            $this->setAttribute('attachments', null);
        }

        return $this->setAttribute('removed', !$visible);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'recipient_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function markAsRead(): void
    {
        if (!$this->read_at) {
            $this->update(['read_at' => now()]);
        }
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}
