<?php

use Illuminate\Support\Str;

return [

    "default" => env("DB_CONNECTION", "sqlite"),

    "connections" => [

        "sqlite" => [
            "driver" => "sqlite",
            "url" => env("DATABASE_URL"),
            "database" => env("DB_DATABASE", database_path("database.sqlite")),
            "prefix" => "",
            "foreign_key_constraints" => env("DB_FOREIGN_KEYS", true),
            "busy_timeout" => 5000,
            // WAL evita uma sincronização completa do disco em cada escrita.
            "journal_mode" => env("DB_JOURNAL_MODE", "WAL"),
            "synchronous" => env("DB_SYNCHRONOUS", "NORMAL"),
        ],

        "pgsql" => [
            "driver" => "pgsql",
            "url" => env("DATABASE_URL"),
            "host" => env("DB_HOST", "127.0.0.1"),
            "port" => env("DB_PORT", "5432"),
            "database" => env("DB_DATABASE", "aulivexa"),
            "username" => env("DB_USERNAME", "postgres"),
            "password" => env("DB_PASSWORD", ""),
            "charset" => "utf8",
            "prefix" => "",
            "prefix_indexes" => true,
            "search_path" => "public",
            "sslmode" => env("DB_SSLMODE", "prefer"),
        ],

        "tenant" => [
            "driver" => "sqlite",
            "url" => env("DATABASE_URL"),
            "database" => database_path("tenant.sqlite"),
            "prefix" => "",
            "foreign_key_constraints" => env("DB_FOREIGN_KEYS", true),
        ],

    ],

    "migrations" => "migrations",

    "redis" => [

        "client" => env("REDIS_CLIENT", "phpredis"),

        "default" => [
            "url" => env("REDIS_URL"),
            "host" => env("REDIS_HOST", "127.0.0.1"),
            "password" => env("REDIS_PASSWORD"),
            "port" => env("REDIS_PORT", "6379"),
            "database" => env("REDIS_DB", "0"),
        ],

        "cache" => [
            "url" => env("REDIS_URL"),
            "host" => env("REDIS_HOST", "127.0.0.1"),
            "password" => env("REDIS_PASSWORD"),
            "port" => env("REDIS_PORT", "6379"),
            "database" => env("REDIS_CACHE_DB", "1"),
        ],

    ],

];

