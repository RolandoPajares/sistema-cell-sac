# Auditoría funcional

Catálogo/API: parcialmente validado. Carrito/checkout/pedidos: parcialmente validado. RBAC/panel: parcialmente validado. Inventario/transferencias: parcialmente validado. Finanzas/pagos manuales: parcialmente validado. Libro de Reclamaciones: parcialmente validado. IA: parcialmente validado. Facturación/SUNAT: reprobado para producción.

No se certificó la cadena cliente-producto-cotización-pedido-venta-pago-despacho en MariaDB/HTTP QA. Tampoco stock concurrente, IMEI simultáneo, pagos duplicados, restauración ni cierre legal de reclamos.
