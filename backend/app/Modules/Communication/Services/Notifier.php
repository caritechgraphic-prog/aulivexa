<?php

namespace App\Modules\Communication\Services;

use App\Modules\Communication\Models\Notification;

class Notifier
{
    /**
     * Cria uma notificação interna para cada utilizador.
     *
     * @param iterable<string|null> $userIds
     */
    public static function send(iterable $userIds, string $tenantId, string $type, string $title, string $message, ?string $url = null, string $priority = "normal"): void
    {
        foreach (collect($userIds)->filter()->unique() as $userId) {
            Notification::create([
                "tenant_id" => $tenantId,
                "user_id" => $userId,
                "type" => $type,
                "title" => $title,
                "message" => $message,
                "action_url" => $url,
                "action_label" => $url ? "Abrir" : null,
                "priority" => $priority,
                "sent_at" => now(),
            ]);
        }
    }
}
