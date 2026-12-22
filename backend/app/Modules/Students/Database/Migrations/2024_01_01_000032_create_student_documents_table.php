<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("student_documents", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("student_id");
            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->string("type"); // birth_certificate, id_card, passport, photo, medical, transfer, other
            $table->string("name");
            $table->string("file_path");
            $table->string("file_name");
            $table->string("mime_type");
            $table->unsignedBigInteger("file_size");
            $table->string("issued_by")->nullable();
            $table->date("issued_at")->nullable();
            $table->date("expires_at")->nullable();
            $table->boolean("is_verified")->default(false);
            $table->uuid("verified_by")->nullable();
            $table->foreign("verified_by")->references("id")->on("users")->onDelete("set null");
            $table->timestamp("verified_at")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("student_documents");
    }
};

