# Cómo activar MD Assistant (IA con Gemini)

## 1. Configurar el `.env`

```env
GEMINI_API_KEY=tu_clave            # se crea gratis en https://aistudio.google.com/apikey
GEMINI_MODEL=gemini-3.8-flash
IA_HABILITADA=true
IA_PUBLICA_HABILITADA=true
IA_PRIVADA_HABILITADA=true
IA_DATOS_CONFIDENCIALES=false      # en true se mandan pedidos/ventas del usuario a Gemini
```

No hace falta `GEMINI_ENDPOINT`: se arma solo con `GEMINI_BASE_URL` y `GEMINI_MODEL`.

Después de cambiar el `.env`:

```bash
php artisan config:clear
npm run build        # o npm run dev, para compilar resources/js/inteligente/asistente/chat.js
```

## 2. Probar la conexión

```bash
php artisan technology-cell:probar-ia
```

| Resultado | Qué significa |
|---|---|
| `La IA esta apagada` | `IA_HABILITADA` no está en `true` o falta `config:clear`. |
| `Falta GEMINI_API_KEY` | La clave está vacía. |
| `HTTP 400` | Datos inválidos. |
| `HTTP 404` | El modelo ya no existe para tu clave (pasó con `gemini-2.5-flash`): usar `gemini-3.8-flash`. |
| `HTTP 403` | La clave no tiene permiso o está mal copiada. |
| `HTTP 429` | Se acabó la cuota gratuita por ahora; esperar o usar otra clave. |
| `Gemini respondio: OK` | Todo listo. |

## 3. Cómo funciona

1. `resources/js/inteligente/asistente/chat.js` envía la consulta con `fetch` (`post()` de `nucleo/http.js`) junto con los últimos 6 mensajes.
2. `AsistenteController` valida con `AsistenteRequest` (consulta + historial).
3. `ServicioAsistenteContextual` busca productos con `ServicioHerramientasAsistente` (precio máximo, palabras clave, económicos).
4. `GeminiService` redacta la respuesta usando solo esos datos. Si Gemini falla o no hay clave, se devuelve la respuesta local, así el chat nunca se queda sin contestar.
5. El chat pinta la respuesta escapando el texto (sin XSS) y la guarda en `sessionStorage`.
