<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * CRUD genérico para recursos simples de uma instituição.
 *
 * Cada controlador concreto descreve os seus recursos em definitions() e as
 * rotas indicam qual usar através do parâmetro por omissão "resource".
 *
 * Chaves de cada definição:
 *  - model    classe Eloquent
 *  - rules    regras de validação (na edição, "required" só se aplica aos campos enviados)
 *  - with     relações carregadas nas respostas
 *  - search   colunas pesquisáveis com ?search=
 *  - filters  colunas filtráveis pela query string
 *  - order    [coluna, direção]
 *  - paginate false devolve a lista completa
 *  - prepare  fn(array $data, ?Model $model): array, antes de gravar
 *  - saved    fn(Model $model): void, depois de gravar
 *  - scope    fn(Builder $query, Request $request): void
 *  - usedBy   [classe Eloquent, coluna, descrição][] que impedem a exclusão
 */
abstract class CrudController extends Controller
{
    abstract protected function definitions(): array;

    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:200"]);
        $definition = $this->definition($request);
        $query = $this->query($definition, $request);

        if ($request->filled("search") && !empty($definition["search"])) {
            $term = "%" . Str::lower($request->query("search")) . "%";
            $query->where(function (Builder $q) use ($definition, $term) {
                foreach ($definition["search"] as $column) {
                    $q->orWhere(DB::raw("lower({$column})"), "like", $term);
                }
            });
        }

        foreach ($definition["filters"] ?? [] as $column) {
            if ($request->filled($column)) {
                $query->where($column, $request->query($column));
            }
        }

        $query->orderBy(...($definition["order"] ?? ["name", "asc"]));

        return response()->json(
            ($definition["paginate"] ?? true)
                ? $query->paginate((int) $request->query("per_page", 15))
                : $query->get()
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json($this->query($this->definition($request), $request)->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $definition = $this->definition($request);
        $model = new $definition["model"];
        $data = $this->withSlug($model, $request->validate($definition["rules"](null)));

        return response()->json($this->save($definition, $model, $data), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $definition = $this->definition($request);
        $model = $this->query($definition, $request)->findOrFail($id);
        $rules = array_map(
            fn ($rule) => is_array($rule) ? ["sometimes", ...$rule] : "sometimes|{$rule}",
            $definition["rules"]($model)
        );

        return response()->json($this->save($definition, $model, $request->validate($rules)));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $definition = $this->definition($request);
        $model = $this->query($definition, $request)->findOrFail($id);
        $uses = array_filter($definition["usedBy"] ?? [], fn ($use) => $use[0]::query()->where($use[1], $id)->exists());

        if ($uses) {
            throw ValidationException::withMessages([
                "id" => "Não é possível excluir: existem " . implode(", ", array_unique(array_column($uses, 2))) . " que usam este registro.",
            ]);
        }

        $model->delete();

        return response()->json(["message" => "Registro removido com sucesso"]);
    }

    private function definition(Request $request): array
    {
        return $this->definitions()[$request->route("resource")];
    }

    private function query(array $definition, Request $request): Builder
    {
        $query = $definition["model"]::query()->with($definition["with"] ?? []);

        if (isset($definition["scope"])) {
            $definition["scope"]($query, $request);
        }

        return $query;
    }

    private function save(array $definition, Model $model, array $data): Model
    {
        return DB::transaction(function () use ($definition, $model, $data) {
            if (isset($definition["prepare"])) {
                $data = $definition["prepare"]($data, $model->exists ? $model : null);
            }

            $model->fill($data)->save();

            if (isset($definition["saved"])) {
                $definition["saved"]($model);
            }

            return $model->refresh()->load($definition["with"] ?? []);
        });
    }

    /**
     * Gera um slug único a partir do nome quando não é enviado.
     */
    private function withSlug(Model $model, array $data): array
    {
        if (!in_array("slug", $model->getFillable(), true) || !empty($data["slug"]) || empty($data["name"])) {
            return $data;
        }

        $base = Str::limit(Str::slug($data["name"]), 80, "") ?: Str::lower(Str::random(8));
        $slug = $base;

        for ($i = 2; $model->newQuery()->where("tenant_id", TenantContext::id())->where("slug", $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return [...$data, "slug" => $slug];
    }
}
