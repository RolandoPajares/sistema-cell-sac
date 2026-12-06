# Auditoría de pruebas

Hay 59 archivos de tests, incluyendo Feature y Unit para RBAC, comercio, catálogo, API, inventario, compras/ventas, finanzas, migraciones e integraciones MariaDB.

Resultado verificable de la ronda actual: `php artisan test --compact` ejecutó 399 pruebas, con 379 aprobadas, 0 fallidas, 20 omitidas y 7.736 aserciones. Las 10 pruebas MariaDB aisladas focalizadas aprobaron aparte, con 10 aprobadas, 0 fallidas y 140 aserciones, sobre MariaDB 10.4.32 temporal con named pipe, `skip_networking=1`, esquema completo y datos sintéticos.

La suite SQLite se ejecuta en memoria. Las 20 omisiones corresponden a las 10 pruebas MariaDB aisladas, ocho pantallas RBAC fuera del alcance integrado actual y dos casos diseñados exclusivamente para validar el fallback sin GD. La conversión Laravel PNG→WebP aprobó con PHP 8.5.13 independiente y GD/WebP habilitado; la conversión nativa XAMPP también verificó PNG y JPEG, dimensiones y transparencia. La cobertura PHP se midió con Xdebug 3.5.3 sobre PHP 8.5.12 aislado: 73,01 % de líneas, 57,93 % de métodos y 71,88 % de elementos; la medición de ramas se ejecuta por separado.
## Cierre e integracion del agente 03

El commit `6eb7535` se conserva verificado. La auditoria cubrio 342 rutas HTTP, 30 rutas legacy y 6 rutas API sin detectar bypass de autorizacion legacy; su suite RBAC aprobo 31 pruebas con 818 aserciones.

La correccion financiera elimina las exigencias globales indebidas de `gestion.seguridad.consultar` y mantiene permisos financieros especificos junto con el alcance por empresa y sede. Las pruebas MariaDB aisladas pendientes de la suite normal fueron ejecutadas de forma focalizada y aprobaron; las omisiones restantes corresponden a pantallas fuera del alcance RBAC integrado.
