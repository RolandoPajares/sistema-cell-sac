# Auditoría final del informe Technology CELL SAC

Fecha de corte: 7 de diciembre de 2026.

## Entregables

- `Guia_Completa.docx`: documento único con los 14 capítulos y anexos.
- `generar_informe.py`: generador reproducible por bloques A-E con puntos de recuperación.
- `matriz_rubrica.md`: correspondencia entre guía, informe, evidencia y pendientes.
- `inventario_imagenes.json`: procedencia, página cuando fue posible, hash, dimensiones y redimensionamiento.

## Auditoría cuantitativa

La versión local auditada tiene 355 rutas registradas: 6 API, 235 de gestión y 114 públicas/legacy. Se contaron 59 controladores, 66 modelos, 58 servicios, 7 middleware, 111 FormRequest, 194 vistas Blade, 91 archivos JavaScript, 106 archivos CSS y 85 archivos de prueba. La inspección SQL declara 125 tablas únicas, 8 triggers y ninguna vista detectada por el patrón usado. Se encontraron 5 seeders, 3 archivos SQL, 43 documentos internos y una colección Postman.

## Imágenes

Se recuperaron 181 imágenes únicas desde los PDFs y DOCX fuente, se eliminaron 17 duplicados por MD5 y se redimensionaron 145 para uso editorial conservando la copia original. La reutilización en el Word es selectiva: se incluyen evidencias académicamente pertinentes y el inventario conserva el conjunto completo recuperado.

## Verificación de integridad

- No se modificó el código fuente.
- No se modificó la base de datos activa.
- No se eliminaron archivos, cambiaron ramas ni realizaron commits.
- No se leyeron credenciales privadas ni se incorporó `.env`.
- No se analizaron vendor, node_modules, objetos internos de Git ni cachés.
- El Word es editable y las imágenes insertadas se guardan dentro del paquete DOCX.
- La validación estructural comprobó 14 capítulos, 24 tablas, 7 imágenes incrustadas y 0 medios dañados. El renderizador institucional no pudo ejecutarse porque no hay `soffice.exe`/LibreOffice disponible; por ello el número de páginas no se declara como verificado.

## Dictamen académico

El informe queda preparado para maximizar el desempeño documental, pero no es legítimo declarar cumplimiento del 100 % ni garantizar 20/20. El documento identifica como pendientes el despliegue externo, la evidencia de participación, la conformidad institucional, la ronda única de pruebas y la demostración oral. Estas condiciones dependen de hechos que no pueden inventarse desde el código o los archivos suministrados.
