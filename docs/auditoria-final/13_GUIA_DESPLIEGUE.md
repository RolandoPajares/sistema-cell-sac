# Guía de despliegue propuesta

Requiere Linux con Nginx/Apache apuntando a public/, PHP 8.5, Composer 2.x, MariaDB soportada, HTTPS, storage persistente, mail/queue/cache.

Secuencia: composer install --no-dev --prefer-dist --optimize-autoloader; copiar .env.example a .env; generar key sólo para instalación nueva; editar secretos; importar bd_cell.sql y actualizar_bd_cell.sql en QA; npm ci; npm run build; storage:link; config:cache; route:cache; view:cache.

No usar migrate:fresh, db:wipe, regenerar APP_KEY existente ni SQL contra la base principal sin backup. Configurar PHP-FPM, permisos, worker, cron, correo, backups, alertas y smoke.
