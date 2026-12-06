<?php

namespace App\Http\Controllers\Publico\Paginas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Publico\Paginas\GuardarMensajeContactoRequest;
use App\Models\Catalogo\Producto;
use App\Servicios\Publico\Paginas\ServicioContacto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
    public function __construct(private readonly ServicioContacto $servicioContacto) {}

    /**
     * Ejecuta la operación about definida por la clase PaginaController.
     *
     * @return View Resultado de la operación.
     */
    public function about(): View
    {
        // Devuelve la vista 'publico.paginas.nosotros' con los datos preparados por este controlador.
        return view('publico.paginas.nosotros');
    }

    /**
     * Ejecuta la operación contact definida por la clase PaginaController.
     *
     * @return View Resultado de la operación.
     */
    public function contact(Request $request): View
    {
        // Obtiene en $user la informacion de la solicitud o del usuario actual.
        $user = $request->user();

        // Devuelve la vista 'publico.paginas.contacto' con los datos preparados por este controlador.
        return view('publico.paginas.contacto', [
            'contactDefaults' => [
                'nombre' => $user?->nombre,
                'contacto' => $user?->correo,
            ],
        ]);
    }

    /**
     * Muestra el libro de reclamaciones informativo de la tienda.
     */
    public function claimsBook(): View
    {
        // Devuelve la vista 'publico.paginas.libro-reclamaciones' con los datos preparados por este controlador.
        return view('publico.paginas.libro-reclamaciones');
    }

    /**
     * Muestra la política de privacidad informativa de la tienda.
     */
    public function privacyPolicy(): View
    {
        // Devuelve la vista 'publico.paginas.politicas-privacidad' con los datos preparados por este controlador.
        return view('publico.paginas.politicas-privacidad');
    }

    /**
     * Muestra los términos y condiciones informativos de la tienda.
     */
    public function terms(): View
    {
        // Devuelve la vista 'publico.paginas.terminos-condiciones' con los datos preparados por este controlador.
        return view('publico.paginas.terminos-condiciones');
    }

    /**
     * Muestra las preguntas frecuentes de la tienda.
     */
    public function frequentlyAskedQuestions(): View
    {
        // Devuelve la vista 'publico.paginas.preguntas-frecuentes' con los datos preparados por este controlador.
        return view('publico.paginas.preguntas-frecuentes');
    }

    /**
     * Genera el mapa XML de las páginas públicas y productos activos.
     */
    public function sitemap(): Response
    {
        $entries = collect([
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('catalog.index'), 'lastmod' => null],
            ['loc' => route('recommendations'), 'lastmod' => null],
            ['loc' => route('pages.about'), 'lastmod' => null],
            ['loc' => route('pages.contact'), 'lastmod' => null],
            ['loc' => route('pages.claims'), 'lastmod' => null],
            ['loc' => route('pages.privacy'), 'lastmod' => null],
            ['loc' => route('pages.terms'), 'lastmod' => null],
            ['loc' => route('pages.faq'), 'lastmod' => null],
        ])->merge(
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

        return response()
            ->view('publico.seo.sitemap', ['entries' => $entries])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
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
}
