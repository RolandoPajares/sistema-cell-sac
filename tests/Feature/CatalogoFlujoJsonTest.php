<?php

use App\Models\Catalogo\Atributo;
use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\SpanishAccessFixture;

it('entrega productos y facetas paginadas para el renderizado JSON', function (): void {
    $categoria = Categoria::factory()->create(['nombre' => 'Celulares']);
    Producto::factory()->create(['categoria_id' => $categoria->id, 'categoria' => $categoria->nombre, 'nombre' => 'Alfa']);
    Producto::factory()->create(['categoria_id' => $categoria->id, 'categoria' => $categoria->nombre, 'nombre' => 'Beta']);

    $this->getJson(route('api.v1.catalog.index', ['orden' => 'nombre', 'per_page' => 1]))
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Alfa')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('filters.categories.0.name', 'Celulares')
        ->assertJsonStructure(['data' => [['detail_url', 'image_url', 'variants', 'price', 'discount', 'stock']], 'links', 'meta', 'filters']);
    $headers = $this->getJson(route('api.v1.catalog.index'))->headers->get('cache-control');
    expect($headers)->toContain('private')->toContain('no-store');
});

it('aísla favoritos y reseñas por identidad autenticada incluso con identificador enviado', function (): void {
    $producto = Producto::factory()->create();
    $primero = User::factory()->create();
    $segundo = User::factory()->create();

    $this->actingAs($primero)->postJson(route('catalog.favorite', $producto), ['usuario_id' => $segundo->id])->assertOk();
    $this->actingAs($segundo)->postJson(route('catalog.favorite', $producto), ['usuario_id' => $primero->id])->assertOk();
    $this->actingAs($primero)->postJson(route('catalog.favorite', $producto))->assertJsonPath('favorito', false);
    expect(DB::table('productos_favoritos')->where('producto_id', $producto->id)->pluck('usuario_id')->all())->toBe([$segundo->id]);

    $this->actingAs($primero)->postJson(route('catalog.review.store', $producto), ['valoracion' => 5, 'usuario_id' => $segundo->id])->assertOk();
    $this->actingAs($segundo)->postJson(route('catalog.review.store', $producto), ['valoracion' => 2, 'usuario_id' => $primero->id])->assertOk();
    $this->actingAs($primero)->postJson(route('catalog.review.store', $producto), ['valoracion' => 4, 'usuario_id' => $segundo->id])->assertOk();
    expect(DB::table('productos_resenas')->where('producto_id', $producto->id)->orderBy('usuario_id')->pluck('valoracion')->all())->toBe([4, 2]);
});

it('oculta productos de una tienda desactivada también en el detalle y las acciones', function (): void {
    $empresaId = SpanishAccessFixture::organization()['empresa_id'];
    $producto = Producto::factory()->create(['empresa_id' => $empresaId, 'activo' => true]);
    $usuario = User::factory()->create();
    DB::table('empresas')->where('id', $empresaId)->update(['activo' => false]);

    $this->get(route('catalog.show', $producto))->assertNotFound();
    $this->postJson(route('cart.add', $producto), ['cantidad' => 1])->assertNotFound();
    $this->actingAs($usuario)->postJson(route('catalog.favorite', $producto))->assertNotFound();
    $this->postJson(route('catalog.review.store', $producto), ['valoracion' => 5])->assertNotFound();
    $this->assertDatabaseCount('productos_favoritos', 0)->assertDatabaseCount('productos_resenas', 0);
});

it('rechaza reseñas JSON inválidas sin persistir cambios', function (): void {
    $producto = Producto::factory()->create();
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->postJson(route('catalog.review.store', $producto), ['valoracion' => 6])
        ->assertUnprocessable()->assertJsonValidationErrors('valoracion');
    expect(DB::table('productos_resenas')->where('producto_id', $producto->id)->count())->toBe(0);
});

it('rechaza cuerpos JSON malformados y tipos incorrectos antes de escribir', function (): void {
    $producto = Producto::factory()->create();
    $usuario = User::factory()->create();
    $this->actingAs($usuario);

    $this->call('POST', route('api.v1.me.favorites.store'), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
    ], '{')->assertBadRequest();
    $this->post(route('api.v1.me.favorites.store'), ['product_id' => $producto->id], [
        'HTTP_ACCEPT' => 'application/json',
    ])->assertStatus(415);
    $this->call('PUT', route('api.v1.me.reviews.update', $producto), [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
    ], '[]')->assertBadRequest();

    expect(DB::table('productos_favoritos')->count())->toBe(0)
        ->and(DB::table('productos_resenas')->count())->toBe(0);
});

it('conserva la semántica POST PUT DELETE e idempotencia de favoritos', function (): void {
    $producto = Producto::factory()->create();
    $usuario = User::factory()->create();

    $this->postJson(route('api.v1.me.favorites.store'), ['product_id' => $producto->id])->assertUnauthorized();
    $this->actingAs($usuario)->postJson(route('api.v1.me.favorites.store'), ['product_id' => $producto->id])
        ->assertCreated()->assertJsonPath('favorito', true)
        ->assertHeader('Location', route('api.v1.me.favorites.show', $producto));
    $this->getJson(route('api.v1.me.favorites.show', $producto))->assertOk()->assertJsonPath('favorito', true);
    $this->postJson(route('api.v1.me.favorites.store'), ['product_id' => $producto->id])->assertOk();
    expect(DB::table('productos_favoritos')->where('producto_id', $producto->id)->count())->toBe(1);

    $this->putJson(route('api.v1.me.reviews.update', $producto), ['valoracion' => 5])
        ->assertCreated()->assertHeader('Location', route('api.v1.me.reviews.update', $producto));
    $this->putJson(route('api.v1.me.reviews.update', $producto), ['valoracion' => 5])->assertOk();
    expect(DB::table('productos_resenas')->where('producto_id', $producto->id)->count())->toBe(1);

    $this->deleteJson(route('api.v1.me.favorites.destroy', $producto))->assertNoContent();
    $this->deleteJson(route('api.v1.me.favorites.destroy', $producto))->assertNoContent();
    $this->getJson(route('api.v1.me.favorites.show', $producto))->assertNotFound();
    expect(DB::table('productos_favoritos')->where('producto_id', $producto->id)->count())->toBe(0);
});

it('valida rango de precios antes de consultar la API', function (): void {
    $this->getJson(route('api.v1.catalog.index', ['min' => 100, 'max' => 50]))
        ->assertUnprocessable()->assertJsonValidationErrors('max');
    $this->getJson(route('api.v1.catalog.index', ['page' => 0]))
        ->assertUnprocessable()->assertJsonValidationErrors('page');
    $this->getJson(route('api.v1.catalog.index', ['page' => '1.5']))
        ->assertUnprocessable()->assertJsonValidationErrors('page');
    $this->getJson(route('api.v1.catalog.index', ['min' => '1.234']))
        ->assertUnprocessable()->assertJsonValidationErrors('min');
    $this->getJson(route('api.v1.catalog.index', ['max' => '1e100']))
        ->assertUnprocessable()->assertJsonValidationErrors('max');
    $this->get(route('catalog.index', ['min' => 100, 'max' => 50]))
        ->assertRedirect()->assertSessionHasErrors('max');
});

it('rechaza atributos inexistentes o inactivos antes de consultar facetas', function (): void {
    $this->getJson(route('api.v1.catalog.index', ['atributos' => [999999 => [1]]]))
        ->assertUnprocessable()->assertJsonValidationErrors('atributos');
    $attribute = Atributo::create(['nombre' => 'Oculto QA', 'tipo_dato' => 'texto', 'activo' => false]);
    $this->getJson(route('api.v1.catalog.index', ['atributos' => [$attribute->id => [1]]]))
        ->assertUnprocessable()->assertJsonValidationErrors('atributos');
});

it('sustituye el comentario omitido en PUT sin cambiar el contrato POST heredado', function (): void {
    $product = Producto::factory()->create();
    $user = User::factory()->create();
    $this->actingAs($user)->putJson(route('api.v1.me.reviews.update', $product), [
        'valoracion' => 4, 'comentario' => 'Texto inicial',
    ])->assertCreated();
    $this->putJson(route('api.v1.me.reviews.update', $product), ['valoracion' => 5])
        ->assertOk()->assertJsonPath('valoracion', 5);
    expect(DB::table('productos_resenas')->where('producto_id', $product->id)->value('comentario'))->toBeNull();

    $this->postJson(route('catalog.review.store', $product), ['valoracion' => 3])->assertOk();
    expect(DB::table('productos_resenas')->where('producto_id', $product->id)->value('comentario'))->toBeNull();
});

it('impide valoraciones fuera del rango también en la base SQLite aislada', function (): void {
    $product = Producto::factory()->create();
    $user = User::factory()->create();
    $record = ['producto_id' => $product->id, 'usuario_id' => $user->id, 'valoracion' => 6];

    expect(fn () => DB::table('productos_resenas')->insert($record))->toThrow(QueryException::class);
    expect(DB::table('productos_resenas')->where('producto_id', $product->id)->count())->toBe(0);
    $this->actingAs($user)->putJson(route('api.v1.me.reviews.update', $product), ['valoracion' => 5])
        ->assertCreated();
});

it('limita las operaciones REST a la cuenta de la sesión', function (): void {
    $producto = Producto::factory()->create();
    $primero = User::factory()->create();
    $segundo = User::factory()->create();

    $this->actingAs($primero)->postJson(route('api.v1.me.favorites.store'), ['product_id' => $producto->id])->assertCreated();
    $this->actingAs($segundo)->getJson(route('api.v1.me.favorites.show', $producto))->assertNotFound();
    $this->actingAs($primero)->getJson(route('api.v1.me.favorites.show', $producto))->assertOk();
    $this->actingAs($segundo)->deleteJson(route('api.v1.me.favorites.destroy', $producto))->assertNoContent();
    expect(DB::table('productos_favoritos')->where('producto_id', $producto->id)->pluck('usuario_id')->all())->toBe([$primero->id]);

    $this->postJson(route('api.v1.me.favorites.store'), ['product_id' => $producto->id, 'usuario_id' => $primero->id])->assertCreated();
    $this->putJson(route('api.v1.me.reviews.update', $producto), ['valoracion' => 3, 'usuario_id' => $primero->id])->assertCreated();
    expect(DB::table('productos_favoritos')->where('producto_id', $producto->id)->orderBy('usuario_id')->pluck('usuario_id')->all())->toBe([$primero->id, $segundo->id])
        ->and(DB::table('productos_resenas')->where('producto_id', $producto->id)->value('usuario_id'))->toBe($segundo->id);
});

it('vincula filtros SQL a parámetros y rechaza identificadores de ordenamiento inyectados', function (): void {
    Producto::factory()->create(['nombre' => 'Producto visible seguro']);
    Producto::factory()->create(['nombre' => 'Producto privado inactivo', 'activo' => false]);
    $before = DB::table('productos')->count();

    $this->getJson(route('api.v1.catalog.index', ['q' => "%' OR 1=1 --"]))
        ->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson(route('api.v1.catalog.index', ['orden' => 'nombre; DROP TABLE productos']))
        ->assertUnprocessable()->assertJsonValidationErrors('orden');
    $this->getJson(route('api.v1.catalog.index', ['categoria' => '1 OR 1=1']))
        ->assertUnprocessable()->assertJsonValidationErrors('categoria');
    expect(DB::table('productos')->count())->toBe($before);
});
