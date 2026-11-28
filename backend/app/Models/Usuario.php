<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Usuario: obtiene un certificado firmado por el administrador y firma solicitudes.
 */
class Usuario extends Model
{
    protected $table = 'usuario';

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
     * Certificados que ha tenido el usuario (regenerar deja el anterior no vigente).
     */
    public function certificados()
    {
        return $this->hasMany(Certificado::class, 'usuario_id');
    }

    /**
     * Solicitudes de empleo enviadas por el usuario.
     */
    public function solicitudes()
    {
        return $this->hasMany(SolicitudEmpleo::class, 'usuario_id');
    }
}
