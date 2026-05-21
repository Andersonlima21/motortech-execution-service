# MotorTech Execution Service

> Microsservico responsavel pela **fila de execucao, diagnostico e reparos** das OS.
> Banco: **PostgreSQL 16** (relacional, com `jsonb` para anexar dados semi-estruturados).
> Mensageria: **RabbitMQ**.

## Responsabilidades

- Receber comandos da Saga (`saga.execution.start`) e enfileirar OS para producao.
- Registrar diagnostico (mecanico, descricao, itens identificados).
- Registrar reparos (mecanico, inicio/fim, observacoes).
- Finalizar execucao e publicar `saga.execution.completed` para o OS Service marcar OS como FINALIZADA.
- Compensar (`saga.execution.cancel`) e publicar `saga.execution.canceled`.
- Gravar trilha de eventos em `eventos_execucao` (audit log do servico).

## Arquitetura

```mermaid
graph LR
    OS[OS Service Orchestrator] -- saga.execution.start --> RMQ((RabbitMQ))
    RMQ -- execution.commands queue --> Exec[Execution Service]
    Exec -- saga.execution.started<br/>saga.execution.completed --> RMQ
    Exec --> PG[(PostgreSQL)]
```

## Tecnologias

- PHP 8.2 + Laravel 12 (slim)
- PostgreSQL 16 (driver pdo_pgsql)
- RabbitMQ via `php-amqplib/php-amqplib`
- Pest 3 + PHPUnit 11 (BDD em `tests/Feature/FluxoCompletoExecutionTest.php`)
- Docker / Kubernetes / GitHub Actions / SonarCloud

## Endpoints

| Metodo | Rota | Descricao |
|--------|------|-----------|
| GET    | /api/health | Health (postgres + rabbitmq) |
| GET    | /api/execution/fila | Lista OS na fila (ordenada por prioridade + chegada) |
| GET    | /api/execution/{osId} | Detalhe da execucao |
| POST   | /api/execution/{osId}/diagnostico | Registra diagnostico |
| POST   | /api/execution/{osId}/reparo | Registra reparo |
| POST   | /api/execution/{osId}/finalizar | Finaliza e publica execution.completed |

## Eventos RabbitMQ

Exchange: `motortech.saga`. Queue consumida: `execution.commands`.

| Routing key (consumida) | Acao |
|-------------------------|------|
| `saga.execution.start`  | Enfileira OS |
| `saga.execution.cancel` | Compensa (cancela) |

| Routing key (publicada)   | Significado |
|---------------------------|-------------|
| `saga.execution.started`  | OS adicionada na fila |
| `saga.execution.completed`| Execucao concluida |
| `saga.execution.canceled` | Compensacao concluida |
| `saga.execution.failed`   | Falha durante execucao |

## Execucao local

```bash
cp .env.example .env
# Subir tudo via docker-compose raiz do projeto:
docker compose -f ../docker-compose.yml up -d postgres rabbitmq execution-app execution-nginx
docker exec -it execution-app php artisan key:generate
docker exec -it execution-app php artisan migrate
```

API: http://localhost:8082

### Consumer da Saga

```bash
docker exec -it execution-app php artisan rabbitmq:consume
```

## Testes

```bash
docker exec -it execution-app vendor/bin/phpunit --testdox
docker exec -it execution-app vendor/bin/phpunit --coverage-clover coverage.xml --coverage-html coverage-html
```

Cobertura alvo: **>= 80%** (verificada no CI).

## CI/CD

| Workflow | Trigger | Acao |
|----------|---------|------|
| `ci.yml` | PR / push main | Tests + coverage + Sonar + Pint (com Postgres + RabbitMQ via service containers) |
| `deploy-hml.yml` | push em `homologation` | Build -> ECR -> Deploy EKS HML |
| `deploy-prod.yml` | push em `production` | Build -> ECR -> Deploy EKS PROD |

## Modelo de dados

Tabelas:
- `fila_execucao` — OS enfileirada, com `servicos` e `insumos` em `jsonb`.
- `diagnostico` — diagnostico realizado.
- `reparo` — reparos em andamento/finalizados.
- `eventos_execucao` — append-only audit log com `payload` em `jsonb`.
