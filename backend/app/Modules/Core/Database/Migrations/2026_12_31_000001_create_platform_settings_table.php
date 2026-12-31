<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Definições da plataforma, comuns a todas as instituições. */
    public function up(): void
    {
        Schema::create("platform_settings", function (Blueprint $table) {
            $table->string("key", 100)->primary();
            $table->json("value");
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("platform_settings");
    }
};
