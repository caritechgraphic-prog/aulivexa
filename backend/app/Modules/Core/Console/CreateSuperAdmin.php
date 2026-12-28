<?php

namespace App\Modules\Core\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = "aulivexa:admin {email} {--name=Administrador} {--password= : Se omitida, é pedida}";

    protected $description = "Cria (ou repõe a senha de) um super administrador da plataforma";

    public function handle(): int
    {
        $password = $this->option("password") ?: $this->secret("Senha (mínimo 8 caracteres)");
        $validator = Validator::make(
            ["email" => $this->argument("email"), "password" => $password],
            ["email" => "required|email", "password" => "required|string|min:8"]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(["email" => $this->argument("email")]);

        if ($user->exists && !$user->isSuperAdmin()) {
            $this->error("Este email já pertence a um utilizador de uma instituição.");

            return self::FAILURE;
        }

        $user->fill([
            "name" => $user->name ?? $this->option("name"),
            "password" => $password,
            "is_active" => true,
        ])->save();
        $user->assignRole("super-admin");
        $this->info("Super administrador {$user->email} pronto a usar.");

        return self::SUCCESS;
    }
}
