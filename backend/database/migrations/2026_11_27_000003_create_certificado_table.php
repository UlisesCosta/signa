<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificado', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo', ['admin', 'usuario']);
            $table->foreignId('emisor_id')->constrained('administrador')->cascadeOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('usuario')->cascadeOnDelete();
            $table->text('certificado_pem');
            $table->text('llave_publica_pem');
            $table->string('huella', 64);
            $table->boolean('vigente')->default(true);
            $table->timestamp('fecha')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificado');
    }
};
