<?php

namespace App\Console\Commands;

use App\Messaging\RabbitMqConsumer;
use App\Services\ExecucaoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ConsumeExecutionCommands extends Command
{
    protected $signature = 'rabbitmq:consume {--queue=execution.commands}';

    protected $description = 'Consome comandos da Saga (execution.commands) e gerencia a fila de execucao.';

    public function handle(ExecucaoService $service): int
    {
        $queue = (string) $this->option('queue');
        $consumer = new RabbitMqConsumer(config('messaging.rabbitmq'));

        $this->info("Consumindo fila {$queue}...");

        $consumer->consume($queue, function (string $routingKey, array $payload) use ($service): void {
            Log::info('execution command', ['routing_key' => $routingKey, 'payload' => $payload]);

            match ($routingKey) {
                'saga.execution.start' => $service->iniciar($payload),
                'saga.execution.cancel' => $service->cancelar($payload),
                default => Log::warning('Routing key ignorada', ['rk' => $routingKey]),
            };
        });

        return self::SUCCESS;
    }
}
