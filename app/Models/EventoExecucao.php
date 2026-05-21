<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventoExecucao extends Model
{
    protected $table = 'eventos_execucao';

    public $timestamps = false;

    protected $fillable = ['saga_id', 'os_id', 'tipo', 'payload', 'criado_em'];

    protected $casts = [
        'payload' => 'array',
        'criado_em' => 'datetime',
    ];
}
