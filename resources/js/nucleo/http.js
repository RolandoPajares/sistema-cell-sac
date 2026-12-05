/**
 * GUIA DE EXPOSICION JAVASCRIPT
 * Archivo: resources/js/nucleo/http.js
 * Este modulo contiene comportamiento de interfaz, eventos, validaciones y/o
 * comunicacion con el backend. Los comentarios explican el flujo sin cambiar la logica.
 */

/**
 * Ejecuta la operación csrfToken utilizada por el módulo JavaScript.
 *
 * @returns {*} Resultado de la operación.
 */
// Funcion: csrfToken concentra una tarea reutilizable del modulo.
const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Solicita o carga la información necesaria para la interacción.
 *
 * @param {*} url - Parámetro recibido por la función.
 *
 * @param {*} options - Parámetro recibido por la función.
 *
 * @returns {*} Resultado de la operación.
 */
// Punto común de las peticiones JSON; centraliza cabeceras, errores y lectura de la respuesta.
export async function request(url, options = {}) {
    const headers = new Headers(options.headers ?? {});

    headers.set('Accept', 'application/json');

    // Envía el token de la sesión para proteger las peticiones que modifican datos.
    // Condicional: evalua "!headers.has('X-CSRF-TOKEN')" para decidir si ejecuta el bloque siguiente.
    if (!headers.has('X-CSRF-TOKEN')) {
        headers.set('X-CSRF-TOKEN', csrfToken());
    }

    // Envía la solicitud y espera el JSON sin recargar la página completa.
    const response = await fetch(url, { ...options, headers });
    const contentType = response.headers.get('content-type') ?? '';
    const isJson = /\bapplication\/(?:[\w.-]+\+)?json\b/i.test(contentType);
    // Convierte la respuesta HTTP en un objeto JavaScript para que index.js lo procese.
    if (response.status === 204) return null;
    if (options.expectJson && !isJson) {
        throw Object.assign(new Error('El servidor devolvió un formato inesperado.'), { status: response.status });
    }
    let body;
    try {
        body = isJson ? await response.json() : await response.text();
    } catch {
        throw Object.assign(new Error('La respuesta del servidor no contiene JSON válido.'), { status: response.status });
    }

    // Condicional: evalua "!response.ok" para decidir si ejecuta el bloque siguiente.
    if (!response.ok) {
        const message = typeof body === 'object' && body?.message ? body.message : `HTTP ${response.status}`;
        throw Object.assign(new Error(message), {
            status: response.status,
            retryAfter: Number(response.headers.get('Retry-After')) || 0,
        });
    }

    return body;
}

/**
 * Ejecuta la operación get utilizada por el módulo JavaScript.
 *
 * @param {*} url - Parámetro recibido por la función.
 *
 * @param {*} options - Parámetro recibido por la función.
 *
 * @returns {*} Resultado de la operación.
 */
// Expone una solicitud GET reutilizable para los módulos que consultan la API.
export const get = (url, options = {}) => request(url, { ...options, method: 'GET' });

/**
 * Solicita o carga la información necesaria para la interacción.
 *
 * @param {*} url - Parámetro recibido por la función.
 *
 * @param {*} body - Parámetro recibido por la función.
 *
 * @param {*} options - Parámetro recibido por la función.
 *
 * @returns {*} Resultado de la operación.
 */
// Funcion: post concentra una tarea reutilizable del modulo.
export const post = (url, body, options = {}) => request(url, {
    ...options,
    method: 'POST',
    body: body instanceof FormData ? body : JSON.stringify(body),
    headers: {
        'Content-Type': 'application/json',
        ...(options.headers ?? {}),
    },
});
