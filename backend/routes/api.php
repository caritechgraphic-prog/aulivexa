<?php

use Illuminate\Support\Facades\Route;

// Rota de saúde
Route::get("/health", function () {
    return response()->json(["status" => "ok"]);
});

// Rotas de autenticação (públicas)
Route::prefix("v1/auth")->group(function () {
    Route::post("/login", [\App\Modules\Authentication\Http\Controllers\AuthController::class, "login"]);
    Route::post("/register", [\App\Modules\Authentication\Http\Controllers\AuthController::class, "register"]);
    Route::post("/forgot-password", [\App\Modules\Authentication\Http\Controllers\AuthController::class, "forgotPassword"]);
    Route::post("/reset-password", [\App\Modules\Authentication\Http\Controllers\AuthController::class, "resetPassword"]);
});

// Rotas protegidas - requerem autenticação
Route::middleware(["auth:sanctum"])->group(function () {
    Route::get("/v1/auth/me", [\App\Modules\Authentication\Http\Controllers\AuthController::class, "me"]);
    Route::post("/v1/auth/logout", [\App\Modules\Authentication\Http\Controllers\AuthController::class, "logout"]);

    // Rotas de instituições (apenas super-admin)
    Route::middleware(["role:super-admin"])->prefix("v1/institutions")->group(function () {
        Route::get("/", [\App\Modules\Institutions\Http\Controllers\InstitutionController::class, "index"]);
        Route::post("/", [\App\Modules\Institutions\Http\Controllers\InstitutionController::class, "store"]);
        Route::get("/{id}", [\App\Modules\Institutions\Http\Controllers\InstitutionController::class, "show"]);
        Route::put("/{id}", [\App\Modules\Institutions\Http\Controllers\InstitutionController::class, "update"]);
        Route::delete("/{id}", [\App\Modules\Institutions\Http\Controllers\InstitutionController::class, "destroy"]);
        Route::post("/{id}/activate", [\App\Modules\Institutions\Http\Controllers\InstitutionController::class, "activate"]);
        Route::post("/{id}/suspend", [\App\Modules\Institutions\Http\Controllers\InstitutionController::class, "suspend"]);
    });
});

// Rotas públicas para planos (página de pricing)
Route::prefix("v1")->group(function () {
    Route::get("plans", [\App\Modules\Subscriptions\Http\Controllers\PlanController::class, "index"]);
    Route::get("plans/{id}", [\App\Modules\Subscriptions\Http\Controllers\PlanController::class, "show"]);
});

// Rotas que requerem tenant (multi-tenancy)
Route::middleware(["auth:sanctum", "tenant"])->prefix("v1")->group(function () {
    // Students
    Route::apiResource("students", \App\Modules\Students\Http\Controllers\StudentController::class);
    Route::post("students/{id}/enroll", [\App\Modules\Students\Http\Controllers\StudentController::class, "enroll"]);
    
    // Academic
    Route::apiResource("education-levels", \App\Modules\Academic\Http\Controllers\AcademicController::class)->only(['index', 'store']);
    Route::apiResource("academic-programs", \App\Modules\Academic\Http\Controllers\AcademicController::class)->only(['index', 'store']);
    Route::apiResource("subjects", \App\Modules\Academic\Http\Controllers\AcademicController::class)->only(['index', 'store']);
    Route::apiResource("class-groups", \App\Modules\Academic\Http\Controllers\AcademicController::class)->only(['index', 'store']);
    Route::apiResource("classrooms", \App\Modules\Academic\Http\Controllers\AcademicController::class)->only(['index', 'store']);
    Route::apiResource("academic-periods", \App\Modules\Academic\Http\Controllers\AcademicController::class)->only(['index', 'store']);
    
    // Teachers
    Route::apiResource("teachers", \App\Modules\Teachers\Http\Controllers\TeacherController::class);
    
    // Finance
    Route::apiResource("fees", \App\Modules\Finance\Http\Controllers\FinanceController::class)->only(['index', 'store']);
    Route::apiResource("payments", \App\Modules\Finance\Http\Controllers\FinanceController::class)->only(['index', 'store']);
    Route::apiResource("expenses", \App\Modules\Finance\Http\Controllers\FinanceController::class)->only(['index', 'store']);
    Route::get("finance/dashboard", [\App\Modules\Finance\Http\Controllers\FinanceController::class, "dashboard"]);
    Route::apiResource("expense-categories", \App\Modules\Finance\Http\Controllers\FinanceController::class)->only(['index']);
    Route::apiResource("discounts", \App\Modules\Finance\Http\Controllers\FinanceController::class)->only(['index']);
    
    // Attendance
    Route::apiResource("attendances", \App\Modules\Attendance\Http\Controllers\AttendanceController::class);
    Route::post("attendances/{id}/justify", [\App\Modules\Attendance\Http\Controllers\AttendanceController::class, "justify"]);
    Route::get("attendances/report/class-group", [\App\Modules\Attendance\Http\Controllers\AttendanceController::class, "reportByClassGroup"]);

    // Attendance Discipline
    Route::apiResource("attendance-disciplines", \App\Modules\Attendance\Http\Controllers\AttendanceDisciplineController::class);
    Route::post("attendance-disciplines/{id}/resolve", [\App\Modules\Attendance\Http\Controllers\AttendanceDisciplineController::class, "resolve"]);

    // Timetables
    Route::apiResource("timetables", \App\Modules\Timetables\Http\Controllers\TimetableController::class);
    Route::get("timetables/class-group/{classGroupId}", [\App\Modules\Timetables\Http\Controllers\TimetableController::class, "byClassGroup"]);
    Route::get("timetables/teacher/{teacherId}", [\App\Modules\Timetables\Http\Controllers\TimetableController::class, "byTeacher"]);

    // Communication - Notifications
    Route::apiResource("notifications", \App\Modules\Communication\Http\Controllers\NotificationController::class);
    Route::post("notifications/{id}/read", [\App\Modules\Communication\Http\Controllers\NotificationController::class, "markAsRead"]);
    Route::post("notifications/mark-all-read", [\App\Modules\Communication\Http\Controllers\NotificationController::class, "markAllAsRead"]);
    Route::get("notifications/unread-count", [\App\Modules\Communication\Http\Controllers\NotificationController::class, "unreadCount"]);

    // Communication - Messages
    Route::apiResource("messages", \App\Modules\Communication\Http\Controllers\MessageController::class);
    Route::post("messages/{id}/read", [\App\Modules\Communication\Http\Controllers\MessageController::class, "markAsRead"]);
    Route::get("messages/unread-count", [\App\Modules\Communication\Http\Controllers\MessageController::class, "unreadCount"]);

    // Communication - Announcements
    Route::apiResource("announcements", \App\Modules\Communication\Http\Controllers\AnnouncementController::class);
    Route::post("announcements/{id}/publish", [\App\Modules\Communication\Http\Controllers\AnnouncementController::class, "publish"]);
    Route::post("announcements/{id}/unpublish", [\App\Modules\Communication\Http\Controllers\AnnouncementController::class, "unpublish"]);

    // Subscriptions - Plans (Super Admin)
    Route::middleware(["role:super-admin"])->prefix("plans")->group(function () {
        Route::post("/", [\App\Modules\Subscriptions\Http\Controllers\PlanController::class, "store"]);
        Route::put("/{id}", [\App\Modules\Subscriptions\Http\Controllers\PlanController::class, "update"]);
        Route::delete("/{id}", [\App\Modules\Subscriptions\Http\Controllers\PlanController::class, "destroy"]);
    });

    // Subscriptions
    Route::get("subscription", [\App\Modules\Subscriptions\Http\Controllers\SubscriptionController::class, "mySubscription"]);
    Route::apiResource("subscriptions", \App\Modules\Subscriptions\Http\Controllers\SubscriptionController::class)->except(['store']);
    Route::post("subscriptions", [\App\Modules\Subscriptions\Http\Controllers\SubscriptionController::class, "store"])->middleware("role:super-admin");
    Route::post("subscriptions/{id}/cancel", [\App\Modules\Subscriptions\Http\Controllers\SubscriptionController::class, "cancel"]);
    Route::post("subscriptions/{id}/reactivate", [\App\Modules\Subscriptions\Http\Controllers\SubscriptionController::class, "reactivate"]);
    Route::post("subscriptions/{id}/change-plan", [\App\Modules\Subscriptions\Http\Controllers\SubscriptionController::class, "changePlan"]);

    // Invoices
    Route::get("invoices", [\App\Modules\Subscriptions\Http\Controllers\InvoiceController::class, "index"]);
    Route::get("invoices/my", [\App\Modules\Subscriptions\Http\Controllers\InvoiceController::class, "myInvoices"]);
    Route::get("invoices/{id}", [\App\Modules\Subscriptions\Http\Controllers\InvoiceController::class, "show"]);
    Route::post("invoices/{id}/pay", [\App\Modules\Subscriptions\Http\Controllers\InvoiceController::class, "markAsPaid"]);
});
