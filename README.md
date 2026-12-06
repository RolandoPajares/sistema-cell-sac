# Sistema Cell SAC

Sistema web de gestión comercial e inventario para una empresa de tecnología y venta de equipos celulares.

## Funcionalidades principales

- Autenticación y registro de usuarios.
- Control de acceso mediante roles, permisos y alcance por empresa/sede.
- Gestión de categorías, marcas, productos, variantes e imágenes.
- Control de existencias, ajustes, movimientos y transferencias entre almacenes.
- Catálogo público, carrito, checkout y seguimiento de pedidos.
- Gestión de compras, cotizaciones, ventas, clientes y proveedores.
- Paneles, reportes, exportación tabular y auditoría de operaciones.
- Módulos financieros para cajas, pagos, cuentas por cobrar/pagar y reembolsos.

## Requisitos

- PHP 8.5 o compatible con `composer.json`.
- Composer.
- Node.js y npm.
- MariaDB 10.4 o compatible.
- Extensiones PHP `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` y `zip`.

## Instalación local

1. Instalar dependencias:

   ```bash
   composer install
   npm install
   ```

2. Crear el archivo de entorno y generar la clave:

   ```bash
   copy .env.example .env
   php artisan key:generate
   ```

3. Configurar en `.env` la conexión MariaDB:

   ```dotenv
   APP_NAME="CELL SAC"
   APP_URL=http://localhost/sistema-cell-sac/public
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=bd_cell
   DB_USERNAME=tu_usuario
   DB_PASSWORD=tu_contraseña
   ```

4. Crear la base de datos e importar el esquema incluido:

   ```bash
   mysql -h 127.0.0.1 -P 3306 -u tu_usuario -p bd_cell < "storage/md_tecnologia_digital_cell (1).sql"
   ```

   También se puede importar el archivo desde phpMyAdmin. El archivo contiene el esquema MariaDB del sistema y no incluye contraseñas ni datos personales de usuarios. Esta entrega usa ese esquema base versionado; la importación del SQL es el paso que crea las tablas.

5. Inicializar la empresa y el administrador desde la consola:

   ```bash
   php artisan technology-cell:inicializar --vista-previa
   php artisan technology-cell:inicializar --confirmar
   ```

   El comando solicita los datos de la empresa, sede, almacén y administrador. La contraseña debe tener al menos 12 caracteres, letras y números.

6. Construir los recursos frontend:

   ```bash
   npm run build
   ```

7. Ejecutar la aplicación con Apache/XAMPP o con el servidor de desarrollo:

   ```bash
   php artisan serve
   ```

## Pruebas

El SQL de referencia declara 102 objetos `CREATE`: 100 tablas base y 2 vistas. Incluye las tablas de campos dinámicos de perfil y las columnas de checkout invitado que consumen los servicios actuales. Las vistas usan `SQL SECURITY INVOKER` para no depender de una cuenta `DEFINER` local inexistente; la importación y consulta fueron verificadas en MariaDB 10.4.32 temporal.

Las pruebas usan SQLite en memoria. En Windows, si el entorno tiene una variable `DB_CONNECTION` externa, ejecutar:

```powershell
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
$env:DB_URL=''
php artisan test --compact
```

Resultado de verificación local: 399 pruebas ejecutadas, 379 aprobadas, 0 fallidas y 20 omitidas en el modo SQLite, con 7.736 aserciones. Las 10 pruebas MariaDB aisladas focalizadas aprobaron aparte, con 10 aprobadas y 140 aserciones, usando MariaDB 10.4.32, `skip_networking=1`, named pipe y datos sintéticos. La conversión Laravel PNG→WebP aprobó con el runtime independiente PHP 8.5.13 y GD/WebP habilitado; permanecen omitidos únicamente los dos casos específicos del fallback sin GD y las ocho pruebas RBAC fuera de alcance. La instancia real no fue modificada.

El build frontend oficial (`npm run build`) finaliza correctamente con Vite 8.3.3. Mantiene únicamente advertencias no bloqueantes sobre tres recursos WebP legacy resueltos en runtime; el módulo de menú se excluye del cargador dinámico porque ya se carga estáticamente en el layout público.

Smoke HTTP local verificado: inicio, catálogo, `robots.txt`, `sitemap.xml` y `api/v1/catalogo?per_page=3` respondieron `200`; las respuestas HTML, XML y JSON conservaron sus tipos de contenido esperados.

La auditoría vigente de dependencias no reporta vulnerabilidades conocidas: `composer audit --locked` y `npm audit` finalizaron sin avisos. Laravel fue actualizado de `v13.35.0` a `v13.45.0`; Pest, PHPUnit y Symfony YAML también se actualizaron a versiones corregidas compatibles. La cobertura se midió en un runtime PHP 8.5.12 aislado con Xdebug y ZIP habilitado; no se alteró la base real. La instancia MariaDB aislada se inicia únicamente durante las verificaciones autorizadas; la instancia real de XAMPP no se modifica.

El control reproducible de calidad está definido en `.github/workflows/quality.yml`: instala las dependencias bloqueadas, ejecuta `composer audit`, `npm audit`, la suite Laravel, una medición PHP con Xdebug y el build Vite. Las pruebas específicas de MariaDB se ejecutan aparte sobre una instancia aislada autorizada, porque no deben conectarse a una base de datos real desde CI.

El endpoint SEO `GET /sitemap.xml` genera un sitemap XML con las páginas públicas y los productos activos; su contrato está cubierto por `tests/Feature/SeoPublicoTest.php`.

## Flujo recomendado para la demostración

1. Iniciar sesión con el administrador creado.
2. Mostrar el dashboard y el menú dinámico según permisos.
3. Registrar o revisar una categoría y un producto.
4. Mostrar que la categoría cuenta sus productos mediante la relación `categoria_id`.
5. Ajustar existencias y revisar el movimiento de inventario.
6. Abrir el catálogo público, agregar un producto al carrito y completar el checkout.
7. Volver al panel para consultar el pedido y actualizar su estado.
8. Mostrar reportes, exportación y registro de auditoría.

## Comandos útiles

```bash
php artisan route:list
php artisan technology-cell:inicializar-rbac --vista-previa
php artisan optimize:clear
vendor/bin/pint --dirty --format agent
```

## Observaciones de entrega

- No subir el archivo `.env` al repositorio.
- Cambiar `APP_DEBUG=false` en cualquier entorno que no sea desarrollo local.
- No reutilizar contraseñas de desarrollo en la presentación.
- Las integraciones externas como SUNAT requieren credenciales y autorización propias; el resto del flujo interno funciona con la base MariaDB del proyecto.
