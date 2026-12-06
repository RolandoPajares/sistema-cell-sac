<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configuraciones_sistema')) {
            return;
        }

        Schema::create('configuraciones_sistema', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('sede_id')->nullable()->constrained('sedes')->cascadeOnDelete();
            $table->string('grupo', 60);
            $table->string('clave', 100);
            $table->json('valor_json');
            $table->foreignId('actualizado_por_usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
            $table->dateTime('creado_en')->useCurrent();
            $table->dateTime('actualizado_en')->useCurrent();
            $table->index(['empresa_id', 'grupo', 'sede_id']);
            $table->index(['grupo', 'clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones_sistema');
    }
};
