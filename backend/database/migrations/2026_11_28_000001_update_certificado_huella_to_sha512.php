<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ensancha la huella del certificado a 128 caracteres (SHA-512).
     *
     * La columna se creó con 64 (SHA-256). Como el proyecto usa SHA-512 en
     * todo el criptosistema, se amplía con un ALTER para no romper a quien
     * ya haya ejecutado la migración original.
     */
    public function up(): void
    {
        Schema::table('certificado', function (Blueprint $table) {
            $table->string('huella', 128)->change();
        });
    }

    public function down(): void
    {
        Schema::table('certificado', function (Blueprint $table) {
            $table->string('huella', 64)->change();
        });
    }
};
