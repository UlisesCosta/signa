<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Solicitud de empleo: datos, firma y certificado adjunto en el momento de firmar.
 */
class SolicitudEmpleo extends Model
{
    protected $table = 'solicitud_empleo';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'datos',
        'firma',
        'certificado_id',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'datos' => 'array',
            'fecha' => 'datetime',
        ];
    }

    /**
     * Usuario que envió la solicitud.
     */
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Certificado que se adjuntó al firmar.
     */
    public function certificado()
    {
        return $this->belongsTo(Certificado::class, 'certificado_id');
    }
}
