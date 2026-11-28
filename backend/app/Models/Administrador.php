<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Administrador: autoridad certificadora del sistema.
 */
class Administrador extends Model
{
    protected $table = 'administrador';

    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'organizacion',
        'correo',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    /**
     * Certificados emitidos por este administrador (incluido el propio, autofirmado).
     */
    public function certificados()
    {
        return $this->hasMany(Certificado::class, 'emisor_id');
    }
}
