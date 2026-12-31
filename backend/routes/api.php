<?php

use App\Modules\Academic\Http\Controllers\AcademicController;
use App\Modules\Assessments\Http\Controllers\AssessmentController;
use App\Modules\Assessments\Http\Controllers\GradeController;
use App\Modules\Attendance\Http\Controllers\AttendanceController;
use App\Modules\Attendance\Http\Controllers\AttendanceDisciplineController;
use App\Modules\Authentication\Http\Controllers\AuthController;
use App\Modules\Communication\Http\Controllers\AnnouncementController;
use App\Modules\Communication\Http\Controllers\MessageController;
use App\Modules\Communication\Http\Controllers\NotificationController;
use App\Modules\Core\Http\Controllers\DashboardController;
use App\Modules\Courses\Http\Controllers\CourseController;
use App\Modules\Courses\Http\Controllers\LessonController;
use App\Modules\Enrollments\Http\Controllers\EnrollmentController;
use App\Modules\Finance\Http\Controllers\FinanceController;
use App\Modules\Core\Http\Controllers\ContactController;
use App\Modules\Institutions\Http\Controllers\InstitutionController;
use App\Modules\Institutions\Http\Controllers\SettingController;
use App\Modules\Students\Http\Controllers\StudentController;
use App\Modules\Subscriptions\Http\Controllers\InvoiceController;
use App\Modules\Subscriptions\Http\Controllers\PlanController;
use App\Modules\Subscriptions\Http\Controllers\SubscriptionController;
use App\Modules\Teachers\Http\Controllers\TeacherController;
use App\Modules\Timetables\Http\Controllers\TimetableController;
use App\Modules\Users\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/**
 * Rotas CRUD de um recurso servido por um CrudController.
 */
$crud = function (string $resource, string $controller, array $read, array $write): void {
    Route::controller($controller)->prefix($resource)->group(function () use ($resource, $read, $write) {
        Route::middleware($read)->group(function () use ($resource) {
            Route::get("/", "index")->defaults("resource", $resource);
            Route::get("/{id}", "show")->defaults("resource", $resource);
        });
        Route::middleware($write)->group(function () use ($resource) {
            Route::post("/", "store")->defaults("resource", $resource);
            Route::put("/{id}", "update")->defaults("resource", $resource);
            Route::delete("/{id}", "destroy")->defaults("resource", $resource);
        });
    });
};

Route::get("/health", fn () => response()->json(["status" => "ok"]));

Route::prefix("v1")->group(function () use ($crud) {
    // Públicas
    Route::middleware("throttle:login")->prefix("auth")->controller(AuthController::class)->group(function () {
        Route::post("/login", "login");
        Route::post("/forgot-password", "forgotPassword");
        Route::post("/reset-password", "resetPassword");
    });
    Route::get("plans", [PlanController::class, "index"]);
    Route::get("plans/{id}", [PlanController::class, "show"]);
    Route::get("contact", [ContactController::class, "show"]);

    Route::middleware("auth:sanctum")->group(function () use ($crud) {
        Route::prefix("auth")->controller(AuthController::class)->group(function () {
            Route::get("/me", "me");
            Route::post("/logout", "logout");
            Route::post("/change-password", "changePassword");
        });

        // Administração da plataforma
        Route::middleware("role:super-admin")->group(function () {
            Route::prefix("institutions")->controller(InstitutionController::class)->group(function () {
                Route::get("/", "index");
                Route::post("/", "store");
                Route::get("/{id}", "show");
                Route::put("/{id}", "update");
                Route::delete("/{id}", "destroy");
                Route::get("/{id}/modules", "modules");
                Route::put("/{id}/modules", "updateModules");
                Route::post("/{id}/activate", "activate");
                Route::post("/{id}/suspend", "suspend");
            });
            Route::post("plans", [PlanController::class, "store"]);
            Route::put("plans/{id}", [PlanController::class, "update"]);
            Route::delete("plans/{id}", [PlanController::class, "destroy"]);
            Route::put("contact", [ContactController::class, "update"]);
        });

        // Assinaturas: acessíveis também quando a instituição está suspensa
        Route::middleware("institution:optional")->group(function () {
            Route::middleware("module:subscriptions,view")->group(function () {
                Route::get("subscription", [SubscriptionController::class, "mySubscription"]);
                Route::get("subscriptions", [SubscriptionController::class, "index"]);
                Route::get("subscriptions/{id}", [SubscriptionController::class, "show"]);
                Route::get("invoices", [InvoiceController::class, "index"]);
                Route::get("invoices/my", [InvoiceController::class, "index"]);
                Route::get("invoices/{id}", [InvoiceController::class, "show"]);
            });
            Route::middleware("role:super-admin|admin")->group(function () {
                Route::post("subscriptions/{id}/cancel", [SubscriptionController::class, "cancel"]);
                Route::post("subscriptions/{id}/reactivate", [SubscriptionController::class, "reactivate"]);
                Route::post("subscriptions/{id}/change-plan", [SubscriptionController::class, "changePlan"]);
            });
            Route::middleware("role:super-admin")->group(function () {
                Route::post("subscriptions", [SubscriptionController::class, "store"]);
                Route::post("invoices/{id}/pay", [InvoiceController::class, "markAsPaid"]);
            });
        });

        // Dados da instituição
        Route::middleware("institution")->group(function () use ($crud) {
            Route::get("dashboard", DashboardController::class);

            Route::get("settings", [SettingController::class, "index"]);
            Route::get("settings/{key}", [SettingController::class, "show"]);
            Route::put("settings/{key}", [SettingController::class, "update"])->middleware("role:super-admin|admin");

            Route::get("users/directory", [UserController::class, "directory"]);
            Route::apiResource("users", UserController::class)->middleware("module:users");

            // Estrutura académica: leitura aberta a todos os membros
            Route::get("academic-periods/current", [AcademicController::class, "currentPeriod"])->middleware("enabled:academic");
            $crud("branches", AcademicController::class, [], ["role:super-admin|admin"]);
            $crud("academic-years", AcademicController::class, [], ["module:academic,manage"]);

            foreach (["education-levels", "academic-programs", "subjects", "classrooms", "class-groups", "academic-periods", "course-offerings"] as $resource) {
                $crud($resource, AcademicController::class, ["enabled:academic"], ["module:academic"]);
            }

            // Alunos e matrículas
            Route::apiResource("students", StudentController::class)->middleware("module:students");
            Route::post("students/{id}/enroll", [StudentController::class, "enroll"])->middleware(["module:students,enroll", "enabled:enrollments"]);
            Route::post("students/{id}/guardians", [StudentController::class, "addGuardian"])->middleware("module:students,edit");
            Route::delete("students/{id}/guardians/{guardianId}", [StudentController::class, "removeGuardian"])->middleware("module:students,edit");
            Route::controller(EnrollmentController::class)->prefix("enrollments")->middleware("enabled:enrollments")->group(function () {
                Route::get("/", "index")->middleware("module:students");
                Route::get("/{id}", "show")->middleware("module:students");
                Route::middleware("module:students,enroll")->group(function () {
                    Route::post("/", "store");
                    Route::put("/{id}", "update");
                    Route::post("/{id}/drop", "drop");
                    Route::post("/{id}/reenroll", "reenroll");
                });
                Route::post("/{id}/transfer", "transfer")->middleware("module:students,transfer");
            });

            Route::apiResource("teachers", TeacherController::class)->middleware("module:teachers");

            // Avaliações e notas
            $crud("assessments", AssessmentController::class, ["module:assessments"], ["module:assessments"]);
            $crud("grade-scales", AssessmentController::class, ["enabled:assessments"], ["module:academic,manage", "enabled:assessments"]);
            Route::get("grades", [GradeController::class, "index"])->middleware("module:assessments");
            Route::post("grades", [GradeController::class, "store"])->middleware("module:assessments,grade");
            Route::post("grades/bulk", [GradeController::class, "bulk"])->middleware("module:assessments,grade");

            // Cursos online
            Route::get("courses/{id}/progress", [CourseController::class, "progress"])->middleware("module:courses,edit");
            Route::apiResource("courses", CourseController::class)->middleware("module:courses");
            Route::controller(LessonController::class)->prefix("courses/{courseId}/lessons")->group(function () {
                Route::middleware("module:courses,edit")->group(function () {
                    Route::post("/", "store");
                    Route::put("/order", "reorder");
                    Route::put("/{id}", "update");
                    Route::delete("/{id}", "destroy");
                });
                Route::middleware("module:courses,view")->group(function () {
                    Route::post("/{id}/complete", "complete");
                    Route::post("/{id}/attempts", "attempt");
                });
            });

            // Finanças
            Route::controller(FinanceController::class)->group(function () {
                Route::middleware("module:finance")->group(function () {
                    Route::get("fees", "indexFees");
                    Route::post("fees", "storeFee");
                    Route::put("fees/{id}", "updateFee");
                    Route::delete("fees/{id}", "destroyFee");
                    Route::get("payments", "indexPayments");
                });
                Route::post("fees/{id}/discount", "applyDiscount")->middleware("module:finance,edit");
                Route::post("payments", "storePayment")->middleware("module:finance,payments");
                Route::middleware(["module:finance", "staff"])->group(function () {
                    Route::get("expenses", "indexExpenses");
                    Route::post("expenses", "storeExpense");
                    Route::put("expenses/{id}", "updateExpense");
                    Route::delete("expenses/{id}", "destroyExpense");
                    Route::get("finance/dashboard", "dashboard");
                });
            });
            $crud("expense-categories", FinanceController::class, ["module:finance", "staff"], ["module:finance"]);
            $crud("discounts", FinanceController::class, ["module:finance", "staff"], ["module:finance"]);

            // Presenças e disciplina
            Route::get("attendances/report/class-group", [AttendanceController::class, "reportByClassGroup"])->middleware("module:attendance,reports");
            Route::post("attendances/bulk", [AttendanceController::class, "bulk"])->middleware("module:attendance");
            Route::apiResource("attendances", AttendanceController::class)->middleware("module:attendance");
            Route::post("attendances/{id}/justify", [AttendanceController::class, "justify"])->middleware("module:attendance,justify");
            Route::apiResource("attendance-disciplines", AttendanceDisciplineController::class)->middleware("module:attendance");
            Route::post("attendance-disciplines/{id}/resolve", [AttendanceDisciplineController::class, "resolve"])->middleware("module:attendance,edit");

            // Horários
            Route::get("timetables/class-group/{classGroupId}", [TimetableController::class, "byClassGroup"])->middleware("module:timetables");
            Route::get("timetables/teacher/{teacherId}", [TimetableController::class, "byTeacher"])->middleware("module:timetables");
            Route::apiResource("timetables", TimetableController::class)->middleware("module:timetables");

            // Comunicação (as notificações do sistema não dependem do módulo)
            Route::get("notifications/unread-count", [NotificationController::class, "unreadCount"]);
            Route::post("notifications/mark-all-read", [NotificationController::class, "markAllAsRead"]);
            Route::post("notifications/{id}/read", [NotificationController::class, "markAsRead"]);
            Route::apiResource("notifications", NotificationController::class)->only(["index", "show", "destroy"]);

            Route::middleware("enabled:communication")->group(function () {
                Route::get("messages/unread-count", [MessageController::class, "unreadCount"]);
                Route::post("messages/{id}/read", [MessageController::class, "markAsRead"]);
                Route::apiResource("messages", MessageController::class);
                Route::apiResource("announcements", AnnouncementController::class)->only(["index", "show"]);
            });
            Route::middleware("module:communication,send")->group(function () {
                Route::apiResource("announcements", AnnouncementController::class)->except(["index", "show"]);
                Route::post("announcements/{id}/publish", [AnnouncementController::class, "publish"]);
                Route::post("announcements/{id}/unpublish", [AnnouncementController::class, "unpublish"]);
            });
        });
    });
});
