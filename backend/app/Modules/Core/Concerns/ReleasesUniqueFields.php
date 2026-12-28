<?php

namespace App\Modules\Core\Concerns;

use Illuminate\Support\Str;

/**
 * Num soft delete a linha continua na tabela e bloquearia a reutilização de
 * valores únicos (slug, código, email...). Ao eliminar, esses campos recebem
 * um sufixo para que o valor original volte a ficar disponível.
 */
trait ReleasesUniqueFields
{
    public static function bootReleasesUniqueFields(): void
    {
        static::deleting(function ($model) {
            if ($model->isForceDeleting()) {
                return;
            }

            foreach (["slug", "code", "email", "student_number", "employee_number"] as $field) {
                $value = $model->getAttributes()[$field] ?? null;

                if ($value !== null) {
                    $model->setAttribute($field, Str::limit($value, 180, "") . "~" . Str::lower(Str::random(8)));
                }
            }

            $model->saveQuietly();
        });
    }
}
