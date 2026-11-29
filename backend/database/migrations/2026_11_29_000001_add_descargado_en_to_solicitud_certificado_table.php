<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Caducidad del folio (T2.2): fecha en que se descargó el certificado.
     *
     * NULL = el folio sigue vigente; con fecha = ya se usó y no se puede reutilizar.
     * Se usa una columna aparte (y no un tercer valor del enum `estado`) para
     * conservar "firmado" como estado de la firma y evitar ALTER de ENUM, que
     * se comporta distinto en MySQL y en SQLite (pruebas).
     */
    public function up(): void
    {
        Schema::table('solicitud_certificado', function (Blueprint $table) {
            $table->timestamp('descargado_en')->nullable()->after('certificado_id');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_certificado', function (Blueprint $table) {
            $table->dropColumn('descargado_en');
        });
    }
};
