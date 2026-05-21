<?php

namespace App\Http\Controllers;

use App\Models\FilaExecucao;
use App\Services\ExecucaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExecucaoController extends Controller
{
    public function __construct(private readonly ExecucaoService $service) {}

    public function fila(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->service->getFila()]);
    }

    public function show(int $osId): JsonResponse
    {
        $f = FilaExecucao::where('os_id', $osId)->first();
        if (! $f) {
            return response()->json(['success' => false, 'message' => 'OS nao esta na fila de execucao'], 404);
        }

        return response()->json(['success' => true, 'data' => $f]);
    }

    public function diagnosticar(Request $request, int $osId): JsonResponse
    {
        $payload = $request->validate([
            'mecanico' => 'nullable|string',
            'descricao' => 'required|string',
            'itens_identificados' => 'nullable|array',
        ]);

        $d = $this->service->registrarDiagnostico($osId, $payload);

        return response()->json(['success' => true, 'data' => $d], 201);
    }

    public function reparar(Request $request, int $osId): JsonResponse
    {
        $payload = $request->validate([
            'mecanico' => 'nullable|string',
            'descricao' => 'required|string',
        ]);

        $r = $this->service->registrarReparo($osId, $payload);

        return response()->json(['success' => true, 'data' => $r], 201);
    }

    public function finalizar(Request $request, int $osId): JsonResponse
    {
        $payload = $request->validate(['observacoes' => 'nullable|string']);
        $f = $this->service->finalizar($osId, $payload);

        return response()->json(['success' => true, 'data' => $f]);
    }
}
