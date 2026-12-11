<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Servicios\Publico\Comercio\ServicioMercadoPago;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, ServicioMercadoPago $mercadoPago): Response
    {
        $secreto = (string) config('services.mercado_pago.webhook_secret');
        abort_unless($mercadoPago->habilitado() && $secreto !== '', 503);

        $parametros = $request->query();
        $id = $parametros['data_id'] ?? $parametros['data.id'] ?? null;
        $firma = (string) $request->header('x-signature');
        $solicitud = (string) $request->header('x-request-id');

        abort_unless(($parametros['type'] ?? null) === 'order'
            && is_string($id) && preg_match('/^ORDTST[A-Z0-9]{10,100}$/iD', $id) === 1
            && preg_match('/^[A-Za-z0-9_-]{1,128}$/D', $solicitud) === 1
            && preg_match('/(?:^|,)\s*ts=(\d{10}|\d{13})(?=\s*(?:,|$))/', $firma, $marca) === 1
            && preg_match('/(?:^|,)\s*v1=([a-fA-F0-9]{64})(?=\s*(?:,|$))/', $firma, $huella) === 1, 401);

        $mensaje = 'id:'.strtolower($id).';request-id:'.$solicitud.';ts:'.$marca[1].';';
        abort_unless(hash_equals(hash_hmac('sha256', $mensaje, $secreto), strtolower($huella[1])), 401);

        $timestamp = strlen($marca[1]) === 13 ? intdiv((int) $marca[1], 1000) : (int) $marca[1];
        abort_unless(abs(now()->timestamp - $timestamp) <= 300, 401);

        $claveCache = 'mercado_pago:webhook:'.hash('sha256', strtolower($id).':'.$solicitud);
        if (Cache::has($claveCache)) {
            return response('', 200);
        }

        abort_unless($mercadoPago->disponible() && $mercadoPago->recibirNotificacion(strtoupper($id)), 503);
        Cache::put($claveCache, true, now()->addMinutes(15));

        return response('', 200);
    }
}
