<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('productos_favoritos')) {
            Schema::create('productos_favoritos', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('producto_id');
                $table->unsignedBigInteger('usuario_id');
                $table->timestamp('creado_en')->useCurrent();
                $table->unique(['producto_id', 'usuario_id']);
            });
        }

        if (! Schema::hasTable('productos_resenas')) {
            Schema::create('productos_resenas', function (Blueprint $table): void {
                $table->id();
                $table->unsignedInteger('producto_id');
                $table->unsignedBigInteger('usuario_id');
                $table->unsignedTinyInteger('valoracion');
                $table->text('comentario')->nullable();
                $table->timestamp('creado_en')->useCurrent();
                $table->timestamp('actualizado_en')->useCurrent();
                $table->unique(['producto_id', 'usuario_id']);
                $table->index(['producto_id', 'valoracion']);
            });
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE TRIGGER IF NOT EXISTS productos_resenas_valoracion_insert BEFORE INSERT ON productos_resenas FOR EACH ROW WHEN NEW.valoracion NOT BETWEEN 1 AND 5 BEGIN SELECT RAISE(ABORT, 'La valoración debe estar entre 1 y 5'); END");
            DB::statement("CREATE TRIGGER IF NOT EXISTS productos_resenas_valoracion_update BEFORE UPDATE OF valoracion ON productos_resenas FOR EACH ROW WHEN NEW.valoracion NOT BETWEEN 1 AND 5 BEGIN SELECT RAISE(ABORT, 'La valoración debe estar entre 1 y 5'); END");

            return;
        }

        $constraintExists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'productos_resenas')
            ->where('CONSTRAINT_NAME', 'productos_resenas_valoracion_rango')
            ->exists();

        if (! $constraintExists) {
            if (DB::table('productos_resenas')->where('valoracion', '<', 1)
                ->orWhere('valoracion', '>', 5)->orWhereNull('valoracion')->exists()) {
                throw new RuntimeException('Existen valoraciones fuera de 1 a 5; la migración no modificó registros.');
            }

            DB::statement('ALTER TABLE productos_resenas ADD CONSTRAINT productos_resenas_valoracion_rango CHECK (valoracion BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        throw new LogicException('La reversión podría eliminar favoritos y reseñas registradas.');
    }
};
