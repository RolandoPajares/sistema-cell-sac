# Auditoría de seguridad

Estado: PARCIALMENTE VALIDADO.

Positivo: auth/cuenta/sesión/permisos; rate limits; Form Requests; tests de IDOR/RBAC/aislamiento; APP_DEBUG observado en false; IA con minimización y fallback.

Pendientes: DAST HTTP de administración, exportaciones, documentos y uploads; TLS, cabeceras, proxy y cookies secure; costes/abuso de Gemini; Composer audit, bloqueado por red. El env de ejemplo es local, con mail log, queue sync, cache file y cookies no secure.

P0: HTTPS/staging/configuración real. P1: pentest y dependencias. P2: CSP/observabilidad.
