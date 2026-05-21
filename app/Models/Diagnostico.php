<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Diagnostico extends Model
{
    protected $table = 'diagnostico';

    public $timestamps = false;

    protected $fillable = [
        'fila_execucao_id',
        'os_id',
        'mecanico',
        'descricao',
        'itens_identificados',
        'realizado_em',
    ];

    protected $casts = [
        'itens_identificados' => 'array',
        'realizado_em' => 'datetime',
    ];
}
