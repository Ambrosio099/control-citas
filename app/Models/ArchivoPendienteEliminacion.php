<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchivoPendienteEliminacion extends Model
{
    protected $table = 'archivos_pendientes_eliminacion';

    protected $fillable = [
        'ruta',
        'intentos',
        'ultimo_intento_at',
    ];

    protected function casts(): array
    {
        return [
            'intentos' => 'integer',
            'ultimo_intento_at' => 'datetime',
        ];
    }
}
