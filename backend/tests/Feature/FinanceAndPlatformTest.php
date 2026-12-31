<?php

use App\Models\User;
use App\Modules\Core\Models\Tenant;
use App\Modules\Subscriptions\Models\Invoice;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\Subscription;

function root($test): User
{
    $root = User::create(["name" => "Root", "email" => "root@a.test", "password" => "segredo123", "is_active" => true]);
    $root->assignRole("super-admin");
    $test->loginAs($root);

    return $root;
}

it("controla taxas, pagamentos, descontos e despesas", function () {
    $school = $this->school();
    $student = $this->student($school);
    $this->loginAs($this->user($school, "admin"));
    $fee = $this->postJson("/api/v1/fees", [
        "student_id" => $student->id, "academic_year_id" => $school->year->id, "name" => "Propina",
        "amount" => 100, "due_date" => now()->addMonth()->toDateString(), "type" => "tuition",
    ])->assertCreated()->assertJsonPath("fee.status", "pending")->json("fee.id");
    $discount = $this->postJson("/api/v1/discounts", [
        "name" => "Irmãos", "code" => "IRM", "type" => "percentage", "value" => 10,
        "valid_from" => "2026-01-01", "valid_until" => "2099-12-31",
    ])->assertCreated()->json("id");
    $this->postJson("/api/v1/fees/$fee/discount", ["discount_id" => $discount])->assertOk()->assertJsonPath("fee.amount", 90);
    $this->postJson("/api/v1/fees/$fee/discount", ["discount_id" => $discount])->assertUnprocessable();

    $pay = fn ($amount) => $this->postJson("/api/v1/payments", [
        "fee_id" => $fee, "student_id" => $student->id, "amount" => $amount, "payment_date" => now()->toDateString(), "method" => "cash",
    ]);
    $pay(91)->assertUnprocessable()->assertJsonValidationErrors("amount");
    $pay(40)->assertCreated()->assertJsonPath("payment.fee.status", "partial");
    $this->getJson("/api/v1/finance/dashboard")->assertOk()->assertJsonPath("pending_fees", 50);
    $pay(50)->assertCreated()->assertJsonPath("payment.fee.status", "paid");
    $pay(1)->assertUnprocessable();
    $this->deleteJson("/api/v1/fees/$fee")->assertUnprocessable();

    $category = $this->postJson("/api/v1/expense-categories", ["name" => "Limpeza"])->assertCreated()->json("id");
    $expense = $this->postJson("/api/v1/expenses", [
        "category_id" => $category, "name" => "Detergente", "amount" => 30, "expense_date" => "2026-02-01", "payment_method" => "cash", "status" => "paid",
    ])->assertCreated()->json("expense.id");
    $this->getJson("/api/v1/finance/dashboard")->assertOk()
        ->assertJson(["total_revenue" => 90, "total_expenses" => 30, "balance" => 60, "pending_fees" => 0]);
    $this->deleteJson("/api/v1/expenses/$expense")->assertOk();
    $this->getJson("/api/v1/fees?status=open")->assertOk()->assertJsonPath("total", 0);
    $this->loginAs($student->user)->getJson("/api/v1/notifications/unread-count")->assertOk()->assertJsonPath("unread_count", 1);
});

it("troca mensagens e comunicados apenas entre os destinatários", function () {
    $school = $this->school();
    [$admin, $teacher, $outsider] = [$this->user($school, "admin"), $this->user($school, "teacher"), $this->user($school, "hr")];

    $message = $this->loginAs($admin)->postJson("/api/v1/messages", ["recipient_id" => $teacher->id, "subject" => "Olá", "body" => "Reunião"])->assertCreated()->json("id");
    $this->loginAs($outsider)->getJson("/api/v1/messages/$message")->assertNotFound();
    $this->loginAs($teacher)->getJson("/api/v1/messages/unread-count")->assertJsonPath("unread_count", 1);
    $this->getJson("/api/v1/messages/$message")->assertOk()->assertJsonPath("body", "Reunião");
    $this->getJson("/api/v1/messages/unread-count")->assertJsonPath("unread_count", 0);
    $this->postJson("/api/v1/messages", ["recipient_id" => $admin->id, "subject" => "Re", "body" => "Ok", "parent_id" => $message])->assertCreated();
    $this->loginAs($admin)->getJson("/api/v1/messages?folder=inbox")->assertOk()->assertJsonPath("total", 1);

    $this->postJson("/api/v1/announcements", ["title" => "Só docentes", "content" => "x", "target_audience" => "roles", "target_roles" => ["teacher"]])->assertCreated();
    $this->loginAs($teacher)->getJson("/api/v1/announcements")->assertOk()->assertJsonPath("total", 1);
    $this->loginAs($outsider)->getJson("/api/v1/announcements")->assertOk()->assertJsonPath("total", 0);
});

it("cria uma instituição utilizável e cobra a assinatura", function () {
    root($this);
    $tenant = $this->postJson("/api/v1/institutions", [
        "name" => "Nova", "slug" => "nova", "email" => "nova@a.test", "domain" => "",
        "admin" => ["name" => "Dir", "email" => "dir@a.test", "password" => "segredo123"],
    ])->assertCreated()->json("institution.id");
    $this->getJson("/api/v1/institutions")->assertOk()->assertJsonPath("data.0.branches_count", 1);
    $this->getJson("/api/v1/institutions/$tenant")->assertOk();
    $plan = $this->postJson("/api/v1/plans", ["name" => "Base", "slug" => "base", "price_monthly" => 50, "price_yearly" => 500, "max_students" => 1])->assertCreated()->json("id");
    $sub = $this->postJson("/api/v1/subscriptions", ["tenant_id" => $tenant, "plan_id" => $plan, "billing_cycle" => "monthly"])->assertCreated()->json("id");
    $invoice = $this->getJson("/api/v1/invoices")->assertOk()->assertJsonPath("total", 1)->assertJsonPath("data.0.amount", 50)->json("data.0.id");

    $admin = User::where("email", "dir@a.test")->first();
    $this->loginAs($admin)->postJson("/api/v1/invoices/$invoice/pay")->assertForbidden();
    $this->getJson("/api/v1/subscription")->assertOk()->assertJsonPath("is_active", true);
    $this->getJson("/api/v1/expense-categories")->assertOk()->assertJsonCount(6);
    $this->postJson("/api/v1/students", ["name" => "A", "email" => "a1@a.test"])->assertCreated();
    $this->postJson("/api/v1/students", ["name" => "B", "email" => "b1@a.test"])->assertUnprocessable();

    // Um mês e meio depois: renova, emite nova fatura e fica em atraso.
    $this->travel(45)->days();
    $this->artisan("aulivexa:billing")->assertSuccessful();
    expect(Invoice::count())->toBe(2)->and(Subscription::find($sub)->status)->toBe("past_due");
    $this->loginAs(User::where("email", "root@a.test")->first());
    foreach (Invoice::pluck("id") as $id) {
        $this->postJson("/api/v1/invoices/$id/pay")->assertOk();
    }
    expect(Subscription::find($sub)->status)->toBe("active");

    $this->postJson("/api/v1/subscriptions/$sub/cancel", ["at_period_end" => true])->assertOk()->assertJsonPath("cancel_at_period_end", true);
    $this->postJson("/api/v1/subscriptions/$sub/reactivate")->assertOk()->assertJsonPath("cancel_at_period_end", false);
    $this->postJson("/api/v1/subscriptions/$sub/cancel", ["at_period_end" => false])->assertOk();
    expect(Tenant::find($tenant)->status)->toBe("cancelled");
    $this->getJson("/api/v1/plans")->assertOk()->assertJsonCount(1);
});

it("cria o super administrador pela linha de comandos", function () {
    $this->artisan("aulivexa:admin", ["email" => "dono@a.test", "--password" => "segredo123"])->assertSuccessful();
    $this->postJson("/api/v1/auth/login", ["email" => "dono@a.test", "password" => "segredo123"])->assertOk()->assertJsonPath("user.roles", ["super-admin"]);
});

it("mostra ao público os preços em meticais e os contactos definidos pelo super administrador", function () {
    $this->getJson("/api/v1/contact")->assertOk()->assertJsonStructure(["whatsapp", "phone", "email", "address"]);
    $contact = ["whatsapp" => "+258 84 123 4567", "phone" => "", "email" => "vendas@a.test", "address" => "Maputo"];
    $this->putJson("/api/v1/contact", $contact)->assertUnauthorized();
    $this->loginAs($this->user($this->school(), "admin"))->putJson("/api/v1/contact", $contact)->assertForbidden();

    root($this);
    $this->putJson("/api/v1/contact", [...$contact, "whatsapp" => "javascript:1"])->assertUnprocessable();
    $this->putJson("/api/v1/contact", $contact)->assertOk();
    $this->putJson("/api/v1/contact", [...$contact, "address" => "Beira"])->assertOk();
    $this->postJson("/api/v1/plans", ["name" => "Base", "slug" => "base", "price_monthly" => 2500, "price_yearly" => 25000])
        ->assertCreated()->assertJsonPath("currency", "MZN");

    $this->app["auth"]->forgetGuards();
    $this->getJson("/api/v1/contact")->assertOk()->assertExactJson([...$contact, "phone" => null, "address" => "Beira"]);
    $this->getJson("/api/v1/plans")->assertOk()->assertJsonPath("0.formatted_price_monthly", "2.500,00 MT");
});
