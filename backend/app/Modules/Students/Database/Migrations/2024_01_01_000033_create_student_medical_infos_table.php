<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("student_medical_infos", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("student_id");
            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->string("blood_type")->nullable();
            $table->string("health_insurance")->nullable();
            $table->string("health_insurance_number")->nullable();
            $table->json("allergies")->nullable();
            $table->json("medications")->nullable();
            $table->json("chronic_conditions")->nullable();
            $table->json("disabilities")->nullable();
            $table->text("special_needs_details")->nullable();
            $table->string("emergency_contact_name")->nullable();
            $table->string("emergency_contact_phone")->nullable();
            $table->string("emergency_contact_relationship")->nullable();
            $table->string("doctor_name")->nullable();
            $table->string("doctor_phone")->nullable();
            $table->string("clinic_hospital")->nullable();
            $table->boolean("vaccination_status")->default(false);
            $table->date("last_checkup")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "student_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("student_medical_infos");
    }
};

