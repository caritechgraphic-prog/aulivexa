<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * Regista o módulo e as permissões em instalações que já existem, sem repor as
 * permissões que tenham sido alteradas. Numa base de dados nova são os seeders
 * que o fazem.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        "courses.view" => "View online courses",
        "courses.create" => "Create online courses",
        "courses.edit" => "Edit online courses",
        "courses.delete" => "Delete online courses",
        "courses.manage" => "Manage every online course",
    ];

    private const TEACHER = ["courses.view", "courses.create", "courses.edit", "courses.delete"];

    public function up(): void
    {
        $now = now();

        if (DB::table("modules")->exists()) {
            DB::table("modules")->insertOrIgnore([
                "id" => (string) Str::uuid(), "name" => "courses", "display_name" => "Online Courses",
                "description" => "Online courses with lessons, quizzes and student progress",
                "is_core" => false, "is_active" => true, "dependencies" => json_encode(["core", "academic", "students"]),
                "sort_order" => 16, "created_at" => $now, "updated_at" => $now,
            ]);
        }

        $roles = DB::table("roles")->pluck("id", "name");
        if ($roles->isEmpty()) {
            return;
        }

        foreach (self::PERMISSIONS as $name => $description) {
            DB::table("permissions")->insertOrIgnore([
                "id" => (string) Str::uuid(), "name" => $name, "guard_name" => "web", "description" => $description,
                "module" => "courses", "created_at" => $now, "updated_at" => $now,
            ]);
        }

        $ids = DB::table("permissions")->where("module", "courses")->pluck("id", "name");
        $all = array_keys(self::PERMISSIONS);
        $access = [
            "super-admin" => $all, "admin" => $all, "director" => $all, "coordinator" => $all,
            "teacher" => self::TEACHER, "student" => ["courses.view"],
        ];

        foreach ($access as $role => $names) {
            foreach (isset($roles[$role]) ? $names : [] as $name) {
                DB::table("role_permissions")->insertOrIgnore(["role_id" => $roles[$role], "permission_id" => $ids[$name]]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table("permissions")->where("module", "courses")->delete();
        DB::table("modules")->where("name", "courses")->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
