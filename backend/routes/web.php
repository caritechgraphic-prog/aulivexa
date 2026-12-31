<?php

use Illuminate\Support\Facades\Route;

// O frontend é uma aplicação React separada. Se a sua versão compilada for
// copiada para public/, é servida a partir daqui.
Route::get("/{any?}", function () {
    $index = public_path("index.html");

    return is_file($index)
        ? response()->file($index, ["Cache-Control" => "no-cache"])
        : response()->json(["name" => config("app.name"), "api" => url("/api/health")]);
})->where("any", "^(?!api(/|$)).*$");
