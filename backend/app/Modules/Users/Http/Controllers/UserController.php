<?php

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Users\Services\UserAccountService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    // Alunos e professores são criados nos respetivos módulos.
    private const STAFF_ROLES = ["admin", "director", "secretary", "financial", "coordinator", "hr", "parent"];

    public function __construct(private readonly UserAccountService $accounts)
    {
    }

    /**
     * Lista resumida de contactos, disponível a todos os membros da instituição.
     */
    public function directory(Request $request): JsonResponse
    {
        $users = $this->query()
            ->where("is_active", true)
            ->whereKeyNot($request->user()->id)
            ->with("roles:id,name")
            ->orderBy("name")
            ->get(["id", "name"]);

        return response()->json($users->map(fn (User $user) => [
            "id" => $user->id,
            "name" => $user->name,
            "roles" => $user->getRoleNames()->values(),
        ]));
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:200"]);
        $users = $this->query()
            ->with("roles:id,name")
            ->when($request->query("search"), function ($q, $term) {
                $term = "%" . mb_strtolower($term) . "%";
                $q->where(fn ($w) => $w->whereRaw("lower(name) like ?", [$term])->orWhereRaw("lower(email) like ?", [$term]));
            })
            ->when($request->query("role"), fn ($q, $role) => $q->whereHas("roles", fn ($r) => $r->where("name", $role)))
            ->orderBy("name")
            ->paginate((int) $request->query("per_page", 15))
            ->through($this->present(...));

        return response()->json($users);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->present($this->query()->findOrFail($id)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            "name" => "required|string|max:255",
            "email" => "required|email|max:255|unique:users,email",
            "password" => "nullable|string|min:8",
            "phone" => "nullable|string|max:20",
            "role" => "required|in:" . implode(",", self::STAFF_ROLES),
            "branch_id" => "nullable|uuid|tenant_exists:branches",
            "is_active" => "sometimes|boolean",
        ]);
        $this->authorizeRole($request->user(), $data["role"]);

        return response()->json($this->present($this->accounts->create($data, $data["role"])), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = $this->query()->findOrFail($id);
        $this->ensureManageable($request->user(), $user);
        $data = $request->validate([
            "name" => "sometimes|required|string|max:255",
            "email" => "sometimes|required|email|max:255|unique:users,email,{$id}",
            "password" => "nullable|string|min:8",
            "phone" => "nullable|string|max:20",
            "role" => "sometimes|required|in:teacher,student," . implode(",", self::STAFF_ROLES),
            "is_active" => "sometimes|boolean",
        ]);
        $isSelf = $user->is($request->user());

        if ($isSelf && ($data["is_active"] ?? true) == false) {
            throw ValidationException::withMessages(["is_active" => "Não pode desativar a sua própria conta."]);
        }

        if (isset($data["role"]) && !$user->hasRole($data["role"])) {
            if ($isSelf || $user->hasAnyRole(["student", "teacher"]) || in_array($data["role"], ["student", "teacher"], true)) {
                throw ValidationException::withMessages(["role" => "Não é possível alterar o papel deste utilizador."]);
            }

            $this->authorizeRole($request->user(), $data["role"]);
            $this->accounts->changeRole($user, $data["role"]);
        }

        $this->accounts->updateProfile($user, $data);

        if (array_key_exists("is_active", $data)) {
            $user->update(["is_active" => $data["is_active"]]);
        }

        if (!empty($data["password"])) {
            $user->update(["password" => $data["password"]]);
        }

        if (!empty($data["password"]) || !$user->is_active) {
            $user->tokens()->when($isSelf, fn ($q) => $q->whereKeyNot($request->user()->currentAccessToken()->id ?? 0))->delete();
        }

        return response()->json($this->present($user->refresh()));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $this->query()->findOrFail($id);
        $this->ensureManageable($request->user(), $user);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(["user" => "Não pode remover a sua própria conta."]);
        }

        if ($user->student()->exists() || $user->teacher()->exists()) {
            throw ValidationException::withMessages(["user" => "Remova este utilizador no módulo de Alunos ou Professores."]);
        }

        $this->accounts->delete($user);

        return response()->json(["message" => "Utilizador removido com sucesso"]);
    }

    private function query(): Builder
    {
        return User::query()
            ->when(TenantContext::id(), fn ($q, $id) => $q->where("tenant_id", $id));
    }

    /**
     * Só quem pode atribuir papéis cria contas com privilégios.
     */
    private function authorizeRole(User $actor, string $role): void
    {
        if ($role === "parent" || $actor->hasAnyRole(["super-admin", "admin"])) {
            return;
        }

        abort_unless($actor->can("users.assign-roles") && $role !== "admin", 403, "Não pode atribuir este papel");
    }

    private function ensureManageable(User $actor, User $target): void
    {
        abort_if(
            $target->hasAnyRole(["super-admin", "admin"]) && !$actor->hasAnyRole(["super-admin", "admin"]),
            403,
            "Não pode alterar uma conta de administrador"
        );
        abort_if($target->isSuperAdmin() && !$actor->isSuperAdmin(), 403, "Não pode alterar esta conta");

        // Alterar outra conta privilegiada (email/senha) equivale a assumir o seu papel.
        abort_unless(
            $target->is($actor)
                || $actor->hasAnyRole(["super-admin", "admin"])
                || $actor->can("users.assign-roles")
                || $target->hasAnyRole(["parent", "student"]),
            403,
            "Não pode alterar esta conta"
        );
    }

    private function present(User $user): array
    {
        return [
            ...$user->only(["id", "name", "email", "phone", "is_active", "branch_id", "last_login_at", "created_at"]),
            "role" => $user->getRoleNames()->first(),
        ];
    }
}
