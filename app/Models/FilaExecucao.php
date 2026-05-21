<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FilaExecucao extends Model
{
    protected $table = 'fila_execucao';

    protected $fillable = [
        'os_id',
        'saga_id',
        'orcamento_id',
        'status',
        'prioridade',
        'entrada_em',
        'inicio_em',
        'fim_em',
        'servicos',
        'insumos',
        'observacoes',
    ];

    protected $casts = [
        'servicos' => 'array',
        'insumos' => 'array',
        'entrada_em' => 'datetime',
        'inicio_em' => 'datetime',
        'fim_em' => 'datetime',
    ];

    public const STATUS_AGUARDANDO = 'AGUARDANDO';
    public const STATUS_EM_DIAGNOSTICO = 'EM_DIAGNOSTICO';
    public const STATUS_EM_REPARO = 'EM_REPARO';
    public const STATUS_FINALIZADA = 'FINALIZADA';
    public const STATUS_CANCELADA = 'CANCELADA';
}
