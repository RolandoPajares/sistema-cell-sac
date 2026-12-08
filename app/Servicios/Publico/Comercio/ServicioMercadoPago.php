<?php

namespace App\Servicios\Publico\Comercio;

use App\Models\Comercio\Pedido;
use App\Servicios\Compartidos\Comercio\ServicioPedidos;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use stdClass;

class ServicioMercadoPago
{
    public const CODIGO = 'mercado_pago';

    private const EMAIL_COMPRADOR_PRUEBA = 'comprador@example.com';

    public function __construct(private readonly ServicioPedidos $pedidos) {}

    public function habilitado(): bool
    {
        return (app()->environment('local', 'testing') || config('services.mercado_pago.allow_hosted_test') === true)
            && config('services.mercado_pago.enabled')
            && filled(config('services.mercado_pago.access_token'));
    }

    public function disponible(): bool
    {
        return $this->habilitado() && Schema::hasTable('intentos_pago') && Schema::hasTable('pagos');
    }

    public function prepararIntento(Pedido $pedido, int $medioPagoId): void
    {
        abort_unless((float) $pedido->total > 0, 422, 'Mercado Pago requiere un importe mayor que cero.');
        $pago = $pedido->payments()->where('medio_pago_id', $medioPagoId)
            ->where('tipo', 'cobro')->where('estado', 'pendiente')->first();
        abort_if($pago === null, 409, 'El pedido ya tiene otro pago asociado.');

        DB::table('intentos_pago')->insertOrIgnore([
            'empresa_id' => $pedido->empresa_id,
            'pedido_id' => $pedido->id,
            'medio_pago_id' => $medioPagoId,
            'pago_id' => $pago->id,
            'proveedor' => self::CODIGO,
            'clave_idempotencia' => (string) Str::uuid(),
            'estado' => 'iniciado',
            'moneda' => $pago->moneda,
            'importe' => $pago->importe,
        ]);
        abort_unless($this->intento($pedido)?->pago_id == $pago->id, 409, 'No se pudo preparar el pago.');
    }

    public function intento(Pedido $pedido): ?stdClass
    {
        return DB::table('intentos_pago')->where('proveedor', self::CODIGO)
            ->where('pedido_id', $pedido->id)->latest('id')->first();
    }

    public function abrirCheckout(Pedido $pedido, stdClass $intento): ?string
    {
        if (! $this->habilitado() || $pedido->estado === 'Cancelado' || ! $this->puedeContinuar($intento)) {
            return null;
        }

        if ($intento->referencia_externa !== null) {
            $orden = $this->consultarOrden($intento);
        } else {
            $importe = self::importe($intento->importe);
            $retorno = rtrim((string) config('app.url'), '/').route('checkout.mercado-pago.estado', $pedido, false);

            $orden = $this->solicitar('POST', 'orders', [
                'type' => 'online',
                'processing_mode' => 'manual',
                'capture_mode' => 'automatic',
                'expiration_time' => 'PT30M',
                'external_reference' => $intento->clave_idempotencia,
                'total_amount' => $importe,
                'payer' => ['email' => self::EMAIL_COMPRADOR_PRUEBA],
                'items' => [[
                    'title' => 'Pedido CELL SAC #'.$pedido->id,
                    'quantity' => 1,
                    'unit_price' => $importe,
                ]],
                'config' => ['online' => [
                    'success_url' => $retorno,
                    'pending_url' => $retorno,
                    'failure_url' => $retorno,
                    'auto_return' => 'all',
                    'retries' => ['allowed' => false],
                ]],
            ], $intento->clave_idempotencia);
        }

        if ($orden === null || ! $this->guardarResultado($intento, $orden)
            || $orden['status'] !== 'created') {
            return null;
        }

        $url = $orden['checkout_url'] ?? null;
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && parse_url($url, PHP_URL_HOST) === 'www.mercadopago.com.pe'
            && parse_url($url, PHP_URL_USER) === null && parse_url($url, PHP_URL_PORT) === null
            && str_starts_with((string) parse_url($url, PHP_URL_PATH), '/checkout/') ? $url : null;
    }

    public function puedeContinuar(stdClass $intento): bool
    {
        return $intento->estado === 'iniciado'
            || ($intento->estado === 'pendiente' && $intento->codigo_respuesta === 'created');
    }

    public function puedeRenovar(Pedido $pedido, stdClass $intento): bool
    {
        return $pedido->estado === 'Pendiente'
            && ($intento->estado === 'rechazado'
                || ($intento->estado === 'pendiente' && $intento->codigo_respuesta === 'created'
                    && preg_match('/^ORDTST[A-Z0-9]{10,100}$/D', (string) $intento->referencia_externa) === 1));
    }

    public function renovar(Pedido $pedido, stdClass $intento, ?int $usuarioId): ?stdClass
    {
        if (! $this->habilitado() || ! $this->puedeRenovar($pedido, $intento)) {
            return null;
        }

        if ($intento->estado !== 'rechazado') {
            $orden = $this->consultarOrden($intento);
            if ($orden === null || ! $this->guardarResultado($intento, $orden)) {
                return null;
            }

            if ($orden['status'] === 'created') {
                $importePagado = $orden['total_paid_amount'] ?? null;
                if (($importePagado !== null && self::importe($importePagado) !== '0.00')
                    || filled(data_get($orden, 'transactions.payments'))) {
                    return null;
                }

                $ruta = 'orders/'.rawurlencode($intento->referencia_externa).'/cancel';
                $clave = substr(hash('sha256', 'cancelar:'.$intento->clave_idempotencia), 0, 36);
                $cancelada = $this->solicitar('POST', $ruta, clave: $clave);

                if ($cancelada === null || (! $this->guardarResultado($intento, $cancelada) && ! $this->sincronizar($intento))) {
                    return null;
                }
            }
        }

        return DB::transaction(function () use ($pedido, $intento, $usuarioId): ?stdClass {
            $bloqueado = Pedido::query()->whereKey($pedido->getKey())->lockForUpdate()->firstOrFail();
            $actual = $this->intento($bloqueado);

            if ($bloqueado->estado !== 'Pendiente' || $actual?->id !== $intento->id || $actual->estado !== 'rechazado'
                || $bloqueado->payments()->whereNotIn('estado', ['rechazado', 'anulado'])->exists()) {
                return null;
            }

            $this->pedidos->registrarPagoPendiente($bloqueado, (int) $actual->medio_pago_id, $usuarioId, true);
            $this->prepararIntento($bloqueado, (int) $actual->medio_pago_id);

            return $this->intento($bloqueado);
        }, 3);
    }

    public function sincronizar(stdClass $intento): bool
    {
        if (in_array($intento->estado, ['aprobado', 'rechazado'], true) || $intento->referencia_externa === null) {
            return true;
        }

        $orden = $this->consultarOrden($intento);

        return $orden !== null && $this->guardarResultado($intento, $orden);
    }

    public function recibirNotificacion(string $id): bool
    {
        $intento = DB::table('intentos_pago')->where('proveedor', self::CODIGO)
            ->where('referencia_externa', $id)->first();

        return $intento === null || $this->sincronizar($intento);
    }

    /** @return array<string, mixed>|null */
    private function consultarOrden(stdClass $intento): ?array
    {
        return $this->solicitar('GET', 'orders/'.rawurlencode($intento->referencia_externa));
    }

    /** @param array<string, mixed> $orden */
    private function guardarResultado(stdClass $intento, array $orden): bool
    {
        $id = $orden['id'] ?? null;
        $estado = $orden['status'] ?? null;
        $importeEsperado = self::importe($intento->importe);
        if (! is_string($id) || preg_match('/^ORDTST[A-Z0-9]{10,100}$/D', $id) !== 1
            || ! is_string($estado) || preg_match('/^[a-z_]{1,40}$/D', $estado) !== 1
            || ($orden['external_reference'] ?? null) !== $intento->clave_idempotencia
            || ($orden['currency'] ?? null) !== $intento->moneda
            || $importeEsperado === null || self::importe($orden['total_amount'] ?? null) !== $importeEsperado) {
            Log::warning('Mercado Pago devolvió una orden que no coincide con el intento local.', ['intento_id' => $intento->id]);

            return false;
        }

        $pagado = self::importe($orden['total_paid_amount'] ?? null);
        $acreditado = $estado === 'processed' && ($orden['status_detail'] ?? null) === 'accredited'
            && $pagado === $importeEsperado;
        $rechazado = in_array($estado, ['canceled', 'expired', 'failed'], true)
            && ($pagado === '0.00' || ($orden['total_paid_amount'] ?? null) === null);

        return DB::transaction(function () use ($intento, $id, $estado, $acreditado, $rechazado): bool {
            $actual = DB::table('intentos_pago')->where('id', $intento->id)->lockForUpdate()->first();
            if ($actual === null || ($actual->referencia_externa !== null && $actual->referencia_externa !== $id)) {
                return false;
            }
            if (in_array($actual->estado, ['aprobado', 'rechazado'], true)) {
                return true;
            }

            if ($acreditado || $rechazado) {
                $cambios = $acreditado
                    ? ['estado' => 'registrado', 'fecha_pago' => now(), 'referencia' => $id]
                    : ['estado' => 'rechazado', 'referencia' => $id];
                $actualizados = DB::table('pagos')->where('id', $actual->pago_id)
                    ->where('pedido_id', $actual->pedido_id)->where('empresa_id', $actual->empresa_id)
                    ->where('medio_pago_id', $actual->medio_pago_id)->where('estado', 'pendiente')
                    ->where('moneda', $actual->moneda)->where('importe', $actual->importe)->update($cambios);

                if ($actualizados !== 1) {
                    Log::warning('El cobro de Mercado Pago requiere conciliación.', ['intento_id' => $actual->id]);

                    return false;
                }
            }

            DB::table('intentos_pago')->where('id', $actual->id)->update([
                'referencia_externa' => $id,
                'estado' => $acreditado ? 'aprobado' : ($rechazado ? 'rechazado' : 'pendiente'),
                'codigo_respuesta' => $estado,
                'respondido_en' => now(),
            ]);

            return true;
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>|null
     */
    private function solicitar(string $metodo, string $ruta, array $datos = [], ?string $clave = null): ?array
    {
        $solicitud = Http::baseUrl('https://api.mercadopago.com/v1')
            ->acceptJson()->asJson()->withToken((string) config('services.mercado_pago.access_token'))
            ->connectTimeout(4)->timeout(10)->withoutRedirecting();

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && blank(ini_get('curl.cainfo'))) {
            $solicitud->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }
        if ($clave !== null) {
            $solicitud->withHeaders(['X-Idempotency-Key' => $clave]);
        }

        try {
            $respuesta = $datos === [] ? $solicitud->send($metodo, $ruta) : $solicitud->post($ruta, $datos);
        } catch (ConnectionException) {
            Log::warning('No se pudo conectar con Mercado Pago.', ['metodo' => $metodo]);

            return null;
        }

        $resultado = $respuesta->json();
        if (! $respuesta->successful() || ! is_array($resultado)) {
            Log::warning('Mercado Pago no devolvió una respuesta utilizable.', ['metodo' => $metodo, 'http' => $respuesta->status()]);

            return null;
        }

        return $resultado;
    }

    private static function importe(mixed $importe): ?string
    {
        return (is_string($importe) || is_int($importe) || is_float($importe))
            && preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', (string) $importe) === 1
            ? number_format((float) $importe, 2, '.', '') : null;
    }
}
