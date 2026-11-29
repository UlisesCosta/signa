<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Solicitudes de certificado (flujo por folio, dos pasos).
     *
     * El usuario solicita un certificado: se genera su par de llaves y un CSR,
     * se guarda aquí como pendiente y se le devuelve un folio. Después el admin
     * firma el CSR (T3.8) y el certificado queda listo para descargar con el folio.
     *
     * Nunca se guarda una llave privada: solo el CSR (que contiene la llave
     * pública) y los datos del titular.
     */
    public function up(): void
    {
        Schema::create('solicitud_certificado', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 64)->unique();
            $table->string('nombre');
            $table->string('organizacion');
            $table->string('correo');
            $table->text('csr_pem');
            $table->enum('estado', ['pendiente', 'firmado'])->default('pendiente');
            $table->foreignId('certificado_id')->nullable()->constrained('certificado')->nullOnDelete();
            $table->timestamp('fecha')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitud_certificado');
    }
};
