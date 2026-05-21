<?php

uses(Tests\TestCase::class)->in('Feature');

/**
 * Helper para skipar quando Postgres nao esta disponivel (dev sem docker).
 */
function skipOnPostgresUnavailable(): void
{
    try {
        \Illuminate\Support\Facades\DB::connection('pgsql')->getPdo();
    } catch (\Throwable $e) {
        test()->markTestSkipped('PostgreSQL indisponivel: '.$e->getMessage());
    }
}
