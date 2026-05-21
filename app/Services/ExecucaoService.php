<?php

namespace App\Services;

use App\Messaging\RabbitMqPublisher;
use App\Models\Diagnostico;
use App\Models\EventoExecucao;
use App\Models\FilaExecucao;
use App\Models\Reparo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExecucaoService
{
    public function __construct(private readonly RabbitMqPublisher $publisher) {}

    /**
     * Adiciona OS na fila e dispara saga.execution.started.
     *
     * @param array{os_id:int,saga_id:string,orcamento_id?:string,servicos?:array,insumos?:array} $payload
     */
    public function iniciar(array $payload): FilaExecucao
    {
        $fila = DB::transaction(function () use ($payload) {
            $fila = FilaExecucao::updateOrCreate(
                ['os_id' => (int) $payload['os_id']],
                [
                    'saga_id' => $payload['saga_id'],
                    'orcamento_id' => $payload['orcamento_id'] ?? null,
                    'status' => FilaExecucao::STATUS_AGUARDANDO,
                    'prioridade' => (int) ($payload['prioridade'] ?? 5),
                    'entrada_em' => now(),
                    'servicos' => $payload['servicos'] ?? [],
                    'insumos' => $payload['insumos'] ?? [],
                ]
            );

            EventoExecucao::create([
                'saga_id' => $payload['saga_id'],
                'os_id' => (int) $payload['os_id'],
                'tipo' => 'EXECUTION_QUEUED',
                'payload' => $payload,
                'criado_em' => now(),
            ]);

            return $fila;
        });

        $this->publisher->publish(
            config('messaging.rabbitmq.routing_keys.execution_started'),
            [
                'saga_id' => $payload['saga_id'],
                'os_id' => (int) $payload['os_id'],
                'fila_id' => $fila->id,
                'status' => $fila->status,
            ],
            $payload['saga_id'],
        );

        return $fila;
    }

    public function registrarDiagnostico(int $osId, array $payload): Diagnostico
    {
        $fila = FilaExecucao::where('os_id', $osId)->firstOrFail();

        $diag = DB::transaction(function () use ($fila, $payload) {
            $fila->status = FilaExecucao::STATUS_EM_DIAGNOSTICO;
            $fila->inicio_em = $fila->inicio_em ?? now();
            $fila->save();

            $diag = Diagnostico::create([
                'fila_execucao_id' => $fila->id,
                'os_id' => $fila->os_id,
                'mecanico' => $payload['mecanico'] ?? null,
                'descricao' => (string) ($payload['descricao'] ?? ''),
                'itens_identificados' => $payload['itens_identificados'] ?? [],
                'realizado_em' => now(),
            ]);

            EventoExecucao::create([
                'saga_id' => $fila->saga_id,
                'os_id' => $fila->os_id,
                'tipo' => 'DIAGNOSTICO_REGISTRADO',
                'payload' => $payload,
                'criado_em' => now(),
            ]);

            return $diag;
        });

        return $diag;
    }

    public function registrarReparo(int $osId, array $payload): Reparo
    {
        $fila = FilaExecucao::where('os_id', $osId)->firstOrFail();

        return DB::transaction(function () use ($fila, $payload) {
            $fila->status = FilaExecucao::STATUS_EM_REPARO;
            $fila->save();

            $reparo = Reparo::create([
                'fila_execucao_id' => $fila->id,
                'os_id' => $fila->os_id,
                'mecanico' => $payload['mecanico'] ?? null,
                'descricao' => (string) ($payload['descricao'] ?? ''),
                'inicio_em' => now(),
                'status' => Reparo::STATUS_EM_ANDAMENTO,
            ]);

            EventoExecucao::create([
                'saga_id' => $fila->saga_id,
                'os_id' => $fila->os_id,
                'tipo' => 'REPARO_INICIADO',
                'payload' => $payload,
                'criado_em' => now(),
            ]);

            return $reparo;
        });
    }

    public function finalizar(int $osId, array $payload = []): FilaExecucao
    {
        $fila = FilaExecucao::where('os_id', $osId)->firstOrFail();
        if ($fila->status === FilaExecucao::STATUS_FINALIZADA) {
            return $fila;
        }

        DB::transaction(function () use ($fila, $payload) {
            $fila->status = FilaExecucao::STATUS_FINALIZADA;
            $fila->fim_em = now();
            $fila->observacoes = $payload['observacoes'] ?? $fila->observacoes;
            $fila->save();

            Reparo::where('fila_execucao_id', $fila->id)
                ->where('status', Reparo::STATUS_EM_ANDAMENTO)
                ->update(['status' => Reparo::STATUS_FINALIZADO, 'fim_em' => now()]);

            EventoExecucao::create([
                'saga_id' => $fila->saga_id,
                'os_id' => $fila->os_id,
                'tipo' => 'EXECUTION_COMPLETED',
                'payload' => $payload,
                'criado_em' => now(),
            ]);
        });

        $this->publisher->publish(
            config('messaging.rabbitmq.routing_keys.execution_completed'),
            [
                'saga_id' => $fila->saga_id,
                'os_id' => $fila->os_id,
                'fila_id' => $fila->id,
                'fim_em' => optional($fila->fim_em)->toIso8601String(),
            ],
            $fila->saga_id,
        );

        return $fila->fresh();
    }

    /**
     * Compensação: cancela execução (rollback) e publica execution.canceled.
     */
    public function cancelar(array $payload): void
    {
        $osId = (int) ($payload['os_id'] ?? 0);
        $fila = FilaExecucao::where('os_id', $osId)->first();
        if (! $fila) {
            return;
        }

        DB::transaction(function () use ($fila, $payload) {
            $fila->status = FilaExecucao::STATUS_CANCELADA;
            $fila->fim_em = now();
            $fila->save();

            EventoExecucao::create([
                'saga_id' => (string) $fila->saga_id,
                'os_id' => $fila->os_id,
                'tipo' => 'EXECUTION_CANCELED',
                'payload' => $payload,
                'criado_em' => now(),
            ]);
        });

        $this->publisher->publish(
            config('messaging.rabbitmq.routing_keys.execution_canceled'),
            [
                'saga_id' => (string) $fila->saga_id,
                'os_id' => $fila->os_id,
                'fila_id' => $fila->id,
            ],
            (string) $fila->saga_id,
        );
    }

    public function getFila(): array
    {
        return FilaExecucao::whereNotIn('status', [FilaExecucao::STATUS_FINALIZADA, FilaExecucao::STATUS_CANCELADA])
            ->orderBy('prioridade')
            ->orderBy('entrada_em')
            ->get()
            ->toArray();
    }
}
