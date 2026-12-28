<?php

use App\Modules\Authentication\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;

it("faz login e devolve papéis e permissões como listas", function () {
    $school = $this->school();
    $this->user($school, "admin", "admin@a.test");

    $response = $this->postJson("/api/v1/auth/login", ["email" => "admin@a.test", "password" => "segredo123"])
        ->assertOk()
        ->assertJsonPath("user.roles", ["admin"])
        ->assertJsonPath("tenant.id", $school->tenant->id);
    expect($response->json("user.permissions"))->toContain("students.create");

    $this->withToken($response->json("token"))->getJson("/api/v1/auth/me")->assertOk()->assertJsonPath("user.email", "admin@a.test");
    $this->withToken($response->json("token"))->postJson("/api/v1/auth/logout")->assertOk();
    app("auth")->forgetGuards();
    $this->withToken($response->json("token"))->getJson("/api/v1/auth/me")->assertUnauthorized();
});

it("rejeita credenciais erradas, contas inativas e limita tentativas", function () {
    $school = $this->school();
    $user = $this->user($school, "secretary", "s@a.test");

    $this->postJson("/api/v1/auth/login", ["email" => "s@a.test", "password" => "errada"])->assertUnauthorized();
    $user->update(["is_active" => false]);
    $this->postJson("/api/v1/auth/login", ["email" => "s@a.test", "password" => "segredo123"])->assertForbidden();
    foreach (range(1, 3) as $_) {
        $this->postJson("/api/v1/auth/login", ["email" => "s@a.test", "password" => "errada"]);
    }
    $this->postJson("/api/v1/auth/login", ["email" => "s@a.test", "password" => "errada"])->assertTooManyRequests();
});

it("bloqueia instituições suspensas exceto a assinatura para o administrador", function () {
    $school = $this->school();
    $this->user($school, "teacher", "t@a.test");
    $admin = $this->user($school, "admin", "admin@a.test");
    $school->tenant->update(["status" => "suspended"]);

    $this->postJson("/api/v1/auth/login", ["email" => "t@a.test", "password" => "segredo123"])->assertForbidden();
    $this->postJson("/api/v1/auth/login", ["email" => "admin@a.test", "password" => "segredo123"])->assertOk();
    $this->loginAs($admin)->getJson("/api/v1/students")->assertForbidden();
    $this->loginAs($admin)->getJson("/api/v1/subscriptions")->assertOk();
});

it("não permite registo público", function () {
    $this->postJson("/api/v1/auth/register", ["role" => "super-admin"])->assertNotFound();
});

it("recupera a senha por email sem revelar contas", function () {
    Notification::fake();
    $user = $this->user($this->school(), "admin", "admin@a.test");
    $this->postJson("/api/v1/auth/forgot-password", ["email" => "ninguem@a.test"])->assertOk();
    $this->postJson("/api/v1/auth/forgot-password", ["email" => "admin@a.test"])->assertOk();

    $token = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use ($user, &$token) {
        parse_str(parse_url($n->toMail($user)->actionUrl, PHP_URL_QUERY), $query);
        $token = $query["token"];

        return true;
    });
    $body = ["email" => "admin@a.test", "password" => "novasenha1", "password_confirmation" => "novasenha1"];
    $this->postJson("/api/v1/auth/reset-password", [...$body, "token" => "falso"])->assertUnprocessable();
    $this->postJson("/api/v1/auth/reset-password", [...$body, "token" => $token])->assertOk();
    $this->postJson("/api/v1/auth/login", ["email" => "admin@a.test", "password" => "novasenha1"])->assertOk();
});

it("responde em JSON sem token e para rotas inexistentes", function () {
    $this->get("/api/v1/students")->assertUnauthorized()->assertJsonStructure(["message"]);
    $this->get("/api/nada")->assertNotFound()->assertJsonStructure(["message"]);
    $this->get("/")->assertOk();
});
