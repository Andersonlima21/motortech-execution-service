<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function index(): JsonResponse
    {
        $checks = [
            'service' => 'execution-service',
            'postgres' => 'unknown',
            'rabbitmq' => 'configured',
        ];

        try {
            DB::connection('pgsql')->getPdo();
            $checks['postgres'] = 'ok';
        } catch (Throwable $e) {
            $checks['postgres'] = 'error: '.$e->getMessage();
        }

        return response()->json($checks);
    }
}
