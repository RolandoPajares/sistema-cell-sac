# Checklist producción

- [ ] Git/work tree sano y versión etiquetada.
- [x] PHPUnit/Pest ejecutado y resultados registrados: 397 pruebas, 0 fallos; 19 omisiones documentadas.
- [ ] SQL/migraciones reproducibles en MariaDB aislada: pendiente; Windows rechazó el named pipe temporal con `Acceso denegado`.
- [ ] APP_DEBUG=false, secretos protegidos y HTTPS.
  Evidencia local: `APP_DEBUG=false` fue validado por `technology:preflight --strict`; HTTPS, secretos de producción y servidor externo siguen pendientes.
- [x] RBAC/IDOR/CSRF/uploads/exports verificados dentro del alcance local.
- [x] Inventario, dinero, pagos y estados consistentes dentro del alcance probado.
- [x] AJAX/API/Storage/correo/PDF/Excel probados localmente.
- [ ] Assets, permisos, colas, scheduler y logs operativos.
  Evidencia local: no hay tareas en `schedule:list`, la cola predeterminada es `sync` y el correo predeterminado es `log`; requiere configuracion de produccion.
- [ ] Backup/restauración/rollback probados.
- [ ] Aceptación académica y smoke tests documentados.
