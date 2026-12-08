# Matriz de correspondencia guía y rúbrica

Fecha de corte: 7 de diciembre de 2026. Criterio principal: guía docente de Desarrollo de Aplicaciones Web II.

| Indicador | Secciones | Evidencia | Estado |
|---|---|---|---|
| AG-C08-ID1: necesidad y contexto | III, IV | actores, problema, proceso, riesgos | Documentado |
| AG-C08-ID2: información y decisiones | V, VI, XIII | tecnologías, arquitectura, referencias | Parcial: completar fuentes usadas por el equipo |
| AG-C08-ID3: análisis integral | IV, X, XII | trazabilidad, reglas, seguridad, limitaciones | Parcial: faltan pruebas externas |
| AG-C09-ID2: implementación sólida | V, VI, VIII | MVC, servicios, persistencia, validación, RBAC | Documentado con observaciones |
| AG-C09-ID3: evaluación integral | X, XII | cumplimiento, pruebas, riesgos y mejoras | Parcial |
| AG-C11-ID2: integración moderna | VII, VIII, IX | Git, AJAX/Fetch, API, pruebas, despliegue | Parcial: producción y participación pendiente |
| Rúbrica 1: dominio técnico | II-VIII | explicación articulada del sistema | Preparado para sustentación |
| Rúbrica 2: arquitectura y persistencia | V, VI, VIII | rutas, controladores, servicios, modelos, SQL | Documentado |
| Rúbrica 3: seguridad | IV, VI, VIII, X | auth, sesiones, middleware, RBAC, validaciones | Parcialmente verificado |
| Rúbrica 4: AJAX/API/JSON | VIII | 6 rutas API y flujo Fetch | Parcialmente verificado |
| Rúbrica 5: demostración práctica | VIII-X | capturas, Postman y pruebas | Requiere demostración actual |
| Rúbrica 6: argumentación profesional | Todo | conclusiones y limitaciones | Preparado |
| Rúbrica 7: comunicación oral | Sustentación | no se puede inferir del Word | Pendiente |
| Rúbrica 8: presentación personal | Sustentación | no se puede inferir del Word | Pendiente |

## Riesgos que impiden declarar 20/20

- No se verificó despliegue público, HTTPS, hosting, cron/worker, monitoreo ni rollback.
- Las rondas históricas de pruebas tienen resultados distintos; debe elegirse y reproducirse una sola ronda de entrega.
- La participación individual de GitHub y la conformidad de la organización no están acreditadas en los archivos revisados.
- La auditoría interna mantiene pendientes pruebas formales de IDOR, XSS, CSRF, CORS, uploads, exports, cookies, rate limiting y carga.
- La calificación de exposición oral y presentación personal depende de actos que no puede acreditar un documento.
