<?php

namespace Tests\Unit;

use App\Messaging\RabbitMqPublisher;
use App\Models\FilaExecucao;
use App\Services\ExecucaoService;
use Mockery;
use PHPUnit\Framework\TestCase;

class ExecucaoServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function test_status_constantes_estao_definidas(): void
    {
        $this->assertSame('AGUARDANDO', FilaExecucao::STATUS_AGUARDANDO);
        $this->assertSame('EM_DIAGNOSTICO', FilaExecucao::STATUS_EM_DIAGNOSTICO);
        $this->assertSame('EM_REPARO', FilaExecucao::STATUS_EM_REPARO);
        $this->assertSame('FINALIZADA', FilaExecucao::STATUS_FINALIZADA);
        $this->assertSame('CANCELADA', FilaExecucao::STATUS_CANCELADA);
    }

    public function test_construtor_aceita_publisher(): void
    {
        $publisher = Mockery::mock(RabbitMqPublisher::class);
        $svc = new ExecucaoService($publisher);
        $this->assertInstanceOf(ExecucaoService::class, $svc);
    }
}
