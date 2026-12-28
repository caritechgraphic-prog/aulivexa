<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabelas de associação utilizador <-> papel/permissão no formato exigido
 * pelo spatie/laravel-permission (com chaves UUID).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (["model_has_roles" => "role", "model_has_permissions" => "permission"] as $name => $related) {
            Schema::create($name, function (Blueprint $table) use ($name, $related) {
                $table->uuid("{$related}_id");
                $table->foreign("{$related}_id")->references("id")->on("{$related}s")->onDelete("cascade");
                $table->string("model_type");
                $table->uuid("model_id");
                $table->index(["model_id", "model_type"], "{$name}_model_index");
                $table->primary(["{$related}_id", "model_id", "model_type"], "{$name}_primary");
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists("model_has_permissions");
        Schema::dropIfExists("model_has_roles");
    }
};
