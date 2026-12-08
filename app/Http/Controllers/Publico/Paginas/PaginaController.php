<?php

namespace App\Http\Controllers\Publico\Paginas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Publico\Paginas\GuardarMensajeContactoRequest;
use App\Http\Requests\Publico\Paginas\GuardarReclamacionRequest;
use App\Mail\ConfirmacionReclamacion;
use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\Comercio\Reclamacion;
use App\Servicios\Compartidos\Catalogo\ServicioCatalogo;
use App\Servicios\Publico\Paginas\ServicioContacto;
use App\Servicios\Publico\Paginas\ServicioLibroReclamaciones;
use App\Servicios\SEO\ServicioMetadatosSeo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Define la responsabilidad de la clase PaginaController dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class PaginaController extends Controller
{
    /**
     * Inicializa la instancia con las dependencias y el estado requeridos.
     *
     * @param  mixed  $servicioContacto  Parámetro recibido por la operación.
     * @return mixed Resultado de la operación.
     */
    public function __construct(
        private readonly ServicioContacto $servicioContacto,
        private readonly ServicioLibroReclamaciones $servicioLibroReclamaciones,
        private readonly ServicioMetadatosSeo $seo,
    ) {}

    /**
     * Ejecuta la operación about definida por la clase PaginaController.
     *
     * @return View Resultado de la operación.
     */
    public function about(): View
    {
        // Devuelve la vista 'publico.paginas.nosotros' con los datos preparados por este controlador.
        return $this->paginaInformativa('publico.paginas.nosotros', 'Nosotros | Technology Cell', 'Conoce Technology Cell, nuestra atención y propuesta tecnológica local.', 'Nosotros');
    }

    /**
     * Ejecuta la operación contact definida por la clase PaginaController.
     *
     * @return Response Resultado de la operación.
     */
    public function contact(Request $request): Response
    {
        // Obtiene en $user la informacion de la solicitud o del usuario actual.
        $user = $request->user();

        // Devuelve la vista 'publico.paginas.contacto' con los datos preparados por este controlador.
        return response()->view('publico.paginas.contacto', [
            'contactDefaults' => [
                'nombre' => $user?->nombre,
                'contacto' => $user?->correo,
            ],
            ...$this->metadatosPagina('Contacto | Technology Cell', 'Ponte en contacto con Technology Cell para recibir atención sobre productos, pedidos y servicios.', 'Contacto'),
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Muestra el libro de reclamaciones informativo de la tienda.
     */
    public function claimsBook(Request $request): Response
    {
        $user = $request->user();
        $customer = $user?->customer;
        $tipoDocumento = strtoupper((string) $customer?->tipo_documento);
        $documentoAdmitido = in_array($tipoDocumento, ['DNI', 'CE'], true);

        return response()->view('publico.paginas.libro-reclamaciones', [
            'reclamacionesDisponibles' => $this->servicioLibroReclamaciones->disponible(),
            'claimsDefaults' => [
                'nombre' => $user?->nombre,
                'tipo_documento' => $documentoAdmitido ? $tipoDocumento : 'DNI',
                'documento' => $documentoAdmitido ? $customer->documento : null,
                'domicilio' => null,
                'telefono' => $customer?->telefono,
                'correo' => $user?->correo ?? $customer?->correo,
            ],
            'claimConfirmation' => $request->session()->get('reclamacion_constancia'),
            ...$this->metadatosPagina('Libro de reclamaciones | Technology Cell', 'Registra una queja o reclamo y recibe una constancia imprimible.', 'Libro de reclamaciones'),
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function storeClaim(GuardarReclamacionRequest $request): RedirectResponse
    {
        abort_unless($this->servicioLibroReclamaciones->disponible(), 503, 'El registro de reclamaciones no está disponible en este momento.');

        $reclamacion = $this->servicioLibroReclamaciones->registrar($request->validated(), $request->user()?->customer?->id);
        if ($reclamacion->correo_confirmacion_solicitado) {
            try {
                Mail::to($reclamacion->correo_electronico)->send(new ConfirmacionReclamacion($reclamacion));
                $reclamacion->update(['correo_confirmacion_enviado' => true]);
            } catch (\Throwable $exception) {
                Log::warning('No se pudo enviar el acuse de reclamación.', ['excepcion' => $exception::class]);
            }
        }

        return redirect()->route('pages.claims')->with('reclamacion_constancia', [
            'numero' => $reclamacion->codigo,
            'fecha' => $reclamacion->registrado_en?->format('d/m/Y H:i'),
            'vence' => $reclamacion->fecha_limite_respuesta?->format('d/m/Y'),
            'token' => $reclamacion->token_acceso_publico,
        ]);
    }

    public function claimReceipt(string $codigo, string $token): Response
    {
        abort_unless(Schema::hasTable('reclamaciones'), 404);

        $reclamacion = Reclamacion::query()->where('codigo', $codigo)->where('token_acceso_publico', $token)->firstOrFail();

        return response()->view('publico.paginas.reclamacion-constancia', compact('reclamacion'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Muestra la política de privacidad informativa de la tienda.
     */
    public function privacyPolicy(): View
    {
        // Devuelve la vista 'publico.paginas.politicas-privacidad' con los datos preparados por este controlador.
        return $this->paginaInformativa('publico.paginas.politicas-privacidad', 'Política de privacidad | Technology Cell', 'Conoce cómo Technology Cell protege y utiliza los datos personales.', 'Política de privacidad');
    }

    /**
     * Muestra los términos y condiciones informativos de la tienda.
     */
    public function terms(): View
    {
        // Devuelve la vista 'publico.paginas.terminos-condiciones' con los datos preparados por este controlador.
        return $this->paginaInformativa('publico.paginas.terminos-condiciones', 'Términos y condiciones | Technology Cell', 'Consulta los términos y condiciones de Technology Cell.', 'Términos y condiciones');
    }

    /**
     * Muestra las preguntas frecuentes de la tienda.
     */
    public function frequentlyAskedQuestions(): View
    {
        // Devuelve la vista 'publico.paginas.preguntas-frecuentes' con los datos preparados por este controlador.
        return $this->paginaInformativa('publico.paginas.preguntas-frecuentes', 'Preguntas frecuentes | Technology Cell', 'Resuelve tus preguntas frecuentes sobre compras y atención en Technology Cell.', 'Preguntas frecuentes');
    }

    /**
     * Genera el mapa XML de las páginas públicas y productos activos.
     */
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo.sitemap.v1', now()->addMinutes(5), function (): string {
            $entries = collect([
                ['loc' => route('home'), 'lastmod' => null],
                ['loc' => route('catalog.index'), 'lastmod' => null],
                ['loc' => route('pages.about'), 'lastmod' => null],
                ['loc' => route('pages.contact'), 'lastmod' => null],
                ['loc' => route('pages.claims'), 'lastmod' => null],
                ['loc' => route('pages.privacy'), 'lastmod' => null],
                ['loc' => route('pages.terms'), 'lastmod' => null],
                ['loc' => route('pages.faq'), 'lastmod' => null],
            ])->merge(
                Categoria::query()->where('activo', true)->whereNotNull('descripcion')->where('descripcion', '<>', '')
                    ->where(function ($query): void {
                        $query->whereNull('categorias.empresa_id')->orWhereExists(function ($companyQuery): void {
                            $companyQuery->selectRaw('1')->from('empresas')
                                ->whereColumn('empresas.id', 'categorias.empresa_id')
                                ->where('empresas.activo', true);
                        });
                    })
                    ->whereHas('products', fn ($query) => $query->active())
                    ->orderBy('id')->get(['id', 'nombre', 'creado_en'])
                    ->map(fn (Categoria $category): array => ['loc' => route('catalog.category', [$category->id, Str::slug($category->nombre)]), 'lastmod' => $category->creado_en?->format('Y-m-d')])
            )->merge(
                Producto::query()
                    ->active()
                    ->select(['id', 'creado_en'])
                    ->orderBy('id')
                    ->get()
                    ->map(fn (Producto $product): array => [
                        'loc' => route('catalog.show', $product),
                        'lastmod' => $product->creado_en?->format('Y-m-d'),
                    ])
            );

            return view('publico.seo.sitemap', ['entries' => $entries])->render();
        });

        return response($xml)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }

    public function merchantFeed(ServicioCatalogo $catalogo): Response
    {
        $xml = Cache::remember('seo.merchant-feed.v1', now()->addMinutes(5), function () use ($catalogo): string {
            $products = Producto::query()->active()->with('images')->orderBy('id')->get();
            $catalogo->agregarDisponibilidad($products, null);

            return view('publico.seo.merchant-feed', ['products' => $products])->render();
        });

        return response($xml)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }

    public function robots(): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /gestion',
            'Disallow: /admin',
            'Disallow: /cuenta',
            'Disallow: /carrito',
            'Disallow: /checkout',
            'Disallow: /api/',
            'Disallow: /asistente',
            'Disallow: /iniciar-sesion',
            'Disallow: /registrarse',
            'Disallow: /recuperar-contrasena',
            'Sitemap: '.route('seo.sitemap'),
            '',
        ]);

        return response($content)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * Ejecuta la operación sendContact definida por la clase PaginaController.
     *
     * @param  mixed  $request  Parámetro recibido por la operación.
     * @return RedirectResponse Resultado de la operación.
     */
    public function sendContact(GuardarMensajeContactoRequest $request): RedirectResponse
    {
        // Obtiene los datos validados de la solicitud antes de utilizarlos en esta operacion.
        $this->servicioContacto->registrar($request->validated());

        // Redirige al usuario usando la respuesta indicada en la instruccion siguiente.
        return back()->with('status', 'Mensaje recibido. Nos pondremos en contacto contigo.');
    }

    /**
     * @return array{metadata: array<string, mixed>, structuredData: array<string, mixed>}
     */
    private function metadatosPagina(string $title, string $description, string $name): array
    {
        $canonical = url()->current();

        return [
            'metadata' => $this->seo->paraPagina($title, $description, $canonical),
            'structuredData' => $this->seo->datosEstructuradosPagina($canonical, $name),
        ];
    }

    private function paginaInformativa(string $view, string $title, string $description, string $name): View
    {
        return view($view, $this->metadatosPagina($title, $description, $name));
    }
}
