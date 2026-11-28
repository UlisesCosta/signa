<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Certificado: información pública (PEM, llave pública y huella en SHA-512).
 *
 * Nunca almacena la llave privada (regla del README).
 */
class Certificado extends Model
{
    public const TIPO_ADMIN = 'admin';

    public const TIPO_USUARIO = 'usuario';

    protected $table = 'certificado';

    public $timestamps = false;

    protected $fillable = [
        'tipo',
        'emisor_id',
        'usuario_id',
        'certificado_pem',
        'llave_publica_pem',
        'huella',
        'vigente',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'vigente' => 'boolean',
            'fecha' => 'datetime',
        ];
    }

    /**
     * Administrador que emitió el certificado.
     */
    public function emisor()
    {
        return $this->belongsTo(Administrador::class, 'emisor_id');
    }

    /**
     * Usuario titular del certificado (solo cuando tipo = 'usuario').
     */
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Solicitudes que adjuntaron este certificado al firmar.
     */
    public function solicitudes()
    {
        return $this->hasMany(SolicitudEmpleo::class, 'certificado_id');
    }
}
