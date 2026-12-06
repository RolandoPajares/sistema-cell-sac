# Plan de finalización

1. Preservar cambios y resolver Git sin resetear.
2. Resolver el bootstrap de PHPUnit y ejecutar pruebas SQLite aisladas.
3. Validar SQL/fixtures y MariaDB descartable.
4. Probar seguridad, inventario, ventas, compras, pagos y estados.
5. Verificar requisitos de Unidad III: AJAX/API, servicios, reportes, imágenes y despliegue de laboratorio.
6. Ejecutar regresión, revisión frontend y pruebas de aceptación.
7. Documentar backup, restauración, rollback, operación y limitaciones.

Cada cambio debe ser pequeño, verificable y autorizado según su impacto.
## Integracion de la auditoria del agente 03

- Commit conservado y verificado: `6eb7535` (`Fix RBAC scope escalation checks`).
- Auditoria concluida: 342 rutas HTTP, 30 rutas legacy y 6 rutas API, sin bypass de autorizacion legacy.
- Suite RBAC: 31 pruebas aprobadas con 818 aserciones.
- Correcciones financieras integradas: permisos financieros especificos y autorizacion por registro con alcance por empresa y sede.

## Validaciones cerradas

1. La suite RBAC y las rutas financieras se encuentran integradas y verificadas.
2. El catálogo y el detalle usan renderizado HTML inicial más Fetch autorizado.
3. Las 10 pruebas MariaDB aisladas fueron ejecutadas en MariaDB 10.4.32 y aprobaron.
4. Las omisiones restantes corresponden a pantallas fuera del alcance RBAC integrado actual.
