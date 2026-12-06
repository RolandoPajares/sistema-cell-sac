<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('configuraciones_sistema')) {
            throw new LogicException('La migración de configuraciones_sistema debe ejecutarse antes.');
        }

        if (! Schema::hasColumn('configuraciones_sistema', 'sede_unicidad')) {
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('ALTER TABLE configuraciones_sistema ADD COLUMN sede_unicidad INTEGER GENERATED ALWAYS AS (COALESCE(sede_id, 0)) STORED');
            } else {
                DB::statement('ALTER TABLE configuraciones_sistema ADD COLUMN sede_unicidad BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(sede_id, 0)) STORED');
            }
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS configuraciones_sistema_scope_unique ON configuraciones_sistema (empresa_id, sede_unicidad, grupo, clave)');

            return;
        }

        $indexExists = DB::table('information_schema.statistics')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'configuraciones_sistema')
            ->where('INDEX_NAME', 'configuraciones_sistema_scope_unique')
            ->exists();

        if (! $indexExists) {
            DB::statement('ALTER TABLE configuraciones_sistema ADD UNIQUE INDEX configuraciones_sistema_scope_unique (empresa_id, sede_unicidad, grupo, clave)');
        }
    }

    public function down(): void
    {
        throw new LogicException('La reversión podría permitir duplicados o eliminar configuración persistida.');
    }
};
