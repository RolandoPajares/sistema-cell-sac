# Despliegue de TECHNOLOGY CELL SAC en Railway

Guía para el repositorio `sistema-cell-sac`. La aplicación conserva Laravel y sus rutas actuales; el contenedor usa PHP 8.5, FrankenPHP y sirve sólo `public/`. El arranque no importa SQL ni ejecuta migraciones.

## 1. Preparar el servicio web

1. En Railway seleccione el proyecto y entorno donde ya está la base MariaDB. Cree o conecte el servicio de la aplicación al repositorio GitHub y rama aprobada. Railway detecta el `Dockerfile` de la raíz.
2. En **Settings > Deploy**, configure **Healthcheck Path** `/up`, timeout `180` segundos, política `On Failure` y máximo `3` reintentos.
3. En **Settings > Networking**, genere un dominio para el servicio web. No exponga MariaDB públicamente.
4. En **Settings > Volumes**, adjunte un volumen al servicio web en `/app/storage/app`. Así persisten imágenes públicas y archivos privados. Antes de cambiar tráfico, copie ahí los archivos actualmente usados por la tienda; un volumen vacío no contiene las cargas locales de XAMPP. Haga backup cifrado aparte: el volumen no es backup.
5. Mantenga inicialmente una sola réplica: las sesiones/cache están preparadas para un servicio y las cargas usan almacenamiento local persistente.

Railway detecta el `Dockerfile` sin `railway.toml`. La configuración por archivo `railway.toml` está retirada para servicios nuevos; configure salud y reinicios en el panel. Consulte [Infrastructure as Code de Railway](https://docs.railway.com/infrastructure-as-code) si luego desea administrar también la infraestructura como código.

## 2. Variables del servicio Laravel

Configure estas variables en **Variables** del servicio web. Las claves y contraseñas se agregan como secretos en Railway; no las suba al repositorio.

| Variable | Valor o indicación |
| --- | --- |
| `APP_NAME` | `TECHNOLOGY CELL SAC` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<dominio-publico-del-servicio-web>` |
| `APP_KEY` | Genere una sola vez con `php artisan key:generate --show` en un checkout confiable y guarde el resultado como secreto. No lo rote si ya cifra datos. |
| `APP_LOCALE` | `es` |
| `APP_TIMEZONE` | `America/Lima` |
| `DB_CONNECTION` | `mysql` |
| `DB_URL` | Referencia privada de la base: `${{MariaDB.MARIADB_PRIVATE_URL}}`. Cambie `MariaDB` por el nombre exacto del servicio existente. Si ese servicio no ofrece dicha URL, configure `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` usando sus valores privados. |
| `SESSION_DRIVER` | `database` |
| `SESSION_ENCRYPT` | `true` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_HTTP_ONLY` | `true` |
| `SESSION_SAME_SITE` | `lax` |
| `QUEUE_CONNECTION` | `sync` hasta que se cree y autorice un worker. |
| `CACHE_STORE` | `file` |
| `FILESYSTEM_DISK` | `local` |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `warning` |
| `MAIL_MAILER` | `log` hasta seleccionar y configurar un proveedor SMTP/API. |
| `GEMINI_API_KEY` | Vacía mientras la IA permanezca deshabilitada; si se habilita, guárdela como secreto. |
| `IA_HABILITADA`, `IA_PUBLICA_HABILITADA`, `IA_PRIVADA_HABILITADA`, `IA_DATOS_CONFIDENCIALES` | `false` hasta validar el modelo/proveedor y aprobar su uso. |

La plantilla está en `.env.railway.example`; Railway no carga ese archivo automáticamente. El esquema base contiene la tabla `sessions`, necesaria con `SESSION_DRIVER=database`.

## 3. Base MariaDB existente

La aplicación debe conectarse al servicio MariaDB ya preparado dentro del mismo proyecto y entorno Railway. Compruebe que Railway resuelve la referencia privada y que usuario, base y versión corresponden a la instalación existente. No copie credenciales en logs ni comandos compartidos.

No vuelva a importar `database/schema/bd_cell.sql` sobre una base ya inicializada: crea las tablas base. `database/schema/actualizar_bd_cell.sql` contiene instrucciones `ALTER TABLE`, además de creación condicional de tablas e índices. No lo ejecute a ciegas ni durante el arranque. Para verificar compatibilidad, restaure un backup en una instancia/esquema de QA aislado, confirme qué versión del esquema ya tiene y pruebe ahí cada script. No ejecute estos archivos contra XAMPP ni contra datos comerciales. No use `migrate:fresh`, `db:wipe` ni seeders sin revisar y aprobar su efecto.

## 4. Primera compilación y comprobación

El Dockerfile instala PHP 8.5 y las extensiones `pdo_mysql`, `mbstring`, `bcmath`, `gd`, `intl`, `zip`, `opcache`, `pcntl` y `exif`; Composer instala dependencias de producción y Node compila Vite. El proceso exige `APP_KEY`, crea directorios persistentes, prepara el enlace `public/storage`, genera la caché de configuración y arranca FrankenPHP escuchando en `PORT`.

Después de desplegar, compruebe en el dominio HTTPS:

1. `/up` responde `200`.
2. Inicio, catálogo y detalle de un producto activo cargan sin errores; verifique imágenes ya copiadas al volumen.
3. `/sitemap.xml`, `/robots.txt` y `/google/merchant-feed.xml` responden con XML/texto válido.
4. Inicio de sesión, autorización RBAC, flujo de compra, reclamos y áreas privadas funcionan. Compruebe que precios/stock del producto coinciden en la página, JSON-LD y feed.
5. Revise los logs de Railway y realice una comprobación de lectura contra MariaDB desde la app. `/up` por sí solo no demuestra conectividad con la base.

Antes de publicar, conserve el dominio anterior operativo hasta que estén validados base, archivos, autenticación y compra. Para volver atrás, redepliegue el commit previo y restaure el backup apropiado si se autorizó algún cambio externo.

## 5. Indexación en Google

Cuando el dominio y las páginas públicas respondan por HTTPS:

1. En Google Search Console, agregue una propiedad de dominio y publique el TXT de verificación en el DNS del dominio. Como alternativa, use una propiedad de prefijo URL y el método que indique Search Console.
2. Envíe `https://<dominio>/sitemap.xml` en **Sitemaps** y revise cobertura/inspección de URL. El sitemap dinámico incluye páginas institucionales, categorías válidas y productos activos.
3. En Merchant Center, verifique y reclame el dominio, configure información comercial, envíos, devoluciones e impuestos, y registre `https://<dominio>/google/merchant-feed.xml` como fuente de productos.
4. Revise errores de precio, moneda, stock, identificadores, imágenes y páginas de destino en Merchant Center. Valide también el JSON-LD con las herramientas de resultados enriquecidos de Google.

Las páginas de producto se renderizan con metadatos y JSON-LD `Product`/`Offer`; el sitio publica `Organization`, `BreadcrumbList`, canonical y Open Graph. El sitemap/feed excluyen productos inactivos y `robots.txt` junto con `X-Robots-Tag` evita indexar áreas privadas. La indexación y los resultados enriquecidos dependen del rastreo y de las políticas de Google; publicarlos no garantiza inclusión.

## 6. Servicios opcionales y operación

- Correo saliente queda en `log`; ningún correo real se entrega hasta autorizar y configurar proveedor.
- La cola queda síncrona; los jobs pesados podrían alargar solicitudes. No hay worker separado configurado.
- No se encontró una tarea comercial que requiera scheduler activo; no agregue un servicio programado hasta definirla.
- Gemini permanece deshabilitado por defecto. Valide disponibilidad del modelo y límites antes de activarlo.
- Supervise uso/costos de Railway, capacidad de la base y del volumen, y configure backups y prueba de restauración. No se contrató ni aprovisionó servicio adicional desde este repositorio.
