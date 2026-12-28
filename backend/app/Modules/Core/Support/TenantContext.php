<?php

namespace App\Modules\Core\Support;

/**
 * Instituição ativa no pedido atual. É definida pelo TenantMiddleware e usada
 * pelo trait BelongsToTenant para isolar os dados de cada instituição.
 */
final class TenantContext
{
    private static ?string $tenantId = null;

    public static function set(?string $tenantId): void
    {
        self::$tenantId = $tenantId;
    }

    public static function id(): ?string
    {
        return self::$tenantId;
    }

    public static function clear(): void
    {
        self::$tenantId = null;
    }

    /**
     * Executa um bloco no contexto de uma instituição e repõe o anterior.
     */
    public static function run(?string $tenantId, callable $callback): mixed
    {
        $previous = self::$tenantId;
        self::$tenantId = $tenantId;

        try {
            return $callback();
        } finally {
            self::$tenantId = $previous;
        }
    }
}
