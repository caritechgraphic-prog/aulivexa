<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Contactos comerciais mostrados na página pública. */
class ContactController extends Controller
{
    /** Valores provisórios, até o super administrador os definir. */
    private const DEFAULTS = [
        "whatsapp" => "+258 84 000 0000",
        "phone" => "+258 84 000 0000",
        "email" => "contacto@bizgest.com",
        "address" => null,
    ];

    public function show(): JsonResponse
    {
        $saved = DB::table("platform_settings")->where("key", "contact")->value("value");

        return response()->json([...self::DEFAULTS, ...($saved ? json_decode($saved, true) : [])]);
    }

    public function update(Request $request): JsonResponse
    {
        $phone = ["present", "nullable", "string", "max:25", "regex:/^\+?[0-9][0-9 ]{7,}$/"];
        $data = $request->validate([
            "whatsapp" => $phone,
            "phone" => $phone,
            "email" => "present|nullable|email|max:255",
            "address" => "present|nullable|string|max:255",
        ], ["regex" => "Use só números e espaços, com o indicativo. Exemplo: +258 84 123 4567."]);

        DB::table("platform_settings")->updateOrInsert(
            ["key" => "contact"],
            fn (bool $exists) => ["value" => json_encode($data), "updated_at" => now(), ...($exists ? [] : ["created_at" => now()])]
        );

        return $this->show();
    }
}
