<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;

function moduleModels(): array
{
    return collect(glob(app_path("Modules/*/Models/*.php")))
        ->push(app_path("Models/User.php"))
        ->map(fn ($file) => "App\\" . str_replace(["/", ".php"], ["\\", ""], str($file)->replace("\\", "/")->after("/app/")))
        ->filter(fn ($class) => is_subclass_of($class, Model::class))
        ->all();
}

it("tem uma tabela com todas as colunas usadas por cada modelo", function () {
    $errors = [];

    foreach (moduleModels() as $class) {
        $model = new $class;
        $columns = Schema::getColumnListing($model->getTable());

        if (!$columns) {
            $errors[] = "{$class}: tabela {$model->getTable()} não existe";
            continue;
        }

        $used = [...$model->getFillable(), ...array_diff(array_keys($model->getCasts()), ["id"])];
        foreach (array_diff($used, $columns) as $missing) {
            $errors[] = "{$class}: coluna {$missing} não existe";
        }
        if (in_array(SoftDeletes::class, class_uses_recursive($class)) !== in_array("deleted_at", $columns)) {
            $errors[] = "{$class}: SoftDeletes não corresponde à tabela";
        }
    }

    expect($errors)->toBe([]);
});

it("tem relações que geram consultas válidas", function () {
    $errors = [];

    foreach (moduleModels() as $class) {
        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (!str_starts_with($method->class, "App\\") || $method->isStatic() || $method->getNumberOfParameters()) {
                continue;
            }
            $body = implode("", array_slice(file($method->getFileName()), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1));
            if (!preg_match('/return \$this->(belongsTo|hasMany|hasOne|belongsToMany|modules)\b/', $body)) {
                continue;
            }
            try {
                $relation = (new $class)->{$method->name}();
                if ($relation instanceof Relation) {
                    $class::query()->whereHas($method->name)->first();
                    $class::query()->with($method->name)->first();
                }
            } catch (Throwable $e) {
                $errors[] = "{$class}::{$method->name}: " . substr($e->getMessage(), 0, 160);
            }
        }
    }

    expect($errors)->toBe([]);
});
