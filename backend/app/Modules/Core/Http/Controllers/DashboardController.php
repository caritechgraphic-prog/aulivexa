<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Communication\Models\Announcement;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Support\DashboardCharts;
use App\Modules\Core\Support\ModuleAccess;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Finance\Models\Fee;
use App\Modules\Finance\Models\Payment;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Support\StudentVisibility;
use App\Modules\Subscriptions\Models\Invoice;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Teachers\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!TenantContext::id()) {
            return response()->json(["charts" => [
                "institution_growth" => DashboardCharts::institutionGrowth(),
                "institutions_by_status" => DashboardCharts::institutionsByStatus(),
            ], "platform" => [
                "institutions" => Tenant::count(),
                "active_institutions" => Tenant::whereIn("status", ["active", "trial"])->count(),
                "active_subscriptions" => Subscription::whereIn("status", ["active", "trialing"])->count(),
                "open_invoices" => round((float) Invoice::where("status", "open")->sum("amount"), 2),
            ]]);
        }

        $disabled = $user->isSuperAdmin() ? [] : ModuleAccess::disabled(TenantContext::id());
        $can = fn (string $module) => !in_array($module, $disabled, true) && $user->can("{$module}.view");
        $staff = StudentVisibility::ids($user) === null;
        $stats = [];
        $charts = [];
        $agenda = [];

        if ($staff) {
            if (!in_array("academic", $disabled, true)) {
                $stats["class_groups"] = ClassGroup::where("is_active", true)->count();
            }

            if ($can("students")) {
                $stats["students"] = Student::where("status", "active")->count();
                $stats["new_students"] = Student::where("status", "active")
                    ->where("entry_date", ">=", now()->startOfMonth()->toDateString())->count();
                $charts["student_growth"] = DashboardCharts::studentGrowth();
                $charts["students_by_level"] = DashboardCharts::studentsByLevel();
            }

            if ($can("teachers")) {
                $stats["teachers"] = Teacher::where("status", "active")->count();
            }

            if ($can("attendance")) {
                $today = Attendance::where("date", today()->toDateString());
                $total = (clone $today)->count();
                $stats["attendance_rate_today"] = $total
                    ? round($today->where("status", "!=", "absent")->count() / $total * 100, 1)
                    : null;
                $agenda["absences"] = DashboardCharts::absencesToday();
            }

            if ($can("assessments")) {
                $agenda["assessments"] = DashboardCharts::upcomingAssessments();
            }

            if ($can("finance")) {
                $charts["revenue"] = DashboardCharts::revenue();
            }
        }

        if ($can("finance")) {
            Fee::markOverdue();
            $open = StudentVisibility::apply(Fee::whereIn("status", ["pending", "partial", "overdue"]), $user);
            $paid = (float) Payment::where("status", "completed")->whereIn("fee_id", (clone $open)->select("id"))->sum("amount");
            $stats["pending_fees"] = round((float) (clone $open)->sum("amount") - $paid, 2);
            $stats["overdue_fees"] = $open->where("status", "overdue")->count();
        }

        if ($can("timetables")) {
            $classes = DashboardCharts::classesToday($user);
            $agenda["classes"] = (clone $classes)->count();
            $agenda["schedule"] = DashboardCharts::classList($classes);
        }

        return response()->json([
            "tenant" => (object) $stats,
            "charts" => (object) $charts,
            "today" => (object) $agenda,
            "announcements" => in_array("communication", $disabled, true) ? null : Announcement::forUser($user)
                ->latest("published_at")->limit(5)->get(["id", "title", "summary", "priority", "published_at"]),
        ]);
    }
}
