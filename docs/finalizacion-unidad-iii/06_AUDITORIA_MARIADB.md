# Auditoría MariaDB

El proyecto contiene SQL de referencia en `storage` y pruebas de MariaDB aislada. `tests/IsolatedMariaDatabase.php` exige una instancia MariaDB 10.4.32 descartable, pipes nombrados y una expectativa de 100 tablas base. El SQL de referencia declara 102 objetos `CREATE`: 100 tablas y 2 vistas. Esto es una salvaguarda positiva: no debe ejecutarse sobre la base empresarial.

Solo hay dos migraciones Laravel en `database/migrations`; por tanto, el SQL/fixtures son parte material de la instalación. Debe compararse el SQL de referencia con modelos, migraciones y el número esperado de tablas.

La instalación y las pruebas MariaDB se ejecutaron en una instancia temporal identificada, con 10 pruebas focalizadas aprobadas y 140 aserciones. La base MariaDB real de XAMPP no se modificó. No usar `migrate:fresh`, `refresh`, `db:wipe`, `TRUNCATE` ni `DROP` sobre una base real.
