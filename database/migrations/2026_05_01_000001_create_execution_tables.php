<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fila_execucao', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('os_id')->unique();
            $table->string('saga_id', 64)->index();
            $table->bigInteger('orcamento_id')->nullable();
            $table->string('status', 30)->default('AGUARDANDO');
            $table->smallInteger('prioridade')->default(5);
            $table->timestamp('entrada_em')->useCurrent();
            $table->timestamp('inicio_em')->nullable();
            $table->timestamp('fim_em')->nullable();
            $table->jsonb('servicos')->nullable();
            $table->jsonb('insumos')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();
        });

        Schema::create('diagnostico', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('fila_execucao_id');
            $table->bigInteger('os_id')->index();
            $table->string('mecanico', 100)->nullable();
            $table->text('descricao');
            $table->jsonb('itens_identificados')->nullable();
            $table->timestamp('realizado_em')->useCurrent();
            $table->foreign('fila_execucao_id')->references('id')->on('fila_execucao')->cascadeOnDelete();
        });

        Schema::create('reparo', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('fila_execucao_id');
            $table->bigInteger('os_id')->index();
            $table->string('mecanico', 100)->nullable();
            $table->text('descricao');
            $table->timestamp('inicio_em')->useCurrent();
            $table->timestamp('fim_em')->nullable();
            $table->string('status', 30)->default('EM_ANDAMENTO');
            $table->foreign('fila_execucao_id')->references('id')->on('fila_execucao')->cascadeOnDelete();
        });

        Schema::create('eventos_execucao', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('saga_id', 64)->index();
            $table->bigInteger('os_id')->index();
            $table->string('tipo', 40);
            $table->jsonb('payload')->nullable();
            $table->timestamp('criado_em')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_execucao');
        Schema::dropIfExists('reparo');
        Schema::dropIfExists('diagnostico');
        Schema::dropIfExists('fila_execucao');
    }
};
