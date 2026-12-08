# Auditoría de concurrencia

Estado: NO VALIDADO.

No hubo HTTP QA conectado a MariaDB real. No se certificaron última unidad, IMEI, conversiones, pagos, transferencias, correlativos ni reintentos.

Hay señales positivas: ServicioTransferenciasExistencias usa transacciones y lockForUpdate, y existen tests aislados. Deben probarse dos checkouts, dos IMEI, dos conversiones, dos pagos, transferencia/venta simultánea y pérdida de conexión. Es bloqueante.
