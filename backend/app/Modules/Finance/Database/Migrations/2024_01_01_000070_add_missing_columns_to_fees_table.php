<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("fees", function (Blueprint $table) {
            $table->uuid("student_id")->nullable()->after("tenant_id");
            $table->foreign("student_id")->references("id")->on("users")->onDelete("cascade");
            $table->uuid("academic_year_id")->nullable()->after("student_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->string("status")->default("pending")->after("academic_year_id"); // pending, paid, partial, overdue, cancelled
        });
    }

    public function down(): void
    {
        Schema::table("fees", function (Blueprint $table) {
            $table->dropForeign(["student_id"]);
            $table->dropForeign(["academic_year_id"]);
            $table->dropColumn(["student_id", "academic_year_id", "status"]);
        });
    }
};
