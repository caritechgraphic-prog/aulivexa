<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("payments", function (Blueprint $table) {
            $table->uuid("fee_id")->nullable()->after("tenant_id");
            $table->foreign("fee_id")->references("id")->on("fees")->onDelete("cascade");
            $table->uuid("user_id")->nullable()->after("student_id");
            $table->foreign("user_id")->references("id")->on("users")->onDelete("cascade");
            $table->string("reference")->nullable()->after("reference_number");
        });
    }

    public function down(): void
    {
        Schema::table("payments", function (Blueprint $table) {
            $table->dropForeign(["fee_id"]);
            $table->dropForeign(["user_id"]);
            $table->dropColumn(["fee_id", "user_id", "reference"]);
        });
    }
};
