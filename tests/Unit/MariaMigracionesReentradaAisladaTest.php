<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\IsolatedMariaDatabase;
use Tests\TestCase;

uses(TestCase::class);

it('verifica tipos, preservacion y reentrada del SQL de actualizacion en MariaDB aislado', function (): void {
    $pipe = getenv('TECHNOLOGY_CELL_QA_PIPE');
    $root = getenv('TECHNOLOGY_CELL_QA_ROOT');
    $database = getenv('TECHNOLOGY_CELL_QA_DATABASE');
    if (! is_string($pipe) || ! is_string($root) || ! is_string($database)) {
        $this->markTestSkipped('Requiere una instancia MariaDB descartable para validar el SQL de actualizacion.');
    }

    $temp = realpath(sys_get_temp_dir());
    $resolvedRoot = realpath($root);
    if ($temp === false || $resolvedRoot === false
        || ! preg_match('/\Atc_ventas_[a-f0-9]{32}\z/', $pipe)
        || ! preg_match('/\Atc_ventas_laravel_[a-z0-9]+\z/', $database)
        || ! str_starts_with(strtolower($resolvedRoot), strtolower($temp.DIRECTORY_SEPARATOR.'technology_cell_ventas_pipe_'))) {
        throw new RuntimeException('La conexion indicada no es una instancia temporal autorizada.');
    }

    $pdo = new PDO('mysql:host=.;port=1;unix_socket=\\\\.\\pipe\\'.$pipe.';dbname='.$database, 'root', '', [PDO::ATTR_TIMEOUT => 1]);
    $identity = $pdo->query('SELECT @@version, @@datadir, @@skip_networking, @@socket')->fetch(PDO::FETCH_NUM);
    if ($identity[0] !== '10.4.32-MariaDB' || realpath($identity[1]) !== realpath($resolvedRoot.DIRECTORY_SEPARATOR.'datos')
        || (int) $identity[2] !== 1 || $identity[3] !== $pipe) {
        throw new RuntimeException('La identidad MariaDB no corresponde al directorio descartable.');
    }

    [$pdo, $database] = IsolatedMariaDatabase::createFresh($pdo, $resolvedRoot, $pipe);
    config(['database.default' => 'mysql', 'database.connections.mysql.database' => $database, 'database.connections.mysql.url' => null]);
    DB::purge('mysql');
    DB::connection('mysql')->setPdo($pdo)->setReadPdo($pdo);

    expect(Schema::hasColumn('ventas', 'canal'))->toBeFalse()
        ->and(Schema::hasColumn('ventas', 'observaciones'))->toBeFalse()
        ->and(Schema::hasColumn('detalles_transferencias_existencias', 'cantidad_devuelta'))->toBeFalse()
        ->and(Schema::hasColumn('detalles_transferencias_existencias', 'cantidad_conciliada'))->toBeFalse();
    $companyId = DB::table('empresas')->insertGetId(['codigo' => 'MIGRACION_QA', 'razon_social' => 'Empresa sintética QA']);
    $siteId = DB::table('sedes')->insertGetId(['empresa_id' => $companyId, 'codigo' => 'SEDE_QA', 'nombre' => 'Sede sintética QA']);
    $warehouseId = DB::table('almacenes')->insertGetId(['sede_id' => $siteId, 'codigo' => 'ALMACEN_QA', 'nombre' => 'Almacén sintético QA']);
    DB::table('ventas')->insert([
        'empresa_id' => $companyId, 'sede_id' => $siteId, 'almacen_id' => $warehouseId,
        'codigo' => 'ANTERIOR', 'total' => '12.34',
    ]);
    $saleBefore = (array) DB::table('ventas')->where('codigo', 'ANTERIOR')->sole();
    $historyBefore = DB::table('migraciones_laravel')->count();

    IsolatedMariaDatabase::applySql($pdo, $resolvedRoot, $pipe, $database, base_path('database/schema/actualizar_bd_cell.sql'));
    $saleAfter = (array) DB::table('ventas')->where('codigo', 'ANTERIOR')->sole();
    expect(array_intersect_key($saleAfter, $saleBefore))->toBe($saleBefore)
        ->and($saleAfter['canal'])->toBeNull()
        ->and($saleAfter['observaciones'])->toBeNull();
    IsolatedMariaDatabase::applySql($pdo, $resolvedRoot, $pipe, $database, base_path('database/schema/actualizar_bd_cell.sql'));

    expect((array) DB::table('ventas')->where('codigo', 'ANTERIOR')->sole())->toBe($saleAfter)
        ->and(DB::table('migraciones_laravel')->count())->toBe($historyBefore);
    $columns = DB::table('information_schema.COLUMNS')->where('TABLE_SCHEMA', $database)
        ->where(function ($query): void {
            $query->whereIn('COLUMN_NAME', ['canal', 'observaciones', 'cantidad_devuelta', 'cantidad_conciliada', 'vence_en']);
        })->get(['TABLE_NAME', 'COLUMN_NAME', 'COLUMN_TYPE', 'IS_NULLABLE', 'COLUMN_DEFAULT'])
        ->groupBy('TABLE_NAME');
    expect($columns['ventas']->firstWhere('COLUMN_NAME', 'canal')->COLUMN_TYPE)->toBe('varchar(30)')
        ->and($columns['ventas']->firstWhere('COLUMN_NAME', 'canal')->IS_NULLABLE)->toBe('YES')
        ->and($columns['ventas']->firstWhere('COLUMN_NAME', 'observaciones')->COLUMN_TYPE)->toBe('varchar(500)')
        ->and($columns['ventas']->firstWhere('COLUMN_NAME', 'observaciones')->IS_NULLABLE)->toBe('YES')
        ->and($columns['cotizaciones']->firstWhere('COLUMN_NAME', 'vence_en')->COLUMN_TYPE)->toBe('date')
        ->and($columns['detalles_transferencias_existencias']->firstWhere('COLUMN_NAME', 'cantidad_devuelta')->COLUMN_TYPE)->toBe('decimal(18,6)')
        ->and($columns['detalles_transferencias_existencias']->firstWhere('COLUMN_NAME', 'cantidad_devuelta')->IS_NULLABLE)->toBe('NO')
        ->and($columns['detalles_transferencias_existencias']->firstWhere('COLUMN_NAME', 'cantidad_conciliada')->COLUMN_TYPE)->toBe('decimal(18,6)')
        ->and($columns['detalles_transferencias_existencias']->firstWhere('COLUMN_NAME', 'cantidad_conciliada')->IS_NULLABLE)->toBe('NO')
        ->and(DB::table('information_schema.STATISTICS')->where('TABLE_SCHEMA', $database)
            ->where('INDEX_NAME', 'un_productos_favoritos_producto_usuario')->exists())->toBeTrue()
        ->and(DB::table('information_schema.STATISTICS')->where('TABLE_SCHEMA', $database)
            ->where('INDEX_NAME', 'un_productos_resenas_producto_usuario')->exists())->toBeTrue()
        ->and(DB::table('information_schema.KEY_COLUMN_USAGE')->where('CONSTRAINT_SCHEMA', $database)
            ->whereIn('CONSTRAINT_NAME', [
                'cf_productos_favoritos_producto', 'cf_productos_favoritos_usuario',
                'cf_productos_resenas_producto', 'cf_productos_resenas_usuario',
            ])->distinct('CONSTRAINT_NAME')->count('CONSTRAINT_NAME'))->toBe(4)
        ->and(DB::table('information_schema.STATISTICS')->where('TABLE_SCHEMA', $database)
            ->where('INDEX_NAME', 'configuraciones_sistema_scope_unique')->exists())->toBeTrue();
});
