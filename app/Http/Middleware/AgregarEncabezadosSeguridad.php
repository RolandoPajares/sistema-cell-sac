<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Añade protecciones HTTP compatibles con las interfaces existentes.
 */
final class AgregarEncabezadosSeguridad
{
    /**
     * Procesa la solicitud y añade encabezados defensivos a la respuesta.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('X-Download-Options', 'noopen');
        $indexable = $request->routeIs('home', 'catalog.show', 'catalog.category', 'pages.about', 'pages.contact', 'pages.claims', 'pages.privacy', 'pages.terms', 'pages.faq')
            || ($request->routeIs('catalog.index') && $request->query->all() === []);

        if (! $indexable && ! $response->headers->has('X-Robots-Tag')) {
            $response->headers->set('X-Robots-Tag', 'noindex, follow');
        }

        $contentSecurityPolicy = (string) config('security.content_security_policy', '');
        if ($contentSecurityPolicy !== '') {
            $header = config('security.content_security_policy_report_only', false)
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            $response->headers->set($header, $contentSecurityPolicy);
        }

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
