<?php

namespace App\Servicios\Inteligente;

use App\Models\Catalogo\Producto;
use App\Servicios\Compartidos\Catalogo\ServicioCatalogo;
use App\Servicios\Inteligente\Comprador\ServicioRecomendaciones;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class ServicioBusquedaAsistente
{
    private const POR_PAGINA = 4;

    private const VOCABULARIO = [
        'celular', 'celulares', 'telefono', 'telefonos', 'compara', 'comparar', 'busco',
        'presupuesto', 'hasta', 'soles', 'camara', 'bateria', 'juegos', 'recomiendame', 'economico',
    ];

    private const PRESUPUESTO = '~(?:s\s*/\.?\s*|presupuesto(?:\s+es)?(?:\s+de)?\s+|hasta\s+|(?:menor(?:es)?\s+a|menos de|maximo|sube a|subo a|baja a|bajo a|tengo|puedo gastar|cuento con)\s+)(\d+(?:[.,]\d+)*)|(\d+(?:[.,]\d+)*)\s*(?:soles|pen)\b~u';

    public function __construct(private readonly ServicioCatalogo $catalogo, private readonly ServicioRecomendaciones $recomendaciones) {}

    /**
     * @param  array<string,mixed>  $anterior  Criterios guardados por el servidor.
     * @return array{productos:Collection<int, Producto>,criterios:array<string,mixed>,tipo:string,hay_mas:bool,comparacion?:array{presupuesto:?float,recomendado_id:?int}}
     */
    public function buscar(string $pregunta, array $anterior, ?string $intencion): array
    {
        $texto = trim(Str::lower(Str::ascii($pregunta)), " \t\n¿?¡!.");
        $texto = (string) preg_replace('/\bcelu\b/', 'celular', $texto);
        $texto = (string) preg_replace_callback('/\b[a-z]{4,}\b/', function (array $fragmento): string {
            $palabra = $fragmento[0];
            if (in_array($palabra, self::VOCABULARIO, true)) {
                return $palabra;
            }

            $correcciones = array_filter(self::VOCABULARIO, fn (string $opcion): bool => $this->distancia($palabra, $opcion) === 1);

            return count($correcciones) === 1 ? reset($correcciones) : $palabra;
        }, $texto);
        $texto = (string) preg_replace(
            '/\b(celular(?:es)?|telefonos?|moviles?|smartphones?)\s+(?:(?:con|de|por|a)\s+){1,2}(\d+(?:[.,]\d+)*)(?![.,]\d|\s*(?:gb|tb|mb|mah|hz|mp|mil)\b)(?=\s|$|[,;.!?])/',
            '$1 hasta s/ $2',
            $texto,
        );
        $tope = $this->presupuesto($texto);
        if ($tope === null && isset($anterior['comparados'])
            && preg_match('/\A(?:(?:tengo|puedo gastar)\s+)?(\d+(?:[.,]\d+)*)\z/', $texto, $cantidad) === 1) {
            $tope = $this->presupuesto('s/ '.$cantidad[1]);
        }
        $comparar = preg_match('/\b(?:compara|comparame|comparar|comparacion|vs|versus|frente a)\b/', $texto) === 1;
        $actualizarComparacion = isset($anterior['comparados']) && $tope !== null
            && preg_match('/^(?:y si |y |ahora )?(?:mi |tengo |con |puedo gastar |subo a |bajo a )?(?:presupuesto\b|hasta\b|s\s*\/|\d)/', $texto) === 1;
        if ($comparar || $actualizarComparacion) {
            return $this->comparar($texto, $anterior, $tope, $actualizarComparacion && ! $comparar);
        }
        $posicion = $this->posicion($texto);
        $recomendar = preg_match('/^(?:y )?cual (?:(?:me )?recomiendas|eliges|es mejor|es el mejor)(?: de (?:estos|esos))?$/', $texto) === 1;
        $posicion ??= $recomendar ? 0 : null;
        if ($posicion !== null) {
            $id = $anterior['resultados'][$posicion] ?? null;
            $productos = $id === null ? collect() : $this->catalogo->query([])->with('variants.images')->whereKey($id)->get();
            $this->cargarDisponibilidad($productos);

            return ['productos' => $productos, 'criterios' => $anterior, 'tipo' => $recomendar ? 'recomendacion' : 'seleccion', 'hay_mas' => false];
        }

        $marca = $this->reconocerMarca($texto);
        $barato = preg_match('/\b(?:barat\w*|economic\w*|menor precio)\b/', $texto) === 1;
        $mas = preg_match('/\b(?:mas opciones|mas resultados|muestra mas|dame mas|otr[ao]s?(?: opciones| equipos| celulares)?|siguiente pagina)\b/', $texto) === 1;
        $stock = preg_match('/\b(?:con stock|en stock|disponibles?|que tengas)\b/', $texto) === 1;
        $sinTope = preg_match('/\b(?:sin (?:limite|presupuesto|tope)|quita el presupuesto)\b/', $texto) === 1;
        $uso = match (true) {
            preg_match('/gaming|juego|jugar|free fire|roblox|minecraft/', $texto) === 1 => 'gaming',
            preg_match('/camara|fotograf|\bfotos?\b|\bgrabar\b/', $texto) === 1 => 'camera',
            preg_match('/estudi|universidad|clases/', $texto) === 1 => 'study',
            preg_match('/trabaj|oficina/', $texto) === 1 => 'work',
            preg_match('/redes sociales|instagram/', $texto) === 1 => 'social',
            default => null,
        };
        $bateria = preg_match('/bateria|autonomia|dure todo el dia|dure toda la jornada/', $texto) === 1;
        $esCelular = preg_match('/\b(?:celular(?:es)?|telefonos?|moviles?|smartphones?)\b/', $texto) === 1;
        $modelo = $this->textoDeBusqueda($texto, $marca);
        if (($uso !== null || $bateria) && $marca === null && preg_match('/\d/', $modelo ?? '') !== 1) {
            $modelo = null;
        }
        $soloMarca = $marca !== null && $modelo === null;
        $seguimiento = $anterior !== [] && (
            preg_match('/^(?:y\b|pero\b|ahora\b|solo\b|de esos\b)/', $texto) === 1
            || $barato || $mas || $stock || $sinTope || $soloMarca || ($tope !== null && $modelo === null && ! $esCelular)
            || ($modelo === null && ! $esCelular && ($uso !== null || $bateria))
        );

        $criterios = $seguimiento ? $anterior : [];
        unset($criterios['comparados']);
        if (! $seguimiento && $marca === null && ($modelo === null || preg_match('/\b(?:aguante|dure|lejos del cargador)\b/', $texto) === 1)) {
            $uso ??= in_array($intencion, ['gaming', 'camera', 'study', 'work', 'social'], true) ? $intencion : null;
            $bateria = $bateria || $intencion === 'battery';
            if ($uso !== null || $bateria) {
                $modelo = null;
            }
        }

        if ($marca !== null) {
            $criterios['marca'] = $marca;
            unset($criterios['q']);
        }
        if ($modelo !== null) {
            $criterios['q'] = $modelo;
        }
        if ($esCelular || $uso !== null || $bateria || ($criterios === [] && ($tope !== null || $barato))) {
            $criterios['celulares'] = true;
        }
        if ($uso !== null) {
            $criterios['uso'] = $uso;
        }
        if ($bateria) {
            $criterios['prioridad'] = 'bateria';
        }
        if (($uso !== null || $bateria) && ! $barato) {
            unset($criterios['orden']);
        }
        if ($sinTope) {
            unset($criterios['max']);
        } elseif ($tope !== null) {
            $criterios['max'] = $tope;
        }
        if ($barato) {
            $criterios['orden'] = 'precio_asc';
        }
        if ($stock) {
            $criterios['stock'] = true;
        }
        if ($criterios === []) {
            return ['productos' => collect(), 'criterios' => [], 'tipo' => 'ayuda', 'hay_mas' => false];
        }

        $avanzar = $mas && $seguimiento && $marca === null && $tope === null && ! $barato && ! $stock;
        $pagina = $avanzar ? min(49, (int) ($anterior['pagina'] ?? 0) + 1) : 0;
        [$consulta, $aproximada] = $this->consultaPorNombre($criterios);
        $consulta->with('variants.images');

        $ordenarPorUso = empty($criterios['orden']) && (isset($criterios['uso']) || isset($criterios['prioridad']));
        if ($ordenarPorUso) {
            $consulta->with('features', 'perfilInteligencia');
        }

        $offset = $pagina * self::POR_PAGINA;
        if ($ordenarPorUso || ($criterios['stock'] ?? false)) {
            $productos = $consulta->get();
            $this->cargarDisponibilidad($productos);
            if ($criterios['stock'] ?? false) {
                $productos = $productos->filter(fn (Producto $producto): bool => $producto->existencias_disponibles > 0);
            }
            if ($ordenarPorUso) {
                $productos = $this->recomendaciones->ordenar($productos, $criterios);
            }
            $productos = $productos->slice($offset, self::POR_PAGINA + 1);
        } else {
            $productos = $consulta->offset($offset)->limit(self::POR_PAGINA + 1)->get();
            $this->cargarDisponibilidad($productos);
        }

        $hayMas = $productos->count() > self::POR_PAGINA;
        $productos = $productos->take(self::POR_PAGINA)->values();
        if (! $avanzar || $productos->isNotEmpty()) {
            $criterios['resultados'] = $productos->pluck('id')->all();
            $criterios['pagina'] = $pagina;
        }

        return ['productos' => $productos, 'criterios' => $criterios, 'tipo' => $avanzar ? 'mas' : 'lista', 'hay_mas' => $hayMas, 'coincidencia_aproximada' => $aproximada];
    }

    /**
     * @param  array<string,mixed>  $criterios
     * @return array{Builder<Producto>,bool}
     */
    private function consultaPorNombre(array $criterios): array
    {
        $consulta = $this->consultaCatalogo($criterios);
        $nombre = $criterios['q'] ?? null;
        if ($nombre === null || $consulta->exists()) {
            return [$consulta, false];
        }

        unset($criterios['q']);
        $base = $this->consultaCatalogo($criterios);
        $terminos = preg_split('/[^a-z0-9]+/', $nombre, -1, PREG_SPLIT_NO_EMPTY);
        if ($terminos === [] || count($terminos) > 6) {
            return [$consulta, false];
        }

        $candidatos = (clone $base)->without(['category', 'images', 'variants'])->reorder()
            ->select(['productos.id', 'productos.nombre', 'productos.marca'])
            ->lazyById(250, 'productos.id', 'id');
        $mejorDistancia = PHP_INT_MAX;
        $ids = [];
        foreach ($candidatos as $producto) {
            $palabras = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($producto->nombre.' '.$producto->marca)), -1, PREG_SPLIT_NO_EMPTY);
            if ($palabras === []) {
                continue;
            }

            $distancia = 0;
            foreach ($terminos as $termino) {
                $distancia += min(array_map(fn (string $palabra): int => $this->distancia($termino, $palabra), $palabras));
            }
            if ($distancia >= 100 || $distancia > $mejorDistancia) {
                continue;
            }
            if ($distancia < $mejorDistancia) {
                $mejorDistancia = $distancia;
                $ids = [];
            }
            $ids[] = (int) $producto->getKey();
        }

        return $ids === [] ? [$consulta, false] : [$base->whereIntegerInRaw('productos.id', $ids), true];
    }

    /** @param  array<string,mixed>  $criterios
     * @return Builder<Producto>
     */
    private function consultaCatalogo(array $criterios): Builder
    {
        return $this->catalogo->query($criterios)->when(
            $criterios['celulares'] ?? false,
            fn (Builder $consulta) => $consulta->whereHas('category', fn (Builder $categoria) => $categoria->whereRaw('LOWER(nombre) = ?', ['celulares'])),
        );
    }

    private function distancia(string $termino, string $palabra): int
    {
        if ($termino === $palabra) {
            return 0;
        }
        if (min(strlen($termino), strlen($palabra)) < 4 || preg_match('/\d/', $termino.$palabra) === 1) {
            return 100;
        }

        $distancia = levenshtein($termino, $palabra);
        if ($distancia === 2 && strlen($termino) === strlen($palabra)) {
            $primeraDiferencia = strspn($termino ^ $palabra, "\0");
            $parejaInvertida = strrev(substr($termino, $primeraDiferencia, 2));
            if (substr_replace($termino, $parejaInvertida, $primeraDiferencia, 2) === $palabra) {
                return 1;
            }
        }

        return $distancia === 1 || ($distancia === 2 && min(strlen($termino), strlen($palabra)) >= 7) ? $distancia : 100;
    }

    /**
     * @param  array<string, mixed>  $anterior
     * @return array{productos:Collection<int, Producto>,criterios:array<string,mixed>,tipo:string,hay_mas:bool,comparacion?:array{presupuesto:?float,recomendado_id:?int}}
     */
    private function comparar(string $texto, array $anterior, ?float $tope, bool $repetir): array
    {
        $presupuesto = $tope ?? ($anterior['max'] ?? null);
        $ids = $repetir ? $anterior['comparados'] : $this->resolverPar($texto, $anterior['resultados'] ?? []);
        $criterios = $anterior;
        if ($presupuesto !== null) {
            $criterios['max'] = $presupuesto;
        }
        $productos = $ids === [] ? collect() : $this->catalogo->query([])->with('variants.images')
            ->whereKey($ids)->get()->sortBy(fn (Producto $producto): int => array_search($producto->id, $ids, true))->values();
        $this->cargarDisponibilidad($productos);
        if ($productos->count() !== 2) {
            return ['productos' => $productos, 'criterios' => $criterios, 'tipo' => 'comparacion_incompleta', 'hay_mas' => false];
        }

        $recomendado = $presupuesto === null ? null : $productos
            ->filter(fn (Producto $producto): bool => (float) $producto->effective_price <= $presupuesto)
            ->sortBy(fn (Producto $producto): array => [$producto->existencias_disponibles < 1, (float) $producto->effective_price])
            ->first();
        $criterios['resultados'] = $productos->pluck('id')->all();
        $criterios['comparados'] = $criterios['resultados'];

        return [
            'productos' => $productos, 'criterios' => $criterios, 'tipo' => 'comparacion', 'hay_mas' => false,
            'comparacion' => ['presupuesto' => $presupuesto, 'recomendado_id' => $recomendado?->id],
        ];
    }

    /** @param  array<int,int>  $ultimos
     * @return array<int,int>
     */
    private function resolverPar(string $texto, array $ultimos): array
    {
        $nombres = preg_replace('/\b(?:con |y con |mi |un )*presupuesto\b.*$/', '', $texto);
        $nombres = (string) preg_replace(self::PRESUPUESTO, '', (string) $nombres);
        $nombres = (string) preg_replace('/^.*?\b(?:comparame|compara|comparar|comparacion)\b\s*(?:entre\s+)?/', '', $nombres);
        $nombres = trim((string) preg_replace('/\b(?:con|hasta|tengo|por)\s*$/', '', trim($nombres, ' ,.;')), ' ,.;');
        if (preg_match('/^(?:estos|esos|los) dos(?: celulares| equipos)?$/', $nombres) === 1) {
            return array_slice($ultimos, 0, 2);
        }

        $partes = preg_split('/\s+(?:vs\.?|versus|frente a|con|y)\s+/u', $nombres, 2);
        if (count($partes) !== 2) {
            return [];
        }

        $ids = [];
        foreach ($partes as $parte) {
            $posicion = $this->posicion($parte);
            $id = $posicion === null ? $this->resolverCelular($parte) : ($ultimos[$posicion] ?? null);
            if ($id !== null && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function resolverCelular(string $modelo): ?int
    {
        $marca = $this->reconocerMarca($modelo);
        $nombre = $this->textoDeBusqueda($modelo, $marca);
        if ($nombre === null) {
            return null;
        }

        [$consulta] = $this->consultaPorNombre(['q' => $nombre, 'marca' => $marca, 'celulares' => true]);
        $opciones = $consulta->limit(8)->get();
        if ($opciones->count() === 1) {
            return (int) $opciones->first()->id;
        }

        $exactas = $opciones->filter(fn (Producto $producto): bool => $this->textoDeBusqueda(Str::lower(Str::ascii($producto->nombre)), $marca) === $nombre);

        return $exactas->count() === 1 ? (int) $exactas->first()->id : null;
    }

    private function reconocerMarca(string $texto): ?string
    {
        $marcas = Producto::query()->active()->whereNotNull('marca')->distinct()->pluck('marca');
        foreach ($marcas->sortByDesc(fn (string $marca): int => strlen($marca)) as $marca) {
            $nombre = trim(Str::lower(Str::ascii($marca)));
            if ($nombre !== '' && preg_match('/(?<![a-z0-9])'.preg_quote($nombre, '/').'(?![a-z0-9])/', $texto) === 1) {
                return $marca;
            }
        }

        return null;
    }

    private function presupuesto(string $texto): ?float
    {
        if (preg_match(self::PRESUPUESTO, $texto, $coincidencias) !== 1) {
            return null;
        }

        $cantidad = preg_replace('/[.,](?=\d{3}(?:\D|$))/', '', $coincidencias[1] !== '' ? $coincidencias[1] : $coincidencias[2]);

        return min(9999999, (float) str_replace(',', '.', (string) $cantidad));
    }

    private function textoDeBusqueda(string $texto, ?string $marca): ?string
    {
        $texto = (string) preg_replace(self::PRESUPUESTO, '', $texto);
        $texto = (string) preg_split('/\b(?:para|con buena|con buen|con stock|en stock|disponibles?)\b/', $texto, 2)[0];
        $texto = (string) preg_replace('/\b(?:y|pero|ahora|quiero|busco|tienes|tienen|muestra|muestrame|ver|dame|recomiendame|recomienda|recomendaciones|necesito|precio|precios|hola|buenas|gracias|favor|un|una|uno|unos|unas|el|la|los|las|de|del|con|que|me|por|marca|solo|solamente|celular(?:es)?|telefonos?|moviles?|smartphones?|mas|muy|barat\w*|economic\w*|opciones|resultados|otr[ao]s?|siguiente|pagina|presupuesto|limite|quita|tope|sin|stock|hasta|menor|menos|maximo|sube|baja|a|cuanto|cuesta|cuestan|soles|pen)\b/', ' ', $texto);
        $texto = trim(Str::squish($texto), ' ,.:?');
        if ($marca !== null) {
            $texto = trim((string) preg_replace('/^'.preg_quote(Str::lower(Str::ascii($marca)), '/').'(?:\s+|$)/', '', $texto));
        }
        if ($texto === '') {
            return null;
        }

        return Str::limit($texto, 80, '');
    }

    private function posicion(string $texto): ?int
    {
        return match (true) {
            preg_match('/\bprimer[oa]?\b/', $texto) === 1 => 0,
            preg_match('/\bsegund[oa]\b/', $texto) === 1 => 1,
            preg_match('/\btercer[oa]?\b/', $texto) === 1 => 2,
            preg_match('/\bcuart[oa]\b/', $texto) === 1 => 3,
            default => null,
        };
    }

    /** @param Collection<int, Producto> $productos */
    private function cargarDisponibilidad(Collection $productos): void
    {
        if ($productos->isNotEmpty() && Schema::hasTable('existencias_almacen')
            && Schema::hasTable('variantes_productos') && Schema::hasTable('dispositivos')) {
            $this->catalogo->agregarDisponibilidad($productos, null);
            $this->catalogo->agregarDisponibilidadVariantes($productos->flatMap(fn (Producto $producto) => $producto->variants->where('activo', true)));
            foreach ($productos as $producto) {
                $producto->existencias_disponibles = max(
                    (int) $producto->existencias_disponibles,
                    (int) $producto->variants->where('activo', true)->max('existencias_disponibles'),
                );
            }
        }
    }
}
