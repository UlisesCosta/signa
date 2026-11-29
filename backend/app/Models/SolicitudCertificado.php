<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Solicitud de certificado (flujo por folio, dos pasos).
 *
 * El usuario solicita un certificado y recibe un folio. Aquí se guarda el CSR
 * (con la llave pública del titular) y sus datos, a la espera de que el admin lo
 * firme. Nunca se guarda una llave privada.
 */
class SolicitudCertificado extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_FIRMADO = 'firmado';

    protected $table = 'solicitud_certificado';

    public $timestamps = false;

    protected $fillable = [
        'folio',
        'nombre',
        'organizacion',
        'correo',
        'csr_pem',
        'estado',
        'certificado_id',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    /**
     * Certificado generado al firmar esta solicitud.
     */
    public function certificado()
    {
        return $this->belongsTo(Certificado::class, 'certificado_id');
    }
}
