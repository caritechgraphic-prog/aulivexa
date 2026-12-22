<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command("inspire", function () {
    $this->comment(Str::random(10));
})->purpose("Display an inspiring quote");

