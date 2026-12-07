# Auditoría de base de datos

El esquema contiene 133 tablas, 8 triggers, 341 FKs y 105 índices únicos. Usa InnoDB/utf8mb4 en lo revisado. El actualizador usa IF NOT EXISTS y no se detectaron DROP, TRUNCATE ni DELETE FROM. No hay migraciones Laravel.

Estado: NO VALIDADO. php artisan db:show falló porque la conexión fue rechazada. No se ejecutó instalación limpia, actualización doble, comparación estructural ni procesos MariaDB.

MariaDB 10.4.32 terminó mantenimiento comunitario el 18-06-2024. Migrar y probar como mínimo en 10.11 LTS o serie vigente, verificando SQL_MODE, collation, CHECK, timestamps, triggers, DEFINER y mínimos privilegios.
