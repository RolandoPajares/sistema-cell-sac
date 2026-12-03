<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('productos_resenas')) {
            return;
        }

        if (DB::table('productos_resenas')->where('valoracion', '<', 1)
            ->orWhere('valoracion', '>', 5)->exists()) {
            throw new RuntimeException('Existen valoraciones fuera de 1 a 5; la migración no modificó registros.');
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE TRIGGER productos_resenas_valoracion_insert BEFORE INSERT ON productos_resenas FOR EACH ROW WHEN NEW.valoracion NOT BETWEEN 1 AND 5 BEGIN SELECT RAISE(ABORT, 'La valoración debe estar entre 1 y 5'); END");
            DB::statement("CREATE TRIGGER productos_resenas_valoracion_update BEFORE UPDATE OF valoracion ON productos_resenas FOR EACH ROW WHEN NEW.valoracion NOT BETWEEN 1 AND 5 BEGIN SELECT RAISE(ABORT, 'La valoración debe estar entre 1 y 5'); END");

            return;
        }

        DB::statement('ALTER TABLE productos_resenas ADD CONSTRAINT productos_resenas_valoracion_rango CHECK (valoracion BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        if (! Schema::hasTable('productos_resenas')) {
            return;
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS productos_resenas_valoracion_insert');
            DB::statement('DROP TRIGGER IF EXISTS productos_resenas_valoracion_update');

            return;
        }

        DB::statement('ALTER TABLE productos_resenas DROP CONSTRAINT productos_resenas_valoracion_rango');
    }
};
