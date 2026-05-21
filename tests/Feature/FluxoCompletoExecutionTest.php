<?php

/**
 * BDD - Fluxo completo de Execution (Pest).
 *
 * Cenario: OS entra na fila apos confirmacao de pagamento
 *   Dado que recebi saga.execution.start
 *   Quando a OS for adicionada na fila de execucao
 *   Entao o status fica AGUARDANDO
 *   E publica saga.execution.started
 *
 * Cenario: Fluxo diagnostico -> reparo -> finalizacao
 *   Dado uma OS na fila
 *   Quando registro diagnostico, depois reparo, depois finalizar
 *   Entao status final e FINALIZADA
 *   E publica saga.execution.completed
 *
 * Cenario: Compensacao via saga.execution.cancel
 *   Dado uma OS na fila
 *   Quando recebo saga.execution.cancel
 *   Entao status fica CANCELADA
 *   E publica saga.execution.canceled
 */

use App\Messaging\RabbitMqPublisher;
use App\Models\FilaExecucao;
use App\Services\ExecucaoService;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    skipOnPostgresUnavailable();
    Artisan::call('migrate:fresh', ['--force' => true]);

    $this->publisher = Mockery::mock(RabbitMqPublisher::class);
    $this->service = new ExecucaoService($this->publisher);
});

it('inicia execucao e publica execution.started', function () {
    $this->publisher
        ->shouldReceive('publish')
        ->once()
        ->withArgs(fn ($rk) => $rk === 'saga.execution.started');

    $f = $this->service->iniciar([
        'os_id' => 201,
        'saga_id' => 'saga-exec-1',
        'orcamento_id' => 'orc_x',
        'servicos' => [['servico_id' => 1, 'quantidade' => 1]],
    ]);

    expect($f->status)->toBe(FilaExecucao::STATUS_AGUARDANDO);
    expect($f->os_id)->toBe(201);
});

it('executa fluxo diagnostico -> reparo -> finalizacao', function () {
    $this->publisher->shouldReceive('publish')->twice();

    $this->service->iniciar(['os_id' => 202, 'saga_id' => 'saga-exec-2']);

    $this->service->registrarDiagnostico(202, ['descricao' => 'Vela trocada', 'mecanico' => 'Joao']);
    expect(FilaExecucao::where('os_id', 202)->first()->status)->toBe(FilaExecucao::STATUS_EM_DIAGNOSTICO);

    $this->service->registrarReparo(202, ['descricao' => 'Troca de vela', 'mecanico' => 'Joao']);
    expect(FilaExecucao::where('os_id', 202)->first()->status)->toBe(FilaExecucao::STATUS_EM_REPARO);

    $this->service->finalizar(202, ['observacoes' => 'Tudo ok']);
    $f = FilaExecucao::where('os_id', 202)->first();
    expect($f->status)->toBe(FilaExecucao::STATUS_FINALIZADA);
    expect($f->fim_em)->not->toBeNull();
});

it('cancela execucao via compensacao da saga', function () {
    $this->publisher->shouldReceive('publish')->twice();

    $this->service->iniciar(['os_id' => 203, 'saga_id' => 'saga-exec-3']);
    $this->service->cancelar(['os_id' => 203, 'saga_id' => 'saga-exec-3']);

    expect(FilaExecucao::where('os_id', 203)->first()->status)->toBe(FilaExecucao::STATUS_CANCELADA);
});
