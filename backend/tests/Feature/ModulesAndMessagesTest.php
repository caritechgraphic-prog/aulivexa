<?php

use Database\Seeders\ModuleSeeder;

it("bloqueia os módulos desligados na instituição", function () {
    $this->seed(ModuleSeeder::class);
    [$a, $b] = [$this->school("Escola A"), $this->school("Escola B")];
    [$adminA, $adminB, $super] = [$this->user($a, "admin"), $this->user($b, "admin"), $this->user(null, "super-admin")];
    $url = "/api/v1/institutions/{$a->tenant->id}/modules";

    // Sem configuração, tudo está ativo.
    $this->loginAs($adminA)->getJson("/api/v1/fees")->assertOk();
    $this->getJson("/api/v1/auth/me")->assertJsonPath("user.disabled_modules", []);
    $this->getJson($url)->assertForbidden();
    $this->putJson($url, ["modules" => []])->assertForbidden();

    $names = array_column($this->loginAs($super)->getJson($url)->assertOk()->json("modules"), "name");
    expect($names)->toContain("finance", "communication")->not->toContain("users", "reports");
    $this->putJson($url, ["modules" => ["users"]])->assertUnprocessable();
    $this->putJson($url, ["modules" => array_values(array_diff($names, ["finance", "communication"]))])->assertOk();

    $this->loginAs($adminA)->getJson("/api/v1/fees")->assertForbidden();
    $this->getJson("/api/v1/messages")->assertForbidden();
    $this->getJson("/api/v1/announcements")->assertForbidden();
    $this->getJson("/api/v1/notifications")->assertOk();
    $this->getJson("/api/v1/students")->assertOk();
    $this->getJson("/api/v1/users")->assertOk();
    $dashboard = $this->getJson("/api/v1/dashboard")->assertOk()->assertJsonPath("announcements", null);
    expect($dashboard->json("tenant"))->not->toHaveKey("pending_fees")->toHaveKey("students");
    expect($this->getJson("/api/v1/auth/me")->json("user.disabled_modules"))->toContain("finance", "communication");

    // Não afeta outras instituições nem o super administrador.
    $this->loginAs($adminB)->getJson("/api/v1/fees")->assertOk();
    $this->loginAs($super)->getJson("/api/v1/fees", ["X-Tenant-ID" => $a->tenant->id])->assertOk();

    // Desligar um módulo desliga os que dependem dele.
    $this->putJson($url, ["modules" => array_values(array_diff($names, ["students"]))])->assertOk();
    $this->loginAs($adminA);
    foreach (["students", "enrollments", "fees", "assessments", "attendances"] as $path) {
        $this->getJson("/api/v1/$path")->assertForbidden();
    }
    $this->getJson("/api/v1/messages")->assertOk();
    $this->getJson("/api/v1/class-groups")->assertOk();

    $this->loginAs($super)->putJson($url, ["modules" => $names])->assertOk();
    $this->loginAs($adminA)->getJson("/api/v1/fees")->assertOk();
});

it("remove a conversa apenas para quem a exclui", function () {
    $school = $this->school();
    [$admin, $teacher] = [$this->user($school, "admin"), $this->user($school, "teacher")];
    $send = fn ($to, $body, $parent = null) => $this->postJson("/api/v1/messages", [
        "recipient_id" => $to->id, "subject" => "Assunto", "body" => $body, "parent_id" => $parent,
    ])->assertCreated()->json("id");

    $this->loginAs($admin);
    $id = $send($teacher, "Primeira");
    $this->loginAs($teacher)->deleteJson("/api/v1/messages/$id")->assertOk();
    $this->getJson("/api/v1/messages?folder=inbox")->assertJsonPath("total", 0);
    $this->getJson("/api/v1/messages/unread-count")->assertJsonPath("unread_count", 0);
    $this->getJson("/api/v1/messages/$id")->assertNotFound();

    $this->loginAs($admin)->getJson("/api/v1/messages?folder=sent")->assertJsonPath("total", 1);
    $this->getJson("/api/v1/messages/$id")->assertOk()->assertJsonPath("body", "Primeira")->assertJsonPath("removed", false);

    // Uma resposta nova traz a conversa de volta, sem o que já foi removido.
    $send($teacher, "Segunda", $id);
    $this->loginAs($teacher)->getJson("/api/v1/messages?folder=inbox")
        ->assertJsonPath("total", 1)->assertJsonPath("data.0.body", "")->assertJsonCount(1, "data.0.replies");
    $this->getJson("/api/v1/messages/unread-count")->assertJsonPath("unread_count", 1);
    $this->getJson("/api/v1/messages/$id")->assertOk()->assertJsonPath("body", "")->assertJsonPath("removed", true)
        ->assertJsonPath("replies.0.body", "Segunda")->assertJsonMissing(["body" => "Primeira"]);
    $send($admin, "Terceira", $id);

    $this->loginAs($admin)->deleteJson("/api/v1/messages/$id")->assertOk();
    $this->getJson("/api/v1/messages?folder=sent")->assertJsonPath("total", 0);
    $this->getJson("/api/v1/messages?folder=inbox")->assertJsonPath("total", 0);
    $this->loginAs($teacher)->getJson("/api/v1/messages/$id")->assertOk()->assertJsonCount(2, "replies");
});
