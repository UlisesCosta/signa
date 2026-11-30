<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Firma\FirmaElectronica;
use App\Firma\FirmaElectronicaUser;
use App\Firma\TextoCanonico;
use App\Firma\VerificadorCadena;
use App\Models\Certificado;
use App\Models\SolicitudEmpleo;
use App\Repositories\AdminRepository;
use App\Repositories\SolicitudRepository;
use App\Repositories\UsuarioRepository;
use Throwable;

/**
 * Registro de una solicitud de empleo firmada (T4.2 y T4.3).
 *
 * El usuario vuelve a subir su llave privada y su certificado, porque el sistema
 * nunca las conserva. Aquí se comprueba que el certificado sea confiable
 * (emitido por el administrador vigente y todavía vigente), que la llave
 * corresponda a ese certificado, se firma el texto canónico de los datos y se
 * guardan datos, firma y certificado.
 *
 * Una solicitud con el certificado de una llave de administrador ya rotada no se
 * guarda: la cadena de confianza se rompió y el usuario debe renovar su
 * certificado antes de poder firmar.
 */
class SolicitudEmpleoService
{
    public function __construct(
        private readonly SolicitudRepository $solicitudes,
        private readonly AdminRepository $admins,
        private readonly UsuarioRepository $usuarios,
        private readonly VerificadorCadena $verificador,
    ) {}

    /**
     * Firma y guarda la solicitud.
     *
     * @param  array<string, mixed>  $datos            Datos del formulario.
     * @param  string                $llavePrivadaPem  Llave privada del usuario (del request, en memoria).
     * @param  string                $certificadoPem   Certificado del usuario (del request).
     *
     * @throws ApiException SIN_CERT_ADMIN | CERTIFICADO_INVALIDO | CERTIFICADO_NO_EMITIDO_POR_ADMIN | CERTIFICADO_NO_VIGENTE | LLAVE_INVALIDA | ERROR_CRIPTO
     */
    public function registrar(array $datos, string $llavePrivadaPem, string $certificadoPem): SolicitudEmpleo
    {
        $this->validarDatos($datos);

        $certificadoAdmin = $this->admins->obtenerCertificadoAdminVigente();

        if ($certificadoAdmin === null) {
            throw new ApiException(
                'SIN_CERT_ADMIN',
                'Todavía no existe un certificado de administrador. El administrador debe generarlo desde su panel antes de que se puedan firmar solicitudes.',
            );
        }

        $certificado = $this->certificadoConfiable($certificadoPem, $certificadoAdmin);

        $firmante = new FirmaElectronicaUser;
        $firmante->setCertificado($certificadoPem);
        $firmante->setLlavePrivada($llavePrivadaPem);

        try {
            if (! $firmante->llaveCoincideConCertificado()) {
                throw new ApiException(
                    'LLAVE_INVALIDA',
                    'La llave privada no corresponde al certificado que subiste. Verifica que sea la llave que se descargó junto con ese certificado.',
                    422,
                );
            }

            $texto = TextoCanonico::serializar($datos);
            $firma = $firmante->firmar($texto);

            // La firma se acaba de generar con esa llave: si no verifica, el
            // problema es del entorno criptográfico, no del usuario.
            if (! $this->verificador->verificarFirma($texto, $firma, $certificadoPem)) {
                throw new ApiException(
                    'ERROR_CRIPTO',
                    'No se pudo firmar la solicitud. Intenta de nuevo; si el problema continúa, avisa al equipo.',
                    500,
                );
            }
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable) {
            throw new ApiException(
                'ERROR_CRIPTO',
                'No se pudo firmar la solicitud. Intenta de nuevo; si el problema continúa, avisa al equipo.',
                500,
            );
        } finally {
            // La llave privada del usuario no sobrevive a esta operación.
            $firmante->setLlavePrivada(null);
        }

        return $this->solicitudes->guardarSolicitud([
            'usuario_id' => $certificado->usuario_id,
            'datos' => $datos,
            'firma' => $firma,
            'certificado_id' => $certificado->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws ApiException VALIDACION
     */
    private function validarDatos(array $datos): void
    {
        foreach (['puesto', 'empresa'] as $campo) {
            $valor = $datos[$campo] ?? null;

            if (! is_string($valor) || trim($valor) === '') {
                throw new ApiException('VALIDACION', 'Completa el puesto y la empresa antes de firmar la solicitud.');
            }
        }
    }

    /**
     * Devuelve el certificado guardado del usuario, solo si sigue siendo confiable.
     *
     * Orden de los chequeos: primero que sea un certificado legible, después que
     * el sistema lo haya emitido, luego que siga vigente (la rotación de la llave
     * del administrador los invalida) y al final la cadena contra el admin actual.
     *
     * @throws ApiException CERTIFICADO_INVALIDO | CERTIFICADO_NO_EMITIDO_POR_ADMIN | CERTIFICADO_NO_VIGENTE
     */
    private function certificadoConfiable(string $certificadoPem, Certificado $certificadoAdmin): Certificado
    {
        if (openssl_x509_parse($certificadoPem) === false) {
            throw new ApiException(
                'CERTIFICADO_INVALIDO',
                'El archivo del certificado no se pudo leer. Sube el certificado en formato PEM o CRT.',
            );
        }

        $certificado = $this->usuarios->buscarCertificadoUsuarioPorHuella(
            FirmaElectronica::huellaDe($certificadoPem),
        );

        if ($certificado === null) {
            throw new ApiException(
                'CERTIFICADO_NO_EMITIDO_POR_ADMIN',
                'Ese certificado no fue emitido por el administrador de este sistema. Descarga tu certificado con tu folio y vuelve a intentarlo.',
                422,
            );
        }

        if (! $certificado->vigente) {
            throw new ApiException(
                'CERTIFICADO_NO_VIGENTE',
                'Tu certificado ya no es válido: el administrador regeneró su llave y la cadena de confianza cambió. Solicita un certificado nuevo para firmar tu solicitud.',
                422,
            );
        }

        if (! $this->verificador->verificarCadena($certificadoPem, (string) $certificadoAdmin->certificado_pem)) {
            throw new ApiException(
                'CERTIFICADO_NO_VIGENTE',
                'Tu certificado ya no es válido: el administrador regeneró su llave y la cadena de confianza cambió. Solicita un certificado nuevo para firmar tu solicitud.',
                422,
            );
        }

        return $certificado;
    }
}
