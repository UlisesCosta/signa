<?php

namespace App\Services;

use App\Firma\TextoCanonico;
use App\Firma\VerificadorCadena;
use App\Models\SolicitudEmpleo;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudRepository;
use JsonException;

/**
 * Revisión de solicitudes de empleo (T3.5).
 *
 * Por cada solicitud responde dos verificaciones independientes:
 *   1. firma_valida: la firma corresponde a los datos y al certificado adjunto.
 *   2. cadena_valida: ese certificado fue emitido por el admin vigente.
 *
 * La firma se verifica sobre el texto canónico (TextoCanonico), la misma
 * serialización que debe usar quien firma (T4.2).
 */
class SolicitudService
{
    public function __construct(
        private readonly SolicitudRepository $solicitudes,
        private readonly AdminRepository $admins,
        private readonly VerificadorCadena $verificador,
    ) {}

    /**
     * @return list<array{id: int, usuario: string|null, datos: array, fecha: string|null, firma_valida: bool, cadena_valida: bool}>
     */
    public function listar(): array
    {
        $certificadoAdmin = $this->admins->obtenerCertificadoAdminVigente();

        return $this->solicitudes->listarSolicitudes()
            ->map(fn (SolicitudEmpleo $solicitud): array => $this->revisar($solicitud, $certificadoAdmin?->certificado_pem))
            ->all();
    }

    /**
     * @return array{id: int, usuario: string|null, datos: array, fecha: string|null, firma_valida: bool, cadena_valida: bool}
     */
    private function revisar(SolicitudEmpleo $solicitud, ?string $certificadoAdminPem): array
    {
        $certificado = $solicitud->certificado;
        $certificadoUsuarioPem = $certificado?->certificado_pem;

        return [
            'id' => $solicitud->id,
            'usuario' => $solicitud->usuario?->nombre,
            'datos' => $solicitud->datos ?? [],
            'fecha' => $solicitud->fecha?->toIso8601String(),
            'firma_valida' => $this->firmaValida($solicitud, $certificadoUsuarioPem),
            'cadena_valida' => $this->cadenaValida($certificadoUsuarioPem, $certificadoAdminPem),
        ];
    }

    private function firmaValida(SolicitudEmpleo $solicitud, ?string $certificadoUsuarioPem): bool
    {
        if ($certificadoUsuarioPem === null || $certificadoUsuarioPem === '') {
            return false;
        }

        try {
            $texto = TextoCanonico::serializar($solicitud->datos ?? []);
        } catch (JsonException) {
            return false;
        }

        return $this->verificador->verificarFirma($texto, (string) $solicitud->firma, $certificadoUsuarioPem);
    }

    private function cadenaValida(?string $certificadoUsuarioPem, ?string $certificadoAdminPem): bool
    {
        if ($certificadoUsuarioPem === null || $certificadoUsuarioPem === '') {
            return false;
        }

        if ($certificadoAdminPem === null || $certificadoAdminPem === '') {
            return false;
        }

        return $this->verificador->verificarCadena($certificadoUsuarioPem, $certificadoAdminPem);
    }
}
