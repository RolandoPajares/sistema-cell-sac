# Plan de respaldo y recuperación

Existe código de respaldo y recuperación aislada, pero no se demostró restauración completa. Proponer RPO 15 minutos y RTO 4 horas, sujetos a ejercicio real.

Backup consistente con checksum/cifrado; copiar imágenes, documentos, configuración y artefacto; guardar externo con retención; restaurar en instancia aislada; comparar tablas, checksums, FKs y triggers; ejecutar smoke de login, catálogo, venta, inventario y reclamos; registrar tiempos.
