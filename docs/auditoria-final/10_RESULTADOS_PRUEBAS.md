# Resultados de pruebas

Aprobados: php -v, composer validate, check-platform-reqs, artisan about, route:list, PHP lint 447/447, JS node-check 91/91, npm audit de producción 0 vulnerabilidades, Pest 426 tests con 407 pass, 19 skipped y 0 fail, y build Vite fuera del sandbox.

No validables: composer audit por Packagist inaccesible; db:show por conexión rechazada.

No ejecutados: MariaDB limpia/update en esta corrida, HTTP E2E, concurrencia, carga, navegador, restore, HTTPS, servidor externo, correo real, pasarelas, SUNAT y pentest. schedule:list mostró que no hay tareas.
