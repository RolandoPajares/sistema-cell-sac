-- Technology Cell SAC - actualización segura para MariaDB 10.4.32
-- No elimina bases, tablas, columnas ni registros. Ejecutar sobre la base seleccionada.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE categorias
  ADD COLUMN IF NOT EXISTS categoria_padre_id int(10) UNSIGNED DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS orden int(10) UNSIGNED NOT NULL DEFAULT 0,
  ADD INDEX IF NOT EXISTS ix_categorias_padre_activo_orden (categoria_padre_id, activo, orden);

ALTER TABLE detalles_transferencias_existencias
  ADD COLUMN IF NOT EXISTS cantidad_devuelta decimal(18,6) NOT NULL DEFAULT 0.000000,
  ADD COLUMN IF NOT EXISTS cantidad_conciliada decimal(18,6) NOT NULL DEFAULT 0.000000;

ALTER TABLE cotizaciones
  ADD COLUMN IF NOT EXISTS vence_en date DEFAULT NULL;

ALTER TABLE ventas
  ADD COLUMN IF NOT EXISTS canal varchar(30) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS observaciones varchar(500) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS precios_mayoristas (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  empresa_id bigint(20) UNSIGNED NOT NULL,
  producto_id int(10) UNSIGNED NOT NULL,
  variante_id int(10) UNSIGNED DEFAULT NULL,
  precio decimal(10,2) NOT NULL,
  vigente_desde datetime(6) NOT NULL,
  vigente_hasta datetime(6) DEFAULT NULL,
  motivo varchar(300) NOT NULL,
  creado_por_usuario_id bigint(20) UNSIGNED DEFAULT NULL,
  creado_en datetime(6) NOT NULL DEFAULT current_timestamp(6),
  PRIMARY KEY (id),
  KEY ind_precios_mayoristas_empresa_producto_vigencia (empresa_id, producto_id, vigente_desde, vigente_hasta),
  KEY ind_precios_mayoristas_variante_vigencia (variante_id, producto_id, vigente_desde, vigente_hasta),
  KEY ind_precios_mayoristas_usuario (creado_por_usuario_id),
  KEY cf_precios_mayoristas_producto_empresa (producto_id, empresa_id),
  CONSTRAINT cf_precios_mayoristas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
  CONSTRAINT cf_precios_mayoristas_producto_empresa FOREIGN KEY (producto_id, empresa_id) REFERENCES productos (id, empresa_id),
  CONSTRAINT cf_precios_mayoristas_usuario FOREIGN KEY (creado_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
  CONSTRAINT cf_precios_mayoristas_variante_producto FOREIGN KEY (variante_id, producto_id) REFERENCES variantes_productos (id, producto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT 'precios_mayoristas_columnas_faltantes' AS diagnostico,
       COUNT(*) AS cantidad
FROM (
  SELECT 'empresa_id' AS columna, 'bigint' AS tipo
  UNION ALL SELECT 'producto_id', 'int'
  UNION ALL SELECT 'variante_id', 'int'
  UNION ALL SELECT 'precio', 'decimal'
  UNION ALL SELECT 'vigente_desde', 'datetime'
  UNION ALL SELECT 'vigente_hasta', 'datetime'
  UNION ALL SELECT 'motivo', 'varchar'
  UNION ALL SELECT 'creado_por_usuario_id', 'bigint'
  UNION ALL SELECT 'creado_en', 'datetime'
) esperadas
LEFT JOIN information_schema.COLUMNS c
  ON c.TABLE_SCHEMA = DATABASE()
 AND c.TABLE_NAME = 'precios_mayoristas'
 AND c.COLUMN_NAME = esperadas.columna
 AND LOWER(c.DATA_TYPE) = esperadas.tipo
WHERE c.COLUMN_NAME IS NULL;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'precios_mayoristas'
 AND INDEX_NAME = 'ind_precios_mayoristas_empresa_producto_vigencia') = 0,
 'ALTER TABLE precios_mayoristas ADD INDEX ind_precios_mayoristas_empresa_producto_vigencia (empresa_id, producto_id, vigente_desde, vigente_hasta)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'precios_mayoristas'
 AND INDEX_NAME = 'ind_precios_mayoristas_variante_vigencia') = 0,
 'ALTER TABLE precios_mayoristas ADD INDEX ind_precios_mayoristas_variante_vigencia (variante_id, producto_id, vigente_desde, vigente_hasta)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'precios_mayoristas'
 AND INDEX_NAME = 'ind_precios_mayoristas_usuario') = 0,
 'ALTER TABLE precios_mayoristas ADD INDEX ind_precios_mayoristas_usuario (creado_por_usuario_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'precios_mayoristas'
 AND INDEX_NAME = 'cf_precios_mayoristas_producto_empresa') = 0,
 'ALTER TABLE precios_mayoristas ADD INDEX cf_precios_mayoristas_producto_empresa (producto_id, empresa_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'cf_precios_mayoristas_empresa') = 0,
 'ALTER TABLE precios_mayoristas ADD CONSTRAINT cf_precios_mayoristas_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'cf_precios_mayoristas_producto_empresa') = 0,
 'ALTER TABLE precios_mayoristas ADD CONSTRAINT cf_precios_mayoristas_producto_empresa FOREIGN KEY (producto_id, empresa_id) REFERENCES productos (id, empresa_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'cf_precios_mayoristas_usuario') = 0,
 'ALTER TABLE precios_mayoristas ADD CONSTRAINT cf_precios_mayoristas_usuario FOREIGN KEY (creado_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'cf_precios_mayoristas_variante_producto') = 0,
 'ALTER TABLE precios_mayoristas ADD CONSTRAINT cf_precios_mayoristas_variante_producto FOREIGN KEY (variante_id, producto_id) REFERENCES variantes_productos (id, producto_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE pedidos
  MODIFY COLUMN usuario_id bigint(20) UNSIGNED DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS cliente_invitado_nombre varchar(160) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS cliente_invitado_correo varchar(160) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS cliente_invitado_telefono varchar(30) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS token_acceso_publico char(64) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS direccion_entrega_snapshot longtext DEFAULT NULL;

CREATE TABLE IF NOT EXISTS perfil_campos (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, codigo varchar(80) NOT NULL, etiqueta varchar(120) NOT NULL,
  tipo varchar(30) NOT NULL DEFAULT 'text', opciones longtext DEFAULT NULL, orden int(10) UNSIGNED NOT NULL DEFAULT 0,
  activo tinyint(1) NOT NULL DEFAULT 1, creado_en datetime NOT NULL DEFAULT current_timestamp(),
  actualizado_en datetime NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (id), UNIQUE KEY un_perfil_campos_codigo (codigo),
  KEY ix_perfil_campos_estado (activo, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS roles_perfil_campos (
  rol_id bigint(20) UNSIGNED NOT NULL, perfil_campo_id bigint(20) UNSIGNED NOT NULL,
  visible tinyint(1) NOT NULL DEFAULT 1, editable tinyint(1) NOT NULL DEFAULT 0, requerido tinyint(1) NOT NULL DEFAULT 0,
  creado_en datetime NOT NULL DEFAULT current_timestamp(), actualizado_en datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (rol_id, perfil_campo_id), KEY ix_roles_perfil_campos_campo (perfil_campo_id, visible),
  CONSTRAINT cf_roles_perfil_campos_rol FOREIGN KEY (rol_id) REFERENCES roles (id) ON DELETE CASCADE,
  CONSTRAINT cf_roles_perfil_campos_campo FOREIGN KEY (perfil_campo_id) REFERENCES perfil_campos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS usuarios_perfil_campos (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, usuario_id bigint(20) UNSIGNED NOT NULL,
  perfil_campo_id bigint(20) UNSIGNED NOT NULL, valor text DEFAULT NULL,
  creado_en datetime NOT NULL DEFAULT current_timestamp(), actualizado_en datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id), UNIQUE KEY un_usuarios_perfil_campos_usuario_campo (usuario_id, perfil_campo_id),
  CONSTRAINT cf_usuarios_perfil_campos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT cf_usuarios_perfil_campos_campo FOREIGN KEY (perfil_campo_id) REFERENCES perfil_campos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS atributos (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre varchar(120) NOT NULL,
  tipo_dato varchar(20) NOT NULL DEFAULT 'texto', unidad_medida varchar(30) DEFAULT NULL,
  activo tinyint(1) NOT NULL DEFAULT 1, visible tinyint(1) NOT NULL DEFAULT 1,
  filtrable tinyint(1) NOT NULL DEFAULT 1, orden int(10) UNSIGNED NOT NULL DEFAULT 0,
  tipo_control varchar(20) NOT NULL DEFAULT 'checkbox', dependencia_atributo_id bigint(20) UNSIGNED DEFAULT NULL,
  empresa_id bigint(20) UNSIGNED DEFAULT NULL, creado_en timestamp(6) NULL DEFAULT NULL,
  actualizado_en timestamp(6) NULL DEFAULT NULL, PRIMARY KEY (id),
  UNIQUE KEY un_atributos_empresa_nombre (empresa_id, nombre), KEY ix_atributos_estado (activo, visible, filtrable, orden),
  KEY ix_atributos_dependencia (dependencia_atributo_id), KEY ix_atributos_empresa (empresa_id),
  CONSTRAINT cf_atributos_dependencia FOREIGN KEY (dependencia_atributo_id) REFERENCES atributos (id) ON DELETE SET NULL,
  CONSTRAINT cf_atributos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS atributo_valores (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, atributo_id bigint(20) UNSIGNED NOT NULL,
  valor varchar(160) NOT NULL, valor_normalizado varchar(160) NOT NULL, activo tinyint(1) NOT NULL DEFAULT 1,
  orden int(10) UNSIGNED NOT NULL DEFAULT 0, creado_en timestamp(6) NULL DEFAULT NULL,
  actualizado_en timestamp(6) NULL DEFAULT NULL, PRIMARY KEY (id),
  UNIQUE KEY un_atributo_valor_normalizado (atributo_id, valor_normalizado), KEY ix_atributo_valores_estado (atributo_id, activo, orden),
  CONSTRAINT cf_atributo_valores_atributo FOREIGN KEY (atributo_id) REFERENCES atributos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categoria_atributo (
  categoria_id int(10) UNSIGNED NOT NULL, atributo_id bigint(20) UNSIGNED NOT NULL,
  activo tinyint(1) NOT NULL DEFAULT 1, orden int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (categoria_id, atributo_id), KEY ix_categoria_atributo_estado (categoria_id, activo, orden),
  CONSTRAINT cf_categoria_atributo_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id) ON DELETE CASCADE,
  CONSTRAINT cf_categoria_atributo_atributo FOREIGN KEY (atributo_id) REFERENCES atributos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS producto_atributo_valor (
  producto_id int(10) UNSIGNED NOT NULL, atributo_valor_id bigint(20) UNSIGNED NOT NULL,
  PRIMARY KEY (producto_id, atributo_valor_id), KEY ix_producto_atributo_valor_valor (atributo_valor_id, producto_id),
  CONSTRAINT cf_producto_atributo_valor_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE,
  CONSTRAINT cf_producto_atributo_valor_valor FOREIGN KEY (atributo_valor_id) REFERENCES atributo_valores (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS configuraciones_sistema (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, empresa_id bigint(20) UNSIGNED NOT NULL,
  sede_id bigint(20) UNSIGNED DEFAULT NULL,
  sede_unicidad bigint(20) UNSIGNED GENERATED ALWAYS AS (coalesce(sede_id, 0)) STORED,
  grupo varchar(60) NOT NULL, clave varchar(100) NOT NULL,
  valor_json longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(valor_json)),
  actualizado_por_usuario_id bigint(20) UNSIGNED DEFAULT NULL, creado_en datetime NOT NULL DEFAULT current_timestamp(),
  actualizado_en datetime NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (id),
  UNIQUE KEY configuraciones_sistema_scope_unique (empresa_id, sede_unicidad, grupo, clave),
  KEY ix_configuraciones_empresa_grupo_sede (empresa_id, grupo, sede_id), KEY ix_configuraciones_grupo_clave (grupo, clave),
  CONSTRAINT cf_configuraciones_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id) ON DELETE CASCADE,
  CONSTRAINT cf_configuraciones_sede FOREIGN KEY (sede_id) REFERENCES sedes (id) ON DELETE CASCADE,
  CONSTRAINT cf_configuraciones_usuario FOREIGN KEY (actualizado_por_usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS productos_favoritos (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, producto_id int(10) UNSIGNED NOT NULL,
  usuario_id bigint(20) UNSIGNED NOT NULL, creado_en timestamp NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (id),
  UNIQUE KEY un_productos_favoritos_producto_usuario (producto_id, usuario_id), KEY ix_productos_favoritos_usuario (usuario_id),
  CONSTRAINT cf_productos_favoritos_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE,
  CONSTRAINT cf_productos_favoritos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS productos_resenas (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, producto_id int(10) UNSIGNED NOT NULL,
  usuario_id bigint(20) UNSIGNED NOT NULL, valoracion tinyint(3) UNSIGNED NOT NULL,
  comentario text DEFAULT NULL, creado_en timestamp NOT NULL DEFAULT current_timestamp(),
  actualizado_en timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(), PRIMARY KEY (id),
  UNIQUE KEY un_productos_resenas_producto_usuario (producto_id, usuario_id), KEY ix_productos_resenas_usuario (usuario_id),
  CONSTRAINT cf_productos_resenas_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE,
  CONSTRAINT cf_productos_resenas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT productos_resenas_valoracion_rango CHECK (valoracion BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  email varchar(160) NOT NULL, token varchar(255) NOT NULL, created_at timestamp NULL DEFAULT NULL,
  PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE configuraciones_sistema
  ADD COLUMN IF NOT EXISTS sede_unicidad bigint(20) UNSIGNED GENERATED ALWAYS AS (coalesce(sede_id, 0)) STORED;

-- Diagnóstico previo a las claves: si alguna consulta devuelve un valor mayor que cero,
-- conciliar esos registros; este archivo no elimina información para resolver conflictos.
SELECT 'categorias_huerfanas' AS diagnostico, COUNT(*) AS cantidad
FROM categorias c LEFT JOIN categorias p ON p.id = c.categoria_padre_id
WHERE c.categoria_padre_id IS NOT NULL AND p.id IS NULL;
SELECT 'transferencias_saldos_invalidos' AS diagnostico, COUNT(*) AS cantidad
FROM detalles_transferencias_existencias
WHERE cantidad_devuelta < 0 OR cantidad_conciliada < 0
   OR cantidad_devuelta > cantidad_recibida OR cantidad_conciliada > cantidad_recibida;
SELECT 'favoritos_huerfanos' AS diagnostico, COUNT(*) AS cantidad
FROM productos_favoritos f LEFT JOIN productos p ON p.id = f.producto_id LEFT JOIN usuarios u ON u.id = f.usuario_id
WHERE p.id IS NULL OR u.id IS NULL;
SELECT 'favoritos_duplicados' AS diagnostico, COUNT(*) AS cantidad
FROM (SELECT producto_id, usuario_id FROM productos_favoritos
      GROUP BY producto_id, usuario_id HAVING COUNT(*) > 1) d;
SELECT 'resenas_huerfanas' AS diagnostico, COUNT(*) AS cantidad
FROM productos_resenas r LEFT JOIN productos p ON p.id = r.producto_id LEFT JOIN usuarios u ON u.id = r.usuario_id
WHERE p.id IS NULL OR u.id IS NULL;
SELECT 'resenas_duplicadas' AS diagnostico, COUNT(*) AS cantidad
FROM (SELECT producto_id, usuario_id FROM productos_resenas
      GROUP BY producto_id, usuario_id HAVING COUNT(*) > 1) d;
SELECT 'resenas_fuera_de_rango' AS diagnostico, COUNT(*) AS cantidad
FROM productos_resenas WHERE valoracion NOT BETWEEN 1 AND 5 OR valoracion IS NULL;
SELECT 'configuraciones_duplicadas' AS diagnostico, COUNT(*) AS cantidad
FROM (SELECT empresa_id, COALESCE(sede_id, 0) AS sede_unicidad, grupo, clave
      FROM configuraciones_sistema GROUP BY empresa_id, COALESCE(sede_id, 0), grupo, clave HAVING COUNT(*) > 1) d;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configuraciones_sistema'
 AND INDEX_NAME = 'configuraciones_sistema_scope_unique') = 0,
 'ALTER TABLE configuraciones_sistema ADD UNIQUE INDEX configuraciones_sistema_scope_unique (empresa_id, sede_unicidad, grupo, clave)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO atributos (nombre, tipo_dato, activo, visible, filtrable, orden, tipo_control, creado_en, actualizado_en)
SELECT DISTINCT TRIM(nombre), 'texto', 1, 1, 1, 0, 'checkbox', CURRENT_TIMESTAMP(6), CURRENT_TIMESTAMP(6)
FROM caracteristicas_productos WHERE TRIM(nombre) <> '';
INSERT IGNORE INTO atributo_valores (atributo_id, valor, valor_normalizado, activo, orden, creado_en, actualizado_en)
SELECT a.id, TRIM(c.valor), LOWER(TRIM(c.valor)), 1, 0, CURRENT_TIMESTAMP(6), CURRENT_TIMESTAMP(6)
FROM caracteristicas_productos c JOIN atributos a ON a.empresa_id IS NULL AND a.nombre = TRIM(c.nombre)
WHERE TRIM(c.nombre) <> '' AND TRIM(c.valor) <> '';
INSERT IGNORE INTO producto_atributo_valor (producto_id, atributo_valor_id)
SELECT c.producto_id, v.id FROM caracteristicas_productos c
JOIN atributos a ON a.empresa_id IS NULL AND a.nombre = TRIM(c.nombre)
JOIN atributo_valores v ON v.atributo_id = a.id AND v.valor_normalizado = LOWER(TRIM(c.valor));

-- Las claves foráneas nuevas se agregan únicamente cuando no existen.
SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos_favoritos'
 AND INDEX_NAME = 'un_productos_favoritos_producto_usuario') = 0,
 'ALTER TABLE productos_favoritos ADD UNIQUE INDEX un_productos_favoritos_producto_usuario (producto_id, usuario_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos_resenas'
 AND INDEX_NAME = 'un_productos_resenas_producto_usuario') = 0,
 'ALTER TABLE productos_resenas ADD UNIQUE INDEX un_productos_resenas_producto_usuario (producto_id, usuario_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'productos_favoritos'
 AND CONSTRAINT_NAME = 'cf_productos_favoritos_producto') = 0,
 'ALTER TABLE productos_favoritos ADD CONSTRAINT cf_productos_favoritos_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'productos_favoritos'
 AND CONSTRAINT_NAME = 'cf_productos_favoritos_usuario') = 0,
 'ALTER TABLE productos_favoritos ADD CONSTRAINT cf_productos_favoritos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'productos_resenas'
 AND CONSTRAINT_NAME = 'cf_productos_resenas_producto') = 0,
 'ALTER TABLE productos_resenas ADD CONSTRAINT cf_productos_resenas_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'productos_resenas'
 AND CONSTRAINT_NAME = 'cf_productos_resenas_usuario') = 0,
 'ALTER TABLE productos_resenas ADD CONSTRAINT cf_productos_resenas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'cf_categorias_padre') = 0,
 'ALTER TABLE categorias ADD CONSTRAINT cf_categorias_padre FOREIGN KEY (categoria_padre_id) REFERENCES categorias (id) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'productos_resenas' AND CONSTRAINT_NAME = 'productos_resenas_valoracion_rango') = 0,
 'ALTER TABLE productos_resenas ADD CONSTRAINT productos_resenas_valoracion_rango CHECK (valoracion BETWEEN 1 AND 5)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'detalles_transferencias_existencias' AND CONSTRAINT_NAME = 'ck_transferencias_cantidad_devuelta') = 0,
 'ALTER TABLE detalles_transferencias_existencias ADD CONSTRAINT ck_transferencias_cantidad_devuelta CHECK (cantidad_devuelta >= 0 AND cantidad_devuelta <= cantidad_recibida)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'detalles_transferencias_existencias' AND CONSTRAINT_NAME = 'ck_transferencias_cantidad_conciliada') = 0,
 'ALTER TABLE detalles_transferencias_existencias ADD CONSTRAINT ck_transferencias_cantidad_conciliada CHECK (cantidad_conciliada >= 0 AND cantidad_conciliada <= cantidad_recibida)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Reejecución segura: las tablas/columnas/índices se conservan y los INSERT IGNORE no duplican datos.
