<?php

use App\Models\Catalogo\FavoritoProducto;
use App\Models\Catalogo\Producto;
use App\Models\Catalogo\ResenaProducto;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function (): void {
    config(['database.default' => 'sqlite']);
    config(['database.connections.sqlite.database' => ':memory:']);
    DB::purge('sqlite');

    Schema::create('productos', function (Blueprint $table): void {
        $table->increments('id');
        $table->string('nombre');
    });
    Schema::create('usuarios', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->string('correo')->nullable();
    });

    Schema::create('productos_favoritos', function (Blueprint $table): void {
        $table->id();
        $table->unsignedInteger('producto_id');
        $table->unsignedBigInteger('usuario_id');
        $table->timestamp('creado_en')->useCurrent();
        $table->unique(['producto_id', 'usuario_id']);
        $table->foreign('producto_id')->references('id')->on('productos')->cascadeOnDelete();
        $table->foreign('usuario_id')->references('id')->on('usuarios')->cascadeOnDelete();
    });
    Schema::create('productos_resenas', function (Blueprint $table): void {
        $table->id();
        $table->unsignedInteger('producto_id');
        $table->unsignedBigInteger('usuario_id');
        $table->unsignedTinyInteger('valoracion');
        $table->text('comentario')->nullable();
        $table->timestamp('creado_en')->useCurrent();
        $table->timestamp('actualizado_en')->useCurrent();
        $table->unique(['producto_id', 'usuario_id']);
        $table->foreign('producto_id')->references('id')->on('productos')->cascadeOnDelete();
        $table->foreign('usuario_id')->references('id')->on('usuarios')->cascadeOnDelete();
    });
    DB::statement("CREATE TRIGGER productos_resenas_valoracion_insert BEFORE INSERT ON productos_resenas FOR EACH ROW WHEN NEW.valoracion NOT BETWEEN 1 AND 5 BEGIN SELECT RAISE(ABORT, 'La valoracion debe estar entre 1 y 5'); END");
    DB::statement("CREATE TRIGGER productos_resenas_valoracion_update BEFORE UPDATE OF valoracion ON productos_resenas FOR EACH ROW WHEN NEW.valoracion NOT BETWEEN 1 AND 5 BEGIN SELECT RAISE(ABORT, 'La valoracion debe estar entre 1 y 5'); END");
});

it('rechaza favoritos y reseñas huérfanos', function (): void {
    expect(fn () => DB::table('productos_favoritos')->insert([
        'producto_id' => 999,
        'usuario_id' => 999,
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('productos_resenas')->insert([
        'producto_id' => 999,
        'usuario_id' => 999,
        'valoracion' => 5,
    ]))->toThrow(QueryException::class);
});

it('resuelve las relaciones Eloquent de favorito y reseña', function (): void {
    $productId = DB::table('productos')->insertGetId(['nombre' => 'QA']);
    $userId = DB::table('usuarios')->insertGetId(['correo' => 'qa@example.test']);
    $favoriteId = DB::table('productos_favoritos')->insertGetId([
        'producto_id' => $productId,
        'usuario_id' => $userId,
    ]);
    $reviewId = DB::table('productos_resenas')->insertGetId([
        'producto_id' => $productId,
        'usuario_id' => $userId,
        'valoracion' => 4,
    ]);

    expect(FavoritoProducto::findOrFail($favoriteId)->product->getKey())->toBe($productId)
        ->and(FavoritoProducto::findOrFail($favoriteId)->user->getKey())->toBe($userId)
        ->and(ResenaProducto::findOrFail($reviewId)->product->getKey())->toBe($productId)
        ->and(ResenaProducto::findOrFail($reviewId)->user->getKey())->toBe($userId)
        ->and(Producto::findOrFail($productId)->favorites)->toHaveCount(1)
        ->and(Producto::findOrFail($productId)->reviews)->toHaveCount(1);
});

it('elimina favoritos y reseñas en cascada al borrar producto o usuario', function (): void {
    $productId = DB::table('productos')->insertGetId(['nombre' => 'QA']);
    $userId = DB::table('usuarios')->insertGetId(['correo' => 'qa@example.test']);

    DB::table('productos_favoritos')->insert(['producto_id' => $productId, 'usuario_id' => $userId]);
    DB::table('productos_resenas')->insert(['producto_id' => $productId, 'usuario_id' => $userId, 'valoracion' => 5]);
    DB::table('productos')->where('id', $productId)->delete();

    $secondProductId = DB::table('productos')->insertGetId(['nombre' => 'QA 2']);
    DB::table('productos_favoritos')->insert(['producto_id' => $secondProductId, 'usuario_id' => $userId]);
    DB::table('productos_resenas')->insert(['producto_id' => $secondProductId, 'usuario_id' => $userId, 'valoracion' => 3]);
    DB::table('usuarios')->where('id', $userId)->delete();

    expect(DB::table('productos_favoritos')->count())->toBe(0)
        ->and(DB::table('productos_resenas')->count())->toBe(0);
});
