<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reparo extends Model
{
    protected $table = 'reparo';

    public $timestamps = false;

    protected $fillable = [
        'fila_execucao_id',
        'os_id',
        'mecanico',
        'descricao',
        'inicio_em',
        'fim_em',
        'status',
    ];

    protected $casts = [
        'inicio_em' => 'datetime',
        'fim_em' => 'datetime',
    ];

    public const STATUS_EM_ANDAMENTO = 'EM_ANDAMENTO';
    public const STATUS_FINALIZADO = 'FINALIZADO';
}
