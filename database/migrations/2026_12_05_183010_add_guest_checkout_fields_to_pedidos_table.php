<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pedidos')) {
            return;
        }

        if (Schema::hasColumn('pedidos', 'usuario_id')) {
            Schema::table('pedidos', function (Blueprint $table): void {
                $table->unsignedBigInteger('usuario_id')->nullable()->change();
            });
        }

        Schema::table('pedidos', function (Blueprint $table): void {
            if (! Schema::hasColumn('pedidos', 'cliente_invitado_nombre')) {
                $table->string('cliente_invitado_nombre', 160)->nullable();
            }

            if (! Schema::hasColumn('pedidos', 'cliente_invitado_correo')) {
                $table->string('cliente_invitado_correo', 160)->nullable();
            }

            if (! Schema::hasColumn('pedidos', 'cliente_invitado_telefono')) {
                $table->string('cliente_invitado_telefono', 30)->nullable();
            }

            if (! Schema::hasColumn('pedidos', 'token_acceso_publico')) {
                $table->char('token_acceso_publico', 64)->nullable()->unique();
            }

            if (! Schema::hasColumn('pedidos', 'direccion_entrega_snapshot')) {
                $table->json('direccion_entrega_snapshot')->nullable();
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('La reversión podría eliminar datos de checkout invitado.');
    }
};
