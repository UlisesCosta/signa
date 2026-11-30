<?php

namespace App\Repositories;

use App\Models\SolicitudCertificado;
use Illuminate\Support\Collection;

/**
 * Capa de datos de las solicitudes de certificado (flujo por folio).
 *
 * El folio es el identificador público que recibe el usuario al solicitar y con
 * el que luego descarga su certificado firmado. Solo se guarda información
 * pública (CSR con llave pública y datos del titular); nunca llaves privadas.
 */
class SolicitudCertificadoRepository
{
    /**
     * Crea una solicitud pendiente y genera su folio.
     *
     * @param  array{nombre: string, organizacion: string, correo: string, csr_pem: string}  $datos
     */
    public function crearSolicitud(array $datos): SolicitudCertificado
    {
        return SolicitudCertificado::create($datos + [
            'folio' => bin2hex(random_bytes(16)),
            'estado' => SolicitudCertificado::ESTADO_PENDIENTE,
        ]);
    }

    public function buscarPorFolio(string $folio): ?SolicitudCertificado
    {
        return SolicitudCertificado::query()->where('folio', $folio)->first();
    }

    public function obtener(int $id): ?SolicitudCertificado
    {
        return SolicitudCertificado::query()->find($id);
    }

    /**
     * Solicitudes pendientes de firma.
     *
     * Incluye también los folios que ya se firmaron pero cuyo certificado quedó
     * no vigente (el administrador rotó su llave antes de que el usuario lo
     * descargara): siguen sin gastarse y el admin debe poder firmarlos de nuevo.
     *
     * @return Collection<int, SolicitudCertificado>
     */
    public function listarPendientes(): Collection
    {
        return SolicitudCertificado::query()
            ->with('certificado')
            ->where(function ($consulta): void {
                $consulta->where('estado', SolicitudCertificado::ESTADO_PENDIENTE)
                    ->orWhere(function ($consulta): void {
                        $consulta->where('estado', SolicitudCertificado::ESTADO_FIRMADO)
                            ->whereNull('descargado_en')
                            ->whereHas('certificado', fn ($certificado) => $certificado->where('vigente', false));
                    });
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Marca la solicitud como firmada y la enlaza con su certificado.
     */
    public function marcarFirmado(SolicitudCertificado $solicitud, int $certificadoId): void
    {
        $solicitud->forceFill([
            'estado' => SolicitudCertificado::ESTADO_FIRMADO,
            'certificado_id' => $certificadoId,
        ])->save();
    }

    /**
     * Caduca el folio: registra que el certificado ya se descargó (T2.2).
     *
     * Es un UPDATE condicional (solo si todavía no se descargó), así que dos
     * descargas simultáneas no pueden ganar las dos.
     *
     * @return bool true si esta llamada consumió el folio; false si ya estaba usado.
     */
    public function marcarDescargado(SolicitudCertificado $solicitud): bool
    {
        return SolicitudCertificado::query()
            ->whereKey($solicitud->getKey())
            ->whereNull('descargado_en')
            ->update(['descargado_en' => now()]) === 1;
    }
}
