<?php

namespace App\Modules\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Data sem hora: guarda e devolve sempre "Y-m-d", evitando desvios de fuso
 * horário no JSON e comparações erradas em SQLite.
 */
class DateOnly implements CastsAttributes, SerializesCastableAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null || $value === "" ? null : Carbon::parse($value)->format("Y-m-d");
    }

    public function serialize(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        // $value já vem convertido para UTC pelo Eloquent e podia recuar um dia.
        $raw = $attributes[$key] ?? null;

        return $raw === null ? null : substr((string) $raw, 0, 10);
    }
}
