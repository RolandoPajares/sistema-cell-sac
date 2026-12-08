-- TECHNOLOGY CELL SAC | Instalacion completa para Railway / MariaDB
-- Origen: volcado y extensiones entregados por el usuario.
-- IMPORTANTE: seleccionar una base de datos VACIA. No ejecutar sobre una instalacion existente.
-- Ejecutar con mariadb --abort-source-on-error (SOURCE) o en modo batch sin --force.
-- Conserva todos los INSERT originales. No contiene DROP DATABASE ni DROP TABLE.
-- No deshabilita la integridad referencial. Las opciones SET son de la sesion.

DELIMITER $$
BEGIN NOT ATOMIC
  IF DATABASE() IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seleccione una base de datos vacia antes de importar CELL SAC.';
  ELSEIF EXISTS (
    SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
  ) OR EXISTS (
    SELECT 1 FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()
  ) OR EXISTS (
    SELECT 1 FROM information_schema.EVENTS WHERE EVENT_SCHEMA = DATABASE()
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La base de datos no esta vacia. No se modificaron sus objetos. Use una base nueva.';
  END IF;
END$$
DELIMITER ;

SET SESSION FOREIGN_KEY_CHECKS = 1;
SET SESSION UNIQUE_CHECKS = 1;
SET SESSION check_constraint_checks = 1;

-- Technology CELL SAC: importacion completa de esquema y datos.
-- Seleccionar una base de datos vacia antes de importar este archivo.
-- Incluye el volcado de datos y, a continuacion, las extensiones de esquema.

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:15327
-- Tiempo de generación: 08-12-2026 a las 00:52:46
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

--
-- Base de datos: `bd_cell`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `almacenes`
--

CREATE TABLE `almacenes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(140) NOT NULL,
  `tipo` varchar(30) NOT NULL DEFAULT 'general',
  `permite_venta` tinyint(1) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `almacenes`
--

INSERT INTO `almacenes` (`id`, `sede_id`, `codigo`, `nombre`, `tipo`, `permite_venta`, `activo`, `creado_en`, `actualizado_en`) VALUES
(1, 1, 'ALM-PRINCIPAL', 'Almacén principal', 'general', 1, 1, '2026-11-12 06:16:29', '2026-11-12 06:16:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `aplicaciones_cobro`
--

CREATE TABLE `aplicaciones_cobro` (
  `pago_id` bigint(20) UNSIGNED NOT NULL,
  `cuenta_cobrar_id` bigint(20) UNSIGNED NOT NULL,
  `importe_aplicado` decimal(15,2) NOT NULL,
  `aplicado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `aplicaciones_pago`
--

CREATE TABLE `aplicaciones_pago` (
  `pago_id` bigint(20) UNSIGNED NOT NULL,
  `cuenta_pagar_id` bigint(20) UNSIGNED NOT NULL,
  `importe_aplicado` decimal(15,2) NOT NULL,
  `aplicado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `archivos_documentales`
--

CREATE TABLE `archivos_documentales` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `documento_electronico_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tipo_archivo` varchar(50) NOT NULL DEFAULT 'adjunto',
  `contrato_id` bigint(20) UNSIGNED DEFAULT NULL,
  `devolucion_id` int(10) UNSIGNED DEFAULT NULL,
  `guia_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `ruta_almacenamiento` varchar(700) NOT NULL,
  `tipo_mime` varchar(150) DEFAULT NULL,
  `tamano_bytes` bigint(20) UNSIGNED DEFAULT NULL,
  `sha256` char(64) DEFAULT NULL,
  `cargado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asientos_contables`
--

CREATE TABLE `asientos_contables` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `numero` varchar(60) NOT NULL,
  `fecha_asiento` date NOT NULL,
  `descripcion` varchar(500) NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'borrador',
  `origen_modulo` varchar(80) DEFAULT NULL,
  `origen_tipo` varchar(80) DEFAULT NULL,
  `origen_id` varchar(100) DEFAULT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cajas`
--

CREATE TABLE `cajas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `campanas_publicitarias`
--

CREATE TABLE `campanas_publicitarias` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `ubicacion` varchar(30) NOT NULL DEFAULT 'emergente',
  `titulo` varchar(160) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `texto_boton` varchar(80) NOT NULL DEFAULT 'Ver oferta',
  `url_boton` varchar(255) NOT NULL DEFAULT 'catalog',
  `url_imagen` varchar(255) DEFAULT NULL,
  `precio_anterior` decimal(10,2) DEFAULT NULL,
  `precio_oferta` decimal(10,2) DEFAULT NULL,
  `inicia_en` datetime(6) NOT NULL,
  `finaliza_en` datetime(6) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `vistas` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `clics` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime(6) DEFAULT NULL,
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `campanas_segmentos`
--

CREATE TABLE `campanas_segmentos` (
  `campana_id` int(10) UNSIGNED NOT NULL,
  `segmento_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `caracteristicas_productos`
--

CREATE TABLE `caracteristicas_productos` (
  `id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `valor` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carritos`
--

CREATE TABLE `carritos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `resumen_token` char(64) DEFAULT NULL,
  `pedido_id` int(10) UNSIGNED DEFAULT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'activo',
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `expira_en` datetime(6) DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `carritos`
--

INSERT INTO `carritos` (`id`, `empresa_id`, `sede_id`, `usuario_id`, `cliente_id`, `resumen_token`, `pedido_id`, `estado`, `moneda`, `expira_en`, `creado_en`, `actualizado_en`) VALUES
(1, 1, 1, NULL, NULL, 'f40f401acb13c38ebb1f746fde52e052d854f0e6020fe122b7b2e81d313c2da5', 1, 'convertido', 'PEN', NULL, '2026-11-11 22:09:01.594323', '2026-11-12 03:09:01.000000'),
(2, 1, 1, NULL, NULL, '1e9f17e6b378dea0ea8f348118297e1f788e7d013f5cb25853c6b8221ecfea91', 2, 'convertido', 'PEN', NULL, '2026-11-11 22:11:19.837345', '2026-11-12 03:11:19.000000'),
(3, 1, 1, NULL, NULL, '54059c1087d4f87938f5e1ec7ef61a13def8919573ac3d8a4db699a03c0c1f3b', 3, 'convertido', 'PEN', NULL, '2026-11-11 22:16:54.343550', '2026-11-12 03:16:54.000000'),
(4, 1, 1, NULL, NULL, 'a37b52a0e1513c94e77c4eada6f1f0c2c9e9545899208f06203916abcf791565', 4, 'convertido', 'PEN', NULL, '2026-11-12 09:16:48.715365', '2026-11-12 14:16:48.000000'),
(5, 1, 1, NULL, NULL, '7e3e0a119bdfeec3d11be5c82a1b9ebc59048cf9948254c5cc19ea479b5a71d3', 5, 'convertido', 'PEN', NULL, '2026-11-12 10:00:01.429014', '2026-11-12 10:00:01.000000'),
(6, 1, 1, NULL, NULL, 'efc1a7351cb01c2f5de32caaa767d5f489899299dca71dc5be7fee0688b26eb4', 6, 'convertido', 'PEN', NULL, '2026-11-25 14:20:36.069746', '2026-11-25 14:20:36.000000'),
(7, 1, 1, NULL, NULL, 'e4671379277319c292dc4ed16edcf998e0b4e4655bba75cf83eb8e008629b44e', 7, 'convertido', 'PEN', NULL, '2026-11-25 23:50:52.674029', '2026-11-25 23:50:52.000000'),
(8, 1, 1, NULL, NULL, '14030ca06af34e4d08745f16cdb790d0c3a49335d66077d853bd0c4340ae6f60', 8, 'convertido', 'PEN', NULL, '2026-11-26 00:14:29.066788', '2026-11-26 00:14:29.000000'),
(9, 1, 1, NULL, NULL, 'd47ec1c844a11b77b126d29587c688e1c44101a844a7ceb0e570de6b61be6676', 9, 'convertido', 'PEN', NULL, '2026-11-26 00:16:35.231030', '2026-11-26 00:16:35.000000'),
(10, 1, 1, NULL, NULL, '3a92b3a8ac848851336d34e6f14e95f78ce46ac0fc955eaf3dfafe9a23f275f2', 10, 'convertido', 'PEN', NULL, '2026-11-27 10:30:47.636340', '2026-11-27 10:30:47.000000');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `casos_soporte`
--

CREATE TABLE `casos_soporte` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `asignado_a_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `codigo` varchar(50) NOT NULL,
  `asunto` varchar(180) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'abierto',
  `prioridad` varchar(20) NOT NULL DEFAULT 'normal',
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6) ON UPDATE current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id`, `nombre`, `descripcion`, `activo`, `creado_en`, `empresa_id`) VALUES
(1, 'DEMO Operaciones Comerciales', 'Datos de demostración para presentación.', 1, '2026-11-06 09:43:01', 1),
(2, 'Celulares', 'Smartphones y equipos moviles', 1, '2026-11-06 13:56:11', 1),
(3, 'Audio', 'Audifonos, parlantes y accesorios de audio', 1, '2026-11-06 13:56:11', 1),
(4, 'Accesorios', 'Cargadores, cables, fundas y complementos', 1, '2026-11-06 13:56:11', 1),
(5, 'parlantes', 'parlantes jbl', 0, '2026-11-12 22:38:45', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tipo` varchar(20) NOT NULL DEFAULT 'minorista',
  `tipo_documento` varchar(3) DEFAULT NULL,
  `documento` varchar(20) NOT NULL,
  `razon_social` varchar(160) DEFAULT NULL,
  `nombre_contacto` varchar(160) NOT NULL,
  `correo` varchar(160) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `ciudad` varchar(80) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compras`
--

CREATE TABLE `compras` (
  `id` int(10) UNSIGNED NOT NULL,
  `proveedor_id` int(10) UNSIGNED NOT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` varchar(30) NOT NULL DEFAULT 'Pendiente',
  `fecha_compra` date NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `numero_referencia` varchar(100) DEFAULT NULL,
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `actualizado_en` datetime(6) DEFAULT NULL,
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `almacen_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `compra_detalles`
--

CREATE TABLE `compra_detalles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `compra_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(10) UNSIGNED NOT NULL,
  `costo_unitario` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuraciones_sistema`
--

CREATE TABLE `configuraciones_sistema` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `grupo` varchar(60) NOT NULL,
  `clave` varchar(100) NOT NULL,
  `valor_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `actualizado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuraciones_tienda`
--

CREATE TABLE `configuraciones_tienda` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `configuracion_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `actualizado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6) ON UPDATE current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contratos`
--

CREATE TABLE `contratos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `proveedor_id` int(10) UNSIGNED DEFAULT NULL,
  `codigo` varchar(60) NOT NULL,
  `tipo` varchar(60) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'borrador',
  `inicia_en` date DEFAULT NULL,
  `finaliza_en` date DEFAULT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cotizaciones`
--

CREATE TABLE `cotizaciones` (
  `id` int(10) UNSIGNED NOT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `estado` varchar(30) NOT NULL DEFAULT 'Borrador',
  `notas` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuentas_bancarias`
--

CREATE TABLE `cuentas_bancarias` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `banco` varchar(120) NOT NULL,
  `tipo_cuenta` varchar(40) NOT NULL,
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `cuenta_mascara` varchar(40) DEFAULT NULL,
  `referencia_secreto` varchar(255) DEFAULT NULL COMMENT 'Referencia externa; no almacenar el secreto',
  `activa` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuentas_por_cobrar`
--

CREATE TABLE `cuentas_por_cobrar` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `documento_electronico_id` bigint(20) UNSIGNED NOT NULL,
  `monto_original` decimal(15,2) NOT NULL,
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `vence_en` date NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'pendiente',
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuentas_por_pagar`
--

CREATE TABLE `cuentas_por_pagar` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `compra_id` int(10) UNSIGNED NOT NULL,
  `monto_original` decimal(15,2) NOT NULL,
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `vence_en` date NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'pendiente',
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cupones`
--

CREATE TABLE `cupones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `tipo_descuento` varchar(20) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `minimo_compra` decimal(10,2) NOT NULL DEFAULT 0.00,
  `limite_usos` int(10) UNSIGNED DEFAULT NULL,
  `usos` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `inicia_en` datetime(6) NOT NULL,
  `finaliza_en` datetime(6) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_carritos`
--

CREATE TABLE `detalles_carritos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `carrito_id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `variante_presente` tinyint(3) UNSIGNED GENERATED ALWAYS AS (case when `variante_id` is null then 0 else 1 end) STORED,
  `variante_clave` int(10) UNSIGNED GENERATED ALWAYS AS (ifnull(`variante_id`,0)) STORED,
  `cantidad` decimal(18,6) NOT NULL,
  `precio_mostrado_historico` decimal(15,2) DEFAULT NULL,
  `agregado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_compras`
--

CREATE TABLE `detalles_compras` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `compra_id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `cantidad` int(10) UNSIGNED NOT NULL,
  `costo_unitario` decimal(10,2) NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `descuento` decimal(15,2) NOT NULL DEFAULT 0.00,
  `impuesto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_linea` decimal(15,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_compras_dispositivos`
--

CREATE TABLE `detalles_compras_dispositivos` (
  `detalle_compra_id` bigint(20) UNSIGNED NOT NULL,
  `dispositivo_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_cotizaciones`
--

CREATE TABLE `detalles_cotizaciones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cotizacion_id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `cantidad` int(10) UNSIGNED NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `descripcion_historica` varchar(255) DEFAULT NULL,
  `descuento` decimal(15,2) NOT NULL DEFAULT 0.00,
  `impuesto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_linea` decimal(15,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_devoluciones`
--

CREATE TABLE `detalles_devoluciones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `devolucion_id` int(10) UNSIGNED NOT NULL,
  `detalle_venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `dispositivo_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cantidad` decimal(18,6) NOT NULL,
  `estado_revision` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_documentos_electronicos`
--

CREATE TABLE `detalles_documentos_electronicos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `documento_id` bigint(20) UNSIGNED NOT NULL,
  `detalle_venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `codigo_producto` varchar(100) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(18,6) NOT NULL,
  `unidad_medida` varchar(12) NOT NULL DEFAULT 'NIU',
  `valor_unitario` decimal(15,6) NOT NULL,
  `precio_unitario` decimal(15,6) NOT NULL,
  `tasa_impuesto` decimal(7,4) NOT NULL DEFAULT 0.0000,
  `impuesto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_linea` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_envios_pedidos`
--

CREATE TABLE `detalles_envios_pedidos` (
  `envio_pedido_id` bigint(20) UNSIGNED NOT NULL,
  `detalle_pedido_id` int(10) UNSIGNED NOT NULL,
  `pedido_id` int(10) UNSIGNED NOT NULL,
  `cantidad` decimal(18,6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_guias_remision`
--

CREATE TABLE `detalles_guias_remision` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `guia_id` bigint(20) UNSIGNED NOT NULL,
  `detalle_venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(18,6) NOT NULL,
  `unidad_medida` varchar(12) NOT NULL DEFAULT 'NIU'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_pedidos`
--

CREATE TABLE `detalles_pedidos` (
  `id` int(10) UNSIGNED NOT NULL,
  `pedido_id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `cantidad` int(10) UNSIGNED NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `descripcion_historica` varchar(255) DEFAULT NULL,
  `descuento` decimal(15,2) NOT NULL DEFAULT 0.00,
  `impuesto` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `detalles_pedidos`
--

INSERT INTO `detalles_pedidos` (`id`, `pedido_id`, `producto_id`, `cantidad`, `precio_unitario`, `variante_id`, `descripcion_historica`, `descuento`, `impuesto`) VALUES
(1, 1, 145, 2, 183.08, NULL, NULL, 0.00, 0.00),
(2, 1, 185, 1, 1655.08, NULL, NULL, 0.00, 0.00),
(3, 2, 75, 1, 275.08, NULL, NULL, 0.00, 0.00),
(4, 3, 75, 1, 275.08, NULL, NULL, 0.00, 0.00),
(5, 4, 75, 1, 275.08, NULL, NULL, 0.00, 0.00),
(6, 5, 22, 1, 439.12, NULL, NULL, 0.00, 0.00),
(7, 6, 190, 1, 3219.08, NULL, NULL, 0.00, 0.00),
(8, 7, 145, 3, 183.08, NULL, NULL, 0.00, 0.00),
(9, 8, 185, 1, 1655.08, NULL, NULL, 0.00, 0.00),
(10, 8, 180, 1, 1471.08, NULL, NULL, 0.00, 0.00),
(11, 9, 144, 1, 309.26, NULL, NULL, 0.00, 0.00),
(12, 10, 135, 2, 4599.08, NULL, NULL, 0.00, 0.00),
(13, 10, 144, 1, 309.26, NULL, NULL, 0.00, 0.00),
(14, 10, 75, 1, 275.08, NULL, NULL, 0.00, 0.00),
(15, 10, 145, 1, 183.08, NULL, NULL, 0.00, 0.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_transferencias_existencias`
--

CREATE TABLE `detalles_transferencias_existencias` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transferencia_id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `variante_presente` tinyint(3) UNSIGNED GENERATED ALWAYS AS (case when `variante_id` is null then 0 else 1 end) STORED,
  `variante_clave` int(10) UNSIGNED GENERATED ALWAYS AS (ifnull(`variante_id`,0)) STORED,
  `cantidad_solicitada` decimal(18,6) NOT NULL,
  `cantidad_enviada` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `cantidad_recibida` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `cantidad_devuelta` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `cantidad_conciliada` decimal(18,6) NOT NULL DEFAULT 0.000000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_ventas`
--

CREATE TABLE `detalles_ventas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `venta_id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `detalle_pedido_id` int(10) UNSIGNED DEFAULT NULL,
  `descripcion_historica` varchar(255) NOT NULL,
  `sku_historico` varchar(80) DEFAULT NULL,
  `cantidad` decimal(18,6) NOT NULL,
  `precio_unitario` decimal(15,2) NOT NULL,
  `descuento` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tasa_impuesto` decimal(7,4) NOT NULL DEFAULT 0.0000,
  `impuesto` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_linea` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_ventas_dispositivos`
--

CREATE TABLE `detalles_ventas_dispositivos` (
  `detalle_venta_id` bigint(20) UNSIGNED NOT NULL,
  `dispositivo_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `devoluciones_garantias`
--

CREATE TABLE `devoluciones_garantias` (
  `id` int(10) UNSIGNED NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `pedido_id` int(10) UNSIGNED NOT NULL,
  `cliente_id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED DEFAULT NULL,
  `tipo` varchar(30) NOT NULL,
  `motivo` text NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'Recibida',
  `fecha_solicitud` date NOT NULL,
  `fecha_limite` date DEFAULT NULL,
  `resolucion` text DEFAULT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `venta_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `direcciones_cliente`
--

CREATE TABLE `direcciones_cliente` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cliente_id` int(10) UNSIGNED NOT NULL,
  `alias` varchar(80) NOT NULL DEFAULT 'Principal',
  `destinatario` varchar(160) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `pais` char(2) NOT NULL DEFAULT 'PE',
  `departamento` varchar(100) DEFAULT NULL,
  `provincia` varchar(100) DEFAULT NULL,
  `distrito` varchar(100) DEFAULT NULL,
  `codigo_postal` varchar(20) DEFAULT NULL,
  `direccion_linea1` varchar(255) NOT NULL,
  `direccion_linea2` varchar(255) DEFAULT NULL,
  `referencia` varchar(500) DEFAULT NULL,
  `es_predeterminada` tinyint(1) NOT NULL DEFAULT 0,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dispositivos`
--

CREATE TABLE `dispositivos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `imei` varchar(20) DEFAULT NULL,
  `numero_serie` varchar(100) DEFAULT NULL,
  `detalle_compra_id` bigint(20) UNSIGNED DEFAULT NULL,
  `almacen_actual_id` bigint(20) UNSIGNED DEFAULT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'disponible',
  `fecha_ingreso` datetime(6) DEFAULT NULL,
  `fecha_salida` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `documentos_electronicos`
--

CREATE TABLE `documentos_electronicos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `serie_documento_id` bigint(20) UNSIGNED NOT NULL,
  `venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `documento_referencia_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tipo_documento_id` char(2) NOT NULL,
  `serie` varchar(8) NOT NULL,
  `correlativo` bigint(20) UNSIGNED NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'borrador',
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `emisor_historico` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`emisor_historico`)),
  `receptor_historico` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`receptor_historico`)),
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `impuestos` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `fecha_emision` datetime(6) NOT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `elementos_menu`
--

CREATE TABLE `elementos_menu` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `menu_id` bigint(20) UNSIGNED NOT NULL,
  `padre_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pantalla_id` bigint(20) UNSIGNED DEFAULT NULL,
  `permiso_id` bigint(20) UNSIGNED DEFAULT NULL,
  `codigo` varchar(100) NOT NULL,
  `etiqueta` varchar(160) NOT NULL,
  `icono` varchar(100) DEFAULT NULL,
  `tipo` varchar(20) NOT NULL DEFAULT 'pantalla',
  `orden` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `habilitado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `elementos_menu`
--

INSERT INTO `elementos_menu` (`id`, `menu_id`, `padre_id`, `pantalla_id`, `permiso_id`, `codigo`, `etiqueta`, `icono`, `tipo`, `orden`, `habilitado`, `creado_en`, `actualizado_en`) VALUES
(1, 1, NULL, NULL, NULL, 'grupo.organizacion', 'Organización y sedes', 'bi-buildings', 'grupo', 1, 1, NULL, '2026-11-12 06:13:35'),
(2, 1, 1, 2, 134, 'admin.company', 'Datos de la empresa', 'bi-building', 'pantalla', 1, 1, NULL, '2026-11-12 06:24:01'),
(3, 1, NULL, NULL, NULL, 'grupo.seguridad', 'Seguridad y delegación', 'bi-shield-lock', 'grupo', 2, 1, NULL, '2026-11-12 06:13:35'),
(4, 1, 3, 3, 135, 'admin.users', 'Gestión de usuarios', 'bi-people', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(5, 1, 3, 4, 136, 'admin.roles', 'Roles y permisos', 'bi-key', 'pantalla', 2, 1, NULL, '2026-11-12 06:13:35'),
(6, 1, 3, 5, 137, 'admin.permissions_matrix', 'Matriz de privilegios', 'bi-grid-3x3-gap', 'pantalla', 3, 1, NULL, '2026-11-12 06:13:35'),
(7, 1, 3, 6, 138, 'admin.user_assignments', 'Asignaciones globales y por sede', 'bi-person-gear', 'pantalla', 4, 1, NULL, '2026-11-12 06:13:35'),
(8, 1, 3, 7, 139, 'admin.menus', 'Menús y submenús dinámicos', 'bi-list-nested', 'pantalla', 5, 1, NULL, '2026-11-12 06:13:35'),
(9, 1, 3, 8, 140, 'admin.modules', 'Módulos y pantallas', 'bi-grid-3x3-gap', 'pantalla', 6, 1, NULL, '2026-11-12 06:13:35'),
(10, 1, NULL, NULL, NULL, 'grupo.operaciones', 'Operaciones comerciales', 'bi-briefcase', 'grupo', 3, 1, NULL, '2026-11-12 06:13:35'),
(11, 1, 10, 9, 141, 'admin.retail_sales', 'Ventas', 'bi-cart-check', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(12, 1, 10, 11, 142, 'admin.online_orders', 'Pedidos online', 'bi-bag-check', 'pantalla', 2, 1, NULL, '2026-11-12 06:13:35'),
(13, 1, 10, 12, 143, 'admin.purchases', 'Compras', 'bi-cart-plus', 'pantalla', 3, 1, NULL, '2026-11-12 06:13:35'),
(14, 1, 10, 13, 144, 'admin.quotations', 'Cotizaciones', 'bi-file-earmark-text', 'pantalla', 4, 1, NULL, '2026-11-12 06:13:35'),
(15, 1, 10, 14, 145, 'admin.customers', 'Clientes', 'bi-people', 'pantalla', 5, 1, NULL, '2026-11-12 06:13:35'),
(16, 1, 10, 15, 146, 'admin.suppliers', 'Proveedores', 'bi-truck', 'pantalla', 6, 1, NULL, '2026-11-12 06:13:35'),
(17, 1, 10, 16, 147, 'admin.returns', 'Devoluciones y garantías', 'bi-arrow-counterclockwise', 'pantalla', 7, 1, NULL, '2026-11-12 06:13:35'),
(18, 1, NULL, NULL, NULL, 'grupo.inventario', 'Inventario y logística', 'bi-boxes', 'grupo', 4, 1, NULL, '2026-11-12 06:13:35'),
(19, 1, 18, 17, 148, 'admin.products', 'Productos y categorías', 'bi-phone', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(20, 1, 18, 18, 149, 'admin.categories', 'Categorías', 'bi-diagram-3', 'pantalla', 2, 1, NULL, '2026-11-12 06:13:35'),
(21, 1, 18, 19, 150, 'admin.inventory', 'Inventario por almacén', 'bi-boxes', 'pantalla', 3, 1, NULL, '2026-11-12 06:13:35'),
(22, 1, 18, 20, 151, 'admin.stock_movements', 'Movimientos de inventario', 'bi-arrow-left-right', 'pantalla', 4, 1, NULL, '2026-11-12 06:13:35'),
(23, 1, 18, 21, 152, 'admin.transfers', 'Transferencias entre sedes', 'bi-arrow-left-right', 'pantalla', 5, 1, NULL, '2026-11-12 06:13:35'),
(24, 1, 18, 22, NULL, 'admin.shipments', 'Envíos y entregas', 'bi-truck', 'pantalla', 6, 1, NULL, '2026-11-12 06:13:35'),
(25, 1, 18, 23, NULL, 'admin.imei', 'IMEI y números de serie', 'bi-upc-scan', 'pantalla', 7, 1, NULL, '2026-11-12 06:13:35'),
(26, 1, NULL, NULL, NULL, 'grupo.finanzas', 'Finanzas y facturación', 'bi-wallet2', 'grupo', 5, 1, NULL, '2026-11-12 06:13:35'),
(27, 1, 26, 24, 153, 'admin.payments', 'Pagos y cobros', 'bi-credit-card', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(28, 1, 26, 25, 154, 'admin.cash_registers', 'Cajas, aperturas y cierres', 'bi-cash-stack', 'pantalla', 2, 1, NULL, '2026-11-12 06:13:35'),
(29, 1, 26, 26, 155, 'admin.receivables', 'Cuentas por cobrar y pagar', 'bi-journal-text', 'pantalla', 3, 1, NULL, '2026-11-12 06:13:35'),
(30, 1, 26, 27, 156, 'admin.refunds', 'Reembolsos', 'bi-arrow-return-left', 'pantalla', 4, 1, NULL, '2026-11-12 06:13:35'),
(31, 1, 26, 28, 157, 'admin.electronic_invoices', 'Comprobantes de pago', 'bi-receipt', 'pantalla', 5, 1, NULL, '2026-11-12 06:13:35'),
(32, 1, NULL, NULL, NULL, 'grupo.ecommerce', 'Ecommerce y marketing', 'bi-shop', 'grupo', 6, 1, NULL, '2026-11-12 06:13:35'),
(33, 1, 32, 29, 158, 'admin.public_catalog', 'Catálogo público', 'bi-shop', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(34, 1, 32, 30, 159, 'admin.prices', 'Precios minoristas y mayoristas', 'bi-tags', 'pantalla', 2, 1, NULL, '2026-11-12 06:13:35'),
(35, 1, 32, 31, 160, 'admin.campaigns', 'Campañas publicitarias', 'bi-megaphone', 'pantalla', 3, 1, NULL, '2026-11-12 06:13:35'),
(36, 1, 32, 32, 161, 'admin.promotions', 'Promociones y cupones', 'bi-ticket-perforated', 'pantalla', 4, 1, NULL, '2026-11-12 06:13:35'),
(37, 1, 32, 33, 162, 'admin.segments', 'Segmentación de clientes', 'bi-diagram-3', 'pantalla', 5, 1, NULL, '2026-11-12 06:13:35'),
(38, 1, 32, 34, NULL, 'admin.store_settings', 'Configuración de la tienda virtual', 'bi-sliders', 'pantalla', 6, 1, NULL, '2026-11-12 06:13:35'),
(39, 1, NULL, NULL, NULL, 'grupo.analisis', 'Análisis y auditoría', 'bi-graph-up-arrow', 'grupo', 7, 1, NULL, '2026-11-12 06:13:35'),
(40, 1, 39, 35, 163, 'admin.reports', 'Reportes globales', 'bi-bar-chart', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(41, 1, 39, 36, NULL, 'admin.site_reports', 'Reportes por sede', 'bi-buildings', 'pantalla', 2, 1, NULL, '2026-11-12 06:13:35'),
(42, 1, 39, 37, 164, 'admin.audit', 'Auditoría de operaciones', 'bi-shield-check', 'pantalla', 3, 1, NULL, '2026-11-12 06:13:35'),
(43, 1, 39, 38, NULL, 'admin.role_history', 'Historial de roles y permisos', 'bi-clock-history', 'pantalla', 4, 1, NULL, '2026-11-12 06:13:35'),
(44, 1, 39, 39, NULL, 'admin.security_events', 'Eventos de seguridad', 'bi-shield-exclamation', 'pantalla', 5, 1, NULL, '2026-11-12 06:13:35'),
(45, 1, 39, 40, 165, 'admin.exports', 'Exportaciones autorizadas', 'bi-download', 'pantalla', 6, 1, NULL, '2026-11-12 06:13:35'),
(46, 1, NULL, NULL, NULL, 'grupo.configuracion', 'Configuración del sistema', 'bi-gear', 'grupo', 8, 1, NULL, '2026-11-12 06:13:35'),
(47, 1, 46, 41, 166, 'admin.general_settings', 'Configuración general', 'bi-gear', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(48, 1, 46, 42, 167, 'admin.integrations', 'Integraciones', 'bi-plug', 'pantalla', 2, 1, NULL, '2026-11-12 06:13:35'),
(49, 1, 46, 43, 168, 'admin.notifications', 'Notificaciones del sistema', 'bi-bell', 'pantalla', 3, 1, NULL, '2026-11-12 06:13:35'),
(50, 1, 46, 44, 169, 'admin.security_settings', 'Configuración de seguridad', 'bi-shield-lock', 'pantalla', 4, 1, NULL, '2026-11-12 06:13:35'),
(51, 1, 46, 45, 170, 'admin.backups', 'Respaldos y recuperación', 'bi-database-gear', 'pantalla', 5, 1, NULL, '2026-11-12 06:13:35'),
(52, 1, NULL, 1, 133, 'item.admin.dashboard', 'Dashboard global', 'bi-speedometer2', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(53, 2, NULL, 47, 172, 'item.account.dashboard', 'Mi panel', 'bi-house', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(54, 2, NULL, 19, 150, 'item.admin.inventory', 'Inventario por almacén', 'bi-boxes', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(55, 2, NULL, 20, 151, 'item.admin.stock_movements', 'Movimientos de inventario', 'bi-arrow-left-right', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(56, 2, NULL, 15, 146, 'item.admin.suppliers', 'Proveedores', 'bi-truck', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(57, 2, NULL, 12, 143, 'item.admin.purchases', 'Compras', 'bi-cart-plus', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(58, 2, NULL, 17, 148, 'item.admin.products', 'Productos y categorías', 'bi-phone', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(59, 3, NULL, 47, 172, 'item.account.dashboard', 'Mi panel', 'bi-house', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(60, 3, NULL, 29, 158, 'item.admin.public_catalog', 'Catálogo público', 'bi-shop', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(61, 3, NULL, 49, 174, 'item.account.quotations', 'Mis cotizaciones', 'bi-file-earmark-text', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(62, 3, NULL, 11, 142, 'item.admin.online_orders', 'Pedidos online', 'bi-bag-check', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(63, 3, NULL, 14, 145, 'item.admin.customers', 'Clientes', 'bi-people', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(64, 4, NULL, 47, 172, 'item.account.dashboard', 'Mi panel', 'bi-house', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(65, 4, NULL, 17, 148, 'item.admin.products', 'Productos y categorías', 'bi-phone', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(66, 4, NULL, 18, 149, 'item.admin.categories', 'Categorías', 'bi-diagram-3', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(67, 4, NULL, 19, 150, 'item.admin.inventory', 'Inventario por almacén', 'bi-boxes', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(68, 4, NULL, 9, 141, 'item.admin.retail_sales', 'Ventas', 'bi-cart-check', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(69, 4, NULL, 11, 142, 'item.admin.online_orders', 'Pedidos online', 'bi-bag-check', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(70, 4, NULL, 14, 145, 'item.admin.customers', 'Clientes', 'bi-people', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(71, 5, NULL, 47, 172, 'item.account.dashboard', 'Mi panel', 'bi-house', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(72, 5, NULL, 31, 160, 'item.admin.campaigns', 'Campañas publicitarias', 'bi-megaphone', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(73, 5, NULL, 32, 161, 'item.admin.promotions', 'Promociones y cupones', 'bi-ticket-perforated', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(74, 5, NULL, 33, 162, 'item.admin.segments', 'Segmentación de clientes', 'bi-diagram-3', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(75, 5, NULL, 35, 163, 'item.admin.reports', 'Reportes globales', 'bi-bar-chart', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(76, 6, NULL, 47, 172, 'item.account.dashboard', 'Mi panel', 'bi-house', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(77, 6, NULL, 29, 158, 'item.admin.public_catalog', 'Catálogo público', 'bi-shop', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(78, 6, NULL, 49, 174, 'item.account.quotations', 'Mis cotizaciones', 'bi-file-earmark-text', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(79, 6, NULL, 48, 173, 'item.account.orders', 'Mis pedidos', 'bi-bag-check', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(80, 7, NULL, 47, 172, 'item.account.dashboard', 'Mi panel', 'bi-house', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(81, 7, NULL, 29, 158, 'item.admin.public_catalog', 'Catálogo público', 'bi-shop', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(82, 7, NULL, 48, 173, 'item.account.orders', 'Mis pedidos', 'bi-bag-check', 'pantalla', 1, 1, NULL, '2026-11-12 06:13:35'),
(83, 1, 1, 56, 181, 'admin.warehouses', 'Almacenes', 'bi-house-gear', 'pantalla', 2, 1, NULL, '2026-11-12 06:24:01'),
(84, 1, 1, 57, 182, 'admin.staff', 'Personal por sede', 'bi-person-workspace', 'pantalla', 3, 1, NULL, '2026-11-12 06:25:16');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empresas`
--

CREATE TABLE `empresas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `razon_social` varchar(180) NOT NULL,
  `nombre_comercial` varchar(180) DEFAULT NULL,
  `ruc` char(11) DEFAULT NULL,
  `moneda_base` char(3) NOT NULL DEFAULT 'PEN',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `empresas`
--

INSERT INTO `empresas` (`id`, `codigo`, `razon_social`, `nombre_comercial`, `ruc`, `moneda_base`, `activo`, `creado_en`, `actualizado_en`) VALUES
(1, 'CELL-QA', 'Technology Cell SAC', 'Technology Cell', NULL, 'PEN', 1, '2026-11-12 06:16:29', '2026-11-12 06:16:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `envios_pedidos`
--

CREATE TABLE `envios_pedidos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `pedido_id` int(10) UNSIGNED NOT NULL,
  `almacen_id` bigint(20) UNSIGNED NOT NULL,
  `guia_remision_id` bigint(20) UNSIGNED DEFAULT NULL,
  `codigo` varchar(60) NOT NULL,
  `modalidad` varchar(30) NOT NULL,
  `transportista` varchar(120) DEFAULT NULL,
  `servicio` varchar(120) DEFAULT NULL,
  `numero_seguimiento` varchar(160) DEFAULT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'pendiente',
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `costo_envio` decimal(15,2) NOT NULL DEFAULT 0.00,
  `destino_historico` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`destino_historico`)),
  `estimado_entrega_en` datetime(6) DEFAULT NULL,
  `despachado_en` datetime(6) DEFAULT NULL,
  `entregado_en` datetime(6) DEFAULT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `envios_pedidos`
--

INSERT INTO `envios_pedidos` (`id`, `empresa_id`, `sede_id`, `pedido_id`, `almacen_id`, `guia_remision_id`, `codigo`, `modalidad`, `transportista`, `servicio`, `numero_seguimiento`, `estado`, `moneda`, `costo_envio`, `destino_historico`, `estimado_entrega_en`, `despachado_en`, `entregado_en`, `creado_por_usuario_id`, `creado_en`) VALUES
(1, 1, 1, 1, 1, NULL, 'ENV-00000001', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-12 03:09:01.000000'),
(2, 1, 1, 2, 1, NULL, 'ENV-00000002', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-12 03:11:19.000000'),
(3, 1, 1, 3, 1, NULL, 'ENV-00000003', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-12 03:16:54.000000'),
(4, 1, 1, 4, 1, NULL, 'ENV-00000004', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-12 14:16:48.000000'),
(5, 1, 1, 5, 1, NULL, 'ENV-00000005', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-12 10:00:01.000000'),
(6, 1, 1, 6, 1, NULL, 'ENV-00000006', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-25 14:20:36.000000'),
(7, 1, 1, 7, 1, NULL, 'ENV-00000007', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-25 23:50:52.000000'),
(8, 1, 1, 8, 1, NULL, 'ENV-00000008', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-26 00:14:29.000000'),
(9, 1, 1, 9, 1, NULL, 'ENV-00000009', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-26 00:16:35.000000'),
(10, 1, 1, 10, 1, NULL, 'ENV-00000010', 'domicilio', NULL, NULL, NULL, 'pendiente', 'PEN', 0.00, '{\"empresa_id\":1,\"sede_id\":1,\"almacen_id\":1}', NULL, NULL, NULL, NULL, '2026-11-27 10:30:47.000000');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `envios_sunat`
--

CREATE TABLE `envios_sunat` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `documento_id` bigint(20) UNSIGNED NOT NULL,
  `numero_intento` smallint(5) UNSIGNED NOT NULL,
  `estado` varchar(30) NOT NULL,
  `codigo_respuesta` varchar(40) DEFAULT NULL,
  `descripcion_respuesta` varchar(2000) DEFAULT NULL,
  `resumen_solicitud` char(64) DEFAULT NULL,
  `resumen_respuesta` char(64) DEFAULT NULL,
  `enviado_en` datetime(6) DEFAULT NULL,
  `respondido_en` datetime(6) DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `eventos_campana`
--

CREATE TABLE `eventos_campana` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `campana_id` int(10) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tipo` varchar(20) NOT NULL,
  `resumen_sesion` char(64) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `pedido_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `eventos_casos_soporte`
--

CREATE TABLE `eventos_casos_soporte` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `caso_soporte_id` bigint(20) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tipo` varchar(40) NOT NULL,
  `contenido` text DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `eventos_envios_pedidos`
--

CREATE TABLE `eventos_envios_pedidos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `envio_pedido_id` bigint(20) UNSIGNED NOT NULL,
  `estado` varchar(30) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `fuente` varchar(30) NOT NULL DEFAULT 'interno',
  `identificador_externo` varchar(160) DEFAULT NULL,
  `ocurrido_en` datetime(6) NOT NULL,
  `registrado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `datos_seguros` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_seguros`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `eventos_integracion`
--

CREATE TABLE `eventos_integracion` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `integracion_id` bigint(20) UNSIGNED NOT NULL,
  `correlacion_id` varchar(100) DEFAULT NULL,
  `direccion` enum('entrada','salida') NOT NULL,
  `estado` varchar(30) NOT NULL,
  `codigo_http` smallint(5) UNSIGNED DEFAULT NULL,
  `resumen_solicitud` char(64) DEFAULT NULL,
  `resumen_respuesta` char(64) DEFAULT NULL,
  `detalle_seguro` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Solo datos saneados, sin secretos ni credenciales' CHECK (json_valid(`detalle_seguro`)),
  `intentos` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `iniciado_en` datetime(6) NOT NULL,
  `finalizado_en` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `existencias_almacen`
--

CREATE TABLE `existencias_almacen` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `almacen_id` bigint(20) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `variante_presente` tinyint(3) UNSIGNED GENERATED ALWAYS AS (case when `variante_id` is null then 0 else 1 end) STORED,
  `variante_clave` int(10) UNSIGNED GENERATED ALWAYS AS (ifnull(`variante_id`,0)) STORED,
  `cantidad_fisica` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `cantidad_reservada` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `actualizado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6) ON UPDATE current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `existencias_almacen`
--

INSERT INTO `existencias_almacen` (`id`, `almacen_id`, `variante_id`, `producto_id`, `sede_id`, `empresa_id`, `cantidad_fisica`, `cantidad_reservada`, `actualizado_en`) VALUES
(1, 1, NULL, 3, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.745504'),
(2, 1, 1, 4, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.740287'),
(3, 1, 2, 5, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.743890'),
(4, 1, 3, 6, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.744411'),
(5, 1, 4, 7, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.744802'),
(6, 1, NULL, 8, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.746280'),
(7, 1, NULL, 9, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.746629'),
(8, 1, NULL, 10, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.746994'),
(9, 1, NULL, 11, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.747364'),
(10, 1, NULL, 12, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.747683'),
(11, 1, NULL, 13, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.748017'),
(12, 1, NULL, 14, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.748337'),
(13, 1, NULL, 15, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.748675'),
(14, 1, NULL, 16, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.749029'),
(15, 1, NULL, 17, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.749333'),
(16, 1, NULL, 18, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.749661'),
(17, 1, NULL, 19, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.750004'),
(18, 1, NULL, 20, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.750294'),
(19, 1, NULL, 21, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.750654'),
(20, 1, NULL, 22, 1, 1, 49.000000, 0.000000, '2026-11-12 10:00:01.449321'),
(21, 1, NULL, 23, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.751419'),
(22, 1, NULL, 24, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.751875'),
(23, 1, NULL, 25, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.752169'),
(24, 1, NULL, 26, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.752554'),
(25, 1, NULL, 27, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.752906'),
(26, 1, NULL, 28, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.753273'),
(27, 1, NULL, 29, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.753610'),
(28, 1, NULL, 30, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.753978'),
(29, 1, NULL, 31, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.754378'),
(30, 1, NULL, 32, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.754767'),
(31, 1, NULL, 33, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.755167'),
(32, 1, NULL, 34, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.755523'),
(33, 1, NULL, 35, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.755912'),
(34, 1, NULL, 36, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.756278'),
(35, 1, NULL, 37, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.756594'),
(36, 1, NULL, 38, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.756889'),
(37, 1, NULL, 39, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.757270'),
(38, 1, NULL, 40, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.757589'),
(39, 1, NULL, 41, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.758373'),
(40, 1, NULL, 42, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.758770'),
(41, 1, NULL, 43, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.759165'),
(42, 1, NULL, 44, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.759493'),
(43, 1, NULL, 45, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.759763'),
(44, 1, NULL, 46, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.760061'),
(45, 1, NULL, 47, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.760391'),
(46, 1, NULL, 48, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.760768'),
(47, 1, NULL, 49, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.761124'),
(48, 1, NULL, 50, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.761512'),
(49, 1, NULL, 51, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.761892'),
(50, 1, NULL, 52, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.762311'),
(51, 1, NULL, 53, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.762725'),
(52, 1, NULL, 54, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.763089'),
(53, 1, NULL, 55, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.763440'),
(54, 1, NULL, 56, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.763768'),
(55, 1, NULL, 57, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.764083'),
(56, 1, NULL, 58, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.764444'),
(57, 1, NULL, 59, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.764749'),
(58, 1, NULL, 60, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.765080'),
(59, 1, NULL, 61, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.765421'),
(60, 1, NULL, 62, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.765826'),
(61, 1, NULL, 63, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.766155'),
(62, 1, NULL, 64, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.766498'),
(63, 1, NULL, 65, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.766821'),
(64, 1, NULL, 66, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.767167'),
(65, 1, NULL, 67, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.767570'),
(66, 1, NULL, 68, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.768112'),
(67, 1, NULL, 69, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.768517'),
(68, 1, NULL, 70, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.768861'),
(69, 1, NULL, 71, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.769183'),
(70, 1, NULL, 72, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.769559'),
(71, 1, NULL, 73, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.769896'),
(72, 1, NULL, 74, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.770224'),
(73, 1, NULL, 75, 1, 1, 46.000000, 0.000000, '2026-11-27 10:30:47.932745'),
(74, 1, NULL, 76, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.771024'),
(75, 1, NULL, 77, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.771445'),
(76, 1, NULL, 78, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.771848'),
(77, 1, NULL, 79, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.772204'),
(78, 1, NULL, 80, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.772581'),
(79, 1, NULL, 81, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.772915'),
(80, 1, NULL, 82, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.773249'),
(81, 1, NULL, 83, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.773608'),
(82, 1, NULL, 84, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.773964'),
(83, 1, NULL, 85, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.774297'),
(84, 1, NULL, 86, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.774641'),
(85, 1, NULL, 87, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.774990'),
(86, 1, NULL, 88, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.775344'),
(87, 1, NULL, 89, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.775731'),
(88, 1, NULL, 90, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.776055'),
(89, 1, NULL, 91, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.776374'),
(90, 1, NULL, 92, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.776704'),
(91, 1, NULL, 93, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.777062'),
(92, 1, NULL, 94, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.777473'),
(93, 1, NULL, 95, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.777875'),
(94, 1, NULL, 96, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.778269'),
(95, 1, NULL, 97, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.778631'),
(96, 1, NULL, 98, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.779042'),
(97, 1, NULL, 99, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.779436'),
(98, 1, NULL, 100, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.779789'),
(99, 1, NULL, 101, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.780121'),
(100, 1, NULL, 102, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.780471'),
(101, 1, NULL, 103, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.780831'),
(102, 1, NULL, 104, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.781168'),
(103, 1, NULL, 105, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.781492'),
(104, 1, NULL, 106, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.781826'),
(105, 1, NULL, 107, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.782160'),
(106, 1, NULL, 108, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.782505'),
(107, 1, NULL, 109, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.782859'),
(108, 1, NULL, 110, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.783240'),
(109, 1, NULL, 111, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.783636'),
(110, 1, NULL, 112, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.784112'),
(111, 1, NULL, 113, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.784504'),
(112, 1, NULL, 114, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.784862'),
(113, 1, NULL, 115, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.785213'),
(114, 1, NULL, 116, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.785557'),
(115, 1, NULL, 117, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.785861'),
(116, 1, NULL, 118, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.786178'),
(117, 1, NULL, 119, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.786494'),
(118, 1, NULL, 120, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.786881'),
(119, 1, NULL, 121, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.787279'),
(120, 1, NULL, 122, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.787684'),
(121, 1, NULL, 123, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.788071'),
(122, 1, NULL, 124, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.788437'),
(123, 1, NULL, 125, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.788776'),
(124, 1, NULL, 126, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.789102'),
(125, 1, NULL, 127, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.789472'),
(126, 1, NULL, 128, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.789798'),
(127, 1, NULL, 129, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.790120'),
(128, 1, NULL, 130, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.790427'),
(129, 1, NULL, 131, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.790723'),
(130, 1, NULL, 132, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.791152'),
(131, 1, NULL, 133, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.791535'),
(132, 1, NULL, 134, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.791895'),
(133, 1, NULL, 135, 1, 1, 48.000000, 0.000000, '2026-11-27 10:30:47.855166'),
(134, 1, NULL, 136, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.792585'),
(135, 1, NULL, 137, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.792918'),
(136, 1, NULL, 138, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.793268'),
(137, 1, NULL, 139, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.793607'),
(138, 1, NULL, 140, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.793943'),
(139, 1, NULL, 141, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.794273'),
(140, 1, NULL, 142, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.794611'),
(141, 1, NULL, 143, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.794956'),
(142, 1, NULL, 144, 1, 1, 47.000000, 0.000000, '2026-11-27 10:30:47.927683'),
(143, 1, NULL, 145, 1, 1, 44.000000, 0.000000, '2026-11-27 10:30:47.941805'),
(144, 1, NULL, 146, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.796016'),
(145, 1, NULL, 147, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.796325'),
(146, 1, NULL, 148, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.796638'),
(147, 1, NULL, 149, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.796987'),
(148, 1, NULL, 150, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.797314'),
(149, 1, NULL, 151, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.797665'),
(150, 1, NULL, 152, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.797963'),
(151, 1, NULL, 153, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.798326'),
(152, 1, NULL, 154, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.798709'),
(153, 1, NULL, 155, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.799078'),
(154, 1, NULL, 156, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.799411'),
(155, 1, NULL, 157, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.799767'),
(156, 1, NULL, 158, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.800197'),
(157, 1, NULL, 159, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.800658'),
(158, 1, NULL, 160, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.801029'),
(159, 1, NULL, 161, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.801389'),
(160, 1, NULL, 162, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.801740'),
(161, 1, NULL, 163, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.802120'),
(162, 1, NULL, 164, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.802477'),
(163, 1, NULL, 165, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.802841'),
(164, 1, NULL, 166, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.803213'),
(165, 1, NULL, 167, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.803623'),
(166, 1, NULL, 168, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.803997'),
(167, 1, NULL, 169, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.804338'),
(168, 1, NULL, 170, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.804734'),
(169, 1, NULL, 171, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.805113'),
(170, 1, NULL, 172, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.805493'),
(171, 1, NULL, 173, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.805867'),
(172, 1, NULL, 174, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.806255'),
(173, 1, NULL, 175, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.806623'),
(174, 1, NULL, 176, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.806987'),
(175, 1, NULL, 177, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.807362'),
(176, 1, NULL, 178, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.807694'),
(177, 1, NULL, 179, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.810041'),
(178, 1, NULL, 180, 1, 1, 49.000000, 0.000000, '2026-11-26 00:14:29.089745'),
(179, 1, NULL, 181, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.810824'),
(180, 1, NULL, 182, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.811333'),
(181, 1, NULL, 183, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.811781'),
(182, 1, NULL, 184, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.812116'),
(183, 1, NULL, 185, 1, 1, 48.000000, 0.000000, '2026-11-26 00:14:29.082843'),
(184, 1, NULL, 186, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.812917'),
(185, 1, NULL, 187, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.813257'),
(186, 1, NULL, 188, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.813568'),
(187, 1, NULL, 189, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.813834'),
(188, 1, NULL, 190, 1, 1, 49.000000, 0.000000, '2026-11-25 14:20:36.103771'),
(189, 1, NULL, 191, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.814450'),
(190, 1, NULL, 192, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.814768'),
(191, 1, NULL, 193, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.815059'),
(192, 1, NULL, 194, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.815386'),
(193, 1, NULL, 195, 1, 1, 50.000000, 0.000000, '2026-11-06 04:02:55.815655'),
(194, 1, NULL, 196, 1, 1, 0.000000, 0.000000, '2026-11-06 11:14:56.064148');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `guias_remision`
--

CREATE TABLE `guias_remision` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `almacen_origen_id` bigint(20) UNSIGNED NOT NULL,
  `venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `serie` varchar(8) NOT NULL,
  `correlativo` bigint(20) UNSIGNED NOT NULL,
  `motivo_traslado` varchar(80) NOT NULL,
  `modalidad_traslado` varchar(30) NOT NULL,
  `transportista_ruc` char(11) DEFAULT NULL,
  `transportista_nombre` varchar(180) DEFAULT NULL,
  `direccion_origen` varchar(255) NOT NULL,
  `direccion_destino` varchar(255) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'borrador',
  `emitida_en` datetime(6) DEFAULT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `imagenes_variantes`
--

CREATE TABLE `imagenes_variantes` (
  `id` int(10) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED NOT NULL,
  `ruta_imagen` varchar(255) NOT NULL,
  `imagen_principal` tinyint(1) DEFAULT 0,
  `orden` int(11) DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `integraciones`
--

CREATE TABLE `integraciones` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(80) NOT NULL,
  `nombre` varchar(140) NOT NULL,
  `proveedor` varchar(100) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 0,
  `referencia_secreto` varchar(255) DEFAULT NULL COMMENT 'Referencia a gestor externo; no guardar secretos ni tokens',
  `configuracion_publica` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`configuracion_publica`)),
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6) ON UPDATE current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `intentos_pago`
--

CREATE TABLE `intentos_pago` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `pedido_id` int(10) UNSIGNED NOT NULL,
  `medio_pago_id` bigint(20) UNSIGNED NOT NULL,
  `pago_id` bigint(20) UNSIGNED DEFAULT NULL,
  `proveedor` varchar(100) NOT NULL,
  `clave_idempotencia` char(64) NOT NULL,
  `referencia_externa` varchar(160) DEFAULT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'iniciado',
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `importe` decimal(15,2) NOT NULL,
  `codigo_respuesta` varchar(80) DEFAULT NULL,
  `detalle_seguro` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Solo contenido saneado; no PAN, CVV, tokens ni secretos' CHECK (json_valid(`detalle_seguro`)),
  `solicitado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `respondido_en` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `lineas_asientos`
--

CREATE TABLE `lineas_asientos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `asiento_id` bigint(20) UNSIGNED NOT NULL,
  `cuenta_id` bigint(20) UNSIGNED NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `debe` decimal(15,2) NOT NULL DEFAULT 0.00,
  `haber` decimal(15,2) NOT NULL DEFAULT 0.00,
  `moneda` char(3) NOT NULL DEFAULT 'PEN'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logistica_mayorista`
--

CREATE TABLE `logistica_mayorista` (
  `pedido_id` int(10) UNSIGNED NOT NULL,
  `exportador` varchar(160) DEFAULT NULL,
  `direccion_exportador` varchar(255) DEFAULT NULL,
  `contacto_exportador` varchar(160) DEFAULT NULL,
  `direccion_consignatario` varchar(255) DEFAULT NULL,
  `contacto_consignatario` varchar(160) DEFAULT NULL,
  `factura_numero` varchar(80) DEFAULT NULL,
  `factura_fecha` date DEFAULT NULL,
  `orden_compra` varchar(80) DEFAULT NULL,
  `carta_credito` varchar(100) DEFAULT NULL,
  `fecha_emision` date DEFAULT NULL,
  `pais_origen` varchar(100) DEFAULT NULL,
  `lugar_carga` varchar(160) DEFAULT NULL,
  `puerto_descarga` varchar(160) DEFAULT NULL,
  `direccion_entrega` varchar(255) DEFAULT NULL,
  `descripcion_mercancia` text DEFAULT NULL,
  `codigo_hs` varchar(40) DEFAULT NULL,
  `cantidad_unidades` int(10) UNSIGNED DEFAULT NULL,
  `bultos` varchar(160) DEFAULT NULL,
  `tipo_embalaje` varchar(100) DEFAULT NULL,
  `dimensiones` varchar(120) DEFAULT NULL,
  `volumen_m3` decimal(10,3) DEFAULT NULL,
  `peso_neto` decimal(10,2) DEFAULT NULL,
  `peso_bruto` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `lotes_trabajos`
--

CREATE TABLE `lotes_trabajos` (
  `id` varchar(255) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `cantidad_trabajos` int(11) NOT NULL,
  `cantidad_trabajos_pendientes` int(11) NOT NULL,
  `cantidad_trabajos_fallidos` int(11) NOT NULL,
  `identificadores_trabajos_fallidos` longtext NOT NULL,
  `opciones` mediumtext DEFAULT NULL,
  `cancelado_en` int(11) DEFAULT NULL,
  `creado_en` int(11) NOT NULL,
  `finalizado_en` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marcas`
--

CREATE TABLE `marcas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `logo_path` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6) ON UPDATE current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `marcas`
--

INSERT INTO `marcas` (`id`, `empresa_id`, `nombre`, `descripcion`, `logo_path`, `activo`, `creado_en`, `actualizado_en`) VALUES
(1, 1, 'Apple', NULL, NULL, 1, '2026-11-11 21:25:18.921346', '2026-11-11 21:25:18.921346'),
(2, 1, 'Beats', NULL, NULL, 1, '2026-11-11 21:25:18.930963', '2026-11-11 21:25:18.930963'),
(3, 1, 'Honor', NULL, NULL, 1, '2026-11-11 21:25:18.933542', '2026-11-11 21:25:18.933542'),
(4, 1, 'JBL', NULL, NULL, 1, '2026-11-11 21:25:18.936161', '2026-11-11 21:25:18.936161'),
(5, 1, 'Oppo', NULL, NULL, 1, '2026-11-11 21:25:18.938865', '2026-11-11 21:25:18.938865'),
(6, 1, 'Samsung', NULL, NULL, 1, '2026-11-11 21:25:18.941242', '2026-11-11 21:25:18.941242'),
(7, 1, 'Technology CELL', NULL, NULL, 1, '2026-11-11 21:25:18.943737', '2026-11-11 21:25:18.943737'),
(8, 1, 'Xiaomi', NULL, NULL, 1, '2026-11-11 21:25:18.946469', '2026-11-11 21:25:18.946469');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `medios_pago`
--

CREATE TABLE `medios_pago` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `requiere_caja` tinyint(1) NOT NULL DEFAULT 0,
  `requiere_banco` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mensajes_contacto`
--

CREATE TABLE `mensajes_contacto` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `contacto` varchar(160) NOT NULL,
  `mensaje` text NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'Nuevo',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `mensajes_contacto`
--

INSERT INTO `mensajes_contacto` (`id`, `nombre`, `contacto`, `mensaje`, `estado`, `creado_en`) VALUES
(1, 'Rolando pajares Rojas', '987654321', 'tiene el celular samsung', 'Nuevo', '2026-12-07 02:26:47');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `menus`
--

CREATE TABLE `menus` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(80) NOT NULL,
  `nombre` varchar(140) NOT NULL,
  `contexto` varchar(40) NOT NULL DEFAULT 'sidebar',
  `habilitado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `menus`
--

INSERT INTO `menus` (`id`, `codigo`, `nombre`, `contexto`, `habilitado`, `creado_en`, `actualizado_en`) VALUES
(1, 'administrador.sidebar', 'Barra lateral - Administrador', 'sidebar', 1, '2026-11-12 06:13:35', '2026-11-12 06:13:35'),
(2, 'compras_logistica.sidebar', 'Barra lateral - Compras logistica', 'sidebar', 1, '2026-11-12 06:13:35', '2026-11-12 06:13:35'),
(3, 'ventas_mayoristas.sidebar', 'Barra lateral - Ventas mayoristas', 'sidebar', 1, '2026-11-12 06:13:35', '2026-11-12 06:13:35'),
(4, 'ventas_minoristas.sidebar', 'Barra lateral - Ventas minoristas', 'sidebar', 1, '2026-11-12 06:13:35', '2026-11-12 06:13:35'),
(5, 'marketing.sidebar', 'Barra lateral - Marketing', 'sidebar', 1, '2026-11-12 06:13:35', '2026-11-12 06:13:35'),
(6, 'cliente_mayorista.sidebar', 'Barra lateral - Cliente mayorista', 'sidebar', 1, '2026-11-12 06:13:35', '2026-11-12 06:13:35'),
(7, 'cliente_minorista.sidebar', 'Barra lateral - Cliente minorista', 'sidebar', 1, '2026-11-12 06:13:35', '2026-11-12 06:13:35');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `migraciones_laravel`
--

CREATE TABLE `migraciones_laravel` (
  `id` int(10) UNSIGNED NOT NULL,
  `migracion` varchar(255) NOT NULL,
  `lote` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modulos`
--

CREATE TABLE `modulos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(80) NOT NULL,
  `nombre` varchar(140) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `icono` varchar(100) DEFAULT NULL,
  `orden` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `habilitado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `modulos`
--

INSERT INTO `modulos` (`id`, `codigo`, `nombre`, `descripcion`, `icono`, `orden`, `habilitado`, `creado_en`, `actualizado_en`) VALUES
(1, 'panel', 'Panel global', NULL, 'bi-speedometer2', 0, 1, NULL, '2026-11-12 06:13:34'),
(2, 'organizacion', 'Organización y sedes', NULL, 'bi-buildings', 1, 1, NULL, '2026-11-12 06:13:34'),
(3, 'seguridad', 'Seguridad y delegación', NULL, 'bi-shield-lock', 2, 1, NULL, '2026-11-12 06:13:34'),
(4, 'productos', 'Productos y catálogo', NULL, 'bi-phone', 3, 1, NULL, '2026-11-12 06:13:34'),
(5, 'categorias', 'Categorías', NULL, 'bi-diagram-3', 4, 1, NULL, '2026-11-12 06:13:34'),
(6, 'inventario', 'Inventario y logística', NULL, 'bi-boxes', 5, 1, NULL, '2026-11-12 06:13:34'),
(7, 'ventas', 'Ventas', NULL, 'bi-cart-check', 6, 1, NULL, '2026-11-12 06:13:34'),
(8, 'pedidos', 'Pedidos', NULL, 'bi-receipt', 7, 1, NULL, '2026-11-12 06:13:34'),
(9, 'compras', 'Compras', NULL, 'bi-cart-plus', 8, 1, NULL, '2026-11-12 06:13:34'),
(10, 'cotizaciones', 'Cotizaciones', NULL, 'bi-file-earmark-text', 9, 1, NULL, '2026-11-12 06:13:34'),
(11, 'clientes', 'Clientes', NULL, 'bi-people', 10, 1, NULL, '2026-11-12 06:13:34'),
(12, 'proveedores', 'Proveedores', NULL, 'bi-truck', 11, 1, NULL, '2026-11-12 06:13:34'),
(13, 'devoluciones', 'Devoluciones y garantías', NULL, 'bi-arrow-counterclockwise', 12, 1, NULL, '2026-11-12 06:13:34'),
(14, 'soporte', 'Soporte y reclamos', NULL, 'bi-headset', 13, 1, NULL, '2026-11-12 06:13:34'),
(15, 'campanias', 'Campañas', NULL, 'bi-megaphone', 14, 1, NULL, '2026-11-12 06:13:34'),
(16, 'cupones', 'Promociones y cupones', NULL, 'bi-ticket-perforated', 15, 1, NULL, '2026-11-12 06:13:34'),
(17, 'segmentos', 'Segmentos de clientes', NULL, 'bi-diagram-3', 16, 1, NULL, '2026-11-12 06:13:34'),
(18, 'reportes', 'Reportes', NULL, 'bi-bar-chart', 17, 1, NULL, '2026-11-12 06:13:34'),
(19, 'auditoria', 'Auditoría', NULL, 'bi-shield-check', 18, 1, NULL, '2026-11-12 06:13:34'),
(20, 'pagos', 'Pagos y cobros', NULL, 'bi-credit-card', 19, 1, NULL, '2026-11-12 06:13:34'),
(21, 'facturacion', 'Facturación electrónica', NULL, 'bi-receipt-cutoff', 20, 1, NULL, '2026-11-12 06:13:34'),
(22, 'reembolsos', 'Reembolsos', NULL, 'bi-arrow-return-left', 21, 1, NULL, '2026-11-12 06:13:34'),
(23, 'notificaciones', 'Notificaciones', NULL, 'bi-bell', 22, 1, NULL, '2026-11-12 06:13:34'),
(24, 'integraciones', 'Integraciones', NULL, 'bi-plug', 23, 1, NULL, '2026-11-12 06:13:34'),
(25, 'respaldos', 'Respaldos', NULL, 'bi-database-gear', 24, 1, NULL, '2026-11-12 06:13:34'),
(26, 'configuracion', 'Configuración', NULL, 'bi-gear', 25, 1, NULL, '2026-11-12 06:13:34'),
(27, 'analitica', 'Análisis', NULL, 'bi-graph-up-arrow', 26, 1, NULL, '2026-11-12 06:13:34'),
(28, 'catalogo', 'Ecommerce público', NULL, 'bi-shop', 27, 1, NULL, '2026-11-12 06:13:34'),
(29, 'cuenta', 'Cuenta personal', NULL, 'bi-person-circle', 28, 1, NULL, '2026-11-12 06:13:34');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_bancarios`
--

CREATE TABLE `movimientos_bancarios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cuenta_bancaria_id` bigint(20) UNSIGNED NOT NULL,
  `pago_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tipo` varchar(40) NOT NULL,
  `importe` decimal(15,2) NOT NULL,
  `referencia` varchar(120) DEFAULT NULL,
  `ocurrido_en` datetime(6) NOT NULL,
  `conciliado` tinyint(1) NOT NULL DEFAULT 0,
  `conciliado_en` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_caja`
--

CREATE TABLE `movimientos_caja` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sesion_caja_id` bigint(20) UNSIGNED NOT NULL,
  `pago_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tipo` varchar(40) NOT NULL,
  `direccion` enum('entrada','salida') NOT NULL,
  `importe` decimal(15,2) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_dispositivos`
--

CREATE TABLE `movimientos_dispositivos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `dispositivo_id` bigint(20) UNSIGNED NOT NULL,
  `movimiento_inventario_id` bigint(20) UNSIGNED NOT NULL,
  `estado_anterior` varchar(30) DEFAULT NULL,
  `estado_nuevo` varchar(30) NOT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_inventario`
--

CREATE TABLE `movimientos_inventario` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tipo_movimiento` varchar(30) NOT NULL,
  `cantidad` decimal(18,6) NOT NULL COMMENT 'Entrada y salida como magnitud; ajuste como delta firmado',
  `notas` varchar(500) NOT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `almacen_id` bigint(20) UNSIGNED DEFAULT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `documento_tipo` varchar(60) DEFAULT NULL,
  `documento_id` varchar(80) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `movimientos_inventario`
--

INSERT INTO `movimientos_inventario` (`id`, `producto_id`, `usuario_id`, `tipo_movimiento`, `cantidad`, `notas`, `creado_en`, `empresa_id`, `sede_id`, `almacen_id`, `variante_id`, `documento_tipo`, `documento_id`) VALUES
(1, 145, NULL, 'salida', 2.000000, 'Salida por pedido #1', '2026-11-12 03:09:01.000000', 1, 1, 1, NULL, 'pedido', '1'),
(2, 185, NULL, 'salida', 1.000000, 'Salida por pedido #1', '2026-11-12 03:09:01.000000', 1, 1, 1, NULL, 'pedido', '1'),
(3, 75, NULL, 'salida', 1.000000, 'Salida por pedido #2', '2026-11-12 03:11:19.000000', 1, 1, 1, NULL, 'pedido', '2'),
(4, 75, NULL, 'salida', 1.000000, 'Salida por pedido #3', '2026-11-12 03:16:54.000000', 1, 1, 1, NULL, 'pedido', '3'),
(5, 75, NULL, 'salida', 1.000000, 'Salida por pedido #4', '2026-11-12 14:16:48.000000', 1, 1, 1, NULL, 'pedido', '4'),
(6, 22, NULL, 'salida', 1.000000, 'Salida por pedido #5', '2026-11-12 10:00:01.000000', 1, 1, 1, NULL, 'pedido', '5'),
(7, 190, NULL, 'salida', 1.000000, 'Salida por pedido #6', '2026-11-25 14:20:36.000000', 1, 1, 1, NULL, 'pedido', '6'),
(8, 145, NULL, 'salida', 3.000000, 'Salida por pedido #7', '2026-11-25 23:50:52.000000', 1, 1, 1, NULL, 'pedido', '7'),
(9, 185, NULL, 'salida', 1.000000, 'Salida por pedido #8', '2026-11-26 00:14:29.000000', 1, 1, 1, NULL, 'pedido', '8'),
(10, 180, NULL, 'salida', 1.000000, 'Salida por pedido #8', '2026-11-26 00:14:29.000000', 1, 1, 1, NULL, 'pedido', '8'),
(11, 144, NULL, 'salida', 1.000000, 'Salida por pedido #9', '2026-11-26 00:16:35.000000', 1, 1, 1, NULL, 'pedido', '9'),
(12, 135, NULL, 'salida', 2.000000, 'Salida por pedido #10', '2026-11-27 10:30:47.000000', 1, 1, 1, NULL, 'pedido', '10'),
(13, 144, NULL, 'salida', 1.000000, 'Salida por pedido #10', '2026-11-27 10:30:47.000000', 1, 1, 1, NULL, 'pedido', '10'),
(14, 75, NULL, 'salida', 1.000000, 'Salida por pedido #10', '2026-11-27 10:30:47.000000', 1, 1, 1, NULL, 'pedido', '10'),
(15, 145, NULL, 'salida', 1.000000, 'Salida por pedido #10', '2026-11-27 10:30:47.000000', 1, 1, 1, NULL, 'pedido', '10');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

CREATE TABLE `notificaciones` (
  `id` char(36) NOT NULL,
  `tipo` varchar(255) NOT NULL,
  `tipo_notificable` varchar(255) NOT NULL,
  `notificable_id` bigint(20) UNSIGNED NOT NULL,
  `datos` text NOT NULL,
  `leido_en` timestamp NULL DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(60) NOT NULL,
  `tipo` enum('cobro','pago','reembolso') NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'registrado',
  `medio_pago_id` bigint(20) UNSIGNED NOT NULL,
  `sesion_caja_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cuenta_bancaria_id` bigint(20) UNSIGNED DEFAULT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pedido_id` int(10) UNSIGNED DEFAULT NULL,
  `venta_id` bigint(20) UNSIGNED DEFAULT NULL,
  `compra_id` int(10) UNSIGNED DEFAULT NULL,
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `importe` decimal(15,2) NOT NULL,
  `referencia` varchar(120) DEFAULT NULL,
  `fecha_pago` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pantallas`
--

CREATE TABLE `pantallas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `modulo_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(120) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `ruta` varchar(160) DEFAULT NULL,
  `icono` varchar(100) DEFAULT NULL,
  `habilitada` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pantallas`
--

INSERT INTO `pantallas` (`id`, `modulo_id`, `codigo`, `nombre`, `ruta`, `icono`, `habilitada`, `creado_en`, `actualizado_en`) VALUES
(1, 1, 'admin.dashboard', 'Dashboard global', 'management.dashboard', 'bi-speedometer2', 1, NULL, '2026-11-12 06:13:34'),
(2, 2, 'admin.company', 'Datos de la empresa', 'management.company_settings.data', 'bi-building', 1, NULL, '2026-11-12 06:24:01'),
(3, 3, 'admin.users', 'Gestión de usuarios', 'management.users', 'bi-people', 1, NULL, '2026-11-12 06:13:34'),
(4, 3, 'admin.roles', 'Roles y permisos', 'management.roles_permissions', 'bi-key', 1, NULL, '2026-11-12 06:13:34'),
(5, 3, 'admin.permissions_matrix', 'Matriz de privilegios', 'management.permissions_matrix', 'bi-grid-3x3-gap', 1, NULL, '2026-11-12 06:13:34'),
(6, 3, 'admin.user_assignments', 'Asignaciones globales y por sede', 'management.user_assignments', 'bi-person-gear', 1, NULL, '2026-11-12 06:13:34'),
(7, 3, 'admin.menus', 'Menús y submenús dinámicos', 'management.menus', 'bi-list-nested', 1, NULL, '2026-11-12 06:13:34'),
(8, 3, 'admin.modules', 'Módulos y pantallas', 'management.modules', 'bi-grid-3x3-gap', 1, NULL, '2026-11-12 06:13:34'),
(9, 7, 'admin.retail_sales', 'Ventas', 'management.sales', 'bi-cart-check', 1, NULL, '2026-11-12 06:13:34'),
(10, 7, 'admin.wholesale_sales', 'Ventas mayoristas', NULL, 'bi-box-seam', 0, NULL, '2026-11-12 06:13:34'),
(11, 8, 'admin.online_orders', 'Pedidos online', 'management.orders', 'bi-bag-check', 1, NULL, '2026-11-12 06:13:34'),
(12, 9, 'admin.purchases', 'Compras', 'management.purchases', 'bi-cart-plus', 1, NULL, '2026-11-12 06:13:34'),
(13, 10, 'admin.quotations', 'Cotizaciones', 'management.quotations', 'bi-file-earmark-text', 1, NULL, '2026-11-12 06:13:34'),
(14, 11, 'admin.customers', 'Clientes', 'management.customers', 'bi-people', 1, NULL, '2026-11-12 06:13:34'),
(15, 12, 'admin.suppliers', 'Proveedores', 'management.suppliers', 'bi-truck', 1, NULL, '2026-11-12 06:13:34'),
(16, 13, 'admin.returns', 'Devoluciones y garantías', 'management.returns', 'bi-arrow-counterclockwise', 1, NULL, '2026-11-12 06:13:34'),
(17, 4, 'admin.products', 'Productos y categorías', 'management.products', 'bi-phone', 1, NULL, '2026-11-12 06:13:34'),
(18, 5, 'admin.categories', 'Categorías', 'management.categories', 'bi-diagram-3', 1, NULL, '2026-11-12 06:13:34'),
(19, 6, 'admin.inventory', 'Inventario por almacén', 'management.inventory', 'bi-boxes', 1, NULL, '2026-11-12 06:13:34'),
(20, 6, 'admin.stock_movements', 'Movimientos de inventario', 'management.inventory', 'bi-arrow-left-right', 1, NULL, '2026-11-12 06:13:34'),
(21, 6, 'admin.transfers', 'Transferencias entre sedes', 'management.inventory.preview.transfers', 'bi-arrow-left-right', 1, NULL, '2026-11-12 06:13:34'),
(22, 6, 'admin.shipments', 'Envíos y entregas', 'management.inventory.preview.shipments', 'bi-truck', 0, NULL, '2026-11-12 06:13:34'),
(23, 6, 'admin.imei', 'IMEI y números de serie', 'management.inventory.preview.serials', 'bi-upc-scan', 0, NULL, '2026-11-12 06:13:34'),
(24, 20, 'admin.payments', 'Pagos y cobros', 'management.payments', 'bi-credit-card', 1, NULL, '2026-11-12 06:13:34'),
(25, 20, 'admin.cash_registers', 'Cajas, aperturas y cierres', 'management.payments.preview.cash_registers', 'bi-cash-stack', 1, NULL, '2026-11-12 06:13:34'),
(26, 20, 'admin.receivables', 'Cuentas por cobrar y pagar', 'management.payments.preview.accounts', 'bi-journal-text', 1, NULL, '2026-11-12 06:13:34'),
(27, 22, 'admin.refunds', 'Reembolsos', 'management.refunds', 'bi-arrow-return-left', 1, NULL, '2026-11-12 06:13:34'),
(28, 21, 'admin.electronic_invoices', 'Comprobantes de pago', 'management.billing', 'bi-receipt', 1, NULL, '2026-11-12 06:13:34'),
(29, 28, 'admin.public_catalog', 'Catálogo público', 'catalog.index', 'bi-shop', 1, NULL, '2026-11-12 06:13:34'),
(30, 4, 'admin.prices', 'Precios minoristas y mayoristas', 'management.products', 'bi-tags', 1, NULL, '2026-11-12 06:13:34'),
(31, 15, 'admin.campaigns', 'Campañas publicitarias', 'management.campaigns', 'bi-megaphone', 1, NULL, '2026-11-12 06:13:34'),
(32, 16, 'admin.promotions', 'Promociones y cupones', 'management.coupons', 'bi-ticket-perforated', 1, NULL, '2026-11-12 06:13:34'),
(33, 17, 'admin.segments', 'Segmentación de clientes', 'management.segments', 'bi-diagram-3', 1, NULL, '2026-11-12 06:13:34'),
(34, 26, 'admin.store_settings', 'Configuración de la tienda virtual', 'management.commercial_settings', 'bi-sliders', 0, NULL, '2026-11-12 06:13:34'),
(35, 18, 'admin.reports', 'Reportes globales', 'management.reports', 'bi-bar-chart', 1, NULL, '2026-11-12 06:13:34'),
(36, 18, 'admin.site_reports', 'Reportes por sede', NULL, 'bi-buildings', 0, NULL, '2026-11-12 06:13:34'),
(37, 19, 'admin.audit', 'Auditoría de operaciones', 'management.audit', 'bi-shield-check', 1, NULL, '2026-11-12 06:13:34'),
(38, 19, 'admin.role_history', 'Historial de roles y permisos', NULL, 'bi-clock-history', 0, NULL, '2026-11-12 06:13:34'),
(39, 19, 'admin.security_events', 'Eventos de seguridad', 'management.audit', 'bi-shield-exclamation', 0, NULL, '2026-11-12 06:13:34'),
(40, 18, 'admin.exports', 'Exportaciones autorizadas', 'management.reports', 'bi-download', 1, NULL, '2026-11-12 06:13:34'),
(41, 26, 'admin.general_settings', 'Configuración general', 'management.general_settings', 'bi-gear', 1, NULL, '2026-11-12 06:13:34'),
(42, 24, 'admin.integrations', 'Integraciones', 'management.integrations', 'bi-plug', 1, NULL, '2026-11-12 06:13:34'),
(43, 23, 'admin.notifications', 'Notificaciones del sistema', 'management.notifications', 'bi-bell', 1, NULL, '2026-11-12 06:13:34'),
(44, 26, 'admin.security_settings', 'Configuración de seguridad', 'management.security_settings', 'bi-shield-lock', 1, NULL, '2026-11-12 06:13:34'),
(45, 25, 'admin.backups', 'Respaldos y recuperación', 'management.backups', 'bi-database-gear', 1, NULL, '2026-11-12 06:13:34'),
(46, 29, 'account.profile', 'Mi perfil', 'management.account', 'bi-person-circle', 1, NULL, '2026-11-12 06:13:34'),
(47, 1, 'account.dashboard', 'Mi panel', 'dashboard', 'bi-house', 1, NULL, '2026-11-12 06:13:34'),
(48, 8, 'account.orders', 'Mis pedidos', 'orders.index', 'bi-bag-check', 1, NULL, '2026-11-12 06:13:34'),
(49, 10, 'account.quotations', 'Mis cotizaciones', 'quotations.index', 'bi-file-earmark-text', 1, NULL, '2026-11-12 06:13:34'),
(50, 29, 'account.edit', 'Editar datos personales', 'management.account', 'bi-person', 1, NULL, '2026-11-12 06:13:34'),
(51, 29, 'account.security', 'Seguridad de la cuenta', 'management.account.security', 'bi-shield-check', 1, NULL, '2026-11-12 06:13:34'),
(52, 29, 'account.sessions', 'Sesiones y dispositivos activos', 'management.account.sessions', 'bi-pc-display-horizontal', 1, NULL, '2026-11-12 06:13:34'),
(53, 29, 'account.preferences', 'Preferencias de visualización', 'management.account.preferences', 'bi-sliders', 1, NULL, '2026-11-12 06:13:34'),
(54, 29, 'account.activity', 'Mi actividad reciente', 'management.account.activity', 'bi-clock-history', 1, NULL, '2026-11-12 06:13:34'),
(55, 14, 'support.reclamos', 'Soporte y reclamos', 'management.support', 'bi-headset', 1, NULL, '2026-11-12 06:13:34'),
(56, 2, 'admin.warehouses', 'Almacenes', 'management.company_settings.warehouses', 'bi-house-gear', 1, NULL, '2026-11-12 06:24:01'),
(57, 2, 'admin.staff', 'Personal por sede', 'management.company_settings.staff', 'bi-person-workspace', 1, NULL, '2026-11-12 06:25:16');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int(10) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cliente_invitado_nombre` varchar(160) DEFAULT NULL,
  `cliente_invitado_correo` varchar(160) DEFAULT NULL,
  `cliente_invitado_telefono` varchar(30) DEFAULT NULL,
  `token_acceso_publico` char(64) DEFAULT NULL,
  `direccion_entrega_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`direccion_entrega_snapshot`)),
  `total` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cupon_codigo` varchar(50) DEFAULT NULL,
  `estado` varchar(40) NOT NULL DEFAULT 'Pendiente',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `cotizacion_id` int(10) UNSIGNED DEFAULT NULL,
  `canal` varchar(30) DEFAULT NULL COMMENT 'Canal no confirmado cuando es NULL',
  `tipo_venta` varchar(30) DEFAULT NULL COMMENT 'Propuesta A21, pendiente validar semantica de canal',
  `observaciones` varchar(500) DEFAULT NULL COMMENT 'Propuesta A21, sin importacion historica implicita',
  `cupon_id` bigint(20) UNSIGNED DEFAULT NULL,
  `direccion_entrega_id` bigint(20) UNSIGNED DEFAULT NULL,
  `direccion_facturacion_id` bigint(20) UNSIGNED DEFAULT NULL,
  `direccion_entrega_historica` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`direccion_entrega_historica`)),
  `direccion_facturacion_historica` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`direccion_facturacion_historica`)),
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `almacen_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`id`, `usuario_id`, `cliente_invitado_nombre`, `cliente_invitado_correo`, `cliente_invitado_telefono`, `token_acceso_publico`, `direccion_entrega_snapshot`, `total`, `subtotal`, `descuento`, `cupon_codigo`, `estado`, `creado_en`, `cliente_id`, `cotizacion_id`, `canal`, `tipo_venta`, `observaciones`, `cupon_id`, `direccion_entrega_id`, `direccion_facturacion_id`, `direccion_entrega_historica`, `direccion_facturacion_historica`, `empresa_id`, `sede_id`, `almacen_id`) VALUES
(1, NULL, 'DUVER', '7558911642@untrm.edu.pe', '904278833', 'f40f401acb13c38ebb1f746fde52e052d854f0e6020fe122b7b2e81d313c2da5', '{\"direccion\":\"av, yanacohca\",\"referencia\":null}', 2021.24, 2021.24, 0.00, NULL, 'Pendiente', '2026-11-12 08:09:01', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(2, NULL, 'Duver Pajares', 'pajaresduver@gmail.com', '922 470 651', '1e9f17e6b378dea0ea8f348118297e1f788e7d013f5cb25853c6b8221ecfea91', '{\"direccion\":\"Jr. Amazonas Bagua\",\"referencia\":null}', 275.08, 275.08, 0.00, NULL, 'Pendiente', '2026-11-12 08:11:19', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(3, NULL, 'DUVER ROLANDO PAJARES ROJAS', '7558911642@untrm.edu.pe', '904278833', '54059c1087d4f87938f5e1ec7ef61a13def8919573ac3d8a4db699a03c0c1f3b', '{\"direccion\":\"av, yanacohca\",\"referencia\":\"aerhnjhdgj\"}', 275.08, 275.08, 0.00, NULL, 'Pendiente', '2026-11-12 08:16:54', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(4, NULL, 'DUVER ROLANDO PAJARES ROJAS', '7558911642@untrm.edu.pe', '904278833', 'a37b52a0e1513c94e77c4eada6f1f0c2c9e9545899208f06203916abcf791565', '{\"direccion\":\"av, yanacohca\",\"referencia\":\"segundo piso\"}', 275.08, 275.08, 0.00, NULL, 'Entregado', '2026-11-12 19:16:48', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(5, NULL, 'DUVER ROLANDO PAJARES ROJAS', '7558911642@untrm.edu.pe', '904278833', '7e3e0a119bdfeec3d11be5c82a1b9ebc59048cf9948254c5cc19ea479b5a71d3', '{\"direccion\":\"av, yanacohca\",\"referencia\":null}', 439.12, 439.12, 0.00, NULL, 'Entregado', '2026-11-12 15:00:01', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(6, NULL, 'Duver Pajares', 'pajaresduver@gmail.com', '922 470 651', 'efc1a7351cb01c2f5de32caaa767d5f489899299dca71dc5be7fee0688b26eb4', '{\"direccion\":\"Jr. Amazonas Bagua\",\"referencia\":\"piso jdsjfakjd\"}', 3219.08, 3219.08, 0.00, NULL, 'Pendiente', '2026-11-25 19:20:36', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(7, NULL, 'Duver Pajares', 'pajaresduver@gmail.com', '922 470 651', 'e4671379277319c292dc4ed16edcf998e0b4e4655bba75cf83eb8e008629b44e', '{\"direccion\":\"Jr. Amazonas Bagua\",\"referencia\":\"jl\\u00f1gsdflg{\"}', 549.24, 549.24, 0.00, NULL, 'Pendiente', '2026-11-26 04:50:52', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(8, NULL, 'DUVER ROLANDO PAJARES ROJAS', '7558911642@untrm.edu.pe', '904278833', '14030ca06af34e4d08745f16cdb790d0c3a49335d66077d853bd0c4340ae6f60', '{\"direccion\":\"av, yanacohca\",\"referencia\":\"jfgjfgh hgjfghghf\"}', 3126.16, 3126.16, 0.00, NULL, 'Pendiente', '2026-11-26 05:14:29', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(9, NULL, 'DUVER ROLANDO PAJARES ROJAS', '7558911642@untrm.edu.pe', '904278833', 'd47ec1c844a11b77b126d29587c688e1c44101a844a7ceb0e570de6b61be6676', '{\"direccion\":\"av, yanacohca\",\"referencia\":\"jdsfjsjdlfjsd skdakld  lskd\"}', 309.26, 309.26, 0.00, NULL, 'Pendiente', '2026-11-26 05:16:35', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1),
(10, NULL, 'DUVER ROLANDO PAJARES ROJAS', '7558911642@untrm.edu.pe', '904278833', '3a92b3a8ac848851336d34e6f14e95f78ce46ac0fc955eaf3dfafe9a23f275f2', '{\"direccion\":\"av, yanacohca\",\"referencia\":\"dfd fdf\"}', 9965.58, 9965.58, 0.00, NULL, 'Pendiente', '2026-11-27 15:30:47', NULL, NULL, 'ecommerce', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfiles_inteligentes_productos`
--

CREATE TABLE `perfiles_inteligentes_productos` (
  `producto_id` int(10) UNSIGNED NOT NULL,
  `puntuacion_rendimiento` tinyint(3) UNSIGNED NOT NULL DEFAULT 70,
  `puntuacion_camara` tinyint(3) UNSIGNED NOT NULL DEFAULT 70,
  `puntuacion_bateria` tinyint(3) UNSIGNED NOT NULL DEFAULT 70,
  `puntuacion_valor` tinyint(3) UNSIGNED NOT NULL DEFAULT 70,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfil_campos`
--

CREATE TABLE `perfil_campos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(80) NOT NULL,
  `etiqueta` varchar(120) NOT NULL,
  `tipo` varchar(30) NOT NULL DEFAULT 'text',
  `opciones` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`opciones`)),
  `orden` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `permisos`
--

CREATE TABLE `permisos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `modulo_id` bigint(20) UNSIGNED NOT NULL,
  `pantalla_id` bigint(20) UNSIGNED DEFAULT NULL,
  `codigo` varchar(160) NOT NULL,
  `accion` varchar(60) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `es_sistema` tinyint(1) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `permisos`
--

INSERT INTO `permisos` (`id`, `modulo_id`, `pantalla_id`, `codigo`, `accion`, `nombre`, `es_sistema`, `activo`, `creado_en`, `actualizado_en`) VALUES
(1, 1, NULL, 'gestion.panel.consultar', 'consultar', 'Consultar - Panel global', 1, 1, NULL, '2026-11-12 06:13:34'),
(2, 2, NULL, 'gestion.organizacion.consultar', 'consultar', 'Consultar - Organización y sedes', 1, 1, NULL, '2026-11-12 06:13:34'),
(3, 2, NULL, 'gestion.organizacion.actualizar', 'actualizar', 'Actualizar - Organización y sedes', 1, 1, NULL, '2026-11-12 06:13:34'),
(4, 3, NULL, 'gestion.seguridad.consultar', 'consultar', 'Consultar - Seguridad y delegación', 1, 1, NULL, '2026-11-12 06:13:34'),
(5, 3, NULL, 'gestion.seguridad.crear', 'crear', 'Crear - Seguridad y delegación', 1, 1, NULL, '2026-11-12 06:13:34'),
(6, 3, NULL, 'gestion.seguridad.actualizar', 'actualizar', 'Actualizar - Seguridad y delegación', 1, 1, NULL, '2026-11-12 06:13:34'),
(7, 3, NULL, 'gestion.seguridad.eliminar', 'eliminar', 'Eliminar - Seguridad y delegación', 1, 1, NULL, '2026-11-12 06:13:34'),
(8, 3, NULL, 'gestion.seguridad.asignar', 'asignar', 'Asignar - Seguridad y delegación', 1, 1, NULL, '2026-11-12 06:13:34'),
(9, 3, NULL, 'gestion.seguridad.revocar', 'revocar', 'Revocar - Seguridad y delegación', 1, 1, NULL, '2026-11-12 06:13:34'),
(10, 3, NULL, 'gestion.seguridad.activar', 'activar', 'Activar - Seguridad y delegación', 1, 1, NULL, '2026-11-12 06:13:34'),
(11, 3, NULL, 'gestion.seguridad.exportar', 'exportar', 'Exportar - Seguridad y delegación', 1, 1, NULL, '2026-11-12 06:13:34'),
(12, 4, NULL, 'gestion.productos.consultar', 'consultar', 'Consultar - Productos y catálogo', 1, 1, NULL, '2026-11-12 06:13:34'),
(13, 4, NULL, 'gestion.productos.crear', 'crear', 'Crear - Productos y catálogo', 1, 1, NULL, '2026-11-12 06:13:34'),
(14, 4, NULL, 'gestion.productos.actualizar', 'actualizar', 'Actualizar - Productos y catálogo', 1, 1, NULL, '2026-11-12 06:13:34'),
(15, 4, NULL, 'gestion.productos.eliminar', 'eliminar', 'Eliminar - Productos y catálogo', 1, 1, NULL, '2026-11-12 06:13:34'),
(16, 4, NULL, 'gestion.productos.activar', 'activar', 'Activar - Productos y catálogo', 1, 1, NULL, '2026-11-12 06:13:34'),
(17, 4, NULL, 'gestion.productos.exportar', 'exportar', 'Exportar - Productos y catálogo', 1, 1, NULL, '2026-11-12 06:13:34'),
(18, 5, NULL, 'gestion.categorias.consultar', 'consultar', 'Consultar - Categorías', 1, 1, NULL, '2026-11-12 06:13:34'),
(19, 5, NULL, 'gestion.categorias.crear', 'crear', 'Crear - Categorías', 1, 1, NULL, '2026-11-12 06:13:34'),
(20, 5, NULL, 'gestion.categorias.actualizar', 'actualizar', 'Actualizar - Categorías', 1, 1, NULL, '2026-11-12 06:13:34'),
(21, 5, NULL, 'gestion.categorias.eliminar', 'eliminar', 'Eliminar - Categorías', 1, 1, NULL, '2026-11-12 06:13:34'),
(22, 5, NULL, 'gestion.categorias.activar', 'activar', 'Activar - Categorías', 1, 1, NULL, '2026-11-12 06:13:34'),
(23, 5, NULL, 'gestion.categorias.exportar', 'exportar', 'Exportar - Categorías', 1, 1, NULL, '2026-11-12 06:13:34'),
(24, 6, NULL, 'gestion.inventario.consultar', 'consultar', 'Consultar - Inventario y logística', 1, 1, NULL, '2026-11-12 06:13:34'),
(25, 6, NULL, 'gestion.inventario.ajustar', 'ajustar', 'Ajustar - Inventario y logística', 1, 1, NULL, '2026-11-12 06:13:34'),
(26, 6, NULL, 'gestion.inventario.transferir', 'transferir', 'Transferir - Inventario y logística', 1, 1, NULL, '2026-11-12 06:13:34'),
(27, 6, NULL, 'gestion.inventario.aprobar', 'aprobar', 'Aprobar - Inventario y logística', 1, 1, NULL, '2026-11-12 06:13:34'),
(28, 6, NULL, 'gestion.inventario.exportar', 'exportar', 'Exportar - Inventario y logística', 1, 1, NULL, '2026-11-12 06:13:34'),
(29, 7, NULL, 'gestion.ventas.consultar', 'consultar', 'Consultar - Ventas', 1, 1, NULL, '2026-11-12 06:13:34'),
(30, 7, NULL, 'gestion.ventas.crear', 'crear', 'Crear - Ventas', 1, 1, NULL, '2026-11-12 06:13:34'),
(31, 7, NULL, 'gestion.ventas.actualizar', 'actualizar', 'Actualizar - Ventas', 1, 1, NULL, '2026-11-12 06:13:34'),
(32, 7, NULL, 'gestion.ventas.anular', 'anular', 'Anular - Ventas', 1, 1, NULL, '2026-11-12 06:13:34'),
(33, 7, NULL, 'gestion.ventas.exportar', 'exportar', 'Exportar - Ventas', 1, 1, NULL, '2026-11-12 06:13:34'),
(34, 8, NULL, 'gestion.pedidos.consultar', 'consultar', 'Consultar - Pedidos', 1, 1, NULL, '2026-11-12 06:13:34'),
(35, 8, NULL, 'gestion.pedidos.crear', 'crear', 'Crear - Pedidos', 1, 1, NULL, '2026-11-12 06:13:34'),
(36, 8, NULL, 'gestion.pedidos.actualizar', 'actualizar', 'Actualizar - Pedidos', 1, 1, NULL, '2026-11-12 06:13:34'),
(37, 8, NULL, 'gestion.pedidos.aprobar', 'aprobar', 'Aprobar - Pedidos', 1, 1, NULL, '2026-11-12 06:13:34'),
(38, 8, NULL, 'gestion.pedidos.anular', 'anular', 'Anular - Pedidos', 1, 1, NULL, '2026-11-12 06:13:34'),
(39, 8, NULL, 'gestion.pedidos.exportar', 'exportar', 'Exportar - Pedidos', 1, 1, NULL, '2026-11-12 06:13:34'),
(40, 9, NULL, 'gestion.compras.consultar', 'consultar', 'Consultar - Compras', 1, 1, NULL, '2026-11-12 06:13:34'),
(41, 9, NULL, 'gestion.compras.crear', 'crear', 'Crear - Compras', 1, 1, NULL, '2026-11-12 06:13:34'),
(42, 9, NULL, 'gestion.compras.actualizar', 'actualizar', 'Actualizar - Compras', 1, 1, NULL, '2026-11-12 06:13:34'),
(43, 9, NULL, 'gestion.compras.aprobar', 'aprobar', 'Aprobar - Compras', 1, 1, NULL, '2026-11-12 06:13:34'),
(44, 9, NULL, 'gestion.compras.anular', 'anular', 'Anular - Compras', 1, 1, NULL, '2026-11-12 06:13:34'),
(45, 9, NULL, 'gestion.compras.recibir', 'recibir', 'Recibir - Compras', 1, 1, NULL, '2026-11-12 06:13:34'),
(46, 9, NULL, 'gestion.compras.exportar', 'exportar', 'Exportar - Compras', 1, 1, NULL, '2026-11-12 06:13:34'),
(47, 10, NULL, 'gestion.cotizaciones.consultar', 'consultar', 'Consultar - Cotizaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(48, 10, NULL, 'gestion.cotizaciones.crear', 'crear', 'Crear - Cotizaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(49, 10, NULL, 'gestion.cotizaciones.actualizar', 'actualizar', 'Actualizar - Cotizaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(50, 10, NULL, 'gestion.cotizaciones.aprobar', 'aprobar', 'Aprobar - Cotizaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(51, 10, NULL, 'gestion.cotizaciones.anular', 'anular', 'Anular - Cotizaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(52, 10, NULL, 'gestion.cotizaciones.exportar', 'exportar', 'Exportar - Cotizaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(53, 11, NULL, 'gestion.clientes.consultar', 'consultar', 'Consultar - Clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(54, 11, NULL, 'gestion.clientes.crear', 'crear', 'Crear - Clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(55, 11, NULL, 'gestion.clientes.actualizar', 'actualizar', 'Actualizar - Clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(56, 11, NULL, 'gestion.clientes.eliminar', 'eliminar', 'Eliminar - Clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(57, 11, NULL, 'gestion.clientes.exportar', 'exportar', 'Exportar - Clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(58, 12, NULL, 'gestion.proveedores.consultar', 'consultar', 'Consultar - Proveedores', 1, 1, NULL, '2026-11-12 06:13:34'),
(59, 12, NULL, 'gestion.proveedores.crear', 'crear', 'Crear - Proveedores', 1, 1, NULL, '2026-11-12 06:13:34'),
(60, 12, NULL, 'gestion.proveedores.actualizar', 'actualizar', 'Actualizar - Proveedores', 1, 1, NULL, '2026-11-12 06:13:34'),
(61, 12, NULL, 'gestion.proveedores.eliminar', 'eliminar', 'Eliminar - Proveedores', 1, 1, NULL, '2026-11-12 06:13:34'),
(62, 12, NULL, 'gestion.proveedores.exportar', 'exportar', 'Exportar - Proveedores', 1, 1, NULL, '2026-11-12 06:13:34'),
(63, 13, NULL, 'gestion.devoluciones.consultar', 'consultar', 'Consultar - Devoluciones y garantías', 1, 1, NULL, '2026-11-12 06:13:34'),
(64, 13, NULL, 'gestion.devoluciones.crear', 'crear', 'Crear - Devoluciones y garantías', 1, 1, NULL, '2026-11-12 06:13:34'),
(65, 13, NULL, 'gestion.devoluciones.actualizar', 'actualizar', 'Actualizar - Devoluciones y garantías', 1, 1, NULL, '2026-11-12 06:13:34'),
(66, 13, NULL, 'gestion.devoluciones.eliminar', 'eliminar', 'Eliminar - Devoluciones y garantías', 1, 1, NULL, '2026-11-12 06:13:34'),
(67, 13, NULL, 'gestion.devoluciones.aprobar', 'aprobar', 'Aprobar - Devoluciones y garantías', 1, 1, NULL, '2026-11-12 06:13:34'),
(68, 13, NULL, 'gestion.devoluciones.anular', 'anular', 'Anular - Devoluciones y garantías', 1, 1, NULL, '2026-11-12 06:13:34'),
(69, 13, NULL, 'gestion.devoluciones.exportar', 'exportar', 'Exportar - Devoluciones y garantías', 1, 1, NULL, '2026-11-12 06:13:34'),
(70, 14, NULL, 'gestion.soporte.consultar', 'consultar', 'Consultar - Soporte y reclamos', 1, 1, NULL, '2026-11-12 06:13:34'),
(71, 14, NULL, 'gestion.soporte.crear', 'crear', 'Crear - Soporte y reclamos', 1, 1, NULL, '2026-11-12 06:13:34'),
(72, 14, NULL, 'gestion.soporte.actualizar', 'actualizar', 'Actualizar - Soporte y reclamos', 1, 1, NULL, '2026-11-12 06:13:34'),
(73, 14, NULL, 'gestion.soporte.aprobar', 'aprobar', 'Aprobar - Soporte y reclamos', 1, 1, NULL, '2026-11-12 06:13:34'),
(74, 14, NULL, 'gestion.soporte.anular', 'anular', 'Anular - Soporte y reclamos', 1, 1, NULL, '2026-11-12 06:13:34'),
(75, 14, NULL, 'gestion.soporte.exportar', 'exportar', 'Exportar - Soporte y reclamos', 1, 1, NULL, '2026-11-12 06:13:34'),
(76, 15, NULL, 'gestion.campanias.consultar', 'consultar', 'Consultar - Campañas', 1, 1, NULL, '2026-11-12 06:13:34'),
(77, 15, NULL, 'gestion.campanias.crear', 'crear', 'Crear - Campañas', 1, 1, NULL, '2026-11-12 06:13:34'),
(78, 15, NULL, 'gestion.campanias.actualizar', 'actualizar', 'Actualizar - Campañas', 1, 1, NULL, '2026-11-12 06:13:34'),
(79, 15, NULL, 'gestion.campanias.eliminar', 'eliminar', 'Eliminar - Campañas', 1, 1, NULL, '2026-11-12 06:13:34'),
(80, 15, NULL, 'gestion.campanias.activar', 'activar', 'Activar - Campañas', 1, 1, NULL, '2026-11-12 06:13:34'),
(81, 15, NULL, 'gestion.campanias.configurar', 'configurar', 'Configurar - Campañas', 1, 1, NULL, '2026-11-12 06:13:34'),
(82, 15, NULL, 'gestion.campanias.exportar', 'exportar', 'Exportar - Campañas', 1, 1, NULL, '2026-11-12 06:13:34'),
(83, 16, NULL, 'gestion.cupones.consultar', 'consultar', 'Consultar - Promociones y cupones', 1, 1, NULL, '2026-11-12 06:13:34'),
(84, 16, NULL, 'gestion.cupones.crear', 'crear', 'Crear - Promociones y cupones', 1, 1, NULL, '2026-11-12 06:13:34'),
(85, 16, NULL, 'gestion.cupones.actualizar', 'actualizar', 'Actualizar - Promociones y cupones', 1, 1, NULL, '2026-11-12 06:13:34'),
(86, 16, NULL, 'gestion.cupones.eliminar', 'eliminar', 'Eliminar - Promociones y cupones', 1, 1, NULL, '2026-11-12 06:13:34'),
(87, 16, NULL, 'gestion.cupones.activar', 'activar', 'Activar - Promociones y cupones', 1, 1, NULL, '2026-11-12 06:13:34'),
(88, 16, NULL, 'gestion.cupones.exportar', 'exportar', 'Exportar - Promociones y cupones', 1, 1, NULL, '2026-11-12 06:13:34'),
(89, 17, NULL, 'gestion.segmentos.consultar', 'consultar', 'Consultar - Segmentos de clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(90, 17, NULL, 'gestion.segmentos.crear', 'crear', 'Crear - Segmentos de clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(91, 17, NULL, 'gestion.segmentos.actualizar', 'actualizar', 'Actualizar - Segmentos de clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(92, 17, NULL, 'gestion.segmentos.eliminar', 'eliminar', 'Eliminar - Segmentos de clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(93, 18, NULL, 'gestion.reportes.consultar', 'consultar', 'Consultar - Reportes', 1, 1, NULL, '2026-11-12 06:13:34'),
(94, 18, NULL, 'gestion.reportes.exportar', 'exportar', 'Exportar - Reportes', 1, 1, NULL, '2026-11-12 06:13:34'),
(95, 19, NULL, 'gestion.auditoria.consultar', 'consultar', 'Consultar - Auditoría', 1, 1, NULL, '2026-11-12 06:13:34'),
(96, 19, NULL, 'gestion.auditoria.exportar', 'exportar', 'Exportar - Auditoría', 1, 1, NULL, '2026-11-12 06:13:34'),
(97, 20, NULL, 'gestion.pagos.consultar', 'consultar', 'Consultar - Pagos y cobros', 1, 1, NULL, '2026-11-12 06:13:34'),
(98, 20, NULL, 'gestion.pagos.crear', 'crear', 'Crear - Pagos y cobros', 1, 1, NULL, '2026-11-12 06:13:34'),
(99, 20, NULL, 'gestion.pagos.actualizar', 'actualizar', 'Actualizar - Pagos y cobros', 1, 1, NULL, '2026-11-12 06:13:34'),
(100, 20, NULL, 'gestion.pagos.aprobar', 'aprobar', 'Aprobar - Pagos y cobros', 1, 1, NULL, '2026-11-12 06:13:34'),
(101, 20, NULL, 'gestion.pagos.anular', 'anular', 'Anular - Pagos y cobros', 1, 1, NULL, '2026-11-12 06:13:34'),
(102, 20, NULL, 'gestion.pagos.exportar', 'exportar', 'Exportar - Pagos y cobros', 1, 1, NULL, '2026-11-12 06:13:34'),
(103, 21, NULL, 'gestion.facturacion.consultar', 'consultar', 'Consultar - Facturación electrónica', 1, 1, NULL, '2026-11-12 06:13:34'),
(104, 21, NULL, 'gestion.facturacion.crear', 'crear', 'Crear - Facturación electrónica', 1, 1, NULL, '2026-11-12 06:13:34'),
(105, 21, NULL, 'gestion.facturacion.actualizar', 'actualizar', 'Actualizar - Facturación electrónica', 1, 1, NULL, '2026-11-12 06:13:34'),
(106, 21, NULL, 'gestion.facturacion.aprobar', 'aprobar', 'Aprobar - Facturación electrónica', 1, 1, NULL, '2026-11-12 06:13:34'),
(107, 21, NULL, 'gestion.facturacion.anular', 'anular', 'Anular - Facturación electrónica', 1, 1, NULL, '2026-11-12 06:13:34'),
(108, 21, NULL, 'gestion.facturacion.emitir', 'emitir', 'Emitir - Facturación electrónica', 1, 1, NULL, '2026-11-12 06:13:34'),
(109, 21, NULL, 'gestion.facturacion.exportar', 'exportar', 'Exportar - Facturación electrónica', 1, 1, NULL, '2026-11-12 06:13:34'),
(110, 22, NULL, 'gestion.reembolsos.consultar', 'consultar', 'Consultar - Reembolsos', 1, 1, NULL, '2026-11-12 06:13:34'),
(111, 22, NULL, 'gestion.reembolsos.crear', 'crear', 'Crear - Reembolsos', 1, 1, NULL, '2026-11-12 06:13:34'),
(112, 22, NULL, 'gestion.reembolsos.aprobar', 'aprobar', 'Aprobar - Reembolsos', 1, 1, NULL, '2026-11-12 06:13:34'),
(113, 22, NULL, 'gestion.reembolsos.anular', 'anular', 'Anular - Reembolsos', 1, 1, NULL, '2026-11-12 06:13:34'),
(114, 22, NULL, 'gestion.reembolsos.exportar', 'exportar', 'Exportar - Reembolsos', 1, 1, NULL, '2026-11-12 06:13:34'),
(115, 23, NULL, 'gestion.notificaciones.consultar', 'consultar', 'Consultar - Notificaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(116, 23, NULL, 'gestion.notificaciones.actualizar', 'actualizar', 'Actualizar - Notificaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(117, 23, NULL, 'gestion.notificaciones.configurar', 'configurar', 'Configurar - Notificaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(118, 24, NULL, 'gestion.integraciones.consultar', 'consultar', 'Consultar - Integraciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(119, 24, NULL, 'gestion.integraciones.actualizar', 'actualizar', 'Actualizar - Integraciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(120, 24, NULL, 'gestion.integraciones.configurar', 'configurar', 'Configurar - Integraciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(121, 25, NULL, 'gestion.respaldos.consultar', 'consultar', 'Consultar - Respaldos', 1, 1, NULL, '2026-11-12 06:13:34'),
(122, 25, NULL, 'gestion.respaldos.crear', 'crear', 'Crear - Respaldos', 1, 1, NULL, '2026-11-12 06:13:34'),
(123, 25, NULL, 'gestion.respaldos.restaurar', 'restaurar', 'Restaurar - Respaldos', 1, 1, NULL, '2026-11-12 06:13:34'),
(124, 25, NULL, 'gestion.respaldos.exportar', 'exportar', 'Exportar - Respaldos', 1, 1, NULL, '2026-11-12 06:13:34'),
(125, 26, NULL, 'gestion.configuracion.consultar', 'consultar', 'Consultar - Configuración', 1, 1, NULL, '2026-11-12 06:13:34'),
(126, 26, NULL, 'gestion.configuracion.actualizar', 'actualizar', 'Actualizar - Configuración', 1, 1, NULL, '2026-11-12 06:13:34'),
(127, 26, NULL, 'gestion.configuracion.configurar', 'configurar', 'Configurar - Configuración', 1, 1, NULL, '2026-11-12 06:13:34'),
(128, 27, NULL, 'gestion.analitica.consultar', 'consultar', 'Consultar - Análisis', 1, 1, NULL, '2026-11-12 06:13:34'),
(129, 27, NULL, 'gestion.analitica.exportar', 'exportar', 'Exportar - Análisis', 1, 1, NULL, '2026-11-12 06:13:34'),
(130, 28, NULL, 'gestion.catalogo.consultar', 'consultar', 'Consultar - Ecommerce público', 1, 1, NULL, '2026-11-12 06:13:34'),
(131, 29, NULL, 'gestion.cuenta.consultar', 'consultar', 'Consultar - Cuenta personal', 1, 1, NULL, '2026-11-12 06:13:34'),
(132, 29, NULL, 'gestion.cuenta.actualizar', 'actualizar', 'Actualizar - Cuenta personal', 1, 1, NULL, '2026-11-12 06:13:34'),
(133, 1, 1, 'pantalla.admin.dashboard.consultar', 'consultar', 'Consultar - Dashboard global', 1, 1, NULL, '2026-11-12 06:13:34'),
(134, 2, 2, 'pantalla.admin.company.consultar', 'consultar', 'Consultar - Datos de la empresa', 1, 1, NULL, '2026-11-12 06:24:01'),
(135, 3, 3, 'pantalla.admin.users.consultar', 'consultar', 'Consultar - Gestión de usuarios', 1, 1, NULL, '2026-11-12 06:13:34'),
(136, 3, 4, 'pantalla.admin.roles.consultar', 'consultar', 'Consultar - Roles y permisos', 1, 1, NULL, '2026-11-12 06:13:34'),
(137, 3, 5, 'pantalla.admin.permissions_matrix.consultar', 'consultar', 'Consultar - Matriz de privilegios', 1, 1, NULL, '2026-11-12 06:13:34'),
(138, 3, 6, 'pantalla.admin.user_assignments.consultar', 'consultar', 'Consultar - Asignaciones globales y por sede', 1, 1, NULL, '2026-11-12 06:13:34'),
(139, 3, 7, 'pantalla.admin.menus.consultar', 'consultar', 'Consultar - Menús y submenús dinámicos', 1, 1, NULL, '2026-11-12 06:13:34'),
(140, 3, 8, 'pantalla.admin.modules.consultar', 'consultar', 'Consultar - Módulos y pantallas', 1, 1, NULL, '2026-11-12 06:13:34'),
(141, 7, 9, 'pantalla.admin.retail_sales.consultar', 'consultar', 'Consultar - Ventas', 1, 1, NULL, '2026-11-12 06:13:34'),
(142, 8, 11, 'pantalla.admin.online_orders.consultar', 'consultar', 'Consultar - Pedidos online', 1, 1, NULL, '2026-11-12 06:13:34'),
(143, 9, 12, 'pantalla.admin.purchases.consultar', 'consultar', 'Consultar - Compras', 1, 1, NULL, '2026-11-12 06:13:34'),
(144, 10, 13, 'pantalla.admin.quotations.consultar', 'consultar', 'Consultar - Cotizaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(145, 11, 14, 'pantalla.admin.customers.consultar', 'consultar', 'Consultar - Clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(146, 12, 15, 'pantalla.admin.suppliers.consultar', 'consultar', 'Consultar - Proveedores', 1, 1, NULL, '2026-11-12 06:13:34'),
(147, 13, 16, 'pantalla.admin.returns.consultar', 'consultar', 'Consultar - Devoluciones y garantías', 1, 1, NULL, '2026-11-12 06:13:34'),
(148, 4, 17, 'pantalla.admin.products.consultar', 'consultar', 'Consultar - Productos y categorías', 1, 1, NULL, '2026-11-12 06:13:34'),
(149, 5, 18, 'pantalla.admin.categories.consultar', 'consultar', 'Consultar - Categorías', 1, 1, NULL, '2026-11-12 06:13:34'),
(150, 6, 19, 'pantalla.admin.inventory.consultar', 'consultar', 'Consultar - Inventario por almacén', 1, 1, NULL, '2026-11-12 06:13:34'),
(151, 6, 20, 'pantalla.admin.stock_movements.consultar', 'consultar', 'Consultar - Movimientos de inventario', 1, 1, NULL, '2026-11-12 06:13:34'),
(152, 6, 21, 'pantalla.admin.transfers.consultar', 'consultar', 'Consultar - Transferencias entre sedes', 1, 1, NULL, '2026-11-12 06:13:34'),
(153, 20, 24, 'pantalla.admin.payments.consultar', 'consultar', 'Consultar - Pagos y cobros', 1, 1, NULL, '2026-11-12 06:13:34'),
(154, 20, 25, 'pantalla.admin.cash_registers.consultar', 'consultar', 'Consultar - Cajas, aperturas y cierres', 1, 1, NULL, '2026-11-12 06:13:34'),
(155, 20, 26, 'pantalla.admin.receivables.consultar', 'consultar', 'Consultar - Cuentas por cobrar y pagar', 1, 1, NULL, '2026-11-12 06:13:34'),
(156, 22, 27, 'pantalla.admin.refunds.consultar', 'consultar', 'Consultar - Reembolsos', 1, 1, NULL, '2026-11-12 06:13:34'),
(157, 21, 28, 'pantalla.admin.electronic_invoices.consultar', 'consultar', 'Consultar - Comprobantes de pago', 1, 1, NULL, '2026-11-12 06:13:34'),
(158, 28, 29, 'pantalla.admin.public_catalog.consultar', 'consultar', 'Consultar - Catálogo público', 1, 1, NULL, '2026-11-12 06:13:34'),
(159, 4, 30, 'pantalla.admin.prices.consultar', 'consultar', 'Consultar - Precios minoristas y mayoristas', 1, 1, NULL, '2026-11-12 06:13:34'),
(160, 15, 31, 'pantalla.admin.campaigns.consultar', 'consultar', 'Consultar - Campañas publicitarias', 1, 1, NULL, '2026-11-12 06:13:34'),
(161, 16, 32, 'pantalla.admin.promotions.consultar', 'consultar', 'Consultar - Promociones y cupones', 1, 1, NULL, '2026-11-12 06:13:34'),
(162, 17, 33, 'pantalla.admin.segments.consultar', 'consultar', 'Consultar - Segmentación de clientes', 1, 1, NULL, '2026-11-12 06:13:34'),
(163, 18, 35, 'pantalla.admin.reports.consultar', 'consultar', 'Consultar - Reportes globales', 1, 1, NULL, '2026-11-12 06:13:34'),
(164, 19, 37, 'pantalla.admin.audit.consultar', 'consultar', 'Consultar - Auditoría de operaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(165, 18, 40, 'pantalla.admin.exports.consultar', 'consultar', 'Consultar - Exportaciones autorizadas', 1, 1, NULL, '2026-11-12 06:13:34'),
(166, 26, 41, 'pantalla.admin.general_settings.consultar', 'consultar', 'Consultar - Configuración general', 1, 1, NULL, '2026-11-12 06:13:34'),
(167, 24, 42, 'pantalla.admin.integrations.consultar', 'consultar', 'Consultar - Integraciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(168, 23, 43, 'pantalla.admin.notifications.consultar', 'consultar', 'Consultar - Notificaciones del sistema', 1, 1, NULL, '2026-11-12 06:13:34'),
(169, 26, 44, 'pantalla.admin.security_settings.consultar', 'consultar', 'Consultar - Configuración de seguridad', 1, 1, NULL, '2026-11-12 06:13:34'),
(170, 25, 45, 'pantalla.admin.backups.consultar', 'consultar', 'Consultar - Respaldos y recuperación', 1, 1, NULL, '2026-11-12 06:13:34'),
(171, 29, 46, 'pantalla.account.profile.consultar', 'consultar', 'Consultar - Mi perfil', 1, 1, NULL, '2026-11-12 06:13:34'),
(172, 1, 47, 'pantalla.account.dashboard.consultar', 'consultar', 'Consultar - Mi panel', 1, 1, NULL, '2026-11-12 06:13:34'),
(173, 8, 48, 'pantalla.account.orders.consultar', 'consultar', 'Consultar - Mis pedidos', 1, 1, NULL, '2026-11-12 06:13:34'),
(174, 10, 49, 'pantalla.account.quotations.consultar', 'consultar', 'Consultar - Mis cotizaciones', 1, 1, NULL, '2026-11-12 06:13:34'),
(175, 29, 50, 'pantalla.account.edit.consultar', 'consultar', 'Consultar - Editar datos personales', 1, 1, NULL, '2026-11-12 06:13:34'),
(176, 29, 51, 'pantalla.account.security.consultar', 'consultar', 'Consultar - Seguridad de la cuenta', 1, 1, NULL, '2026-11-12 06:13:34'),
(177, 29, 52, 'pantalla.account.sessions.consultar', 'consultar', 'Consultar - Sesiones y dispositivos activos', 1, 1, NULL, '2026-11-12 06:13:34'),
(178, 29, 53, 'pantalla.account.preferences.consultar', 'consultar', 'Consultar - Preferencias de visualización', 1, 1, NULL, '2026-11-12 06:13:34'),
(179, 29, 54, 'pantalla.account.activity.consultar', 'consultar', 'Consultar - Mi actividad reciente', 1, 1, NULL, '2026-11-12 06:13:34'),
(180, 14, 55, 'pantalla.support.reclamos.consultar', 'consultar', 'Consultar - Soporte y reclamos', 1, 1, NULL, '2026-11-12 06:13:34'),
(181, 2, 56, 'pantalla.admin.warehouses.consultar', 'consultar', 'Consultar - Almacenes', 1, 1, NULL, '2026-11-12 06:24:01'),
(182, 2, 57, 'pantalla.admin.staff.consultar', 'consultar', 'Consultar - Personal por sede', 1, 1, NULL, '2026-11-12 06:25:16');

--
-- Disparadores `permisos`
--
DELIMITER $$
CREATE TRIGGER `disparador_permisos_sistema_impedir_eliminacion` BEFORE DELETE ON `permisos` FOR EACH ROW BEGIN
  IF OLD.es_sistema = TRUE THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede borrar un permiso protegido';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `disparador_permisos_sistema_proteger_identidad` BEFORE UPDATE ON `permisos` FOR EACH ROW BEGIN
  IF OLD.es_sistema = TRUE AND (NEW.id <> OLD.id OR BINARY NEW.codigo <> BINARY OLD.codigo OR NEW.modulo_id <> OLD.modulo_id OR NOT (NEW.pantalla_id <=> OLD.pantalla_id) OR BINARY NEW.accion <> BINARY OLD.accion OR NEW.es_sistema <> OLD.es_sistema) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede cambiar la identidad de un permiso protegido';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `planes_cuentas`
--

CREATE TABLE `planes_cuentas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `cuenta_padre_id` bigint(20) UNSIGNED DEFAULT NULL,
  `codigo` varchar(40) NOT NULL,
  `nombre` varchar(180) NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `acepta_movimientos` tinyint(1) NOT NULL DEFAULT 1,
  `activa` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `precios_mayoristas`
--

CREATE TABLE `precios_mayoristas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `variante_id` int(10) UNSIGNED DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `vigente_desde` datetime(6) NOT NULL,
  `vigente_hasta` datetime(6) DEFAULT NULL,
  `motivo` varchar(300) NOT NULL,
  `creado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(10) UNSIGNED NOT NULL,
  `marca` varchar(80) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `categoria_id` int(10) UNSIGNED NOT NULL,
  `categoria` varchar(120) NOT NULL COMMENT 'Campo legado; retirar solo tras conciliación aprobada',
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `precio_original` decimal(10,2) DEFAULT NULL,
  `descuento` varchar(20) DEFAULT NULL,
  `precio_oferta` decimal(10,2) DEFAULT NULL,
  `url_imagen` varchar(255) DEFAULT NULL,
  `existencias` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Proyección heredada, no fuente del kardex',
  `almacenamiento` varchar(80) DEFAULT NULL,
  `color` varchar(80) DEFAULT NULL,
  `etiqueta` varchar(80) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `marca`, `nombre`, `categoria_id`, `categoria`, `precio`, `precio_original`, `descuento`, `precio_oferta`, `url_imagen`, `existencias`, `almacenamiento`, `color`, `etiqueta`, `descripcion`, `activo`, `creado_en`, `empresa_id`) VALUES
(3, 'Technology CELL', 'DEMO Smartphone Presentación', 1, 'DEMO Operaciones Comerciales', 450.00, NULL, NULL, NULL, NULL, 50, NULL, NULL, NULL, NULL, 1, '2026-11-06 09:43:01', 1),
(4, 'Samsung', 'Cargador 25W USB-C', 4, 'Accesorios', 89.00, NULL, NULL, NULL, 'assets/img/productos/Accesorios/Apple/samsung-cargador-25w-usb-c-negro-frontal.jpg', 50, 'USB-C', 'Negro', 'Compatible', 'Cargador de carga rapida recomendado para equipos Samsung compatibles.', 1, '2026-11-06 13:56:11', 1),
(5, 'Samsung', 'Funda Galaxy A Series', 4, 'Accesorios', 39.00, NULL, NULL, NULL, NULL, 50, 'Galaxy A', 'Transparente', 'Combo', 'Funda protectora para modelos seleccionados de la familia Galaxy A.', 0, '2026-11-06 13:56:11', 1),
(6, 'Xiaomi', 'Cargador Turbo USB-C', 4, 'Accesorios', 79.00, NULL, NULL, NULL, NULL, 50, 'USB-C', 'Blanco', 'Compatible', 'Cargador rapido para smartphones Xiaomi y Redmi compatibles.', 0, '2026-11-06 13:56:11', 1),
(7, 'Apple', 'Cable USB-C trenzado', 4, 'Accesorios', 99.00, NULL, NULL, NULL, 'assets/img/productos/Accesorios/Apple/apple-cable-usb-c-60w-1m-frontal.jpg', 50, 'USB-C', 'Blanco', 'Original', 'Cable USB-C para carga y sincronizacion de dispositivos compatibles.', 1, '2026-11-06 13:56:11', 1),
(8, 'Apple', 'iPhone 17 Pro', 2, 'Celulares', 4719.20, 5899.00, '-20%', 4719.20, 'assets/img/productos/Celulares/Apple/013-apple-iphone-17-pro-principal.jpg', 50, NULL, NULL, 'Oferta', 'Apple iPhone 17 Pro con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(9, 'Samsung', 'Galaxy A57 5G', 2, 'Celulares', 1279.20, 1599.00, '-20%', 1279.20, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a57-5g-frontal.jpg', 50, NULL, NULL, 'Oferta', 'Samsung Galaxy A57 5G con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(10, 'Samsung', 'Galaxy A37', 2, 'Celulares', 959.20, 1199.00, '-20%', 959.20, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a37-5g-frontal.jpg', 50, NULL, NULL, 'Oferta', 'Samsung Galaxy A37 con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(11, 'Honor', 'Honor 200 Pro', 2, 'Celulares', 2159.20, 2699.00, '-20%', 2159.20, 'assets/img/productos/Celulares/Honor/024-honor-200-pro-principal.jpg', 50, NULL, NULL, 'Oferta', 'Honor 200 Pro con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(12, 'Samsung', 'Galaxy Buds3 Pro', 3, 'Audio', 719.20, 899.00, '-20%', 719.20, 'assets/img/productos/Audio/Samsung/084-samsung-galaxy-buds3-pro-principal.jpg', 50, NULL, NULL, 'Oferta', 'Galaxy Buds3 Pro con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(13, 'Xiaomi', 'Redmi Buds 5 Pro', 3, 'Audio', 239.20, 299.00, '-20%', 239.20, 'assets/img/productos/Audio/Xiaomi/115-xiaomi-buds-5-pro-principal.jpg', 50, NULL, NULL, 'Oferta', 'Redmi Buds 5 Pro con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(14, 'JBL', 'Tune 520BT Wireless', 3, 'Audio', 159.20, 199.00, '-20%', 159.20, 'assets/img/productos/Audio/JBL/jbl-tune-520bt-blanco-frontal.jpg', 50, NULL, NULL, 'Oferta', 'Tune 520BT Wireless con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(15, 'Apple', 'Cargador de Pared 20W USB-C', 4, 'Accesorios', 95.20, 119.00, '-20%', 95.20, 'assets/img/productos/Accesorios/Apple/apple-cargador-20w-usb-c-frontal.jpg', 50, NULL, NULL, 'Oferta', 'Cargador de Pared 20W USB-C con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(16, 'Apple', 'Cable Lightning a USB-C 1m', 4, 'Accesorios', 79.20, 99.00, '-20%', 79.20, 'assets/img/productos/Accesorios/Apple/apple-cable-usb-c-a-lightning-1m-frontal.jpg', 50, NULL, NULL, 'Oferta', 'Cable Lightning a USB-C 1m con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(17, 'Samsung', 'Cargador Super Fast Charging 45W', 4, 'Accesorios', 119.20, 149.00, '-20%', 119.20, 'assets/img/productos/Accesorios/Apple/samsung-cargador-45w-usb-c-negro-frontal.jpg', 50, NULL, NULL, 'Oferta', 'Cargador Super Fast Charging 45W con descuento promocional -20%', 1, '2026-11-06 13:56:11', 1),
(18, 'Apple', 'AirPods 5', 3, 'Audio', 679.15, 799.00, '-15%', 679.15, 'assets/img/productos/Audio/Apple/009-apple-airpods-5-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(19, 'Apple', 'AirPods Max 2', 3, 'Audio', 2349.06, 2499.00, '-6%', 2349.06, 'assets/img/productos/Audio/Apple/011-apple-airpods-max-2-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(20, 'Apple', 'AirPods Pro 3', 3, 'Audio', 1103.08, 1199.00, '-8%', 1103.08, 'assets/img/productos/Audio/Apple/010-apple-airpods-pro-3-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(21, 'Apple', 'Airtag', 4, 'Accesorios', 134.10, 149.00, '-10%', 134.10, 'assets/img/productos/Accesorios/Apple/apple-airtag-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(22, 'Apple', 'Bateria MagSafe iPhone Air', 4, 'Accesorios', 439.12, 499.00, '-12%', 439.12, 'assets/img/productos/Accesorios/Apple/apple-bateria-magsafe-iphone-air-frontal.jpg', 49, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(23, 'Apple', 'Cargador 35W Doble USB-C', 4, 'Accesorios', 194.65, 229.00, '-15%', 194.65, 'assets/img/productos/Accesorios/Apple/apple-cargador-35w-doble-usb-c-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(24, 'Apple', 'Cargador 40W Dynamic USB-C', 4, 'Accesorios', 234.06, 249.00, '-6%', 234.06, 'assets/img/productos/Accesorios/Apple/002-apple-40w-dynamic-power-adapter-with-60w-max-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(25, 'Apple', 'Cargador MagSafe 1M', 4, 'Accesorios', 183.08, 199.00, '-8%', 183.08, 'assets/img/productos/Accesorios/Apple/apple-cargador-magsafe-1m-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(26, 'Apple', 'Funda iPhone 16 MagSafe', 4, 'Accesorios', 179.10, 199.00, '-10%', 179.10, 'assets/img/productos/Audio/Apple/apple-funda-iphone-16-clear-magsafe-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(27, 'Apple', 'Funda iPhone 17 Silicona MagSafe', 4, 'Accesorios', 219.12, 249.00, '-12%', 219.12, 'assets/img/productos/Accesorios/Apple/apple-funda-iphone-17-silicona-magsafe-guava-trasera-2.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(28, 'Apple', 'iPhone 17', 2, 'Celulares', 3654.15, 4299.00, '-15%', 3654.15, 'assets/img/productos/Celulares/Apple/012-apple-iphone-17-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(29, 'Apple', 'iPhone 17 Clear Case With MagSafe', 4, 'Accesorios', 215.26, 229.00, '-6%', 215.26, 'assets/img/productos/Audio/Apple/003-apple-iphone-17-clear-case-with-magsafe-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(30, 'Apple', 'iPhone 17 Pro Max', 2, 'Celulares', 5979.08, 6499.00, '-8%', 5979.08, 'assets/img/productos/Celulares/Apple/014-apple-iphone-17-pro-max-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(31, 'Apple', 'iPhone 17 Pro Max Techwoven Case With MagSafe', 4, 'Accesorios', 269.10, 299.00, '-10%', 269.10, 'assets/img/productos/Accesorios/Apple/004-apple-iphone-17-pro-max-techwoven-case-with-magsafe-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(32, 'Apple', 'iPhone 17 Pro Techwoven Case With MagSafe', 4, 'Accesorios', 263.12, 299.00, '-12%', 263.12, 'assets/img/productos/Accesorios/Apple/005-apple-iphone-17-pro-techwoven-case-with-magsafe-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(33, 'Apple', 'iPhone 17 Silicone Case With MagSafe', 4, 'Accesorios', 211.65, 249.00, '-15%', 211.65, 'assets/img/productos/Accesorios/Apple/006-apple-iphone-17-silicone-case-with-magsafe-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(34, 'Apple', 'iPhone 17E', 2, 'Celulares', 2819.06, 2999.00, '-6%', 2819.06, 'assets/img/productos/Celulares/Apple/015-apple-iphone-17e-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(35, 'Apple', 'iPhone 18 Pro', 2, 'Celulares', 6439.08, 6999.00, '-8%', 6439.08, 'assets/img/productos/Celulares/Apple/016-apple-iphone-18-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(36, 'Apple', 'iPhone 18 Pro Max', 2, 'Celulares', 7199.10, 7999.00, '-10%', 7199.10, 'assets/img/productos/Celulares/Apple/017-apple-iphone-18-pro-max-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(37, 'Apple', 'iPhone Air', 2, 'Celulares', 4399.12, 4999.00, '-12%', 4399.12, 'assets/img/productos/Celulares/Apple/018-apple-iphone-air-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(38, 'Apple', 'iPhone Air Case With MagSafe', 4, 'Accesorios', 211.65, 249.00, '-15%', 211.65, 'assets/img/productos/Accesorios/Apple/007-apple-iphone-air-case-with-magsafe-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(39, 'Apple', 'iPhone Air MagSafe Battery', 4, 'Accesorios', 469.06, 499.00, '-6%', 469.06, 'assets/img/productos/Accesorios/Apple/008-apple-iphone-air-magsafe-battery-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(40, 'Apple', 'MagSafe Charger Qi2 25W', 4, 'Accesorios', 229.08, 249.00, '-8%', 229.08, 'assets/img/productos/Accesorios/Apple/001-apple-magsafe-charger-qi2-25w-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(41, 'Beats', 'Cable USB-C 3M', 4, 'Accesorios', 179.10, 199.00, '-10%', 179.10, 'assets/img/productos/Audio/JBL/beats-cable-usb-c-3m-azul-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(42, 'Beats', 'Solo 4', 3, 'Audio', 615.12, 699.00, '-12%', 615.12, 'assets/img/productos/Audio/JBL/beats-solo-4-rosa-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(43, 'Beats', 'Studio Pro', 3, 'Audio', 1104.15, 1299.00, '-15%', 1104.15, 'assets/img/productos/Audio/JBL/beats-studio-pro-arena-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(44, 'Honor', 'Honor 400', 2, 'Celulares', 1503.06, 1599.00, '-6%', 1503.06, 'assets/img/productos/Celulares/Honor/025-honor-400-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(45, 'Honor', 'Honor 400 Lite', 2, 'Celulares', 919.08, 999.00, '-8%', 919.08, 'assets/img/productos/Celulares/Honor/026-honor-400-lite-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(46, 'Honor', 'Honor 400 Pro', 2, 'Celulares', 2159.10, 2399.00, '-10%', 2159.10, 'assets/img/productos/Celulares/Honor/027-honor-400-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(47, 'Honor', 'Honor 600', 2, 'Celulares', 1671.12, 1899.00, '-12%', 1671.12, 'assets/img/productos/Celulares/Honor/028-honor-600-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(48, 'Honor', 'Honor 600 Lite', 2, 'Celulares', 1019.15, 1199.00, '-15%', 1019.15, 'assets/img/productos/Celulares/Honor/029-honor-600-lite-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(49, 'Honor', 'Honor 600 Pro', 2, 'Celulares', 2631.06, 2799.00, '-6%', 2631.06, 'assets/img/productos/Celulares/Honor/030-honor-600-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(50, 'Honor', 'Honor 600 Smart 5G', 2, 'Celulares', 919.08, 999.00, '-8%', 919.08, 'assets/img/productos/Celulares/Honor/031-honor-600-smart-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(51, 'Honor', 'Honor Choice Earbuds X', 3, 'Audio', 125.10, 139.00, '-10%', 125.10, 'assets/img/productos/Audio/Honor/honor-choice-earbuds-x-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(52, 'Honor', 'Honor Earbuds 4', 3, 'Audio', 175.12, 199.00, '-12%', 175.12, 'assets/img/productos/Audio/Honor/019-honor-earbuds-4-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(53, 'Honor', 'Honor Earbuds 5E', 3, 'Audio', 152.15, 179.00, '-15%', 152.15, 'assets/img/productos/Audio/Honor/020-honor-earbuds-5e-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(54, 'Honor', 'Honor Earbuds A Pro', 3, 'Audio', 140.06, 149.00, '-6%', 140.06, 'assets/img/productos/Audio/Honor/021-honor-earbuds-a-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(55, 'Honor', 'Honor Earbuds Open', 3, 'Audio', 551.08, 599.00, '-8%', 551.08, 'assets/img/productos/Audio/Honor/022-honor-earbuds-open-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(56, 'Honor', 'Honor Earbuds X10 Lite', 3, 'Audio', 116.10, 129.00, '-10%', 116.10, 'assets/img/productos/Audio/Honor/023-honor-earbuds-x10-lite-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(57, 'Honor', 'Honor Magic V5', 2, 'Celulares', 5719.12, 6499.00, '-12%', 5719.12, 'assets/img/productos/Celulares/Honor/032-honor-magic-v5-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(58, 'Honor', 'Honor Magic V6', 2, 'Celulares', 5949.15, 6999.00, '-15%', 5949.15, 'assets/img/productos/Celulares/Honor/033-honor-magic-v6-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(59, 'Honor', 'Honor Magic7 Pro', 2, 'Celulares', 3759.06, 3999.00, '-6%', 3759.06, 'assets/img/productos/Celulares/Honor/034-honor-magic7-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(60, 'Honor', 'Honor Magic8 Pro', 2, 'Celulares', 4139.08, 4499.00, '-8%', 4139.08, 'assets/img/productos/Celulares/Honor/036-honor-magic8-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(61, 'Honor', 'Honor Magic9 Pro Max', 2, 'Celulares', 4949.10, 5499.00, '-10%', 4949.10, 'assets/img/productos/Celulares/Honor/037-honor-magic9-pro-max-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(62, 'Honor', 'Honor Porsche Design Honor Magic7 Rsr', 2, 'Celulares', 7919.12, 8999.00, '-12%', 7919.12, 'assets/img/productos/Celulares/Honor/035-honor-porsche-design-honor-magic7-rsr-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(63, 'Honor', 'Honor Robot Phone', 2, 'Celulares', 4249.15, 4999.00, '-15%', 4249.15, 'assets/img/productos/Celulares/Honor/038-honor-robot-phone-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(64, 'Honor', 'Supercharge 66W', 4, 'Accesorios', 140.06, 149.00, '-6%', 140.06, 'assets/img/productos/Celulares/Honor/honor-supercharge-66w-perspectiva.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(65, 'Honor', 'Supercharge Wireless 100W', 4, 'Accesorios', 275.08, 299.00, '-8%', 275.08, 'assets/img/productos/Celulares/Honor/honor-supercharge-wireless-100w-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(66, 'JBL', 'Charge 6', 3, 'Audio', 449.10, 499.00, '-10%', 449.10, 'assets/img/productos/Audio/JBL/044-jbl-charge-6-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(67, 'JBL', 'Clip 5', 3, 'Audio', 201.52, 229.00, '-12%', 201.52, 'assets/img/productos/Audio/JBL/042-jbl-clip-5-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(68, 'JBL', 'Flip 7', 3, 'Audio', 339.15, 399.00, '-15%', 339.15, 'assets/img/productos/Audio/JBL/045-jbl-flip-7-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(69, 'JBL', 'Go 4', 3, 'Audio', 140.06, 149.00, '-6%', 140.06, 'assets/img/productos/Audio/Xiaomi/jbl-go-4-militar-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(70, 'JBL', 'Go 5', 3, 'Audio', 155.48, 169.00, '-8%', 155.48, 'assets/img/productos/Audio/JBL/043-jbl-go-5-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(71, 'JBL', 'Grip', 3, 'Audio', 224.10, 249.00, '-10%', 224.10, 'assets/img/productos/Audio/JBL/046-jbl-grip-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(72, 'JBL', 'Live 680Nc', 3, 'Audio', 615.12, 699.00, '-12%', 615.12, 'assets/img/productos/Audio/JBL/039-jbl-live-680nc-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(73, 'JBL', 'Live 780Nc', 3, 'Audio', 764.15, 899.00, '-15%', 764.15, 'assets/img/productos/Audio/JBL/040-jbl-live-780nc-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(74, 'JBL', 'Tour One M3', 3, 'Audio', 1315.06, 1399.00, '-6%', 1315.06, 'assets/img/productos/Audio/JBL/041-jbl-tour-one-m3-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(75, 'Oppo', '22 5W Magnetic Ring Power Bank', 4, 'Accesorios', 275.08, 299.00, '-8%', 275.08, 'assets/img/productos/Accesorios/Oppo/058-oppo-22-5w-magnetic-ring-power-bank-principal.jpg', 46, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(76, 'Oppo', 'AirVOOC 50W Magnetic Charger 2', 4, 'Accesorios', 269.10, 299.00, '-10%', 269.10, 'assets/img/productos/Accesorios/Oppo/047-oppo-airvooc-50w-magnetic-charger-2-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(77, 'Oppo', 'Cable SuperVOOC USB-C 8A 1M', 4, 'Accesorios', 87.12, 99.00, '-12%', 87.12, 'assets/img/productos/Accesorios/Oppo/oppo-cable-supervooc-usb-c-8a-1m-detalle-conectores.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(78, 'Oppo', 'Cable USB-C A USB-C SuperVOOC', 4, 'Accesorios', 67.15, 79.00, '-15%', 67.15, 'assets/img/productos/Accesorios/Apple/oppo-cable-usb-c-a-usb-c-supervooc-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(79, 'Oppo', 'Cargador Magnetico AirVOOC 50W', 4, 'Accesorios', 262.26, 279.00, '-6%', 262.26, 'assets/img/productos/Accesorios/Apple/oppo-cargador-magnetico-airvooc-50w-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(80, 'Oppo', 'Cargador SuperVOOC 100W Doble Puerto', 4, 'Accesorios', 321.08, 349.00, '-8%', 321.08, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-100w-doble-puerto-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(81, 'Oppo', 'Cargador SuperVOOC 45W', 4, 'Accesorios', 152.10, 169.00, '-10%', 152.10, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-45w-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(82, 'Oppo', 'Cargador SuperVOOC 80W', 4, 'Accesorios', 219.12, 249.00, '-12%', 219.12, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-80w-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(83, 'Oppo', 'Enco Buds2 Pro', 3, 'Audio', 169.15, 199.00, '-15%', 169.15, 'assets/img/productos/Audio/Oppo/oppo-enco-buds2-pro-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(84, 'Oppo', 'Enco Clip 2', 3, 'Audio', 516.06, 549.00, '-6%', 516.06, 'assets/img/productos/Celulares/Oppo/060-oppo-enco-clip2-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(85, 'Oppo', 'Enco X 3S', 3, 'Audio', 551.08, 599.00, '-8%', 551.08, 'assets/img/productos/Celulares/Oppo/061-oppo-enco-x3s-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(86, 'Oppo', 'Find N5', 2, 'Celulares', 6299.10, 6999.00, '-10%', 6299.10, 'assets/img/productos/Celulares/Oppo/063-oppo-find-n5-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(87, 'Oppo', 'Find X9', 2, 'Celulares', 3079.12, 3499.00, '-12%', 3079.12, 'assets/img/productos/Celulares/Oppo/064-oppo-find-x9-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(88, 'Oppo', 'Find X9 Light Luxury Magnetic Case', 4, 'Accesorios', 169.15, 199.00, '-15%', 169.15, 'assets/img/productos/Accesorios/Oppo/053-oppo-find-x9-light-luxury-magnetic-case-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(89, 'Oppo', 'Find X9 Pro', 2, 'Celulares', 4229.06, 4499.00, '-6%', 4229.06, 'assets/img/productos/Celulares/Oppo/065-oppo-find-x9-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(90, 'Oppo', 'Funda Find X9 Magnetica', 4, 'Accesorios', 183.08, 199.00, '-8%', 183.08, 'assets/img/productos/Accesorios/Apple/oppo-funda-find-x9-magnetica-gris-interior.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(91, 'Oppo', 'Funda Reno16 Magnetica', 4, 'Accesorios', 161.10, 179.00, '-10%', 161.10, 'assets/img/productos/Accesorios/Apple/oppo-funda-reno16-magnetica-con-telefono.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(92, 'Oppo', 'Magnetic Power Bank Air 5000MAH', 4, 'Accesorios', 263.12, 299.00, '-12%', 263.12, 'assets/img/productos/Accesorios/Oppo/059-oppo-magnetic-power-bank-air-5000mah-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(93, 'Oppo', 'Palo Selfie Magnetico 3 En 1', 4, 'Accesorios', 169.15, 199.00, '-15%', 169.15, 'assets/img/productos/Celulares/Apple/oppo-palo-selfie-magnetico-3-en-1-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(94, 'Oppo', 'Portable Wireless Speaker', 3, 'Audio', 281.06, 299.00, '-6%', 281.06, 'assets/img/productos/Audio/Oppo/062-oppo-portable-wireless-speaker-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(95, 'Oppo', 'Reno13 5G', 2, 'Celulares', 1747.08, 1899.00, '-8%', 1747.08, 'assets/img/productos/Celulares/Oppo/066-oppo-reno13-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(96, 'Oppo', 'Reno13 F', 2, 'Celulares', 989.10, 1099.00, '-10%', 989.10, 'assets/img/productos/Celulares/Oppo/067-oppo-reno13-f-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(97, 'Oppo', 'Reno13 F 5G', 2, 'Celulares', 1231.12, 1399.00, '-12%', 1231.12, 'assets/img/productos/Celulares/Oppo/068-oppo-reno13-f-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(98, 'Oppo', 'Reno13 Pro 5G', 2, 'Celulares', 2124.15, 2499.00, '-15%', 2124.15, 'assets/img/productos/Celulares/Oppo/069-oppo-reno13-pro-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(99, 'Oppo', 'Reno14 5G', 2, 'Celulares', 2067.06, 2199.00, '-6%', 2067.06, 'assets/img/productos/Celulares/Oppo/070-oppo-reno14-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(100, 'Oppo', 'Reno14 F 5G', 2, 'Celulares', 1195.08, 1299.00, '-8%', 1195.08, 'assets/img/productos/Celulares/Oppo/071-oppo-reno14-f-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(101, 'Oppo', 'Reno14 F Gradient Blue Magnetic Case', 4, 'Accesorios', 161.10, 179.00, '-10%', 161.10, 'assets/img/productos/Accesorios/Oppo/054-oppo-reno14-f-gradient-blue-magnetic-case-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(102, 'Oppo', 'Reno14 Gradient Blue Magnetic Case', 4, 'Accesorios', 157.52, 179.00, '-12%', 157.52, 'assets/img/productos/Accesorios/Oppo/055-oppo-reno14-gradient-blue-magnetic-case-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(103, 'Oppo', 'Reno14 Pro 5G', 2, 'Celulares', 2379.15, 2799.00, '-15%', 2379.15, 'assets/img/productos/Celulares/Oppo/072-oppo-reno14-pro-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(104, 'Oppo', 'Reno15 5G', 2, 'Celulares', 2255.06, 2399.00, '-6%', 2255.06, 'assets/img/productos/Celulares/Oppo/073-oppo-reno15-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(105, 'Oppo', 'Reno15 F 5G', 2, 'Celulares', 1379.08, 1499.00, '-8%', 1379.08, 'assets/img/productos/Celulares/Oppo/074-oppo-reno15-f-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(106, 'Oppo', 'Reno15 Pro 5G', 2, 'Celulares', 2699.10, 2999.00, '-10%', 2699.10, 'assets/img/productos/Celulares/Oppo/075-oppo-reno15-pro-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(107, 'Oppo', 'Reno15 Pro Max 5G', 2, 'Celulares', 3255.12, 3699.00, '-12%', 3255.12, 'assets/img/productos/Celulares/Oppo/076-oppo-reno15-pro-max-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(108, 'Oppo', 'Reno16', 2, 'Celulares', 2124.15, 2499.00, '-15%', 2124.15, 'assets/img/productos/Celulares/Oppo/077-oppo-reno16-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(109, 'Oppo', 'Reno16 16 Pro Magnetic Protective Case', 4, 'Accesorios', 187.06, 199.00, '-6%', 187.06, 'assets/img/productos/Accesorios/Oppo/057-oppo-reno16-16-pro-magnetic-protective-case-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(110, 'Oppo', 'Reno16 F', 2, 'Celulares', 1471.08, 1599.00, '-8%', 1471.08, 'assets/img/productos/Celulares/Oppo/078-oppo-reno16-f-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(111, 'Oppo', 'Reno16 F Fs Magnetic Protective Case', 4, 'Accesorios', 161.10, 179.00, '-10%', 161.10, 'assets/img/productos/Accesorios/Oppo/056-oppo-reno16-f-fs-magnetic-protective-case-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(112, 'Oppo', 'Reno16 Pro', 2, 'Celulares', 2903.12, 3299.00, '-12%', 2903.12, 'assets/img/productos/Celulares/Oppo/079-oppo-reno16-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(113, 'Oppo', 'SuperVOOC 100W Dual', 4, 'Accesorios', 279.65, 329.00, '-15%', 279.65, 'assets/img/productos/Celulares/Oppo/oppo-supervooc-100w-dual-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(114, 'Oppo', 'SuperVOOC 100W Power Adapter Kit', 4, 'Accesorios', 356.26, 379.00, '-6%', 356.26, 'assets/img/productos/Accesorios/Oppo/048-oppo-supervooc-100w-power-adapter-kit-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(115, 'Oppo', 'SuperVOOC 45W Charger', 4, 'Accesorios', 155.48, 169.00, '-8%', 155.48, 'assets/img/productos/Accesorios/Oppo/049-oppo-supervooc-45w-charger-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(116, 'Oppo', 'SuperVOOC 45W Dual Ports GaN Power Adapter', 4, 'Accesorios', 224.10, 249.00, '-10%', 224.10, 'assets/img/productos/Accesorios/Oppo/050-oppo-supervooc-45w-dual-ports-gan-power-adapter-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(117, 'Oppo', 'SuperVOOC 80W Charger', 4, 'Accesorios', 219.12, 249.00, '-12%', 219.12, 'assets/img/productos/Accesorios/Oppo/051-oppo-supervooc-80w-charger-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(118, 'Oppo', 'SuperVOOC 80W Dual Ports GaN Power Adapter', 4, 'Accesorios', 279.65, 329.00, '-15%', 279.65, 'assets/img/productos/Accesorios/Oppo/052-oppo-supervooc-80w-dual-ports-gan-power-adapter-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(119, 'Oppo', 'Tarjeta Enfriamiento Magnetica', 4, 'Accesorios', 234.06, 249.00, '-6%', 234.06, 'assets/img/productos/Celulares/Apple/oppo-tarjeta-enfriamiento-magnetica-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(120, 'Samsung', 'Cable USB-C 3A 1 8M', 4, 'Accesorios', 54.28, 59.00, '-8%', 54.28, 'assets/img/productos/Accesorios/Samsung/samsung-cable-usb-c-3a-1-8m-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(121, 'Samsung', 'Cargador USB-C 25W Con Cable', 4, 'Accesorios', 89.10, 99.00, '-10%', 89.10, 'assets/img/productos/Accesorios/Samsung/samsung-cargador-usb-c-25w-con-cable.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(122, 'Samsung', 'Funda Galaxy A27 Con Tarjetero', 4, 'Accesorios', 87.12, 99.00, '-12%', 87.12, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-a27-con-tarjetero-negra-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(123, 'Samsung', 'Funda Galaxy A55 Silicone', 4, 'Accesorios', 109.65, 129.00, '-15%', 109.65, 'assets/img/productos/Accesorios/Samsung/samsung-funda-galaxy-a55-silicone-negra-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(124, 'Samsung', 'Funda Galaxy S26 Fe', 4, 'Accesorios', 140.06, 149.00, '-6%', 140.06, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-s26-fe-transparente-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(125, 'Samsung', 'Funda Galaxy S26 Fe Silicona Magnetica', 4, 'Accesorios', 183.08, 199.00, '-8%', 183.08, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-s26-fe-silicona-magnetica-negra-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(126, 'Samsung', 'Galaxy A27 5G', 2, 'Celulares', 989.10, 1099.00, '-10%', 989.10, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a27-5g-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(127, 'Samsung', 'Galaxy Buds3 Fe', 3, 'Audio', 351.12, 399.00, '-12%', 351.12, 'assets/img/productos/Audio/Samsung/083-samsung-galaxy-buds3-fe-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(128, 'Samsung', 'Galaxy Buds4', 3, 'Audio', 594.15, 699.00, '-15%', 594.15, 'assets/img/productos/Audio/Samsung/085-samsung-galaxy-buds4-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(129, 'Samsung', 'Galaxy Buds4 Pro', 3, 'Audio', 939.06, 999.00, '-6%', 939.06, 'assets/img/productos/Audio/Samsung/086-samsung-galaxy-buds4-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(130, 'Samsung', 'Galaxy S25', 2, 'Celulares', 3035.08, 3299.00, '-8%', 3035.08, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(131, 'Samsung', 'Galaxy S25 Fe', 2, 'Celulares', 2339.10, 2599.00, '-10%', 2339.10, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-fe-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(132, 'Samsung', 'Galaxy S25 Ultra', 2, 'Celulares', 4839.12, 5499.00, '-12%', 4839.12, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-ultra-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(133, 'Samsung', 'Galaxy S26', 2, 'Celulares', 3399.15, 3999.00, '-15%', 3399.15, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(134, 'Samsung', 'Galaxy S26 Fe', 2, 'Celulares', 2631.06, 2799.00, '-6%', 2631.06, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-fe-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(135, 'Samsung', 'Galaxy S26 Plus', 2, 'Celulares', 4599.08, 4999.00, '-8%', 4599.08, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-plus-frontal.jpg', 48, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(136, 'Samsung', 'Galaxy S26 Plus Slim Magnet Case', 4, 'Accesorios', 161.10, 179.00, '-10%', 161.10, 'assets/img/productos/Accesorios/Samsung/082-samsung-galaxy-s26-plus-slim-magnet-case-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(137, 'Samsung', 'Galaxy S26 Slim Magnet Case', 4, 'Accesorios', 157.52, 179.00, '-12%', 157.52, 'assets/img/productos/Accesorios/Samsung/080-samsung-galaxy-s26-slim-magnet-case-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(138, 'Samsung', 'Galaxy S26 Ultra', 2, 'Celulares', 5524.15, 6499.00, '-15%', 5524.15, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-ultra-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(139, 'Samsung', 'Galaxy S26 Ultra Slim Magnet Case', 4, 'Accesorios', 187.06, 199.00, '-6%', 187.06, 'assets/img/productos/Accesorios/Samsung/081-samsung-galaxy-s26-ultra-slim-magnet-case-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(140, 'Samsung', 'Galaxy Smarttag2', 4, 'Accesorios', 137.08, 149.00, '-8%', 137.08, 'assets/img/productos/Celulares/Apple/samsung-galaxy-smarttag2-negro-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(141, 'Samsung', 'Galaxy Z Flip8', 2, 'Celulares', 5309.10, 5899.00, '-10%', 5309.10, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-flip8-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(142, 'Samsung', 'Galaxy Z Fold8', 2, 'Celulares', 7479.12, 8499.00, '-12%', 7479.12, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-fold8-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(143, 'Samsung', 'Galaxy Z Fold8 Ultra', 2, 'Celulares', 8499.15, 9999.00, '-15%', 8499.15, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-fold8-ultra-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(144, 'Xiaomi', '120W HyperCharge Combo Type A', 4, 'Accesorios', 309.26, 329.00, '-6%', 309.26, 'assets/img/productos/Celulares/Xiaomi/108-xiaomi-120w-hypercharge-combo-type-a-principal.jpg', 47, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(145, 'Xiaomi', '67W GaN Charger 2C1A', 4, 'Accesorios', 183.08, 199.00, '-8%', 183.08, 'assets/img/productos/Accesorios/Xiaomi/109-xiaomi-67w-gan-charger-2c1a-principal.jpg', 44, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(146, 'Xiaomi', 'Cable USB A USB-C 6A', 4, 'Accesorios', 53.10, 59.00, '-10%', 53.10, 'assets/img/productos/Accesorios/Xiaomi/xiaomi-cable-usb-a-usb-c-6a-detalle-conectores.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(147, 'Xiaomi', 'HyperCharge 67W', 4, 'Accesorios', 148.72, 169.00, '-12%', 148.72, 'assets/img/productos/Celulares/Xiaomi/xiaomi-hypercharge-67w-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(148, 'Xiaomi', 'POCO C71', 2, 'Celulares', 424.15, 499.00, '-15%', 424.15, 'assets/img/productos/Celulares/Xiaomi/124-xiaomi-poco-c71-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(149, 'Xiaomi', 'POCO C81 Pro', 2, 'Celulares', 657.06, 699.00, '-6%', 657.06, 'assets/img/productos/Celulares/Xiaomi/125-xiaomi-poco-c81-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(150, 'Xiaomi', 'POCO C85', 2, 'Celulares', 735.08, 799.00, '-8%', 735.08, 'assets/img/productos/Celulares/Xiaomi/126-xiaomi-poco-c85-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(151, 'Xiaomi', 'POCO F7', 2, 'Celulares', 1709.10, 1899.00, '-10%', 1709.10, 'assets/img/productos/Celulares/Xiaomi/119-xiaomi-poco-f7-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(152, 'Xiaomi', 'POCO F7 Pro', 2, 'Celulares', 2199.12, 2499.00, '-12%', 2199.12, 'assets/img/productos/Celulares/Xiaomi/120-xiaomi-poco-f7-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(153, 'Xiaomi', 'POCO F7 Ultra', 2, 'Celulares', 2974.15, 3499.00, '-15%', 2974.15, 'assets/img/productos/Celulares/Xiaomi/121-xiaomi-poco-f7-ultra-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(154, 'Xiaomi', 'POCO F8 Pro', 2, 'Celulares', 2631.06, 2799.00, '-6%', 2631.06, 'assets/img/productos/Celulares/Xiaomi/127-xiaomi-poco-f8-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(155, 'Xiaomi', 'POCO F8 Ultra', 2, 'Celulares', 3679.08, 3999.00, '-8%', 3679.08, 'assets/img/productos/Celulares/Xiaomi/128-xiaomi-poco-f8-ultra-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(156, 'Xiaomi', 'POCO F9 Pro', 2, 'Celulares', 2699.10, 2999.00, '-10%', 2699.10, 'assets/img/productos/Celulares/Xiaomi/129-xiaomi-poco-f9-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(157, 'Xiaomi', 'POCO F9 Ultra', 2, 'Celulares', 3783.12, 4299.00, '-12%', 3783.12, 'assets/img/productos/Celulares/Xiaomi/130-xiaomi-poco-f9-ultra-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(158, 'Xiaomi', 'POCO M7 Pro 5G', 2, 'Celulares', 849.15, 999.00, '-15%', 849.15, 'assets/img/productos/Celulares/Xiaomi/131-xiaomi-poco-m7-pro-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(159, 'Xiaomi', 'POCO M8 5G', 2, 'Celulares', 1127.06, 1199.00, '-6%', 1127.06, 'assets/img/productos/Celulares/Xiaomi/132-xiaomi-poco-m8-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(160, 'Xiaomi', 'POCO M8 Pro 5G', 2, 'Celulares', 1471.08, 1599.00, '-8%', 1471.08, 'assets/img/productos/Celulares/Xiaomi/133-xiaomi-poco-m8-pro-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(161, 'Xiaomi', 'POCO M8S 5G', 2, 'Celulares', 1259.10, 1399.00, '-10%', 1259.10, 'assets/img/productos/Celulares/Xiaomi/134-xiaomi-poco-m8s-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(162, 'Xiaomi', 'POCO X7', 2, 'Celulares', 1143.12, 1299.00, '-12%', 1143.12, 'assets/img/productos/Celulares/Xiaomi/122-xiaomi-poco-x7-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(163, 'Xiaomi', 'POCO X7 Pro', 2, 'Celulares', 1529.15, 1799.00, '-15%', 1529.15, 'assets/img/productos/Celulares/Xiaomi/123-xiaomi-poco-x7-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(164, 'Xiaomi', 'POCO X8 Pro', 2, 'Celulares', 2067.06, 2199.00, '-6%', 2067.06, 'assets/img/productos/Celulares/Xiaomi/135-xiaomi-poco-x8-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(165, 'Xiaomi', 'POCO X8 Pro Max', 2, 'Celulares', 2575.08, 2799.00, '-8%', 2575.08, 'assets/img/productos/Celulares/Xiaomi/136-xiaomi-poco-x8-pro-max-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(166, 'Xiaomi', 'Power Bank 33W 20000MAH', 4, 'Accesorios', 224.10, 249.00, '-10%', 224.10, 'assets/img/productos/Accesorios/Xiaomi/xiaomi-power-bank-33w-20000mah-frontal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(167, 'Xiaomi', 'Redmi 15C', 2, 'Celulares', 527.12, 599.00, '-12%', 527.12, 'assets/img/productos/Celulares/Xiaomi/140-xiaomi-redmi-15c-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(168, 'Xiaomi', 'Redmi 17', 2, 'Celulares', 849.15, 999.00, '-15%', 849.15, 'assets/img/productos/Celulares/Xiaomi/137-xiaomi-redmi-17-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(169, 'Xiaomi', 'Redmi A5', 2, 'Celulares', 422.06, 449.00, '-6%', 422.06, 'assets/img/productos/Celulares/Xiaomi/138-xiaomi-redmi-a5-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(170, 'Xiaomi', 'Redmi A7 Pro', 2, 'Celulares', 551.08, 599.00, '-8%', 551.08, 'assets/img/productos/Celulares/Xiaomi/139-xiaomi-redmi-a7-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(171, 'Xiaomi', 'Redmi Buds6', 3, 'Audio', 143.10, 159.00, '-10%', 143.10, 'assets/img/productos/Audio/Xiaomi/116-xiaomi-buds-6-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(172, 'Xiaomi', 'Redmi Buds8', 3, 'Audio', 157.52, 179.00, '-12%', 157.52, 'assets/img/productos/Audio/Xiaomi/111-xiaomi-redmi-buds-8-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(173, 'Xiaomi', 'Redmi Buds8 Active', 3, 'Audio', 101.15, 119.00, '-15%', 101.15, 'assets/img/productos/Audio/Xiaomi/112-xiaomi-redmi-buds-8-active-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(174, 'Xiaomi', 'Redmi Buds8 Lite', 3, 'Audio', 140.06, 149.00, '-6%', 140.06, 'assets/img/productos/Audio/Xiaomi/113-xiaomi-redmi-buds-8-lite-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(175, 'Xiaomi', 'Redmi Buds8 Pro', 3, 'Audio', 256.68, 279.00, '-8%', 256.68, 'assets/img/productos/Audio/Xiaomi/114-xiaomi-redmi-buds-8-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(176, 'Xiaomi', 'Redmi Headphones Neo', 3, 'Audio', 269.10, 299.00, '-10%', 269.10, 'assets/img/productos/Audio/Xiaomi/118-xiaomi-redmi-headphones-neo-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(177, 'Xiaomi', 'Redmi Note 14', 2, 'Celulares', 791.12, 899.00, '-12%', 791.12, 'assets/img/productos/Celulares/Xiaomi/141-xiaomi-redmi-note-14-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(178, 'Xiaomi', 'Redmi Note 14 5G', 2, 'Celulares', 934.15, 1099.00, '-15%', 934.15, 'assets/img/productos/Celulares/Xiaomi/142-xiaomi-redmi-note-14-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(179, 'Xiaomi', 'Redmi Note 14 Pro', 2, 'Celulares', 1315.06, 1399.00, '-6%', 1315.06, 'assets/img/productos/Celulares/Xiaomi/143-xiaomi-redmi-note-14-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(180, 'Xiaomi', 'Redmi Note 14 Pro 5G', 2, 'Celulares', 1471.08, 1599.00, '-8%', 1471.08, 'assets/img/productos/Celulares/Xiaomi/144-xiaomi-redmi-note-14-pro-5g-principal.jpg', 49, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(181, 'Xiaomi', 'Redmi Note 14 Pro Plus 5G', 2, 'Celulares', 1709.10, 1899.00, '-10%', 1709.10, 'assets/img/productos/Celulares/Xiaomi/145-xiaomi-redmi-note-14-pro-plus-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(182, 'Xiaomi', 'Redmi Note 15', 2, 'Celulares', 879.12, 999.00, '-12%', 879.12, 'assets/img/productos/Celulares/Xiaomi/146-xiaomi-redmi-note-15-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(183, 'Xiaomi', 'Redmi Note 15 5G', 2, 'Celulares', 1104.15, 1299.00, '-15%', 1104.15, 'assets/img/productos/Celulares/Xiaomi/147-xiaomi-redmi-note-15-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(184, 'Xiaomi', 'Redmi Note 15 Pro', 2, 'Celulares', 1503.06, 1599.00, '-6%', 1503.06, 'assets/img/productos/Celulares/Xiaomi/148-xiaomi-redmi-note-15-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(185, 'Xiaomi', 'Redmi Note 15 Pro 5G', 2, 'Celulares', 1655.08, 1799.00, '-8%', 1655.08, 'assets/img/productos/Celulares/Xiaomi/149-xiaomi-redmi-note-15-pro-5g-principal.jpg', 48, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(186, 'Xiaomi', 'Redmi Note 15 Pro Plus 5G', 2, 'Celulares', 1979.10, 2199.00, '-10%', 1979.10, 'assets/img/productos/Celulares/Xiaomi/150-xiaomi-redmi-note-15-pro-plus-5g-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(187, 'Xiaomi', 'Redmi Openwear Stereo Pro', 3, 'Audio', 527.12, 599.00, '-12%', 527.12, 'assets/img/productos/Audio/Xiaomi/117-xiaomi-openwear-stereo-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(188, 'Xiaomi', 'Ultrathin Magnetic Power Bank 5000 15W', 4, 'Accesorios', 254.15, 299.00, '-15%', 254.15, 'assets/img/productos/Accesorios/Xiaomi/110-xiaomi-ultrathin-magnetic-power-bank-5000-15w-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(189, 'Xiaomi', 'Xiaomi 14 Ultra', 2, 'Celulares', 4699.06, 4999.00, '-6%', 4699.06, 'assets/img/productos/Celulares/Xiaomi/151-xiaomi-14-ultra-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(190, 'Xiaomi', 'Xiaomi 15', 2, 'Celulares', 3219.08, 3499.00, '-8%', 3219.08, 'assets/img/productos/Celulares/Xiaomi/152-xiaomi-15-principal.jpg', 49, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(191, 'Xiaomi', 'Xiaomi 15 Ultra', 2, 'Celulares', 5399.10, 5999.00, '-10%', 5399.10, 'assets/img/productos/Celulares/Xiaomi/153-xiaomi-15-ultra-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(192, 'Xiaomi', 'Xiaomi 15T', 2, 'Celulares', 1671.12, 1899.00, '-12%', 1671.12, 'assets/img/productos/Celulares/Xiaomi/154-xiaomi-15t-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(193, 'Xiaomi', 'Xiaomi 15T Pro', 2, 'Celulares', 2124.15, 2499.00, '-15%', 2124.15, 'assets/img/productos/Celulares/Xiaomi/155-xiaomi-15t-pro-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(194, 'Xiaomi', 'Xiaomi 17', 2, 'Celulares', 3759.06, 3999.00, '-6%', 3759.06, 'assets/img/productos/Celulares/Xiaomi/156-xiaomi-17-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(195, 'Xiaomi', 'Xiaomi 17 Ultra', 2, 'Celulares', 5979.08, 6499.00, '-8%', 5979.08, 'assets/img/productos/Celulares/Xiaomi/157-xiaomi-17-ultra-principal.jpg', 50, NULL, NULL, 'Oferta', NULL, 1, '2026-11-06 13:56:11', 1),
(196, 'Apple', 'Iphone20 pro max', 2, 'Celulares', 4000.00, 3000.00, NULL, NULL, 'storage/productos/hutO6yTwAdTK4IqW3aZyq7QRTaSOfR1fX8hLDm4o.png', 0, NULL, NULL, NULL, 'producto alta gama  de muy buena camara', 1, '2026-11-07 02:14:55', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos_favoritos`
--

CREATE TABLE `productos_favoritos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED NOT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos_proveedores`
--

CREATE TABLE `productos_proveedores` (
  `producto_id` int(10) UNSIGNED NOT NULL,
  `proveedor_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos_resenas`
--

CREATE TABLE `productos_resenas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED NOT NULL,
  `valoracion` tinyint(3) UNSIGNED NOT NULL,
  `comentario` text DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--

CREATE TABLE `proveedores` (
  `id` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `ruc` varchar(20) NOT NULL,
  `correo` varchar(160) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `ciudad` varchar(80) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rbac_seed_versions`
--

CREATE TABLE `rbac_seed_versions` (
  `codigo` varchar(80) NOT NULL,
  `aplicado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reembolsos`
--

CREATE TABLE `reembolsos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `devolucion_id` int(10) UNSIGNED NOT NULL,
  `pago_id` bigint(20) UNSIGNED NOT NULL,
  `importe` decimal(15,2) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'pendiente',
  `autorizado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `referencias_imagenes_productos`
--

CREATE TABLE `referencias_imagenes_productos` (
  `id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `ruta_imagen` varchar(255) NOT NULL,
  `orden` int(11) NOT NULL DEFAULT 0,
  `actualizado_en` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `referencias_imagenes_productos`
--

INSERT INTO `referencias_imagenes_productos` (`id`, `producto_id`, `ruta_imagen`, `orden`, `actualizado_en`) VALUES
(1, 4, 'assets/img/productos/Accesorios/Samsung/samsung-cargador-usb-c-25w-detalle-conector.jpg', 1, '2026-09-30 02:06:16.000000'),
(2, 4, 'assets/img/productos/Accesorios/Samsung/samsung-cargador-usb-c-25w-lateral.jpg', 2, '2026-09-30 02:06:16.000000'),
(3, 4, 'assets/img/productos/Accesorios/Samsung/samsung-cargador-usb-c-25w-perspectiva.jpg', 3, '2026-09-30 02:06:16.000000'),
(4, 7, 'assets/img/productos/Accesorios/Apple/apple-cable-usb-c-60w-1m-detalle-conectores.jpg', 1, '2026-09-30 02:06:16.000000'),
(5, 7, 'assets/img/productos/Accesorios/Apple/apple-cable-usb-c-60w-1m-detalle-conectores_fc3115cc.jpg', 2, '2026-09-30 02:06:16.000000'),
(6, 7, 'assets/img/productos/Accesorios/Apple/apple-cable-usb-c-60w-1m-frontal_5659e941.jpg', 3, '2026-09-30 02:06:16.000000'),
(7, 9, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a57-5g-trasera.jpg', 1, '2026-09-30 02:06:16.000000'),
(8, 9, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a57-5g-lateral.jpg', 2, '2026-09-30 02:06:16.000000'),
(9, 9, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a57-5g-detalle-camara.jpg', 3, '2026-09-30 02:06:16.000000'),
(10, 10, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a37-5g-trasera.jpg', 1, '2026-09-30 02:06:16.000000'),
(11, 10, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a37-5g-lateral.jpg', 2, '2026-09-30 02:06:16.000000'),
(12, 10, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a37-5g-detalle-camara.jpg', 3, '2026-09-30 02:06:16.000000'),
(13, 11, 'assets/img/productos/Celulares/Honor/024-honor-200-pro-posterior.jpg', 1, '2026-09-30 02:06:16.000000'),
(14, 12, 'assets/img/productos/Audio/Samsung/Buds3Pro-SAMSUNG-2024-0.jpg', 1, '2026-09-30 02:06:16.000000'),
(15, 12, 'assets/img/productos/Audio/Samsung/Buds3Pro-SAMSUNG-2024-1.jpg', 2, '2026-09-30 02:06:16.000000'),
(16, 12, 'assets/img/productos/Audio/Samsung/Buds3Pro-SAMSUNG-2024-2.jpg', 3, '2026-09-30 02:06:16.000000'),
(17, 13, 'assets/img/productos/Audio/Xiaomi/Buds5Pro-REDMI-2025-0.jpg', 1, '2026-09-30 02:06:16.000000'),
(18, 13, 'assets/img/productos/Audio/Xiaomi/Buds5Pro-REDMI-2025-1.jpg', 2, '2026-09-30 02:06:16.000000'),
(19, 14, 'assets/img/productos/Audio/JBL/jbl-tune-520bt-blanco-lateral.jpg', 1, '2026-09-30 02:06:16.000000'),
(20, 14, 'assets/img/productos/Audio/JBL/jbl-tune-520bt-blanco-perspectiva.jpg', 2, '2026-09-30 02:06:16.000000'),
(21, 14, 'assets/img/productos/Audio/JBL/jbl-tune-520bt-blanco-plegado.jpg', 3, '2026-09-30 02:06:16.000000'),
(22, 14, 'assets/img/productos/Audio/JBL/jbl-tune-520bt-blanco-detalle-almohadillas.jpg', 4, '2026-09-30 02:06:16.000000'),
(23, 15, 'assets/img/productos/Accesorios/Apple/apple-cargador-20w-usb-c-detalle-puerto.jpg', 1, '2026-09-30 02:06:16.000000'),
(24, 15, 'assets/img/productos/Accesorios/Apple/apple-cargador-usb-c-20w-comparacion-tamano.jpg', 2, '2026-09-30 02:06:16.000000'),
(25, 15, 'assets/img/productos/Accesorios/Apple/apple-cargador-usb-c-20w-detalle-conector.jpg', 3, '2026-09-30 02:06:16.000000'),
(26, 15, 'assets/img/productos/Accesorios/Apple/apple-cargador-usb-c-20w-frontal.jpg', 4, '2026-09-30 02:06:16.000000'),
(27, 15, 'assets/img/productos/Accesorios/Apple/apple-cargador-usb-c-20w-perspectiva.jpg', 5, '2026-09-30 02:06:16.000000'),
(28, 16, 'assets/img/productos/Accesorios/Apple/apple-cable-usb-c-a-lightning-1m-detalle-lightning.jpg', 1, '2026-09-30 02:06:16.000000'),
(29, 16, 'assets/img/productos/Accesorios/Apple/apple-cable-usb-c-a-lightning-1m-detalle-usb-c.jpg', 2, '2026-09-30 02:06:16.000000'),
(30, 17, 'assets/img/productos/Accesorios/Apple/samsung-cargador-45w-usb-c-negro-detalle-puerto.jpg', 1, '2026-09-30 02:06:16.000000'),
(31, 17, 'assets/img/productos/Accesorios/Apple/samsung-cargador-45w-usb-c-negro-lateral.jpg', 2, '2026-09-30 02:06:16.000000'),
(32, 22, 'assets/img/productos/Accesorios/Apple/apple-bateria-magsafe-iphone-air-en-uso.jpg', 1, '2026-09-30 05:46:07.000000'),
(33, 22, 'assets/img/productos/Accesorios/Apple/apple-bateria-magsafe-iphone-air-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(34, 15, 'assets/img/productos/Accesorios/Apple/apple-cargador-20w-usb-c-lateral.jpg', 4, '2026-09-30 05:46:07.000000'),
(35, 23, 'assets/img/productos/Accesorios/Apple/apple-cargador-35w-doble-usb-c-lateral.jpg', 1, '2026-09-30 05:46:07.000000'),
(36, 23, 'assets/img/productos/Accesorios/Apple/apple-cargador-35w-doble-usb-c-trasera.jpg', 2, '2026-09-30 05:46:07.000000'),
(37, 24, 'assets/img/productos/Accesorios/Apple/apple-cargador-40w-dynamic-usb-c-frontal.jpg', 1, '2026-09-30 05:46:07.000000'),
(38, 24, 'assets/img/productos/Accesorios/Apple/apple-cargador-40w-dynamic-usb-c-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(39, 24, 'assets/img/productos/Accesorios/Apple/apple-cargador-40w-dynamic-usb-c-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(40, 25, 'assets/img/productos/Accesorios/Apple/apple-cargador-magsafe-1m-detalle-conector.jpg', 4, '2026-09-30 05:46:07.000000'),
(41, 25, 'assets/img/productos/Accesorios/Apple/apple-cargador-magsafe-1m-en-uso.jpg', 5, '2026-09-30 05:46:07.000000'),
(42, 25, 'assets/img/productos/Accesorios/Apple/apple-cargador-magsafe-1m-lateral.jpg', 6, '2026-09-30 05:46:07.000000'),
(43, 25, 'assets/img/productos/Accesorios/Apple/apple-cargador-magsafe-1m-perspectiva.jpg', 2, '2026-09-30 05:46:07.000000'),
(44, 26, 'assets/img/productos/Accesorios/Apple/apple-funda-iphone-16-transparente-magsafe-trasera-negro.jpg', 1, '2026-09-30 05:46:07.000000'),
(45, 26, 'assets/img/productos/Accesorios/Apple/apple-funda-iphone-16-transparente-magsafe-trasera.jpg', 2, '2026-09-30 05:46:07.000000'),
(46, 27, 'assets/img/productos/Accesorios/Apple/apple-funda-iphone-17-silicona-magsafe-guava-trasera.jpg', 1, '2026-09-30 05:46:07.000000'),
(47, 25, 'assets/img/productos/Accesorios/Apple/apple-magsafe-1m-detalle-conector.jpg', 7, '2026-09-30 05:46:07.000000'),
(48, 25, 'assets/img/productos/Accesorios/Apple/apple-magsafe-1m-frontal.jpg', 1, '2026-09-30 05:46:07.000000'),
(49, 25, 'assets/img/productos/Accesorios/Apple/apple-magsafe-1m-perspectiva.jpg', 3, '2026-09-30 05:46:07.000000'),
(50, 25, 'assets/img/productos/Accesorios/Apple/apple-magsafe-1m-trasera.jpg', 8, '2026-09-30 05:46:07.000000'),
(51, 79, 'assets/img/productos/Accesorios/Apple/oppo-cargador-magnetico-airvooc-50w-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(52, 79, 'assets/img/productos/Accesorios/Apple/oppo-cargador-magnetico-airvooc-50w-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(53, 79, 'assets/img/productos/Accesorios/Apple/oppo-cargador-magnetico-airvooc-50w-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(54, 80, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-100w-doble-puerto-detalle-puerto.jpg', 2, '2026-09-30 05:46:07.000000'),
(55, 80, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-100w-doble-puerto-lateral.jpg', 3, '2026-09-30 05:46:07.000000'),
(56, 80, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-100w-doble-puerto-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(57, 81, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-45w-detalle-puerto.jpg', 2, '2026-09-30 05:46:07.000000'),
(58, 81, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-45w-lateral.jpg', 3, '2026-09-30 05:46:07.000000'),
(59, 81, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-45w-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(60, 82, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-80w-detalle-puerto.jpg', 2, '2026-09-30 05:46:07.000000'),
(61, 82, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-80w-lateral.jpg', 3, '2026-09-30 05:46:07.000000'),
(62, 82, 'assets/img/productos/Accesorios/Apple/oppo-cargador-supervooc-80w-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(63, 90, 'assets/img/productos/Accesorios/Apple/oppo-funda-find-x9-magnetica-gris-lateral.jpg', 1, '2026-09-30 05:46:07.000000'),
(64, 90, 'assets/img/productos/Accesorios/Apple/oppo-funda-find-x9-magnetica-gris-trasera.jpg', 2, '2026-09-30 05:46:07.000000'),
(65, 90, 'assets/img/productos/Accesorios/Apple/oppo-funda-find-x9-magnetica-negra-interior.jpg', 3, '2026-09-30 05:46:07.000000'),
(66, 90, 'assets/img/productos/Accesorios/Apple/oppo-funda-find-x9-magnetica-negra-lateral.jpg', 4, '2026-09-30 05:46:07.000000'),
(67, 90, 'assets/img/productos/Accesorios/Apple/oppo-funda-find-x9-magnetica-negra-trasera.jpg', 5, '2026-09-30 05:46:07.000000'),
(68, 91, 'assets/img/productos/Accesorios/Apple/oppo-funda-reno16-magnetica-lateral.jpg', 1, '2026-09-30 05:46:07.000000'),
(69, 91, 'assets/img/productos/Accesorios/Apple/oppo-funda-reno16-magnetica-trasera.jpg', 2, '2026-09-30 05:46:07.000000'),
(70, 4, 'assets/img/productos/Accesorios/Apple/samsung-cargador-25w-usb-c-negro-detalle-puerto.jpg', 3, '2026-09-30 05:46:07.000000'),
(71, 4, 'assets/img/productos/Accesorios/Apple/samsung-cargador-25w-usb-c-negro-lateral.jpg', 4, '2026-09-30 05:46:07.000000'),
(72, 4, 'assets/img/productos/Accesorios/Apple/samsung-cargador-25w-usb-c-negro-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(73, 122, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-a27-con-tarjetero-negra-detalle-tarjetero.jpg', 1, '2026-09-30 05:46:07.000000'),
(74, 122, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-a27-con-tarjetero-negra-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(75, 122, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-a27-con-tarjetero-negra-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(76, 125, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-s26-fe-silicona-magnetica-negra-detalle-magnetico.jpg', 1, '2026-09-30 05:46:07.000000'),
(77, 125, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-s26-fe-silicona-magnetica-negra-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(78, 125, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-s26-fe-silicona-magnetica-negra-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(79, 124, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-s26-fe-transparente-lateral.jpg', 1, '2026-09-30 05:46:07.000000'),
(80, 124, 'assets/img/productos/Accesorios/Apple/samsung-funda-galaxy-s26-fe-transparente-trasera.jpg', 2, '2026-09-30 05:46:07.000000'),
(81, 77, 'assets/img/productos/Accesorios/Oppo/oppo-cable-supervooc-usb-c-8a-1m-en-uso.jpg', 1, '2026-09-30 05:46:07.000000'),
(82, 120, 'assets/img/productos/Accesorios/Samsung/samsung-cable-usb-c-3a-1-8m-detalle-conectores.jpg', 1, '2026-09-30 05:46:07.000000'),
(83, 120, 'assets/img/productos/Accesorios/Samsung/samsung-cable-usb-c-3a-1-8m-detalle-contactos.jpg', 2, '2026-09-30 05:46:07.000000'),
(84, 120, 'assets/img/productos/Accesorios/Samsung/samsung-cable-usb-c-3a-1-8m-empaque.jpg', 3, '2026-09-30 05:46:07.000000'),
(85, 123, 'assets/img/productos/Accesorios/Samsung/samsung-funda-galaxy-a55-silicone-negra-interior.jpg', 2, '2026-09-30 05:46:07.000000'),
(86, 123, 'assets/img/productos/Accesorios/Samsung/samsung-funda-galaxy-a55-silicone-negra-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(87, 123, 'assets/img/productos/Accesorios/Samsung/samsung-funda-galaxy-a55-silicone-negra-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(88, 146, 'assets/img/productos/Accesorios/Xiaomi/xiaomi-cable-usb-a-usb-c-6a-en-uso.jpg', 1, '2026-09-30 05:46:07.000000'),
(89, 166, 'assets/img/productos/Accesorios/Xiaomi/xiaomi-power-bank-33w-20000mah-colores.jpg', 1, '2026-09-30 05:46:07.000000'),
(90, 166, 'assets/img/productos/Accesorios/Xiaomi/xiaomi-power-bank-33w-20000mah-detalle-puertos.jpg', 2, '2026-09-30 05:46:07.000000'),
(91, 166, 'assets/img/productos/Accesorios/Xiaomi/xiaomi-power-bank-33w-20000mah-en-uso.jpg', 3, '2026-09-30 05:46:07.000000'),
(92, 18, 'assets/img/productos/Audio/Apple/AirPods5-2026-Apple-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(93, 18, 'assets/img/productos/Audio/Apple/AirPods5-2026-Apple-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(94, 18, 'assets/img/productos/Audio/Apple/AirPods5-2026-Apple-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(95, 18, 'assets/img/productos/Audio/Apple/AirPods5-2026-Apple-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(96, 19, 'assets/img/productos/Audio/Apple/AirPodsMax2-2026-Apple-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(97, 19, 'assets/img/productos/Audio/Apple/AirPodsMax2-2026-Apple-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(98, 19, 'assets/img/productos/Audio/Apple/AirPodsMax2-2026-Apple-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(99, 19, 'assets/img/productos/Audio/Apple/AirPodsMax2-2026-Apple-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(100, 19, 'assets/img/productos/Audio/Apple/AirPodsMax2-2026-Apple-4.jpg', 5, '2026-09-30 05:46:07.000000'),
(101, 20, 'assets/img/productos/Audio/Apple/AirPodsPro3-2025-Apple-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(102, 20, 'assets/img/productos/Audio/Apple/AirPodsPro3-2025-Apple-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(103, 20, 'assets/img/productos/Audio/Apple/AirPodsPro3-2025-Apple-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(104, 26, 'assets/img/productos/Audio/Apple/apple-funda-iphone-16-clear-magsafe-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(105, 51, 'assets/img/productos/Audio/Honor/honor-choice-earbuds-x-detalle-auricular.jpg', 1, '2026-09-30 05:46:07.000000'),
(106, 51, 'assets/img/productos/Audio/Honor/honor-choice-earbuds-x-estuche.jpg', 2, '2026-09-30 05:46:07.000000'),
(107, 52, 'assets/img/productos/Audio/Honor/HonorEarbuds4-Honor-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(108, 52, 'assets/img/productos/Audio/Honor/HonorEarbuds4-Honor-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(109, 52, 'assets/img/productos/Audio/Honor/HonorEarbuds4-Honor-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(110, 52, 'assets/img/productos/Audio/Honor/HonorEarbuds4-Honor-2026-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(111, 52, 'assets/img/productos/Audio/Honor/HonorEarbuds4-Honor-2026-4.jpg', 5, '2026-09-30 05:46:07.000000'),
(112, 53, 'assets/img/productos/Audio/Honor/honorEarBuds5e-Honor-2026-0.webp', 1, '2026-09-30 05:46:07.000000'),
(113, 53, 'assets/img/productos/Audio/Honor/honorEarBuds5e-Honor-2026-1.webp', 2, '2026-09-30 05:46:07.000000'),
(114, 53, 'assets/img/productos/Audio/Honor/honorEarBuds5e-Honor-2026-2.webp', 3, '2026-09-30 05:46:07.000000'),
(115, 53, 'assets/img/productos/Audio/Honor/honorEarBuds5e-Honor-2026-3.webp', 4, '2026-09-30 05:46:07.000000'),
(116, 54, 'assets/img/productos/Audio/Honor/HonorEarbudsAPro-Honor-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(117, 54, 'assets/img/productos/Audio/Honor/HonorEarbudsAPro-Honor-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(118, 54, 'assets/img/productos/Audio/Honor/HonorEarbudsAPro-Honor-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(119, 54, 'assets/img/productos/Audio/Honor/HonorEarbudsAPro-Honor-2026-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(120, 55, 'assets/img/productos/Audio/Honor/HonorEarbudsOpen-Honor-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(121, 55, 'assets/img/productos/Audio/Honor/HonorEarbudsOpen-Honor-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(122, 55, 'assets/img/productos/Audio/Honor/HonorEarbudsOpen-Honor-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(123, 56, 'assets/img/productos/Audio/Honor/HonorEarbudsX10Lite-Honor-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(124, 56, 'assets/img/productos/Audio/Honor/HonorEarbudsX10Lite-Honor-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(125, 56, 'assets/img/productos/Audio/Honor/HonorEarbudsX10Lite-Honor-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(126, 56, 'assets/img/productos/Audio/Honor/HonorEarbudsX10Lite-Honor-2026-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(127, 72, 'assets/img/productos/Audio/JBL/039-jbl-live-680nc-plegado.jpg', 1, '2026-09-30 05:46:07.000000'),
(128, 73, 'assets/img/productos/Audio/JBL/040-jbl-live-780nc-plegado.jpg', 1, '2026-09-30 05:46:07.000000'),
(129, 41, 'assets/img/productos/Audio/JBL/beats-cable-usb-c-3m-azul-detalle-conectores.jpg', 1, '2026-09-30 05:46:07.000000'),
(130, 41, 'assets/img/productos/Audio/JBL/beats-cable-usb-c-3m-azul-en-uso.jpg', 2, '2026-09-30 05:46:07.000000'),
(131, 42, 'assets/img/productos/Audio/JBL/beats-solo-4-rosa-lateral.jpg', 1, '2026-09-30 05:46:07.000000'),
(132, 42, 'assets/img/productos/Audio/JBL/beats-solo-4-rosa-plegado.jpg', 2, '2026-09-30 05:46:07.000000'),
(133, 42, 'assets/img/productos/Audio/JBL/beats-solo-4-rosa-sobre-mesa.jpg', 3, '2026-09-30 05:46:07.000000'),
(134, 43, 'assets/img/productos/Audio/JBL/beats-studio-pro-arena-con-estuche.jpg', 2, '2026-09-30 05:46:07.000000'),
(135, 43, 'assets/img/productos/Audio/JBL/beats-studio-pro-arena-detalle-controles.jpg', 3, '2026-09-30 05:46:07.000000'),
(136, 43, 'assets/img/productos/Audio/JBL/beats-studio-pro-arena-perspectiva-trasera.jpg', 1, '2026-09-30 05:46:07.000000'),
(137, 43, 'assets/img/productos/Audio/JBL/beats-studio-pro-arena-plegado.jpg', 4, '2026-09-30 05:46:07.000000'),
(138, 66, 'assets/img/productos/Audio/JBL/Charge6-JBL-2025-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(139, 66, 'assets/img/productos/Audio/JBL/Charge6-JBL-2025-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(140, 66, 'assets/img/productos/Audio/JBL/Charge6-JBL-2025-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(141, 66, 'assets/img/productos/Audio/JBL/Charge6-JBL-2025-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(142, 66, 'assets/img/productos/Audio/JBL/Charge6-JBL-2025-4.jpg', 5, '2026-09-30 05:46:07.000000'),
(143, 66, 'assets/img/productos/Audio/JBL/Charge6-JBL-2025-5.jpg', 6, '2026-09-30 05:46:07.000000'),
(144, 67, 'assets/img/productos/Audio/JBL/Clip5-JBL-2024-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(145, 67, 'assets/img/productos/Audio/JBL/Clip5-JBL-2024-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(146, 67, 'assets/img/productos/Audio/JBL/Clip5-JBL-2024-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(147, 67, 'assets/img/productos/Audio/JBL/Clip5-JBL-2024-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(148, 68, 'assets/img/productos/Audio/JBL/Flip7-JBL-2025-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(149, 68, 'assets/img/productos/Audio/JBL/Flip7-JBL-2025-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(150, 68, 'assets/img/productos/Audio/JBL/Flip7-JBL-2025-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(151, 68, 'assets/img/productos/Audio/JBL/Flip7-JBL-2025-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(152, 68, 'assets/img/productos/Audio/JBL/Flip7-JBL-2025-4.jpg', 5, '2026-09-30 05:46:07.000000'),
(153, 70, 'assets/img/productos/Audio/JBL/Go5-JBL-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(154, 70, 'assets/img/productos/Audio/JBL/Go5-JBL-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(155, 70, 'assets/img/productos/Audio/JBL/Go5-JBL-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(156, 70, 'assets/img/productos/Audio/JBL/Go5-JBL-2026-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(157, 71, 'assets/img/productos/Audio/JBL/Grip-JBL-2025-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(158, 71, 'assets/img/productos/Audio/JBL/Grip-JBL-2025-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(159, 71, 'assets/img/productos/Audio/JBL/Grip-JBL-2025-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(160, 71, 'assets/img/productos/Audio/JBL/Grip-JBL-2025-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(161, 72, 'assets/img/productos/Audio/JBL/Live680NC-JBL-2026-0.jpg', 2, '2026-09-30 05:46:07.000000'),
(162, 72, 'assets/img/productos/Audio/JBL/Live680NC-JBL-2026-1.jpg', 3, '2026-09-30 05:46:07.000000'),
(163, 72, 'assets/img/productos/Audio/JBL/Live680NC-JBL-2026-2.jpg', 4, '2026-09-30 05:46:07.000000'),
(164, 72, 'assets/img/productos/Audio/JBL/Live680NC-JBL-2026-3.jpg', 5, '2026-09-30 05:46:07.000000'),
(165, 72, 'assets/img/productos/Audio/JBL/Live680NC-JBL-2026-4.jpg', 6, '2026-09-30 05:46:07.000000'),
(166, 73, 'assets/img/productos/Audio/JBL/Live780NC-JBL-2026-0.jpg', 2, '2026-09-30 05:46:07.000000'),
(167, 73, 'assets/img/productos/Audio/JBL/Live780NC-JBL-2026-1.jpg', 3, '2026-09-30 05:46:07.000000'),
(168, 73, 'assets/img/productos/Audio/JBL/Live780NC-JBL-2026-2.jpg', 4, '2026-09-30 05:46:07.000000'),
(169, 74, 'assets/img/productos/Audio/JBL/TourONEM3-JBL-2025-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(170, 74, 'assets/img/productos/Audio/JBL/TourONEM3-JBL-2025-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(171, 74, 'assets/img/productos/Audio/JBL/TourONEM3-JBL-2025-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(172, 83, 'assets/img/productos/Audio/Oppo/oppo-enco-buds2-pro-colores.jpg', 1, '2026-09-30 05:46:07.000000'),
(173, 83, 'assets/img/productos/Audio/Oppo/oppo-enco-buds2-pro-detalle-auricular.jpg', 2, '2026-09-30 05:46:07.000000'),
(174, 83, 'assets/img/productos/Audio/Oppo/oppo-enco-buds2-pro-estuche.jpg', 3, '2026-09-30 05:46:07.000000'),
(175, 94, 'assets/img/productos/Audio/Oppo/Speaker-OPPO-2025-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(176, 94, 'assets/img/productos/Audio/Oppo/Speaker-OPPO-2025-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(177, 128, 'assets/img/productos/Audio/Samsung/085-samsung-galaxy-buds4-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(178, 129, 'assets/img/productos/Audio/Samsung/086-samsung-galaxy-buds4-pro-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(179, 127, 'assets/img/productos/Audio/Samsung/Buds3FE-SAMSUNG-2025-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(180, 127, 'assets/img/productos/Audio/Samsung/Buds3FE-SAMSUNG-2025-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(181, 127, 'assets/img/productos/Audio/Samsung/Buds3FE-SAMSUNG-2025-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(182, 128, 'assets/img/productos/Audio/Samsung/Buds4-SAMSUNG-2026-0.jpg', 2, '2026-09-30 05:46:07.000000'),
(183, 128, 'assets/img/productos/Audio/Samsung/Buds4-SAMSUNG-2026-1.jpg', 3, '2026-09-30 05:46:07.000000'),
(184, 128, 'assets/img/productos/Audio/Samsung/Buds4-SAMSUNG-2026-2.jpg', 4, '2026-09-30 05:46:07.000000'),
(185, 129, 'assets/img/productos/Audio/Samsung/Buds4Pro-SAMSUNG-2026-0.jpg', 2, '2026-09-30 05:46:07.000000'),
(186, 129, 'assets/img/productos/Audio/Samsung/Buds4Pro-SAMSUNG-2026-1.jpg', 3, '2026-09-30 05:46:07.000000'),
(187, 171, 'assets/img/productos/Audio/Xiaomi/Buds6-REDMI-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(188, 171, 'assets/img/productos/Audio/Xiaomi/Buds6-REDMI-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(189, 171, 'assets/img/productos/Audio/Xiaomi/Buds6-REDMI-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(190, 172, 'assets/img/productos/Audio/Xiaomi/Buds8-REDMI-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(191, 172, 'assets/img/productos/Audio/Xiaomi/Buds8-REDMI-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(192, 172, 'assets/img/productos/Audio/Xiaomi/Buds8-REDMI-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(193, 173, 'assets/img/productos/Audio/Xiaomi/Buds8Active-REDMI-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(194, 173, 'assets/img/productos/Audio/Xiaomi/Buds8Active-REDMI-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(195, 173, 'assets/img/productos/Audio/Xiaomi/Buds8Active-REDMI-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(196, 173, 'assets/img/productos/Audio/Xiaomi/Buds8Active-REDMI-2026-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(197, 174, 'assets/img/productos/Audio/Xiaomi/Buds8Lite-REDMI-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(198, 174, 'assets/img/productos/Audio/Xiaomi/Buds8Lite-REDMI-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(199, 174, 'assets/img/productos/Audio/Xiaomi/Buds8Lite-REDMI-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(200, 175, 'assets/img/productos/Audio/Xiaomi/Buds8Pro-REDMI-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(201, 175, 'assets/img/productos/Audio/Xiaomi/Buds8Pro-REDMI-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(202, 176, 'assets/img/productos/Audio/Xiaomi/HeadphonesNeo-REDMI-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(203, 176, 'assets/img/productos/Audio/Xiaomi/HeadphonesNeo-REDMI-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(204, 176, 'assets/img/productos/Audio/Xiaomi/HeadphonesNeo-REDMI-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(205, 69, 'assets/img/productos/Audio/Xiaomi/jbl-go-4-militar-detalle-conector.jpg', 2, '2026-09-30 05:46:07.000000'),
(206, 69, 'assets/img/productos/Audio/Xiaomi/jbl-go-4-militar-detalle-controles.jpg', 3, '2026-09-30 05:46:07.000000'),
(207, 69, 'assets/img/productos/Audio/Xiaomi/jbl-go-4-militar-empaque.jpg', 4, '2026-09-30 05:46:07.000000'),
(208, 69, 'assets/img/productos/Audio/Xiaomi/jbl-go-4-militar-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(209, 69, 'assets/img/productos/Audio/Xiaomi/jbl-go-4-militar-trasera.jpg', 5, '2026-09-30 05:46:07.000000'),
(210, 187, 'assets/img/productos/Audio/Xiaomi/OpenWearStereoPro-REDMI-2025-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(211, 187, 'assets/img/productos/Audio/Xiaomi/OpenWearStereoPro-REDMI-2025-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(212, 93, 'assets/img/productos/Celulares/Apple/oppo-palo-selfie-magnetico-3-en-1-extendido.jpg', 2, '2026-09-30 05:46:07.000000'),
(213, 93, 'assets/img/productos/Celulares/Apple/oppo-palo-selfie-magnetico-3-en-1-modo-tripode.jpg', 3, '2026-09-30 05:46:07.000000'),
(214, 93, 'assets/img/productos/Celulares/Apple/oppo-palo-selfie-magnetico-3-en-1-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(215, 119, 'assets/img/productos/Celulares/Apple/oppo-tarjeta-enfriamiento-magnetica-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(216, 119, 'assets/img/productos/Celulares/Apple/oppo-tarjeta-enfriamiento-magnetica-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(217, 119, 'assets/img/productos/Celulares/Apple/oppo-tarjeta-enfriamiento-magnetica-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(218, 140, 'assets/img/productos/Celulares/Apple/samsung-galaxy-smarttag2-negro-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(219, 140, 'assets/img/productos/Celulares/Apple/samsung-galaxy-smarttag2-negro-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(220, 140, 'assets/img/productos/Celulares/Apple/samsung-galaxy-smarttag2-negro-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(221, 47, 'assets/img/productos/Celulares/Honor/028-honor-600-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(222, 48, 'assets/img/productos/Celulares/Honor/029-honor-600-lite-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(223, 49, 'assets/img/productos/Celulares/Honor/030-honor-600-pro-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(224, 50, 'assets/img/productos/Celulares/Honor/031-honor-600-smart-5g-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(225, 59, 'assets/img/productos/Celulares/Honor/034-honor-magic7-pro-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(226, 62, 'assets/img/productos/Celulares/Honor/035-honor-porsche-design-honor-magic7-rsr-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(227, 61, 'assets/img/productos/Celulares/Honor/037-honor-magic9-pro-max-posterior.jpg', 1, '2026-09-30 05:46:07.000000'),
(228, 84, 'assets/img/productos/Celulares/Oppo/EncoClip2-OPPO-2026-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(229, 84, 'assets/img/productos/Celulares/Oppo/EncoClip2-OPPO-2026-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(230, 84, 'assets/img/productos/Celulares/Oppo/EncoClip2-OPPO-2026-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(231, 84, 'assets/img/productos/Celulares/Oppo/EncoClip2-OPPO-2026-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(232, 85, 'assets/img/productos/Celulares/Oppo/EncoX3s-OPPO-2025-0.jpg', 1, '2026-09-30 05:46:07.000000'),
(233, 85, 'assets/img/productos/Celulares/Oppo/EncoX3s-OPPO-2025-1.jpg', 2, '2026-09-30 05:46:07.000000'),
(234, 85, 'assets/img/productos/Celulares/Oppo/EncoX3s-OPPO-2025-2.jpg', 3, '2026-09-30 05:46:07.000000'),
(235, 85, 'assets/img/productos/Celulares/Oppo/EncoX3s-OPPO-2025-3.jpg', 4, '2026-09-30 05:46:07.000000'),
(236, 113, 'assets/img/productos/Celulares/Oppo/oppo-supervooc-100w-dual-detalle-puertos.jpg', 2, '2026-09-30 05:46:07.000000'),
(237, 113, 'assets/img/productos/Celulares/Oppo/oppo-supervooc-100w-dual-lateral.jpg', 3, '2026-09-30 05:46:07.000000'),
(238, 113, 'assets/img/productos/Celulares/Oppo/oppo-supervooc-100w-dual-perspectiva.jpg', 1, '2026-09-30 05:46:07.000000'),
(239, 126, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a27-5g-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(240, 126, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a27-5g-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(241, 126, 'assets/img/productos/Celulares/samsung/samsung-galaxy-a27-5g-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(242, 130, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(243, 131, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-fe-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(244, 131, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-fe-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(245, 131, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-fe-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(246, 130, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(247, 130, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(248, 132, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-ultra-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(249, 132, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-ultra-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(250, 132, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s25-ultra-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(251, 133, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(252, 134, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-fe-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(253, 134, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-fe-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(254, 134, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-fe-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(255, 133, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(256, 135, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-plus-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(257, 135, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-plus-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(258, 135, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-plus-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(259, 133, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(260, 138, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-ultra-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(261, 138, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-ultra-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(262, 138, 'assets/img/productos/Celulares/samsung/samsung-galaxy-s26-ultra-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(263, 141, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-flip8-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(264, 141, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-flip8-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(265, 141, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-flip8-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(266, 142, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-fold8-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(267, 142, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-fold8-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(268, 142, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-fold8-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(269, 143, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-fold8-ultra-detalle-camara.jpg', 1, '2026-09-30 05:46:07.000000'),
(270, 143, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-fold8-ultra-lateral.jpg', 2, '2026-09-30 05:46:07.000000'),
(271, 143, 'assets/img/productos/Celulares/samsung/samsung-galaxy-z-fold8-ultra-trasera.jpg', 3, '2026-09-30 05:46:07.000000'),
(272, 196, 'storage/productos/hutO6yTwAdTK4IqW3aZyq7QRTaSOfR1fX8hLDm4o.png', 0, '2026-11-06 11:14:56.000000');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `registros_auditoria`
--

CREATE TABLE `registros_auditoria` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `accion` varchar(80) NOT NULL,
  `entidad` varchar(80) NOT NULL,
  `entidad_id` bigint(20) DEFAULT NULL COMMENT 'Identificador numerico legado; el identificador textual admite otros formatos',
  `valores_anteriores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`valores_anteriores`)),
  `valores_nuevos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`valores_nuevos`)),
  `direccion_ip` varchar(45) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `identificador_universal_evento` char(36) DEFAULT NULL,
  `rol_codigo` varchar(40) DEFAULT NULL,
  `empresa_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sede_id` bigint(20) UNSIGNED DEFAULT NULL,
  `modulo` varchar(80) DEFAULT NULL,
  `resultado` varchar(20) DEFAULT NULL,
  `agente_usuario` text DEFAULT NULL,
  `correlacion_id` varchar(64) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `ocurrido_en` datetime(6) DEFAULT NULL,
  `tabla_afectada` varchar(100) DEFAULT NULL,
  `identificador_entidad` varchar(128) DEFAULT NULL,
  `cambios` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`cambios`)),
  `origen` varchar(20) NOT NULL DEFAULT 'laravel'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `registros_auditoria`
--

INSERT INTO `registros_auditoria` (`id`, `usuario_id`, `accion`, `entidad`, `entidad_id`, `valores_anteriores`, `valores_nuevos`, `direccion_ip`, `creado_en`, `identificador_universal_evento`, `rol_codigo`, `empresa_id`, `sede_id`, `modulo`, `resultado`, `agente_usuario`, `correlacion_id`, `observaciones`, `ocurrido_en`, `tabla_afectada`, `identificador_entidad`, `cambios`, `origen`) VALUES
(1, NULL, 'catalogo_rbac_submenus_organizacion_habilitados', 'pantallas', NULL, '{\"admin.company\":{\"ruta\":\"management.company_settings.data\",\"permiso_vigente\":true,\"asignacion_vigente\":true,\"menu_vigente\":true},\"admin.warehouses\":{\"ruta\":\"management.company_settings.warehouses\",\"permiso_vigente\":false,\"asignacion_vigente\":false,\"menu_vigente\":false}}', '{\"pantallas\":[\"admin.company\",\"admin.warehouses\"],\"permisos\":{\"pantalla.admin.company.consultar\":134,\"pantalla.admin.warehouses.consultar\":181},\"respaldo_sha256\":\"4db6b226ebc9a7db4dfc98f77f058e4ee580c1b41695206b46770bcb62eccab8\"}', NULL, '2026-11-12 06:24:01', '6bb4a728-be62-447b-9aae-7350c5da6bfd', NULL, 1, NULL, 'seguridad', 'exito', 'Symfony', NULL, 'Actualización puntual del catálogo RBAC existente; sin crear roles, usuarios ni datos empresariales.', '2026-11-12 01:24:01.000000', 'pantallas', NULL, '{\"admin.company\":{\"anterior\":{\"ruta\":\"management.company_settings.data\",\"permiso_vigente\":true,\"asignacion_vigente\":true,\"menu_vigente\":true},\"nuevo\":null},\"admin.warehouses\":{\"anterior\":{\"ruta\":\"management.company_settings.warehouses\",\"permiso_vigente\":false,\"asignacion_vigente\":false,\"menu_vigente\":false},\"nuevo\":null},\"pantallas\":{\"anterior\":null,\"nuevo\":[\"admin.company\",\"admin.warehouses\"]},\"permisos\":{\"anterior\":null,\"nuevo\":{\"pantalla.admin.company.consultar\":134,\"pantalla.admin.warehouses.consultar\":181}},\"respaldo_sha256\":{\"anterior\":null,\"nuevo\":\"4db6b226ebc9a7db4dfc98f77f058e4ee580c1b41695206b46770bcb62eccab8\"}}', 'laravel'),
(2, NULL, 'catalogo_rbac_submenus_organizacion_habilitados', 'pantallas', NULL, '{\"admin.staff\":{\"ruta\":\"management.company_settings.staff\",\"permiso_vigente\":false,\"asignacion_vigente\":false,\"menu_vigente\":false}}', '{\"pantallas\":[\"admin.staff\"],\"permisos\":{\"pantalla.admin.staff.consultar\":182},\"respaldo_sha256\":\"539de85879ee6c38a990f3167b377818f1a1995f1bdf4e115eaafcacdc9f7526\"}', NULL, '2026-11-12 06:25:16', '468b1c0d-93c2-4e2d-bd8c-d057da58f8f9', NULL, 1, NULL, 'seguridad', 'exito', 'Symfony', NULL, 'Actualización puntual del catálogo RBAC existente; sin crear roles, usuarios ni datos empresariales.', '2026-11-12 01:25:16.000000', 'pantallas', NULL, '{\"admin.staff\":{\"anterior\":{\"ruta\":\"management.company_settings.staff\",\"permiso_vigente\":false,\"asignacion_vigente\":false,\"menu_vigente\":false},\"nuevo\":null},\"pantallas\":{\"anterior\":null,\"nuevo\":[\"admin.staff\"]},\"permisos\":{\"anterior\":null,\"nuevo\":{\"pantalla.admin.staff.consultar\":182}},\"respaldo_sha256\":{\"anterior\":null,\"nuevo\":\"539de85879ee6c38a990f3167b377818f1a1995f1bdf4e115eaafcacdc9f7526\"}}', 'laravel'),
(3, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 06:31:25', '6456f720-64aa-4c59-998e-ec8fca78d053', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 01:31:26.000000', 'autenticacion', '1', NULL, 'laravel'),
(4, NULL, 'order.created.guest', 'pedidos', 1, NULL, '{\"total\":\"2021.24\"}', '::1', '2026-11-12 08:09:01', '94445680-2849-4431-9d58-62e4c0088287', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 03:09:01.000000', 'pedidos', '1', '{\"total\":{\"anterior\":null,\"nuevo\":\"2021.24\"}}', 'laravel'),
(5, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 08:10:35', '1edd6f4d-cdf1-40ad-9511-2f2dcbab4294', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 03:10:35.000000', 'autenticacion', '1', NULL, 'laravel'),
(6, NULL, 'order.created.guest', 'pedidos', 2, NULL, '{\"total\":\"275.08\"}', '::1', '2026-11-12 08:11:19', '03581491-a03f-45a8-af6e-56ab42f42136', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 03:11:19.000000', 'pedidos', '2', '{\"total\":{\"anterior\":null,\"nuevo\":\"275.08\"}}', 'laravel'),
(7, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 08:11:23', 'c57bf983-6a49-4d8f-aaf4-6b476cce6d15', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 03:11:23.000000', 'autenticacion', '1', NULL, 'laravel'),
(8, NULL, 'order.created.guest', 'pedidos', 3, NULL, '{\"total\":\"275.08\"}', '::1', '2026-11-12 08:16:54', '22fc25ba-794e-4597-8dda-5453813d1ed5', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 03:16:54.000000', 'pedidos', '3', '{\"total\":{\"anterior\":null,\"nuevo\":\"275.08\"}}', 'laravel'),
(9, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 08:43:54', '903ffba7-2cf0-4f31-a61c-92fd9fd16483', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 03:43:55.000000', 'autenticacion', '1', NULL, 'laravel'),
(10, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 08:47:32', '83316bca-827b-463f-b323-b426e6e2f8d7', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 03:47:32.000000', 'autenticacion', '1', NULL, 'laravel'),
(11, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 09:11:30', '6de6082f-7085-4184-9bec-d9c8c9758aaf', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 04:11:30.000000', 'autenticacion', '1', NULL, 'laravel'),
(12, NULL, 'order.created.guest', 'pedidos', 4, NULL, '{\"total\":\"275.08\"}', '::1', '2026-11-12 19:16:49', '2551d486-ae6f-4efd-9df8-4aef12e37760', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 14:16:49.000000', 'pedidos', '4', '{\"total\":{\"anterior\":null,\"nuevo\":\"275.08\"}}', 'laravel'),
(13, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 19:18:42', '340951fc-ecab-4453-83b2-7a61881b960c', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 14:18:42.000000', 'autenticacion', '1', NULL, 'laravel'),
(14, 1, 'order.status_changed', 'pedidos', 4, '{\"estado\":\"Pendiente\"}', '{\"estado\":\"Enviado\"}', '::1', '2026-11-12 19:19:22', '71a6cd08-e339-47bb-a1bf-10128d069164', 'administrador', 1, 1, 'pedidos', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 14:19:22.000000', 'pedidos', '4', '{\"estado\":{\"anterior\":\"Pendiente\",\"nuevo\":\"Enviado\"}}', 'laravel'),
(15, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 19:28:24', 'c4e2ecf3-e331-44e7-802c-d9af0e652e52', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 14:28:24.000000', 'autenticacion', '1', NULL, 'laravel'),
(16, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 19:28:59', 'a6f849ac-2fe2-4695-9193-4c20350baea5', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 14:28:59.000000', 'autenticacion', '1', NULL, 'laravel'),
(17, NULL, 'order.created.guest', 'pedidos', 5, NULL, '{\"total\":\"439.12\"}', '::1', '2026-11-12 15:00:01', 'c8d47d8f-bb21-49fa-94cf-6efbae064140', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 10:00:01.000000', 'pedidos', '5', '{\"total\":{\"anterior\":null,\"nuevo\":\"439.12\"}}', 'laravel'),
(18, 1, 'order.status_changed', 'pedidos', 5, '{\"estado\":\"Pendiente\"}', '{\"estado\":\"En proceso\"}', '::1', '2026-11-12 15:00:43', '3eb4ee4f-46d1-4722-9756-a850ba8013e5', 'administrador', 1, 1, 'pedidos', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 10:00:43.000000', 'pedidos', '5', '{\"estado\":{\"anterior\":\"Pendiente\",\"nuevo\":\"En proceso\"}}', 'laravel'),
(19, 1, 'order.status_changed', 'pedidos', 5, '{\"estado\":\"En proceso\"}', '{\"estado\":\"En proceso\"}', '::1', '2026-11-12 15:00:44', 'f85b7e57-b547-40ae-94f3-5b3b1ae80681', 'administrador', 1, 1, 'pedidos', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 10:00:44.000000', 'pedidos', '5', '[]', 'laravel'),
(20, 1, 'exportar', 'pedidos', NULL, NULL, '{\"formato\":\"pdf\",\"filtros\":{\"buscar\":null,\"estado\":null,\"periodo\":\"30\",\"canal\":null,\"por_pagina\":10},\"cantidad\":5}', '::1', '2026-11-12 15:06:34', '49ef3510-c8a5-440c-8d5e-621b94aecfe2', 'administrador', NULL, NULL, 'pedidos', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 10:06:34.000000', 'pedidos', NULL, '{\"formato\":{\"anterior\":null,\"nuevo\":\"pdf\"},\"filtros\":{\"anterior\":null,\"nuevo\":{\"buscar\":null,\"estado\":null,\"periodo\":\"30\",\"canal\":null,\"por_pagina\":10}},\"cantidad\":{\"anterior\":null,\"nuevo\":5}}', 'laravel'),
(21, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 20:32:44', '2a036caf-89c8-4727-9455-a2044a531d53', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 15:32:44.000000', 'autenticacion', '1', NULL, 'laravel'),
(22, 1, 'order.status_changed', 'pedidos', 4, '{\"estado\":\"Enviado\"}', '{\"estado\":\"Entregado\"}', '::1', '2026-11-12 20:32:55', '039e6665-c1b6-4fce-a0bd-78d58779a752', 'administrador', 1, 1, 'pedidos', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 15:32:56.000000', 'pedidos', '4', '{\"estado\":{\"anterior\":\"Enviado\",\"nuevo\":\"Entregado\"}}', 'laravel'),
(23, 1, 'order.status_changed', 'pedidos', 5, '{\"estado\":\"En proceso\"}', '{\"estado\":\"Entregado\"}', '::1', '2026-11-12 20:33:12', '6c865964-bc25-4256-9f93-4d1518eec0ed', 'administrador', 1, 1, 'pedidos', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 15:33:12.000000', 'pedidos', '5', '{\"estado\":{\"anterior\":\"En proceso\",\"nuevo\":\"Entregado\"}}', 'laravel'),
(24, NULL, 'inicio_sesion_fallido', 'autenticacion', NULL, NULL, NULL, '::1', '2026-11-12 22:32:54', '6aa5e929-b20e-4983-9a30-9589f6ac44a0', NULL, NULL, NULL, NULL, 'fallo', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:32:54.000000', 'autenticacion', NULL, NULL, 'laravel'),
(25, 2, 'registro_publico', 'autenticacion', 2, NULL, '{\"rol\":\"cliente_minorista\"}', '::1', '2026-11-12 22:33:45', 'e75849ed-fd39-45ab-8e16-366b37fcede2', NULL, NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:33:45.000000', 'autenticacion', '2', '{\"rol\":{\"anterior\":null,\"nuevo\":\"cliente_minorista\"}}', 'laravel'),
(26, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 22:36:43', '6b245ccb-72fe-4cac-8e6f-b24f97a9aae4', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:36:43.000000', 'autenticacion', '1', NULL, 'laravel'),
(27, 1, 'category.created', 'categorias', 5, NULL, '{\"nombre\":\"parlantes\",\"descripcion\":\"parlantes jbl\"}', '::1', '2026-11-12 22:38:45', '00939cb8-d6a6-486d-b43e-40fb1cd9a4f2', 'administrador', NULL, NULL, 'categorias', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:38:45.000000', 'categorias', '5', '{\"nombre\":{\"anterior\":null,\"nuevo\":\"parlantes\"},\"descripcion\":{\"anterior\":null,\"nuevo\":\"parlantes jbl\"}}', 'laravel'),
(28, 1, 'category.updated', 'categorias', 5, '{\"nombre\":\"parlantes\",\"descripcion\":\"parlantes jbl\",\"activo\":true}', '{\"nombre\":\"parlantes\",\"descripcion\":\"parlantes jbl\",\"activo\":false}', '::1', '2026-11-12 22:39:18', '82160995-2e5f-4ec9-aec7-fad6a4157833', 'administrador', NULL, NULL, 'categorias', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:39:18.000000', 'categorias', '5', '{\"activo\":{\"anterior\":true,\"nuevo\":false}}', 'laravel'),
(29, 1, 'category.updated', 'categorias', 5, '{\"nombre\":\"parlantes\",\"descripcion\":\"parlantes jbl\",\"activo\":false}', '{\"nombre\":\"parlantes\",\"descripcion\":\"parlantes jbl\",\"activo\":false}', '::1', '2026-11-12 22:39:19', '04de7e56-133d-47cc-88f4-32195e03fd09', 'administrador', NULL, NULL, 'categorias', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:39:19.000000', 'categorias', '5', '[]', 'laravel'),
(30, 1, 'user.created', 'usuarios', 3, NULL, '{\"rol\":\"compras_logistica\"}', '::1', '2026-11-12 22:40:37', '7292fb33-ff3f-4c2d-8e03-ae91cbce57ab', 'administrador', NULL, NULL, 'seguridad', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:40:37.000000', 'usuarios', '3', '{\"rol\":{\"anterior\":null,\"nuevo\":\"compras_logistica\"}}', 'laravel'),
(31, 2, 'cierre_sesion', 'autenticacion', 2, NULL, NULL, '::1', '2026-11-12 22:40:53', '4f531867-5eaa-47c4-a554-20809c2ad9c5', 'cliente_minorista', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:40:53.000000', 'autenticacion', '2', NULL, 'laravel'),
(32, 3, 'inicio_sesion', 'autenticacion', 3, NULL, NULL, '::1', '2026-11-12 22:41:22', '3c891231-ede9-4fe2-ba49-f6a1ec5fa091', 'compras_logistica', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:41:22.000000', 'autenticacion', '3', NULL, 'laravel'),
(33, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 22:49:24', '166992dd-e841-4e5a-8d25-f26a50aaec1e', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:49:24.000000', 'autenticacion', '1', NULL, 'laravel'),
(34, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-12 22:50:02', 'a43ab692-0290-4f4d-ada0-bbdb460350e0', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-12 17:50:02.000000', 'autenticacion', '1', NULL, 'laravel'),
(35, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-13 18:08:05', '2cd027e4-669d-46ee-a753-bbd695b17076', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-13 13:08:07.000000', 'autenticacion', '1', NULL, 'laravel'),
(36, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-14 23:21:02', '5cc6498e-f247-4e91-b411-8a2fff4a8e4e', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-14 18:21:02.000000', 'autenticacion', '1', NULL, 'laravel'),
(37, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-16 13:21:15', '5ca472c7-f422-40b2-9553-069025a5603f', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 08:21:16.000000', 'autenticacion', '1', NULL, 'laravel'),
(38, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-16 14:51:19', 'f3d5d26c-b816-4d43-bb16-c8ccb79f7632', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 09:51:21.000000', 'autenticacion', '1', NULL, 'laravel'),
(39, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-16 14:54:26', '2263bc15-3b4a-4851-87a4-02a2d4d8dbef', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 09:54:26.000000', 'autenticacion', '1', NULL, 'laravel'),
(40, NULL, 'inicio_sesion_fallido', 'autenticacion', NULL, NULL, NULL, '::1', '2026-11-16 14:54:40', '77ced5ff-b03e-4202-afbf-a4c75c97ce05', NULL, NULL, NULL, NULL, 'fallo', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 09:54:40.000000', 'autenticacion', NULL, NULL, 'laravel'),
(41, NULL, 'inicio_sesion_fallido', 'autenticacion', NULL, NULL, NULL, '::1', '2026-11-16 14:54:45', '0aa948ee-01d9-44b9-878e-840b290b843a', NULL, NULL, NULL, NULL, 'fallo', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 09:54:45.000000', 'autenticacion', NULL, NULL, 'laravel'),
(42, NULL, 'inicio_sesion_fallido', 'autenticacion', NULL, NULL, NULL, '::1', '2026-11-16 14:55:40', '102a9a65-6897-4ae8-b7da-2c70f1f087d0', NULL, NULL, NULL, NULL, 'fallo', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 09:55:40.000000', 'autenticacion', NULL, NULL, 'laravel'),
(43, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-16 15:00:10', '16fe8de9-2eaa-461a-b2be-d3df32da6b8d', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 10:00:10.000000', 'autenticacion', '1', NULL, 'laravel'),
(44, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-17 03:39:12', 'caed685a-d05e-4664-adaf-84fb534aa341', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 22:39:13.000000', 'autenticacion', '1', NULL, 'laravel'),
(45, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-17 03:43:26', '5f6ba019-f4fb-46ae-931c-15a4909a5e79', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 22:43:26.000000', 'autenticacion', '1', NULL, 'laravel'),
(46, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-17 03:43:44', 'cb985b0a-d0ff-48da-8bc7-fada0615682f', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 22:43:44.000000', 'autenticacion', '1', NULL, 'laravel'),
(47, 1, 'actualizar_fotografia_perfil', 'usuarios', 1, NULL, '{\"fotografia_actualizada\":true}', '::1', '2026-11-17 03:44:49', 'bae8a027-3e3f-4d74-97d0-ce4a8537ce7e', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 22:44:49.000000', 'usuarios', '1', '{\"fotografia_actualizada\":{\"anterior\":null,\"nuevo\":true}}', 'laravel'),
(48, 1, 'actualizar_fotografia_perfil', 'usuarios', 1, NULL, '{\"fotografia_actualizada\":true}', '::1', '2026-11-17 03:45:04', 'a6292948-d7af-46cc-8ef8-6445e53f0587', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-16 22:45:04.000000', 'usuarios', '1', '{\"fotografia_actualizada\":{\"anterior\":null,\"nuevo\":true}}', 'laravel'),
(49, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-21 20:48:31', 'f6690cbb-5d23-4b7f-96a2-90b17db2f1b8', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-21 15:48:32.000000', 'autenticacion', '1', NULL, 'laravel'),
(50, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-21 20:51:42', '156ab6b7-310f-4566-bdf2-93c907c905dd', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-21 15:51:42.000000', 'autenticacion', '1', NULL, 'laravel'),
(51, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-21 21:15:53', 'e91dab99-84b4-4a0d-ab1d-617d59fddb45', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', NULL, NULL, '2026-11-21 16:15:53.000000', 'autenticacion', '1', NULL, 'laravel'),
(52, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-25 15:05:46', 'fb70d2a9-0df8-4d06-bb14-568778722bfb', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-25 10:05:46.000000', 'autenticacion', '1', NULL, 'laravel'),
(53, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-25 15:10:53', '2048c132-3e1b-47fa-8936-1f94350e6ad6', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-25 10:10:54.000000', 'autenticacion', '1', NULL, 'laravel'),
(54, NULL, 'order.created.guest', 'pedidos', 6, NULL, '{\"total\":\"3219.08\"}', '::1', '2026-11-25 19:20:36', '3fca4578-79c3-485b-9734-2562ab2b1398', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-25 14:20:36.000000', 'pedidos', '6', '{\"total\":{\"anterior\":null,\"nuevo\":\"3219.08\"}}', 'laravel'),
(55, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-25 23:15:16', 'e3d08413-7f70-49db-bd25-b080aa8baec6', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-25 18:15:16.000000', 'autenticacion', '1', NULL, 'laravel'),
(56, NULL, 'order.created.guest', 'pedidos', 7, NULL, '{\"total\":\"549.24\"}', '::1', '2026-11-26 04:50:52', '9845b6c4-06dc-462e-934c-c9dc4c1f7112', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-25 23:50:52.000000', 'pedidos', '7', '{\"total\":{\"anterior\":null,\"nuevo\":\"549.24\"}}', 'laravel'),
(57, NULL, 'order.created.guest', 'pedidos', 8, NULL, '{\"total\":\"3126.16\"}', '::1', '2026-11-26 05:14:29', 'a9152ba1-d13d-4d3d-8fe5-79912b416f90', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-26 00:14:29.000000', 'pedidos', '8', '{\"total\":{\"anterior\":null,\"nuevo\":\"3126.16\"}}', 'laravel'),
(58, NULL, 'order.created.guest', 'pedidos', 9, NULL, '{\"total\":\"309.26\"}', '::1', '2026-11-26 05:16:35', '48e83515-4a34-4b50-891e-68c825a3fb10', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-26 00:16:35.000000', 'pedidos', '9', '{\"total\":{\"anterior\":null,\"nuevo\":\"309.26\"}}', 'laravel'),
(59, NULL, 'order.created.guest', 'pedidos', 10, NULL, '{\"total\":\"9965.58\"}', '::1', '2026-11-27 15:30:47', 'af6aea79-e2ff-4413-9c99-1881d1d12142', NULL, 1, 1, 'ventas', 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-27 10:30:49.000000', 'pedidos', '10', '{\"total\":{\"anterior\":null,\"nuevo\":\"9965.58\"}}', 'laravel'),
(60, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 04:43:42', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(61, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 04:44:07', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(62, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:50:13', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(63, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:50:15', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(64, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:50:19', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(65, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:55:34', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(66, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:55:35', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(67, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:55:41', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(68, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:41', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(69, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:47', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(70, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:47', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(71, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:49', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(72, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:50', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(73, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:57', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(74, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:57', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(75, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:57', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(76, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:58', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(77, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 05:57:58', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(78, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 06:00:04', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(79, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 06:03:38', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(80, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 06:03:51', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(81, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 06:04:07', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(82, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 06:04:11', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(83, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-11-28 06:04:12', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(84, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-30 06:14:26', '351b3717-a0f4-4cff-9019-4f909bcb71b3', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-30 01:14:27.000000', 'autenticacion', '1', NULL, 'laravel'),
(85, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-11-30 06:14:36', '1fc973f3-1d46-4d66-81a1-3ba7a58be3a2', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-11-30 01:14:36.000000', 'autenticacion', '1', NULL, 'laravel'),
(86, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-02 12:03:18', '22394f58-2c9b-4cb5-8bda-9c018ffc1f6c', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-02 07:03:19.000000', 'autenticacion', '1', NULL, 'laravel'),
(87, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-02 14:05:51', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(88, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-02 14:06:13', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(89, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-02 14:06:30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(90, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-02 14:06:44', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(91, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-02 14:07:09', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(92, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-04 15:39:48', 'e8044382-e8a2-4035-b240-d61ce8d05417', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-04 10:39:49.000000', 'autenticacion', '1', NULL, 'laravel'),
(93, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-04 16:01:54', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(94, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-04 16:02:09', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(95, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-04 16:02:35', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(96, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-04 16:02:35', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(97, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-04 16:02:37', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(98, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-04 16:02:37', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(99, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-04 17:02:45', 'ce248c6b-d464-4116-9162-1c53ad433516', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-04 12:02:45.000000', 'autenticacion', '1', NULL, 'laravel'),
(100, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-04 17:04:54', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(101, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-06 16:11:43', '41caf9b0-e2bd-4d1e-9697-24d50fd35971', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-06 11:11:44.000000', 'autenticacion', '1', NULL, 'laravel'),
(102, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-06 16:59:25', '4db823fd-5e57-4ba7-b762-082ca5eced09', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-06 11:59:26.000000', 'autenticacion', '1', NULL, 'laravel'),
(103, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-07 02:27:00', 'e191fa60-b745-44df-a344-6747cac2d423', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-06 21:27:00.000000', 'autenticacion', '1', NULL, 'laravel'),
(104, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-07 02:27:27', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(105, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-07 03:04:51', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(106, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-07 03:05:04', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(107, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-07 03:05:35', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(108, NULL, 'ia.consulta', 'asistente_publico', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-07 03:06:04', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel'),
(109, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-07 04:50:21', 'f0c4cb07-0ea5-401c-a632-ebbef5220713', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-06 23:50:21.000000', 'autenticacion', '1', NULL, 'laravel'),
(110, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-07 20:37:13', '89d03a77-d2d1-4e7b-b1a5-cc81304cd270', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-07 15:37:14.000000', 'autenticacion', '1', NULL, 'laravel'),
(111, 1, 'cierre_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-07 20:37:22', 'ca596510-9836-402d-8adf-ba7e6ab7a426', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-07 15:37:22.000000', 'autenticacion', '1', NULL, 'laravel'),
(112, NULL, 'inicio_sesion_fallido', 'autenticacion', NULL, NULL, NULL, '::1', '2026-12-07 20:37:36', 'd46b93c2-8c3e-433a-b817-5f1407b1a03a', NULL, NULL, NULL, NULL, 'fallo', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-07 15:37:36.000000', 'autenticacion', NULL, NULL, 'laravel'),
(113, NULL, 'inicio_sesion_fallido', 'autenticacion', NULL, NULL, NULL, '::1', '2026-12-07 20:37:42', '618ba2f2-f30d-4476-9e36-7d6841a5d4e0', NULL, NULL, NULL, NULL, 'fallo', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-07 15:37:42.000000', 'autenticacion', NULL, NULL, 'laravel'),
(114, NULL, 'inicio_sesion_fallido', 'autenticacion', NULL, NULL, NULL, '::1', '2026-12-07 20:38:25', '8ff9fadb-189b-4875-978d-5c6a942fe467', NULL, NULL, NULL, NULL, 'fallo', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-07 15:38:25.000000', 'autenticacion', NULL, NULL, 'laravel'),
(115, 1, 'inicio_sesion', 'autenticacion', 1, NULL, NULL, '::1', '2026-12-07 22:35:36', '3065888b-fb13-42db-9743-843ffd72221e', 'administrador', NULL, NULL, NULL, 'exito', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, NULL, '2026-12-07 17:35:36.000000', 'autenticacion', '1', NULL, 'laravel'),
(116, 1, 'ia.consulta', 'asistente_privado', NULL, NULL, '{\"herramienta\":\"catalogo_productos_publicos\",\"autorizado\":true}', '::1', '2026-12-07 23:15:35', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'laravel');

--
-- Disparadores `registros_auditoria`
--
DELIMITER $$
CREATE TRIGGER `disparador_auditoria_impedir_actualizacion` BEFORE UPDATE ON `registros_auditoria` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'registros_auditoria es solo de insercion'
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `disparador_auditoria_impedir_eliminacion` BEFORE DELETE ON `registros_auditoria` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'registros_auditoria es solo de insercion'
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `responsables_organizacionales`
--

CREATE TABLE `responsables_organizacionales` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `tipo_recurso` enum('sede','almacen') NOT NULL,
  `almacen_id` bigint(20) UNSIGNED DEFAULT NULL,
  `responsable_usuario_id` bigint(20) UNSIGNED NOT NULL,
  `cargo` varchar(100) NOT NULL,
  `vigente_desde` date NOT NULL,
  `vigente_hasta` date DEFAULT NULL,
  `motivo` varchar(500) NOT NULL,
  `reemplaza_asignacion_id` bigint(20) UNSIGNED DEFAULT NULL,
  `asignado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6) ON UPDATE current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(40) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `alcance_permitido` varchar(20) NOT NULL DEFAULT 'sede',
  `es_sistema` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `codigo`, `nombre`, `descripcion`, `alcance_permitido`, `es_sistema`, `activo`, `creado_en`, `actualizado_en`) VALUES
(1, 'administrador', 'Administrador', 'Acceso global de la empresa.', 'empresa', 1, 1, '2026-11-12 06:13:34', '2026-11-12 06:13:34'),
(2, 'compras_logistica', 'Compras y logística', 'Operaciones de compras e inventario por sede.', 'sede', 1, 1, '2026-11-12 06:13:34', '2026-11-12 06:13:34'),
(3, 'ventas_mayoristas', 'Ventas mayoristas', 'Ventas y cotizaciones mayoristas por sede.', 'sede', 1, 1, '2026-11-12 06:13:34', '2026-11-12 06:13:34'),
(4, 'ventas_minoristas', 'Ventas minoristas', 'Ventas minoristas y atención de pedidos por sede.', 'sede', 1, 1, '2026-11-12 06:13:34', '2026-11-12 06:13:34'),
(5, 'marketing', 'Marketing', 'Campañas, promociones y analítica comercial.', 'sede', 1, 1, '2026-11-12 06:13:34', '2026-11-12 06:13:34'),
(6, 'cliente_mayorista', 'Cliente mayorista', 'Acceso de ecommerce y cotizaciones propias.', 'propio', 1, 1, '2026-11-12 06:13:34', '2026-11-12 06:13:34'),
(7, 'cliente_minorista', 'Cliente minorista', 'Acceso de ecommerce y pedidos propios.', 'propio', 1, 1, '2026-11-12 06:13:34', '2026-11-12 06:13:34');

--
-- Disparadores `roles`
--
DELIMITER $$
CREATE TRIGGER `disparador_roles_sistema_impedir_eliminacion` BEFORE DELETE ON `roles` FOR EACH ROW BEGIN
  IF OLD.es_sistema = TRUE THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede borrar un rol protegido';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `disparador_roles_sistema_proteger_identidad` BEFORE UPDATE ON `roles` FOR EACH ROW BEGIN
  IF OLD.es_sistema = TRUE AND (NEW.id <> OLD.id OR BINARY NEW.codigo <> BINARY OLD.codigo OR NEW.alcance_permitido <> OLD.alcance_permitido OR NEW.es_sistema <> OLD.es_sistema) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede cambiar la identidad de un rol protegido';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles_menus`
--

CREATE TABLE `roles_menus` (
  `rol_id` bigint(20) UNSIGNED NOT NULL,
  `menu_id` bigint(20) UNSIGNED NOT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles_menus`
--

INSERT INTO `roles_menus` (`rol_id`, `menu_id`, `creado_en`) VALUES
(1, 1, '2026-11-12 06:13:35'),
(2, 2, '2026-11-12 06:13:35'),
(3, 3, '2026-11-12 06:13:35'),
(4, 4, '2026-11-12 06:13:35'),
(5, 5, '2026-11-12 06:13:35'),
(6, 6, '2026-11-12 06:13:35'),
(7, 7, '2026-11-12 06:13:35');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles_perfil_campos`
--

CREATE TABLE `roles_perfil_campos` (
  `rol_id` bigint(20) UNSIGNED NOT NULL,
  `perfil_campo_id` bigint(20) UNSIGNED NOT NULL,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `editable` tinyint(1) NOT NULL DEFAULT 0,
  `requerido` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles_permisos`
--

CREATE TABLE `roles_permisos` (
  `rol_id` bigint(20) UNSIGNED NOT NULL,
  `permiso_id` bigint(20) UNSIGNED NOT NULL,
  `alcance` varchar(20) NOT NULL DEFAULT 'sede',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles_permisos`
--

INSERT INTO `roles_permisos` (`rol_id`, `permiso_id`, `alcance`, `creado_en`) VALUES
(1, 1, 'empresa', '2026-11-12 06:13:34'),
(1, 2, 'empresa', '2026-11-12 06:13:34'),
(1, 3, 'empresa', '2026-11-12 06:13:34'),
(1, 4, 'empresa', '2026-11-12 06:13:34'),
(1, 5, 'empresa', '2026-11-12 06:13:34'),
(1, 6, 'empresa', '2026-11-12 06:13:34'),
(1, 7, 'empresa', '2026-11-12 06:13:34'),
(1, 8, 'empresa', '2026-11-12 06:13:34'),
(1, 9, 'empresa', '2026-11-12 06:13:34'),
(1, 10, 'empresa', '2026-11-12 06:13:34'),
(1, 11, 'empresa', '2026-11-12 06:13:34'),
(1, 12, 'empresa', '2026-11-12 06:13:34'),
(1, 13, 'empresa', '2026-11-12 06:13:34'),
(1, 14, 'empresa', '2026-11-12 06:13:34'),
(1, 15, 'empresa', '2026-11-12 06:13:34'),
(1, 16, 'empresa', '2026-11-12 06:13:34'),
(1, 17, 'empresa', '2026-11-12 06:13:34'),
(1, 18, 'empresa', '2026-11-12 06:13:34'),
(1, 19, 'empresa', '2026-11-12 06:13:34'),
(1, 20, 'empresa', '2026-11-12 06:13:34'),
(1, 21, 'empresa', '2026-11-12 06:13:34'),
(1, 22, 'empresa', '2026-11-12 06:13:34'),
(1, 23, 'empresa', '2026-11-12 06:13:34'),
(1, 24, 'empresa', '2026-11-12 06:13:34'),
(1, 25, 'empresa', '2026-11-12 06:13:34'),
(1, 26, 'empresa', '2026-11-12 06:13:34'),
(1, 27, 'empresa', '2026-11-12 06:13:34'),
(1, 28, 'empresa', '2026-11-12 06:13:34'),
(1, 29, 'empresa', '2026-11-12 06:13:34'),
(1, 30, 'empresa', '2026-11-12 06:13:34'),
(1, 31, 'empresa', '2026-11-12 06:13:34'),
(1, 32, 'empresa', '2026-11-12 06:13:34'),
(1, 33, 'empresa', '2026-11-12 06:13:34'),
(1, 34, 'empresa', '2026-11-12 06:13:34'),
(1, 35, 'empresa', '2026-11-12 06:13:34'),
(1, 36, 'empresa', '2026-11-12 06:13:34'),
(1, 37, 'empresa', '2026-11-12 06:13:34'),
(1, 38, 'empresa', '2026-11-12 06:13:34'),
(1, 39, 'empresa', '2026-11-12 06:13:34'),
(1, 40, 'empresa', '2026-11-12 06:13:34'),
(1, 41, 'empresa', '2026-11-12 06:13:34'),
(1, 42, 'empresa', '2026-11-12 06:13:34'),
(1, 43, 'empresa', '2026-11-12 06:13:34'),
(1, 44, 'empresa', '2026-11-12 06:13:34'),
(1, 45, 'empresa', '2026-11-12 06:13:34'),
(1, 46, 'empresa', '2026-11-12 06:13:34'),
(1, 47, 'empresa', '2026-11-12 06:13:34'),
(1, 48, 'empresa', '2026-11-12 06:13:34'),
(1, 49, 'empresa', '2026-11-12 06:13:34'),
(1, 50, 'empresa', '2026-11-12 06:13:34'),
(1, 51, 'empresa', '2026-11-12 06:13:34'),
(1, 52, 'empresa', '2026-11-12 06:13:34'),
(1, 53, 'empresa', '2026-11-12 06:13:34'),
(1, 54, 'empresa', '2026-11-12 06:13:34'),
(1, 55, 'empresa', '2026-11-12 06:13:34'),
(1, 56, 'empresa', '2026-11-12 06:13:34'),
(1, 57, 'empresa', '2026-11-12 06:13:34'),
(1, 58, 'empresa', '2026-11-12 06:13:34'),
(1, 59, 'empresa', '2026-11-12 06:13:34'),
(1, 60, 'empresa', '2026-11-12 06:13:34'),
(1, 61, 'empresa', '2026-11-12 06:13:34'),
(1, 62, 'empresa', '2026-11-12 06:13:34'),
(1, 63, 'empresa', '2026-11-12 06:13:34'),
(1, 64, 'empresa', '2026-11-12 06:13:34'),
(1, 65, 'empresa', '2026-11-12 06:13:34'),
(1, 66, 'empresa', '2026-11-12 06:13:34'),
(1, 67, 'empresa', '2026-11-12 06:13:34'),
(1, 68, 'empresa', '2026-11-12 06:13:34'),
(1, 69, 'empresa', '2026-11-12 06:13:34'),
(1, 70, 'empresa', '2026-11-12 06:13:34'),
(1, 71, 'empresa', '2026-11-12 06:13:34'),
(1, 72, 'empresa', '2026-11-12 06:13:34'),
(1, 73, 'empresa', '2026-11-12 06:13:34'),
(1, 74, 'empresa', '2026-11-12 06:13:34'),
(1, 75, 'empresa', '2026-11-12 06:13:34'),
(1, 76, 'empresa', '2026-11-12 06:13:34'),
(1, 77, 'empresa', '2026-11-12 06:13:34'),
(1, 78, 'empresa', '2026-11-12 06:13:34'),
(1, 79, 'empresa', '2026-11-12 06:13:34'),
(1, 80, 'empresa', '2026-11-12 06:13:34'),
(1, 81, 'empresa', '2026-11-12 06:13:34'),
(1, 82, 'empresa', '2026-11-12 06:13:34'),
(1, 83, 'empresa', '2026-11-12 06:13:34'),
(1, 84, 'empresa', '2026-11-12 06:13:34'),
(1, 85, 'empresa', '2026-11-12 06:13:34'),
(1, 86, 'empresa', '2026-11-12 06:13:34'),
(1, 87, 'empresa', '2026-11-12 06:13:34'),
(1, 88, 'empresa', '2026-11-12 06:13:34'),
(1, 89, 'empresa', '2026-11-12 06:13:34'),
(1, 90, 'empresa', '2026-11-12 06:13:34'),
(1, 91, 'empresa', '2026-11-12 06:13:34'),
(1, 92, 'empresa', '2026-11-12 06:13:34'),
(1, 93, 'empresa', '2026-11-12 06:13:34'),
(1, 94, 'empresa', '2026-11-12 06:13:34'),
(1, 95, 'empresa', '2026-11-12 06:13:34'),
(1, 96, 'empresa', '2026-11-12 06:13:34'),
(1, 97, 'empresa', '2026-11-12 06:13:34'),
(1, 98, 'empresa', '2026-11-12 06:13:34'),
(1, 99, 'empresa', '2026-11-12 06:13:34'),
(1, 100, 'empresa', '2026-11-12 06:13:34'),
(1, 101, 'empresa', '2026-11-12 06:13:34'),
(1, 102, 'empresa', '2026-11-12 06:13:34'),
(1, 103, 'empresa', '2026-11-12 06:13:34'),
(1, 104, 'empresa', '2026-11-12 06:13:34'),
(1, 105, 'empresa', '2026-11-12 06:13:34'),
(1, 106, 'empresa', '2026-11-12 06:13:34'),
(1, 107, 'empresa', '2026-11-12 06:13:34'),
(1, 108, 'empresa', '2026-11-12 06:13:34'),
(1, 109, 'empresa', '2026-11-12 06:13:34'),
(1, 110, 'empresa', '2026-11-12 06:13:34'),
(1, 111, 'empresa', '2026-11-12 06:13:34'),
(1, 112, 'empresa', '2026-11-12 06:13:34'),
(1, 113, 'empresa', '2026-11-12 06:13:34'),
(1, 114, 'empresa', '2026-11-12 06:13:34'),
(1, 115, 'empresa', '2026-11-12 06:13:34'),
(1, 116, 'empresa', '2026-11-12 06:13:34'),
(1, 117, 'empresa', '2026-11-12 06:13:34'),
(1, 118, 'empresa', '2026-11-12 06:13:34'),
(1, 119, 'empresa', '2026-11-12 06:13:34'),
(1, 120, 'empresa', '2026-11-12 06:13:34'),
(1, 121, 'empresa', '2026-11-12 06:13:34'),
(1, 122, 'empresa', '2026-11-12 06:13:34'),
(1, 123, 'empresa', '2026-11-12 06:13:34'),
(1, 124, 'empresa', '2026-11-12 06:13:34'),
(1, 125, 'empresa', '2026-11-12 06:13:34'),
(1, 126, 'empresa', '2026-11-12 06:13:34'),
(1, 127, 'empresa', '2026-11-12 06:13:34'),
(1, 128, 'empresa', '2026-11-12 06:13:34'),
(1, 129, 'empresa', '2026-11-12 06:13:34'),
(1, 130, 'empresa', '2026-11-12 06:13:34'),
(1, 131, 'empresa', '2026-11-12 06:13:34'),
(1, 132, 'empresa', '2026-11-12 06:13:34'),
(1, 133, 'empresa', '2026-11-12 06:13:34'),
(1, 134, 'empresa', '2026-11-12 06:13:34'),
(1, 135, 'empresa', '2026-11-12 06:13:34'),
(1, 136, 'empresa', '2026-11-12 06:13:34'),
(1, 137, 'empresa', '2026-11-12 06:13:34'),
(1, 138, 'empresa', '2026-11-12 06:13:34'),
(1, 139, 'empresa', '2026-11-12 06:13:34'),
(1, 140, 'empresa', '2026-11-12 06:13:34'),
(1, 141, 'empresa', '2026-11-12 06:13:34'),
(1, 142, 'empresa', '2026-11-12 06:13:34'),
(1, 143, 'empresa', '2026-11-12 06:13:34'),
(1, 144, 'empresa', '2026-11-12 06:13:34'),
(1, 145, 'empresa', '2026-11-12 06:13:34'),
(1, 146, 'empresa', '2026-11-12 06:13:34'),
(1, 147, 'empresa', '2026-11-12 06:13:34'),
(1, 148, 'empresa', '2026-11-12 06:13:34'),
(1, 149, 'empresa', '2026-11-12 06:13:34'),
(1, 150, 'empresa', '2026-11-12 06:13:34'),
(1, 151, 'empresa', '2026-11-12 06:13:34'),
(1, 152, 'empresa', '2026-11-12 06:13:34'),
(1, 153, 'empresa', '2026-11-12 06:13:34'),
(1, 154, 'empresa', '2026-11-12 06:13:34'),
(1, 155, 'empresa', '2026-11-12 06:13:34'),
(1, 156, 'empresa', '2026-11-12 06:13:34'),
(1, 157, 'empresa', '2026-11-12 06:13:34'),
(1, 158, 'empresa', '2026-11-12 06:13:34'),
(1, 159, 'empresa', '2026-11-12 06:13:34'),
(1, 160, 'empresa', '2026-11-12 06:13:34'),
(1, 161, 'empresa', '2026-11-12 06:13:34'),
(1, 162, 'empresa', '2026-11-12 06:13:34'),
(1, 163, 'empresa', '2026-11-12 06:13:34'),
(1, 164, 'empresa', '2026-11-12 06:13:34'),
(1, 165, 'empresa', '2026-11-12 06:13:35'),
(1, 166, 'empresa', '2026-11-12 06:13:35'),
(1, 167, 'empresa', '2026-11-12 06:13:35'),
(1, 168, 'empresa', '2026-11-12 06:13:35'),
(1, 169, 'empresa', '2026-11-12 06:13:35'),
(1, 170, 'empresa', '2026-11-12 06:13:35'),
(1, 171, 'empresa', '2026-11-12 06:13:35'),
(1, 172, 'empresa', '2026-11-12 06:13:35'),
(1, 173, 'empresa', '2026-11-12 06:13:35'),
(1, 174, 'empresa', '2026-11-12 06:13:35'),
(1, 175, 'empresa', '2026-11-12 06:13:35'),
(1, 176, 'empresa', '2026-11-12 06:13:35'),
(1, 177, 'empresa', '2026-11-12 06:13:35'),
(1, 178, 'empresa', '2026-11-12 06:13:35'),
(1, 179, 'empresa', '2026-11-12 06:13:35'),
(1, 180, 'empresa', '2026-11-12 06:13:35'),
(1, 181, 'empresa', '2026-11-12 06:24:01'),
(1, 182, 'empresa', '2026-11-12 06:25:16'),
(2, 12, 'sede', '2026-11-12 06:13:35'),
(2, 24, 'sede', '2026-11-12 06:13:35'),
(2, 25, 'sede', '2026-11-12 06:13:35'),
(2, 26, 'sede', '2026-11-12 06:13:35'),
(2, 40, 'sede', '2026-11-12 06:13:35'),
(2, 41, 'sede', '2026-11-12 06:13:35'),
(2, 43, 'sede', '2026-11-12 06:13:35'),
(2, 58, 'sede', '2026-11-12 06:13:35'),
(2, 59, 'sede', '2026-11-12 06:13:35'),
(2, 60, 'sede', '2026-11-12 06:13:35'),
(2, 93, 'sede', '2026-11-12 06:13:35'),
(2, 94, 'sede', '2026-11-12 06:13:35'),
(2, 143, 'sede', '2026-11-12 06:13:35'),
(2, 146, 'sede', '2026-11-12 06:13:35'),
(2, 148, 'sede', '2026-11-12 06:13:35'),
(2, 150, 'sede', '2026-11-12 06:13:35'),
(2, 151, 'sede', '2026-11-12 06:13:35'),
(2, 172, 'sede', '2026-11-12 06:13:35'),
(3, 12, 'sede', '2026-11-12 06:13:35'),
(3, 34, 'sede', '2026-11-12 06:13:35'),
(3, 36, 'sede', '2026-11-12 06:13:35'),
(3, 47, 'sede', '2026-11-12 06:13:35'),
(3, 48, 'sede', '2026-11-12 06:13:35'),
(3, 50, 'sede', '2026-11-12 06:13:35'),
(3, 52, 'sede', '2026-11-12 06:13:35'),
(3, 53, 'sede', '2026-11-12 06:13:35'),
(3, 130, 'sede', '2026-11-12 06:13:35'),
(3, 142, 'sede', '2026-11-12 06:13:35'),
(3, 145, 'sede', '2026-11-12 06:13:35'),
(3, 158, 'sede', '2026-11-12 06:13:35'),
(3, 172, 'sede', '2026-11-12 06:13:35'),
(3, 174, 'sede', '2026-11-12 06:13:35'),
(4, 12, 'sede', '2026-11-12 06:13:35'),
(4, 18, 'sede', '2026-11-12 06:13:35'),
(4, 24, 'sede', '2026-11-12 06:13:35'),
(4, 29, 'sede', '2026-11-12 06:13:35'),
(4, 30, 'sede', '2026-11-12 06:13:35'),
(4, 31, 'sede', '2026-11-12 06:13:35'),
(4, 32, 'sede', '2026-11-12 06:13:35'),
(4, 34, 'sede', '2026-11-12 06:13:35'),
(4, 36, 'sede', '2026-11-12 06:13:35'),
(4, 53, 'sede', '2026-11-12 06:13:35'),
(4, 93, 'sede', '2026-11-12 06:13:35'),
(4, 94, 'sede', '2026-11-12 06:13:35'),
(4, 141, 'sede', '2026-11-12 06:13:35'),
(4, 142, 'sede', '2026-11-12 06:13:35'),
(4, 145, 'sede', '2026-11-12 06:13:35'),
(4, 148, 'sede', '2026-11-12 06:13:35'),
(4, 149, 'sede', '2026-11-12 06:13:35'),
(4, 150, 'sede', '2026-11-12 06:13:35'),
(4, 172, 'sede', '2026-11-12 06:13:35'),
(5, 76, 'sede', '2026-11-12 06:13:35'),
(5, 77, 'sede', '2026-11-12 06:13:35'),
(5, 78, 'sede', '2026-11-12 06:13:35'),
(5, 79, 'sede', '2026-11-12 06:13:35'),
(5, 81, 'sede', '2026-11-12 06:13:35'),
(5, 83, 'sede', '2026-11-12 06:13:35'),
(5, 84, 'sede', '2026-11-12 06:13:35'),
(5, 85, 'sede', '2026-11-12 06:13:35'),
(5, 86, 'sede', '2026-11-12 06:13:35'),
(5, 88, 'sede', '2026-11-12 06:13:35'),
(5, 89, 'sede', '2026-11-12 06:13:35'),
(5, 90, 'sede', '2026-11-12 06:13:35'),
(5, 91, 'sede', '2026-11-12 06:13:35'),
(5, 92, 'sede', '2026-11-12 06:13:35'),
(5, 93, 'sede', '2026-11-12 06:13:35'),
(5, 94, 'sede', '2026-11-12 06:13:35'),
(5, 128, 'sede', '2026-11-12 06:13:35'),
(5, 129, 'sede', '2026-11-12 06:13:35'),
(5, 160, 'sede', '2026-11-12 06:13:35'),
(5, 161, 'sede', '2026-11-12 06:13:35'),
(5, 162, 'sede', '2026-11-12 06:13:35'),
(5, 163, 'sede', '2026-11-12 06:13:35'),
(5, 172, 'sede', '2026-11-12 06:13:35'),
(6, 34, 'propio', '2026-11-12 06:13:35'),
(6, 47, 'propio', '2026-11-12 06:13:35'),
(6, 48, 'propio', '2026-11-12 06:13:35'),
(6, 130, 'propio', '2026-11-12 06:13:35'),
(6, 158, 'propio', '2026-11-12 06:13:35'),
(6, 172, 'propio', '2026-11-12 06:13:35'),
(6, 173, 'propio', '2026-11-12 06:13:35'),
(6, 174, 'propio', '2026-11-12 06:13:35'),
(7, 34, 'propio', '2026-11-12 06:13:35'),
(7, 130, 'propio', '2026-11-12 06:13:35'),
(7, 158, 'propio', '2026-11-12 06:13:35'),
(7, 172, 'propio', '2026-11-12 06:13:35'),
(7, 173, 'propio', '2026-11-12 06:13:35');

--
-- Disparadores `roles_permisos`
--
DELIMITER $$
CREATE TRIGGER `disparador_permisos_administrador_impedir_actualizacion` BEFORE UPDATE ON `roles_permisos` FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM roles WHERE id IN (OLD.rol_id, NEW.rol_id) AND codigo = 'administrador') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede modificar un permiso del rol administrador';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `disparador_permisos_administrador_impedir_eliminacion` BEFORE DELETE ON `roles_permisos` FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM roles WHERE id = OLD.rol_id AND codigo = 'administrador') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se puede retirar un permiso del rol administrador';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sedes`
--

CREATE TABLE `sedes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(140) NOT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `zona_horaria` varchar(64) NOT NULL DEFAULT 'America/Lima',
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `sedes`
--

INSERT INTO `sedes` (`id`, `empresa_id`, `codigo`, `nombre`, `direccion`, `telefono`, `zona_horaria`, `activa`, `creado_en`, `actualizado_en`) VALUES
(1, 1, 'SEDE-PRINCIPAL', 'Sede principal', NULL, NULL, 'America/Lima', 1, '2026-11-12 06:16:29', '2026-11-12 06:16:29');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `segmentos_clientes`
--

CREATE TABLE `segmentos_clientes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `criterios` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`criterios`)),
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `series_documentos`
--

CREATE TABLE `series_documentos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `tipo_documento_id` char(2) NOT NULL,
  `serie` varchar(8) NOT NULL,
  `siguiente_correlativo` bigint(20) UNSIGNED NOT NULL DEFAULT 1,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6) ON UPDATE current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_aplicacion`
--

CREATE TABLE `sesiones_aplicacion` (
  `id` varchar(255) NOT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `direccion_ip` varchar(45) DEFAULT NULL,
  `agente_usuario` text DEFAULT NULL,
  `contenido` longtext NOT NULL COMMENT 'No serializar secretos; proteger el payload en la capa de sesión',
  `ultima_actividad` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_caja`
--

CREATE TABLE `sesiones_caja` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `caja_id` bigint(20) UNSIGNED NOT NULL,
  `usuario_apertura_id` bigint(20) UNSIGNED NOT NULL,
  `usuario_cierre_id` bigint(20) UNSIGNED DEFAULT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'abierta',
  `saldo_inicial` decimal(15,2) NOT NULL DEFAULT 0.00,
  `saldo_cierre_declarado` decimal(15,2) DEFAULT NULL,
  `abierta_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `cerrada_en` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_usuarios`
--

CREATE TABLE `sesiones_usuarios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED NOT NULL,
  `resumen_identificador` char(64) NOT NULL,
  `direccion_ip` varchar(45) DEFAULT NULL,
  `agente_usuario` text DEFAULT NULL,
  `ultimo_acceso` timestamp NOT NULL DEFAULT current_timestamp(),
  `revocada_en` timestamp NULL DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `sesiones_usuarios`
--

INSERT INTO `sesiones_usuarios` (`id`, `usuario_id`, `resumen_identificador`, `direccion_ip`, `agente_usuario`, `ultimo_acceso`, `revocada_en`, `creado_en`, `actualizado_en`) VALUES
(1, 1, '5f075e06e8ef12d18a764a7f9e89a4351d916ddf1bcad44e45d71a0b4b7e4f92', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 08:10:19', '2026-11-12 08:10:35', '2026-11-12 06:31:26', '2026-11-12 08:10:35'),
(2, 1, 'e77b1e138bd95061b1fe2194c9314896e53e173a58a0c714e4b30a9626191deb', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 08:17:20', '2026-11-12 08:43:55', '2026-11-12 08:11:23', '2026-11-12 08:43:55'),
(3, 1, '29fbf7231646c8bfa148f107d15654b0eb1f1819e476dc1a835e9f542d6bb860', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 08:51:08', '2026-11-12 09:11:30', '2026-11-12 08:47:32', '2026-11-12 09:11:30'),
(4, 1, 'bd9bbdd64c9122c6c06e348211d7a0dc0c8452c53e6688916a12b5f6110905c5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 19:19:22', '2026-11-12 19:28:24', '2026-11-12 19:18:42', '2026-11-12 19:28:24'),
(5, 1, '76a12545efa68b3810cb76930969c568d9607607b5330bb92149f75561d6962c', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 15:06:33', NULL, '2026-11-12 19:28:59', '2026-11-12 15:06:33'),
(6, 1, 'd1a5e903003e3a70aba883d218121cad010a4d0d23f3305ddb85e80e489e5b1c', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 20:33:12', NULL, '2026-11-12 20:32:44', '2026-11-12 20:33:12'),
(7, 2, '2dd943b028de164b3d1f95d8934cfa3f416c31e7737c6a4f54c686346bf6f0bb', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 22:33:46', '2026-11-12 22:40:53', '2026-11-12 22:33:46', '2026-11-12 22:40:53'),
(8, 1, '3202b9a3de17909115261ec3b72b98d1fccc5f72ffdc3cc35b996e414f02f5a9', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 22:40:37', '2026-11-12 22:49:24', '2026-11-12 22:36:43', '2026-11-12 22:49:24'),
(9, 3, 'a285177ba738a074330849c932d0fd773f11d0e0ad27c125a42049b7de9fe444', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 22:41:33', NULL, '2026-11-12 22:41:22', '2026-11-12 22:41:33'),
(10, 1, 'f83f6e262c7571e2a878cde410a3962d34c1cbfe23bcd33380917717d1a82be6', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 23:02:46', NULL, '2026-11-12 22:50:02', '2026-11-12 23:02:46'),
(11, 1, '5dbff37985731538ee68dee27a5c920495dcdbea7c75c5e708e2ec7b3d62d847', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-13 18:08:22', NULL, '2026-11-13 18:08:07', '2026-11-13 18:08:22'),
(12, 1, 'a60f4954aabb47701a92b26813cb97ffe59a6ea9a77a717a7294513b712396e5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:30:17', NULL, '2026-11-14 23:21:02', '2026-11-14 23:30:17'),
(13, 1, 'eb701cf0209650b6cac1a6fba755ca23fb068aef67005bcd0532670e55bec9a5', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-16 14:51:10', '2026-11-16 14:51:21', '2026-11-16 13:21:17', '2026-11-16 14:51:21'),
(14, 1, '92bf450cc7feb2f1249f041986a7be59dc55f62ee82dd2f7a39138ecb0ea2fc7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-16 14:59:57', '2026-11-16 15:00:10', '2026-11-16 14:54:26', '2026-11-16 15:00:10'),
(15, 1, '90716d179b8efdeacddfca56b8d6a2932c98652f198218a9173d9bf737f622ab', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 03:42:18', '2026-11-17 03:43:26', '2026-11-17 03:39:13', '2026-11-17 03:43:26'),
(16, 1, '82a84bc759c233b28dbdf1d622fc3f7c9debacd78aad1d7aff7f6768ef6f2c50', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 03:45:04', NULL, '2026-11-17 03:43:44', '2026-11-17 03:45:04'),
(17, 1, '0d1e296922148a404fd12b110b58144693a058da3c8d2d6605a0627273ddf0f3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 20:48:32', '2026-11-21 20:51:42', '2026-11-21 20:48:32', '2026-11-21 20:51:42'),
(18, 1, 'b113e41e13894b1785c485c8d32f2cdfd72da47b0ed276c30593aa326668564f', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 21:15:59', NULL, '2026-11-21 21:15:53', '2026-11-21 21:15:59'),
(19, 1, '07101331dcf21da4acb56f0db96f61bed735d2b864a763182b11f2655be68a14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 15:06:12', '2026-11-25 15:10:54', '2026-11-25 15:05:46', '2026-11-25 15:10:54'),
(20, 1, 'e427122da0b0408f9455ee8b60e2309af520c88f08b2679c24d021d9f5cb2c09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-25 23:24:51', NULL, '2026-11-25 23:15:16', '2026-11-25 23:24:51'),
(21, 1, '410f5518c95e123b3faa8e7dbae26ff3c14eb574de1eece3eda4be55e3b45019', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 06:14:27', '2026-11-30 06:14:36', '2026-11-30 06:14:27', '2026-11-30 06:14:36'),
(22, 1, '3be5bae45165b0d30414385c14c1045c8138414cdb3ec2b66c527849275e2c44', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-02 12:04:39', NULL, '2026-12-02 12:03:20', '2026-12-02 12:04:39'),
(23, 1, '32ad6f3295508776f9601bdb41e6a893642244811081afd9c835d2f365aa3f8f', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 16:28:23', '2026-12-04 17:02:45', '2026-12-04 15:39:49', '2026-12-04 17:02:45'),
(24, 1, '81b2ab626380d3edbf3d49cf1544d5071b090b21db74c77d58d0d5f605d9a3b9', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-06 16:11:44', '2026-12-06 16:59:26', '2026-12-06 16:11:44', '2026-12-06 16:59:26'),
(25, 1, '01f522bcefd2aa1a4a4ecd442b70813717f3f29b94ff5742bb41ceae44a8ab70', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 03:05:03', '2026-12-07 04:50:21', '2026-12-07 02:27:00', '2026-12-07 04:50:21'),
(26, 1, '3d05367b4ccd5ecd829b9639d8cd34256beb25e1af8f4970438cdad2f3da2b24', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 20:37:14', '2026-12-07 20:37:22', '2026-12-07 20:37:14', '2026-12-07 20:37:22'),
(27, 1, '49dbdfadb45b149414259dc1c1433f9396ad76bf5106b2d9f9b22cbbecd95158', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 23:15:43', NULL, '2026-12-07 22:35:36', '2026-12-07 23:15:43');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_documento_electronico`
--

CREATE TABLE `tipos_documento_electronico` (
  `codigo` char(2) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `requiere_documento_referencia` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tokens_recuperacion_contrasena`
--

CREATE TABLE `tokens_recuperacion_contrasena` (
  `correo` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL COMMENT 'Hash emitido por el repositorio de tokens',
  `creado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `trabajos_fallidos`
--

CREATE TABLE `trabajos_fallidos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `identificador_universal` varchar(255) NOT NULL,
  `conexion` varchar(255) NOT NULL,
  `cola` varchar(255) NOT NULL,
  `contenido` longtext NOT NULL,
  `excepcion` longtext NOT NULL,
  `fallido_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `trabajos_pendientes`
--

CREATE TABLE `trabajos_pendientes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cola` varchar(255) NOT NULL,
  `contenido` longtext NOT NULL,
  `intentos` smallint(5) UNSIGNED NOT NULL,
  `reservado_en` int(10) UNSIGNED DEFAULT NULL,
  `disponible_en` int(10) UNSIGNED NOT NULL,
  `creado_en` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `transferencias_existencias`
--

CREATE TABLE `transferencias_existencias` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_origen_id` bigint(20) UNSIGNED NOT NULL,
  `almacen_origen_id` bigint(20) UNSIGNED NOT NULL,
  `sede_destino_id` bigint(20) UNSIGNED NOT NULL,
  `almacen_destino_id` bigint(20) UNSIGNED NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'borrador',
  `solicitado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `aprobado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `enviado_en` datetime(6) DEFAULT NULL,
  `recibido_en` datetime(6) DEFAULT NULL,
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `correo` varchar(160) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` varchar(40) NOT NULL DEFAULT 'cliente_minorista',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `correo` varchar(160) NOT NULL,
  `resumen_contrasena` varchar(255) NOT NULL COMMENT 'Hash, nunca contraseña en claro',
  `rol` varchar(40) DEFAULT NULL COMMENT 'Dato heredado; no concede permisos por si solo',
  `token_recordatorio` varchar(100) DEFAULT NULL,
  `foto_perfil` varchar(500) DEFAULT NULL,
  `preferencias` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`preferencias`)),
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `bloqueado_hasta` datetime(6) DEFAULT NULL,
  `acceso_controlado` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT NULL,
  `actualizado_en` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `resumen_contrasena`, `rol`, `token_recordatorio`, `foto_perfil`, `preferencias`, `activo`, `bloqueado_hasta`, `acceso_controlado`, `creado_en`, `actualizado_en`) VALUES
(1, 'Aquiles', 'admin@gmail.com', '$2y$12$0IYiEiyg..QFW7rovp.B3OYhnS8DrRVcfCOxhP6BNRKDer07SFuf2', 'administrador', NULL, 'avatars/03SrCve28vTnWGxShqMPAzv8UuRspWbu3GMpIagP.png', NULL, 1, NULL, 1, '2026-11-12 06:14:11', '2026-11-17 03:45:04'),
(2, 'XaoCode', 'xaocode16@gmail.com', '$2y$12$48of/BbHrskkBkULPCY2BO7Bdciu/H99WIWJ8zQRJb2r.st.lwb5K', 'cliente_minorista', NULL, NULL, NULL, 1, NULL, 1, '2026-11-12 22:33:45', '2026-11-12 22:33:45'),
(3, 'yaxon soto', 'soto@gmail.com', '$2y$12$pnF5pbYwxWIju6z0ZvcWrOl1qO0IJ62oNXf/kbFwkDy9Yj9KWd6N2', 'compras_logistica', NULL, NULL, NULL, 1, NULL, 1, '2026-11-12 22:40:37', '2026-11-12 22:40:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_perfiles`
--

CREATE TABLE `usuarios_perfiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `documento` varchar(20) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_perfil_campos`
--

CREATE TABLE `usuarios_perfil_campos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `usuario_id` bigint(20) UNSIGNED NOT NULL,
  `perfil_campo_id` bigint(20) UNSIGNED NOT NULL,
  `valor` text DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_roles`
--

CREATE TABLE `usuarios_roles` (
  `usuario_id` bigint(20) UNSIGNED NOT NULL,
  `rol_id` bigint(20) UNSIGNED NOT NULL,
  `asignado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `asignado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `vigente_hasta` timestamp NULL DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios_roles`
--

INSERT INTO `usuarios_roles` (`usuario_id`, `rol_id`, `asignado_por_usuario_id`, `asignado_en`, `vigente_hasta`, `activo`) VALUES
(1, 1, NULL, '2026-11-12 06:14:17', NULL, 1),
(2, 7, NULL, '2026-11-12 22:33:45', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios_sedes_roles`
--

CREATE TABLE `usuarios_sedes_roles` (
  `usuario_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `rol_id` bigint(20) UNSIGNED NOT NULL,
  `alcance_asignacion` varchar(20) NOT NULL DEFAULT 'sede',
  `asignado_por_usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `asignado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `vigente_hasta` timestamp NULL DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios_sedes_roles`
--

INSERT INTO `usuarios_sedes_roles` (`usuario_id`, `sede_id`, `rol_id`, `alcance_asignacion`, `asignado_por_usuario_id`, `asignado_en`, `vigente_hasta`, `activo`) VALUES
(3, 1, 2, 'sede', 1, '2026-11-12 22:40:37', NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `variantes_productos`
--

CREATE TABLE `variantes_productos` (
  `id` int(10) UNSIGNED NOT NULL,
  `producto_id` int(10) UNSIGNED NOT NULL,
  `codigo_sku` varchar(80) DEFAULT NULL,
  `codigo_barras` varchar(80) DEFAULT NULL,
  `nombre_color` varchar(100) NOT NULL DEFAULT 'Único',
  `codigo_color` varchar(20) DEFAULT NULL,
  `existencias` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Proyección heredada; conciliar con kardex',
  `controla_serie` tinyint(1) NOT NULL DEFAULT 0,
  `estado` varchar(20) DEFAULT 'activo',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `variantes_productos`
--

INSERT INTO `variantes_productos` (`id`, `producto_id`, `codigo_sku`, `codigo_barras`, `nombre_color`, `codigo_color`, `existencias`, `controla_serie`, `estado`, `fecha_creacion`) VALUES
(1, 4, NULL, NULL, 'Negro', NULL, 50, 0, 'activo', '2026-11-06 13:56:11'),
(2, 5, NULL, NULL, 'Transparente', NULL, 50, 0, 'activo', '2026-11-06 13:56:11'),
(3, 6, NULL, NULL, 'Blanco', NULL, 50, 0, 'activo', '2026-11-06 13:56:11'),
(4, 7, NULL, NULL, 'Blanco', NULL, 50, 0, 'activo', '2026-11-06 13:56:11');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `empresa_id` bigint(20) UNSIGNED NOT NULL,
  `sede_id` bigint(20) UNSIGNED NOT NULL,
  `almacen_id` bigint(20) UNSIGNED NOT NULL,
  `pedido_id` int(10) UNSIGNED DEFAULT NULL,
  `cliente_id` int(10) UNSIGNED DEFAULT NULL,
  `usuario_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sesion_caja_id` bigint(20) UNSIGNED DEFAULT NULL,
  `codigo` varchar(50) NOT NULL,
  `estado` varchar(30) NOT NULL DEFAULT 'borrador',
  `moneda` char(3) NOT NULL DEFAULT 'PEN',
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(15,2) NOT NULL DEFAULT 0.00,
  `impuestos` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `fecha_venta` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `creado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  `actualizado_en` datetime(6) NOT NULL DEFAULT current_timestamp(6) ON UPDATE current_timestamp(6),
  `canal` varchar(30) DEFAULT NULL,
  `observaciones` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `versiones_inicializacion_control_acceso`
--

CREATE TABLE `versiones_inicializacion_control_acceso` (
  `codigo` varchar(80) NOT NULL,
  `aplicado_en` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `versiones_inicializacion_control_acceso`
--

INSERT INTO `versiones_inicializacion_control_acceso` (`codigo`, `aplicado_en`) VALUES
('rbac-inicial-v1', '2026-11-12 06:13:34');

-- --------------------------------------------------------

--
-- Vistas reales en orden de dependencias, sin tablas temporales.
CREATE ALGORITHM=UNDEFINED DEFINER=CURRENT_USER SQL SECURITY DEFINER VIEW `vista_kardex_existencias`  AS SELECT `movimientos_inventario`.`empresa_id` AS `empresa_id`, `movimientos_inventario`.`sede_id` AS `sede_id`, `movimientos_inventario`.`almacen_id` AS `almacen_id`, `movimientos_inventario`.`variante_id` AS `variante_id`, `movimientos_inventario`.`producto_id` AS `producto_id`, sum(case when `movimientos_inventario`.`tipo_movimiento` = 'entrada' and `movimientos_inventario`.`cantidad` >= 0 then `movimientos_inventario`.`cantidad` when `movimientos_inventario`.`tipo_movimiento` = 'salida' and `movimientos_inventario`.`cantidad` >= 0 then -`movimientos_inventario`.`cantidad` when `movimientos_inventario`.`tipo_movimiento` = 'ajuste' then `movimientos_inventario`.`cantidad` else 0 end) AS `cantidad_kardex`, sum(case when `movimientos_inventario`.`tipo_movimiento` not in ('entrada','salida','ajuste') or `movimientos_inventario`.`tipo_movimiento` in ('entrada','salida') and `movimientos_inventario`.`cantidad` < 0 then 1 else 0 end) AS `movimientos_sin_interpretar` FROM `movimientos_inventario` WHERE `movimientos_inventario`.`almacen_id` is not null GROUP BY `movimientos_inventario`.`empresa_id`, `movimientos_inventario`.`sede_id`, `movimientos_inventario`.`almacen_id`, `movimientos_inventario`.`variante_id`, `movimientos_inventario`.`producto_id` ;

CREATE ALGORITHM=UNDEFINED DEFINER=CURRENT_USER SQL SECURITY DEFINER VIEW `vista_existencias_disponibles`  AS SELECT `e`.`empresa_id` AS `empresa_id`, `e`.`sede_id` AS `sede_id`, `e`.`almacen_id` AS `almacen_id`, `e`.`variante_id` AS `variante_id`, `e`.`producto_id` AS `producto_id`, coalesce(`k`.`cantidad_kardex`,0) AS `cantidad_kardex`, `e`.`cantidad_fisica` AS `cantidad_proyectada`, `e`.`cantidad_reservada` AS `cantidad_reservada`, `e`.`cantidad_fisica`- `e`.`cantidad_reservada` AS `cantidad_disponible`, CASE WHEN coalesce(`k`.`movimientos_sin_interpretar`,0) = 0 THEN coalesce(`k`.`cantidad_kardex`,0) - `e`.`cantidad_fisica` ELSE NULL END AS `diferencia_proyeccion`, coalesce(`k`.`movimientos_sin_interpretar`,0) AS `movimientos_sin_interpretar` FROM (`existencias_almacen` `e` left join `vista_kardex_existencias` `k` on(`k`.`almacen_id` = `e`.`almacen_id` and `k`.`producto_id` = `e`.`producto_id` and `k`.`variante_id` <=> `e`.`variante_id` and `k`.`sede_id` = `e`.`sede_id` and `k`.`empresa_id` = `e`.`empresa_id`)) ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `almacenes`
--
ALTER TABLE `almacenes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_almacenes_sede_codigo` (`sede_id`,`codigo`),
  ADD UNIQUE KEY `un_almacenes_id_sede` (`id`,`sede_id`),
  ADD KEY `ind_almacenes_sede_activo` (`sede_id`,`activo`);

--
-- Indices de la tabla `aplicaciones_cobro`
--
ALTER TABLE `aplicaciones_cobro`
  ADD PRIMARY KEY (`pago_id`,`cuenta_cobrar_id`),
  ADD KEY `ind_aplicaciones_cobro_cuenta` (`cuenta_cobrar_id`,`aplicado_en`);

--
-- Indices de la tabla `aplicaciones_pago`
--
ALTER TABLE `aplicaciones_pago`
  ADD PRIMARY KEY (`pago_id`,`cuenta_pagar_id`),
  ADD KEY `ind_aplicaciones_pago_cuenta` (`cuenta_pagar_id`,`aplicado_en`);

--
-- Indices de la tabla `archivos_documentales`
--
ALTER TABLE `archivos_documentales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_archivos_documento` (`documento_electronico_id`),
  ADD KEY `ind_archivos_contrato` (`contrato_id`),
  ADD KEY `ind_archivos_devolucion` (`devolucion_id`),
  ADD KEY `ind_archivos_guia` (`guia_id`),
  ADD KEY `cf_archivos_usuario` (`cargado_por_usuario_id`);

--
-- Indices de la tabla `asientos_contables`
--
ALTER TABLE `asientos_contables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_asientos_empresa_numero` (`empresa_id`,`numero`),
  ADD KEY `ind_asientos_sede_fecha_estado` (`sede_id`,`fecha_asiento`,`estado`),
  ADD KEY `ind_asientos_origen` (`origen_modulo`,`origen_tipo`,`origen_id`),
  ADD KEY `cf_asientos_usuario` (`usuario_id`),
  ADD KEY `cf_asientos_sede_empresa` (`sede_id`,`empresa_id`);

--
-- Indices de la tabla `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indices de la tabla `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indices de la tabla `cajas`
--
ALTER TABLE `cajas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_cajas_sede_codigo` (`sede_id`,`codigo`);

--
-- Indices de la tabla `campanas_publicitarias`
--
ALTER TABLE `campanas_publicitarias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_campanas_estado_fechas` (`activo`,`inicia_en`,`finaliza_en`),
  ADD KEY `ind_campanas_ubicacion` (`ubicacion`),
  ADD KEY `ind_campanas_empresa` (`empresa_id`);

--
-- Indices de la tabla `campanas_segmentos`
--
ALTER TABLE `campanas_segmentos`
  ADD PRIMARY KEY (`campana_id`,`segmento_id`),
  ADD KEY `ind_campana_segmento_segmento` (`segmento_id`);

--
-- Indices de la tabla `caracteristicas_productos`
--
ALTER TABLE `caracteristicas_productos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_producto_caracteristicas_producto_nombre` (`producto_id`,`nombre`);

--
-- Indices de la tabla `carritos`
--
ALTER TABLE `carritos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_carritos_token_resumen` (`resumen_token`),
  ADD UNIQUE KEY `un_carritos_pedido` (`pedido_id`),
  ADD KEY `ind_carritos_usuario_estado` (`usuario_id`,`estado`,`actualizado_en`),
  ADD KEY `ind_carritos_cliente_estado` (`cliente_id`,`estado`,`actualizado_en`),
  ADD KEY `cf_carritos_empresa` (`empresa_id`),
  ADD KEY `cf_carritos_sede_empresa` (`sede_id`,`empresa_id`);

--
-- Indices de la tabla `casos_soporte`
--
ALTER TABLE `casos_soporte`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_casos_empresa_codigo` (`empresa_id`,`codigo`),
  ADD KEY `ind_casos_sede_estado_prioridad` (`sede_id`,`estado`,`prioridad`),
  ADD KEY `ind_casos_asignado_estado` (`asignado_a_usuario_id`,`estado`),
  ADD KEY `cf_casos_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_casos_cliente` (`cliente_id`);

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_categorias_nombre` (`nombre`),
  ADD UNIQUE KEY `un_categorias_id_empresa` (`id`,`empresa_id`),
  ADD KEY `ind_categorias_activo` (`activo`),
  ADD KEY `ind_categorias_empresa` (`empresa_id`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_clientes_documento` (`documento`),
  ADD UNIQUE KEY `un_clientes_id_empresa` (`id`,`empresa_id`),
  ADD KEY `ind_clientes_usuario` (`usuario_id`),
  ADD KEY `ind_clientes_tipo_activo` (`tipo`,`activo`),
  ADD KEY `ind_clientes_correo` (`correo`),
  ADD KEY `ind_clientes_empresa` (`empresa_id`),
  ADD KEY `clientes_tipo_documento_index` (`tipo_documento`);

--
-- Indices de la tabla `compras`
--
ALTER TABLE `compras`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_compras_id_empresa_sede` (`id`,`empresa_id`,`sede_id`),
  ADD KEY `ind_compras_estado_fecha` (`estado`,`fecha_compra`),
  ADD KEY `ind_compras_proveedor` (`proveedor_id`),
  ADD KEY `ind_compras_creador` (`creado_por_usuario_id`),
  ADD KEY `ind_compras_empresa_fecha` (`empresa_id`,`fecha_compra`),
  ADD KEY `ind_compras_sede_fecha` (`sede_id`,`fecha_compra`),
  ADD KEY `cf_compras_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_compras_almacen_sede` (`almacen_id`,`sede_id`),
  ADD KEY `cf_compras_proveedor_empresa` (`proveedor_id`,`empresa_id`);

--
-- Indices de la tabla `compra_detalles`
--
ALTER TABLE `compra_detalles`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `configuraciones_sistema`
--
ALTER TABLE `configuraciones_sistema`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_config_sistema_scope` (`empresa_id`,`sede_id`,`grupo`,`clave`),
  ADD KEY `configuraciones_sistema_empresa_id_grupo_index` (`empresa_id`,`grupo`),
  ADD KEY `configuraciones_sistema_sede_id_grupo_index` (`sede_id`,`grupo`),
  ADD KEY `cf_configuraciones_sistema_usuario` (`actualizado_por_usuario_id`);

--
-- Indices de la tabla `configuraciones_tienda`
--
ALTER TABLE `configuraciones_tienda`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_configuraciones_tienda_empresa` (`empresa_id`),
  ADD KEY `ind_configuraciones_tienda_usuario` (`actualizado_por_usuario_id`);

--
-- Indices de la tabla `contratos`
--
ALTER TABLE `contratos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_contratos_empresa_codigo` (`empresa_id`,`codigo`),
  ADD KEY `ind_contratos_empresa_estado_fin` (`empresa_id`,`estado`,`finaliza_en`),
  ADD KEY `cf_contratos_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_contratos_cliente` (`cliente_id`),
  ADD KEY `cf_contratos_proveedor` (`proveedor_id`),
  ADD KEY `cf_contratos_usuario` (`creado_por_usuario_id`);

--
-- Indices de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_cotizaciones_estado_fecha` (`estado`,`creado_en`),
  ADD KEY `ind_cotizaciones_cliente` (`cliente_id`),
  ADD KEY `ind_cotizaciones_creador` (`creado_por_usuario_id`),
  ADD KEY `ind_cotizaciones_empresa_fecha` (`empresa_id`,`creado_en`),
  ADD KEY `cf_cotizaciones_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_cotizaciones_cliente_empresa` (`cliente_id`,`empresa_id`);

--
-- Indices de la tabla `cuentas_bancarias`
--
ALTER TABLE `cuentas_bancarias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_cuentas_bancarias_codigo` (`empresa_id`,`codigo`),
  ADD UNIQUE KEY `un_cuentas_bancarias_id_empresa` (`id`,`empresa_id`);

--
-- Indices de la tabla `cuentas_por_cobrar`
--
ALTER TABLE `cuentas_por_cobrar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_cuentas_cobrar_documento` (`documento_electronico_id`),
  ADD KEY `ind_cuentas_cobrar_estado_vencimiento` (`estado`,`vence_en`);

--
-- Indices de la tabla `cuentas_por_pagar`
--
ALTER TABLE `cuentas_por_pagar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_cuentas_pagar_compra` (`compra_id`),
  ADD KEY `ind_cuentas_pagar_estado_vencimiento` (`estado`,`vence_en`);

--
-- Indices de la tabla `cupones`
--
ALTER TABLE `cupones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_cupones_empresa_codigo` (`empresa_id`,`codigo`),
  ADD UNIQUE KEY `un_cupones_id_empresa` (`id`,`empresa_id`),
  ADD KEY `ind_cupones_vigencia` (`activo`,`inicia_en`,`finaliza_en`),
  ADD KEY `ind_cupones_activo` (`activo`),
  ADD KEY `ind_cupones_empresa_vigencia` (`empresa_id`,`activo`,`inicia_en`,`finaliza_en`);

--
-- Indices de la tabla `detalles_carritos`
--
ALTER TABLE `detalles_carritos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_carrito_detalles_variante` (`carrito_id`,`variante_id`),
  ADD UNIQUE KEY `un_carrito_producto_modo` (`carrito_id`,`producto_id`,`variante_presente`,`variante_clave`),
  ADD KEY `cf_carrito_detalles_producto` (`producto_id`),
  ADD KEY `cf_carrito_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `detalles_compras`
--
ALTER TABLE `detalles_compras`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_compra_detalles_compra` (`compra_id`),
  ADD KEY `ind_compra_detalles_producto` (`producto_id`),
  ADD KEY `ind_compra_detalles_variante` (`variante_id`),
  ADD KEY `cf_compra_detalles_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `detalles_compras_dispositivos`
--
ALTER TABLE `detalles_compras_dispositivos`
  ADD PRIMARY KEY (`detalle_compra_id`,`dispositivo_id`),
  ADD UNIQUE KEY `un_compra_dispositivo` (`dispositivo_id`);

--
-- Indices de la tabla `detalles_cotizaciones`
--
ALTER TABLE `detalles_cotizaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_cotizacion_detalles_cotizacion` (`cotizacion_id`),
  ADD KEY `ind_cotizacion_detalles_producto` (`producto_id`),
  ADD KEY `ind_cotizacion_detalles_variante` (`variante_id`),
  ADD KEY `cf_cotizacion_detalles_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `detalles_devoluciones`
--
ALTER TABLE `detalles_devoluciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_devolucion_detalles_devolucion` (`devolucion_id`),
  ADD KEY `ind_devolucion_detalles_dispositivo` (`dispositivo_id`),
  ADD KEY `cf_devolucion_detalles_venta` (`detalle_venta_id`),
  ADD KEY `cf_devolucion_detalles_producto` (`producto_id`),
  ADD KEY `cf_devolucion_detalles_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `detalles_documentos_electronicos`
--
ALTER TABLE `detalles_documentos_electronicos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_documento_detalles_documento` (`documento_id`),
  ADD KEY `ind_documento_detalles_venta_linea` (`detalle_venta_id`);

--
-- Indices de la tabla `detalles_envios_pedidos`
--
ALTER TABLE `detalles_envios_pedidos`
  ADD PRIMARY KEY (`envio_pedido_id`,`detalle_pedido_id`),
  ADD KEY `ind_envio_detalle_pedido` (`detalle_pedido_id`,`pedido_id`),
  ADD KEY `cf_envio_detalles_envio` (`envio_pedido_id`,`pedido_id`);

--
-- Indices de la tabla `detalles_guias_remision`
--
ALTER TABLE `detalles_guias_remision`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_guia_detalles_guia` (`guia_id`),
  ADD KEY `cf_guia_detalles_venta` (`detalle_venta_id`),
  ADD KEY `cf_guia_detalles_producto` (`producto_id`),
  ADD KEY `cf_guia_remision_detalles_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `detalles_pedidos`
--
ALTER TABLE `detalles_pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_detalle_pedido_id_pedido` (`id`,`pedido_id`),
  ADD KEY `ind_detalle_pedidos_pedido` (`pedido_id`),
  ADD KEY `ind_detalle_pedidos_producto` (`producto_id`),
  ADD KEY `ind_detalle_pedidos_variante` (`variante_id`),
  ADD KEY `cf_detalle_pedidos_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `detalles_transferencias_existencias`
--
ALTER TABLE `detalles_transferencias_existencias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_transferencia_detalle_variante` (`transferencia_id`,`variante_id`),
  ADD UNIQUE KEY `un_transferencia_producto_modo` (`transferencia_id`,`producto_id`,`variante_presente`,`variante_clave`),
  ADD KEY `ind_transferencia_detalle_producto` (`producto_id`,`variante_id`),
  ADD KEY `cf_transferencia_existencias_detalles_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `detalles_ventas`
--
ALTER TABLE `detalles_ventas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_venta_detalle_pedido_linea` (`detalle_pedido_id`),
  ADD KEY `ind_venta_detalles_venta` (`venta_id`),
  ADD KEY `ind_venta_detalles_producto_variante` (`producto_id`,`variante_id`),
  ADD KEY `cf_venta_detalles_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `detalles_ventas_dispositivos`
--
ALTER TABLE `detalles_ventas_dispositivos`
  ADD PRIMARY KEY (`detalle_venta_id`,`dispositivo_id`),
  ADD UNIQUE KEY `un_venta_dispositivo` (`dispositivo_id`);

--
-- Indices de la tabla `devoluciones_garantias`
--
ALTER TABLE `devoluciones_garantias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_devoluciones_codigo` (`codigo`),
  ADD KEY `ind_devoluciones_estado_fecha` (`estado`,`fecha_solicitud`),
  ADD KEY `ind_devoluciones_tipo` (`tipo`),
  ADD KEY `ind_devoluciones_fecha_limite` (`fecha_limite`),
  ADD KEY `ind_devoluciones_activo` (`activo`),
  ADD KEY `ind_devoluciones_creador` (`creado_por_usuario_id`),
  ADD KEY `ind_devoluciones_pedido` (`pedido_id`),
  ADD KEY `ind_devoluciones_cliente` (`cliente_id`),
  ADD KEY `ind_devoluciones_producto` (`producto_id`),
  ADD KEY `ind_devoluciones_venta` (`venta_id`),
  ADD KEY `ind_devoluciones_empresa_fecha` (`empresa_id`,`fecha_solicitud`),
  ADD KEY `cf_devoluciones_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `ind_devoluciones_fecha_solicitud` (`fecha_solicitud`);

--
-- Indices de la tabla `direcciones_cliente`
--
ALTER TABLE `direcciones_cliente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_direcciones_cliente_id` (`cliente_id`,`id`),
  ADD KEY `ind_direcciones_cliente_activa` (`cliente_id`,`activa`,`es_predeterminada`);

--
-- Indices de la tabla `dispositivos`
--
ALTER TABLE `dispositivos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_dispositivos_imei` (`imei`),
  ADD UNIQUE KEY `un_dispositivos_serie` (`numero_serie`),
  ADD KEY `ind_dispositivos_variante_estado` (`variante_id`,`estado`),
  ADD KEY `ind_dispositivos_almacen_estado` (`almacen_actual_id`,`estado`),
  ADD KEY `cf_dispositivos_compra_detalle` (`detalle_compra_id`),
  ADD KEY `cf_dispositivos_producto` (`producto_id`),
  ADD KEY `cf_dispositivos_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `documentos_electronicos`
--
ALTER TABLE `documentos_electronicos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_documento_numero` (`empresa_id`,`tipo_documento_id`,`serie`,`correlativo`),
  ADD KEY `ind_documento_sede_estado_fecha` (`sede_id`,`estado`,`fecha_emision`),
  ADD KEY `ind_documento_venta` (`venta_id`),
  ADD KEY `ind_documento_referencia` (`documento_referencia_id`),
  ADD KEY `cf_documentos_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_documentos_tipo` (`tipo_documento_id`),
  ADD KEY `cf_documentos_usuario` (`creado_por_usuario_id`),
  ADD KEY `cf_documentos_serie_contexto` (`serie_documento_id`,`empresa_id`,`sede_id`,`tipo_documento_id`,`serie`),
  ADD KEY `cf_documentos_venta_ambito` (`venta_id`,`empresa_id`,`sede_id`);

--
-- Indices de la tabla `elementos_menu`
--
ALTER TABLE `elementos_menu`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_elementos_menu_codigo` (`menu_id`,`codigo`),
  ADD UNIQUE KEY `un_elementos_menu_id_menu` (`id`,`menu_id`),
  ADD KEY `ind_elementos_menu_padre` (`menu_id`,`padre_id`,`habilitado`,`orden`),
  ADD KEY `ind_elementos_menu_pantalla` (`pantalla_id`),
  ADD KEY `ind_elementos_menu_permiso` (`permiso_id`),
  ADD KEY `cf_elementos_menu_padre_menu` (`padre_id`,`menu_id`),
  ADD KEY `cf_elementos_menu_permiso_pantalla` (`permiso_id`,`pantalla_id`);

--
-- Indices de la tabla `empresas`
--
ALTER TABLE `empresas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_empresas_codigo` (`codigo`),
  ADD UNIQUE KEY `un_empresas_ruc` (`ruc`),
  ADD KEY `ind_empresas_activo` (`activo`);

--
-- Indices de la tabla `envios_pedidos`
--
ALTER TABLE `envios_pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_envios_empresa_codigo` (`empresa_id`,`codigo`),
  ADD UNIQUE KEY `un_envios_id_pedido` (`id`,`pedido_id`),
  ADD UNIQUE KEY `un_envios_guia` (`guia_remision_id`),
  ADD KEY `ind_envios_sede_estado_fecha` (`sede_id`,`estado`,`creado_en`),
  ADD KEY `ind_envios_seguimiento` (`transportista`,`numero_seguimiento`),
  ADD KEY `cf_envios_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_envios_almacen_sede` (`almacen_id`,`sede_id`),
  ADD KEY `cf_envios_usuario` (`creado_por_usuario_id`),
  ADD KEY `cf_envios_pedido_ambito` (`pedido_id`,`empresa_id`,`sede_id`);

--
-- Indices de la tabla `envios_sunat`
--
ALTER TABLE `envios_sunat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_envios_sunat_intento` (`documento_id`,`numero_intento`),
  ADD KEY `ind_envios_sunat_estado_fecha` (`estado`,`creado_en`);

--
-- Indices de la tabla `eventos_campana`
--
ALTER TABLE `eventos_campana`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_eventos_campana_usuario` (`usuario_id`),
  ADD KEY `ind_eventos_campana_sesion` (`resumen_sesion`),
  ADD KEY `ind_eventos_campana_tipo` (`tipo`),
  ADD KEY `ind_eventos_campana_campana_tipo_fecha` (`campana_id`,`tipo`,`creado_en`),
  ADD KEY `ind_eventos_campana_pedido` (`pedido_id`);

--
-- Indices de la tabla `eventos_casos_soporte`
--
ALTER TABLE `eventos_casos_soporte`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_caso_eventos_fecha` (`caso_soporte_id`,`creado_en`),
  ADD KEY `cf_caso_eventos_usuario` (`usuario_id`);

--
-- Indices de la tabla `eventos_envios_pedidos`
--
ALTER TABLE `eventos_envios_pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_eventos_envio_externo` (`envio_pedido_id`,`fuente`,`identificador_externo`),
  ADD KEY `ind_eventos_envio_fecha` (`envio_pedido_id`,`ocurrido_en`);

--
-- Indices de la tabla `eventos_integracion`
--
ALTER TABLE `eventos_integracion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_eventos_integracion_estado_fecha` (`integracion_id`,`estado`,`iniciado_en`),
  ADD KEY `ind_eventos_integracion_correlacion` (`correlacion_id`);

--
-- Indices de la tabla `existencias_almacen`
--
ALTER TABLE `existencias_almacen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_existencias_almacen_variante` (`almacen_id`,`variante_id`),
  ADD UNIQUE KEY `un_existencias_producto_modo` (`almacen_id`,`producto_id`,`variante_presente`,`variante_clave`),
  ADD KEY `ind_existencias_variante_almacen` (`variante_id`,`almacen_id`),
  ADD KEY `cf_existencias_almacen_sede` (`almacen_id`,`sede_id`),
  ADD KEY `cf_existencias_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_existencias_variante_producto` (`variante_id`,`producto_id`),
  ADD KEY `cf_existencias_producto_empresa` (`producto_id`,`empresa_id`);

--
-- Indices de la tabla `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indices de la tabla `guias_remision`
--
ALTER TABLE `guias_remision`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_guias_empresa_sede_numero` (`empresa_id`,`sede_id`,`serie`,`correlativo`),
  ADD KEY `ind_guias_sede_estado_fecha` (`sede_id`,`estado`,`creado_en`),
  ADD KEY `cf_guias_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_guias_almacen_sede` (`almacen_origen_id`,`sede_id`),
  ADD KEY `cf_guias_usuario` (`creado_por_usuario_id`),
  ADD KEY `cf_guias_venta_ambito` (`venta_id`,`empresa_id`,`sede_id`);

--
-- Indices de la tabla `imagenes_variantes`
--
ALTER TABLE `imagenes_variantes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_variante_imagenes_variante` (`variante_id`);

--
-- Indices de la tabla `integraciones`
--
ALTER TABLE `integraciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_integraciones_empresa_codigo` (`empresa_id`,`codigo`),
  ADD KEY `ind_integraciones_empresa_activa` (`empresa_id`,`activa`);

--
-- Indices de la tabla `intentos_pago`
--
ALTER TABLE `intentos_pago`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_intentos_pago_idempotencia` (`empresa_id`,`clave_idempotencia`),
  ADD UNIQUE KEY `un_intentos_pago_pago` (`pago_id`),
  ADD KEY `ind_intentos_pago_pedido_estado` (`pedido_id`,`estado`,`solicitado_en`),
  ADD KEY `ind_intentos_pago_proveedor_referencia` (`proveedor`,`referencia_externa`),
  ADD KEY `cf_intentos_pago_medio` (`medio_pago_id`);

--
-- Indices de la tabla `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indices de la tabla `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `lineas_asientos`
--
ALTER TABLE `lineas_asientos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_asiento_lineas_asiento` (`asiento_id`),
  ADD KEY `ind_asiento_lineas_cuenta` (`cuenta_id`,`asiento_id`);

--
-- Indices de la tabla `logistica_mayorista`
--
ALTER TABLE `logistica_mayorista`
  ADD PRIMARY KEY (`pedido_id`);

--
-- Indices de la tabla `lotes_trabajos`
--
ALTER TABLE `lotes_trabajos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `marcas`
--
ALTER TABLE `marcas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_marcas_empresa_nombre` (`empresa_id`,`nombre`),
  ADD KEY `ind_marcas_empresa_activo` (`empresa_id`,`activo`);

--
-- Indices de la tabla `medios_pago`
--
ALTER TABLE `medios_pago`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_medios_pago_codigo` (`codigo`),
  ADD KEY `ind_medios_pago_activo` (`activo`,`nombre`);

--
-- Indices de la tabla `mensajes_contacto`
--
ALTER TABLE `mensajes_contacto`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_mensajes_contacto_estado_fecha` (`estado`,`creado_en`);

--
-- Indices de la tabla `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_menus_codigo` (`codigo`),
  ADD KEY `ind_menus_contexto_habilitado` (`contexto`,`habilitado`);

--
-- Indices de la tabla `migraciones_laravel`
--
ALTER TABLE `migraciones_laravel`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `modulos`
--
ALTER TABLE `modulos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_modulos_codigo` (`codigo`),
  ADD KEY `ind_modulos_habilitado_orden` (`habilitado`,`orden`);

--
-- Indices de la tabla `movimientos_bancarios`
--
ALTER TABLE `movimientos_bancarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_movimientos_bancarios_cuenta_fecha` (`cuenta_bancaria_id`,`ocurrido_en`),
  ADD KEY `ind_movimientos_bancarios_conciliacion` (`cuenta_bancaria_id`,`conciliado`,`ocurrido_en`),
  ADD KEY `cf_movimientos_bancarios_pago` (`pago_id`);

--
-- Indices de la tabla `movimientos_caja`
--
ALTER TABLE `movimientos_caja`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_movimientos_caja_sesion_fecha` (`sesion_caja_id`,`creado_en`),
  ADD KEY `ind_movimientos_caja_pago` (`pago_id`),
  ADD KEY `cf_movimientos_caja_usuario` (`creado_por_usuario_id`);

--
-- Indices de la tabla `movimientos_dispositivos`
--
ALTER TABLE `movimientos_dispositivos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_dispositivo_movimiento` (`movimiento_inventario_id`,`dispositivo_id`),
  ADD KEY `ind_dispositivo_movimientos_fecha` (`dispositivo_id`,`creado_en`);

--
-- Indices de la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_movimientos_producto_fecha` (`producto_id`,`creado_en`),
  ADD KEY `ind_movimientos_usuario` (`usuario_id`),
  ADD KEY `ind_movimientos_sede_fecha` (`sede_id`,`creado_en`),
  ADD KEY `ind_movimientos_almacen_variante_fecha` (`almacen_id`,`variante_id`,`creado_en`),
  ADD KEY `ind_movimientos_documento` (`documento_tipo`,`documento_id`),
  ADD KEY `ind_movimientos_variante` (`variante_id`),
  ADD KEY `cf_movimientos_empresa` (`empresa_id`),
  ADD KEY `cf_movimientos_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_movimientos_almacen_sede` (`almacen_id`,`sede_id`),
  ADD KEY `cf_movimientos_producto_empresa` (`producto_id`,`empresa_id`),
  ADD KEY `cf_movimientos_inventario_variante_producto` (`variante_id`,`producto_id`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_notificaciones_notificable` (`tipo_notificable`,`notificable_id`),
  ADD KEY `ind_notificaciones_lectura` (`tipo_notificable`,`notificable_id`,`leido_en`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_pagos_empresa_codigo` (`empresa_id`,`codigo`),
  ADD KEY `ind_pagos_sede_tipo_estado_fecha` (`sede_id`,`tipo`,`estado`,`fecha_pago`),
  ADD KEY `ind_pagos_medio_fecha` (`medio_pago_id`,`fecha_pago`),
  ADD KEY `ind_pagos_pedido_fecha` (`pedido_id`,`fecha_pago`),
  ADD KEY `ind_pagos_venta_fecha` (`venta_id`,`fecha_pago`),
  ADD KEY `ind_pagos_compra_fecha` (`compra_id`,`fecha_pago`),
  ADD KEY `cf_pagos_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_pagos_sesion_caja` (`sesion_caja_id`),
  ADD KEY `cf_pagos_usuario` (`usuario_id`),
  ADD KEY `cf_pagos_venta_ambito` (`venta_id`,`empresa_id`,`sede_id`),
  ADD KEY `cf_pagos_pedido_ambito` (`pedido_id`,`empresa_id`,`sede_id`),
  ADD KEY `cf_pagos_compra_ambito` (`compra_id`,`empresa_id`,`sede_id`),
  ADD KEY `cf_pagos_banco_empresa` (`cuenta_bancaria_id`,`empresa_id`);

--
-- Indices de la tabla `pantallas`
--
ALTER TABLE `pantallas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_pantallas_codigo` (`codigo`),
  ADD UNIQUE KEY `un_pantallas_id_modulo` (`id`,`modulo_id`),
  ADD KEY `ind_pantallas_modulo_habilitada` (`modulo_id`,`habilitada`);

--
-- Indices de la tabla `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_pedidos_id_empresa_sede` (`id`,`empresa_id`,`sede_id`),
  ADD UNIQUE KEY `pedidos_token_acceso_publico_unique` (`token_acceso_publico`),
  ADD KEY `ind_pedidos_usuario_fecha` (`usuario_id`,`creado_en`),
  ADD KEY `ind_pedidos_estado_fecha` (`estado`,`creado_en`),
  ADD KEY `ind_pedidos_cliente_fecha` (`cliente_id`,`creado_en`),
  ADD KEY `ind_pedidos_empresa_fecha` (`empresa_id`,`creado_en`),
  ADD KEY `ind_pedidos_sede_estado_fecha` (`sede_id`,`estado`,`creado_en`),
  ADD KEY `ind_pedidos_almacen` (`almacen_id`),
  ADD KEY `cf_pedidos_cotizacion` (`cotizacion_id`),
  ADD KEY `cf_pedidos_direccion_entrega` (`cliente_id`,`direccion_entrega_id`),
  ADD KEY `cf_pedidos_direccion_facturacion` (`cliente_id`,`direccion_facturacion_id`),
  ADD KEY `cf_pedidos_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_pedidos_almacen_sede` (`almacen_id`,`sede_id`),
  ADD KEY `cf_pedidos_cliente_empresa` (`cliente_id`,`empresa_id`),
  ADD KEY `ind_pedidos_cupon_empresa` (`cupon_id`,`empresa_id`);

--
-- Indices de la tabla `perfiles_inteligentes_productos`
--
ALTER TABLE `perfiles_inteligentes_productos`
  ADD PRIMARY KEY (`producto_id`);

--
-- Indices de la tabla `perfil_campos`
--
ALTER TABLE `perfil_campos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `perfil_campos_codigo_unique` (`codigo`),
  ADD KEY `perfil_campos_activo_orden_index` (`activo`,`orden`);

--
-- Indices de la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_permisos_codigo` (`codigo`),
  ADD UNIQUE KEY `un_permisos_id_pantalla` (`id`,`pantalla_id`),
  ADD KEY `ind_permisos_modulo_accion_activo` (`modulo_id`,`accion`,`activo`),
  ADD KEY `ind_permisos_pantalla` (`pantalla_id`),
  ADD KEY `cf_permisos_pantalla_modulo` (`pantalla_id`,`modulo_id`);

--
-- Indices de la tabla `planes_cuentas`
--
ALTER TABLE `planes_cuentas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_plan_cuentas_empresa_codigo` (`empresa_id`,`codigo`),
  ADD UNIQUE KEY `un_plan_cuentas_id_empresa` (`id`,`empresa_id`),
  ADD KEY `ind_plan_cuentas_padre` (`cuenta_padre_id`),
  ADD KEY `cf_plan_cuentas_padre_empresa` (`cuenta_padre_id`,`empresa_id`);

--
-- Indices de la tabla `precios_mayoristas`
--
ALTER TABLE `precios_mayoristas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_precios_mayoristas_empresa_producto_vigencia` (`empresa_id`,`producto_id`,`vigente_desde`,`vigente_hasta`),
  ADD KEY `ind_precios_mayoristas_variante_vigencia` (`variante_id`,`producto_id`,`vigente_desde`,`vigente_hasta`),
  ADD KEY `ind_precios_mayoristas_usuario` (`creado_por_usuario_id`),
  ADD KEY `cf_precios_mayoristas_producto_empresa` (`producto_id`,`empresa_id`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_productos_id_empresa` (`id`,`empresa_id`),
  ADD KEY `ind_productos_marca` (`marca`),
  ADD KEY `ind_productos_nombre` (`nombre`),
  ADD KEY `ind_productos_activo` (`activo`),
  ADD KEY `ind_productos_catalogo` (`activo`,`categoria_id`,`precio`),
  ADD KEY `ind_productos_categoria` (`categoria_id`),
  ADD KEY `ind_productos_empresa` (`empresa_id`),
  ADD KEY `cf_productos_categoria_empresa` (`categoria_id`,`empresa_id`),
  ADD KEY `ind_productos_catalogo_heredado` (`activo`,`categoria`,`marca`,`id`);

--
-- Indices de la tabla `productos_favoritos`
--
ALTER TABLE `productos_favoritos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `productos_favoritos_producto_id_usuario_id_unique` (`producto_id`,`usuario_id`),
  ADD KEY `productos_favoritos_usuario_id_foreign` (`usuario_id`);

--
-- Indices de la tabla `productos_proveedores`
--
ALTER TABLE `productos_proveedores`
  ADD PRIMARY KEY (`producto_id`,`proveedor_id`),
  ADD KEY `ind_producto_proveedor_proveedor` (`proveedor_id`);

--
-- Indices de la tabla `productos_resenas`
--
ALTER TABLE `productos_resenas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `productos_resenas_producto_id_usuario_id_unique` (`producto_id`,`usuario_id`),
  ADD KEY `productos_resenas_usuario_id_foreign` (`usuario_id`),
  ADD KEY `productos_resenas_producto_id_valoracion_index` (`producto_id`,`valoracion`);

--
-- Indices de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_proveedores_ruc` (`ruc`),
  ADD UNIQUE KEY `un_proveedores_id_empresa` (`id`,`empresa_id`),
  ADD KEY `ind_proveedores_activo_nombre` (`activo`,`nombre`),
  ADD KEY `ind_proveedores_empresa` (`empresa_id`);

--
-- Indices de la tabla `rbac_seed_versions`
--
ALTER TABLE `rbac_seed_versions`
  ADD PRIMARY KEY (`codigo`);

--
-- Indices de la tabla `reembolsos`
--
ALTER TABLE `reembolsos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_reembolsos_pago` (`pago_id`),
  ADD KEY `ind_reembolsos_devolucion_estado` (`devolucion_id`,`estado`),
  ADD KEY `cf_reembolsos_autorizador` (`autorizado_por_usuario_id`);

--
-- Indices de la tabla `referencias_imagenes_productos`
--
ALTER TABLE `referencias_imagenes_productos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_producto_imagen_ruta` (`producto_id`,`ruta_imagen`),
  ADD KEY `ind_producto_imagen_orden` (`producto_id`,`orden`,`id`);

--
-- Indices de la tabla `registros_auditoria`
--
ALTER TABLE `registros_auditoria`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_auditoria_evento_identificador_universal` (`identificador_universal_evento`),
  ADD KEY `ind_auditoria_usuario_fecha` (`usuario_id`,`creado_en`),
  ADD KEY `ind_auditoria_entidad` (`entidad`,`entidad_id`),
  ADD KEY `ind_auditoria_ocurrido` (`ocurrido_en`),
  ADD KEY `ind_auditoria_tabla_entidad_fecha` (`tabla_afectada`,`identificador_entidad`,`ocurrido_en`),
  ADD KEY `ind_auditoria_sede_fecha` (`sede_id`,`ocurrido_en`),
  ADD KEY `ind_auditoria_rol` (`rol_codigo`),
  ADD KEY `ind_auditoria_modulo` (`modulo`),
  ADD KEY `ind_auditoria_resultado` (`resultado`),
  ADD KEY `ind_auditoria_correlacion` (`correlacion_id`),
  ADD KEY `cf_auditoria_empresa` (`empresa_id`),
  ADD KEY `cf_auditoria_sede_empresa` (`sede_id`,`empresa_id`);

--
-- Indices de la tabla `responsables_organizacionales`
--
ALTER TABLE `responsables_organizacionales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_responsables_id_empresa_sede` (`id`,`empresa_id`,`sede_id`),
  ADD KEY `ind_responsables_empresa_vigencia` (`empresa_id`,`activo`,`vigente_desde`,`vigente_hasta`),
  ADD KEY `ind_responsables_sede_recurso` (`empresa_id`,`sede_id`,`tipo_recurso`,`cargo`,`vigente_desde`,`vigente_hasta`),
  ADD KEY `ind_responsables_almacen_recurso` (`almacen_id`,`activo`,`vigente_desde`,`vigente_hasta`),
  ADD KEY `ind_responsables_usuario_vigencia` (`responsable_usuario_id`,`activo`,`vigente_hasta`),
  ADD KEY `ind_responsables_relevo` (`reemplaza_asignacion_id`),
  ADD KEY `ind_responsables_asignador` (`asignado_por_usuario_id`),
  ADD KEY `cf_responsables_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_responsables_almacen_sede` (`almacen_id`,`sede_id`),
  ADD KEY `cf_responsables_relevo_contexto` (`reemplaza_asignacion_id`,`empresa_id`,`sede_id`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_roles_codigo` (`codigo`),
  ADD UNIQUE KEY `un_roles_id_alcance` (`id`,`alcance_permitido`),
  ADD KEY `ind_roles_activo_sistema` (`activo`,`es_sistema`);

--
-- Indices de la tabla `roles_menus`
--
ALTER TABLE `roles_menus`
  ADD PRIMARY KEY (`rol_id`,`menu_id`),
  ADD KEY `ind_roles_menus_menu_rol` (`menu_id`,`rol_id`);

--
-- Indices de la tabla `roles_perfil_campos`
--
ALTER TABLE `roles_perfil_campos`
  ADD PRIMARY KEY (`rol_id`,`perfil_campo_id`),
  ADD KEY `roles_perfil_campos_perfil_campo_id_visible_index` (`perfil_campo_id`,`visible`);

--
-- Indices de la tabla `roles_permisos`
--
ALTER TABLE `roles_permisos`
  ADD PRIMARY KEY (`rol_id`,`permiso_id`,`alcance`),
  ADD KEY `ind_rol_permiso_permiso_rol` (`permiso_id`,`rol_id`),
  ADD KEY `cf_rol_permiso_alcance` (`rol_id`,`alcance`);

--
-- Indices de la tabla `sedes`
--
ALTER TABLE `sedes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_sedes_empresa_codigo` (`empresa_id`,`codigo`),
  ADD UNIQUE KEY `un_sedes_id_empresa` (`id`,`empresa_id`),
  ADD KEY `ind_sedes_empresa_activa` (`empresa_id`,`activa`);

--
-- Indices de la tabla `segmentos_clientes`
--
ALTER TABLE `segmentos_clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_segmentos_nombre` (`nombre`),
  ADD KEY `ind_segmentos_activo` (`activo`);

--
-- Indices de la tabla `series_documentos`
--
ALTER TABLE `series_documentos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_series_documento` (`empresa_id`,`sede_id`,`tipo_documento_id`,`serie`),
  ADD UNIQUE KEY `un_series_documento_contexto` (`id`,`empresa_id`,`sede_id`),
  ADD UNIQUE KEY `un_series_contexto_tipo_serie` (`id`,`empresa_id`,`sede_id`,`tipo_documento_id`,`serie`),
  ADD KEY `ind_series_documento_activa` (`sede_id`,`activa`,`tipo_documento_id`),
  ADD KEY `cf_series_documentos_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_series_documentos_tipo` (`tipo_documento_id`);

--
-- Indices de la tabla `sesiones_aplicacion`
--
ALTER TABLE `sesiones_aplicacion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_sesiones_aplicacion_usuario` (`usuario_id`),
  ADD KEY `ind_sesiones_aplicacion_actividad` (`ultima_actividad`);

--
-- Indices de la tabla `sesiones_caja`
--
ALTER TABLE `sesiones_caja`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_sesiones_caja_estado_fecha` (`caja_id`,`estado`,`abierta_en`),
  ADD KEY `ind_sesiones_caja_usuario_fecha` (`usuario_apertura_id`,`abierta_en`),
  ADD KEY `cf_sesiones_caja_cierre` (`usuario_cierre_id`);

--
-- Indices de la tabla `sesiones_usuarios`
--
ALTER TABLE `sesiones_usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_sesiones_usuario_resumen` (`resumen_identificador`),
  ADD KEY `ind_sesiones_usuario_actividad` (`usuario_id`,`revocada_en`,`ultimo_acceso`);

--
-- Indices de la tabla `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indices de la tabla `tipos_documento_electronico`
--
ALTER TABLE `tipos_documento_electronico`
  ADD PRIMARY KEY (`codigo`),
  ADD KEY `ind_tipos_documento_activo` (`activo`,`nombre`);

--
-- Indices de la tabla `tokens_recuperacion_contrasena`
--
ALTER TABLE `tokens_recuperacion_contrasena`
  ADD PRIMARY KEY (`correo`);

--
-- Indices de la tabla `trabajos_fallidos`
--
ALTER TABLE `trabajos_fallidos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_trabajos_fallidos_identificador_universal` (`identificador_universal`),
  ADD KEY `ind_trabajos_fallidos_conexion_cola_fecha` (`conexion`,`cola`,`fallido_en`);

--
-- Indices de la tabla `trabajos_pendientes`
--
ALTER TABLE `trabajos_pendientes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ind_trabajos_cola` (`cola`);

--
-- Indices de la tabla `transferencias_existencias`
--
ALTER TABLE `transferencias_existencias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_transferencias_empresa_codigo` (`empresa_id`,`codigo`),
  ADD KEY `ind_transferencias_origen_estado` (`sede_origen_id`,`estado`,`creado_en`),
  ADD KEY `ind_transferencias_destino_estado` (`sede_destino_id`,`estado`,`creado_en`),
  ADD KEY `cf_transferencias_sede_origen_empresa` (`sede_origen_id`,`empresa_id`),
  ADD KEY `cf_transferencias_almacen_origen_sede` (`almacen_origen_id`,`sede_origen_id`),
  ADD KEY `cf_transferencias_sede_destino_empresa` (`sede_destino_id`,`empresa_id`),
  ADD KEY `cf_transferencias_almacen_destino_sede` (`almacen_destino_id`,`sede_destino_id`),
  ADD KEY `cf_transferencias_solicitante` (`solicitado_por_usuario_id`),
  ADD KEY `cf_transferencias_aprobador` (`aprobado_por_usuario_id`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_correo_unique` (`correo`),
  ADD KEY `users_rol_index` (`rol`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_usuarios_correo` (`correo`),
  ADD KEY `ind_usuarios_rol` (`rol`),
  ADD KEY `ind_usuarios_activo_rol` (`activo`,`rol`);

--
-- Indices de la tabla `usuarios_perfiles`
--
ALTER TABLE `usuarios_perfiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuarios_perfiles_usuario_id_unique` (`usuario_id`);

--
-- Indices de la tabla `usuarios_perfil_campos`
--
ALTER TABLE `usuarios_perfil_campos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuarios_perfil_campos_usuario_id_perfil_campo_id_unique` (`usuario_id`,`perfil_campo_id`),
  ADD KEY `usuarios_perfil_campos_perfil_campo_id_foreign` (`perfil_campo_id`);

--
-- Indices de la tabla `usuarios_roles`
--
ALTER TABLE `usuarios_roles`
  ADD PRIMARY KEY (`usuario_id`,`rol_id`),
  ADD KEY `ind_usuario_roles_rol_activo` (`rol_id`,`activo`,`usuario_id`),
  ADD KEY `cf_usuario_roles_asignador` (`asignado_por_usuario_id`);

--
-- Indices de la tabla `usuarios_sedes_roles`
--
ALTER TABLE `usuarios_sedes_roles`
  ADD PRIMARY KEY (`usuario_id`,`sede_id`,`rol_id`),
  ADD KEY `ind_usuario_sede_roles_sede_rol_activo` (`sede_id`,`rol_id`,`activo`),
  ADD KEY `ind_usuario_sede_roles_usuario_activo` (`usuario_id`,`activo`),
  ADD KEY `cf_usuario_sede_roles_asignador` (`asignado_por_usuario_id`),
  ADD KEY `cf_usuario_sede_rol_alcance` (`rol_id`,`alcance_asignacion`);

--
-- Indices de la tabla `variantes_productos`
--
ALTER TABLE `variantes_productos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_variantes_id_producto` (`id`,`producto_id`),
  ADD UNIQUE KEY `un_variantes_sku` (`codigo_sku`),
  ADD UNIQUE KEY `un_variantes_codigo_barras` (`codigo_barras`),
  ADD KEY `ind_variantes_producto` (`producto_id`),
  ADD KEY `ind_variantes_producto_estado` (`producto_id`,`estado`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `un_ventas_empresa_codigo` (`empresa_id`,`codigo`),
  ADD UNIQUE KEY `un_ventas_id_empresa_sede` (`id`,`empresa_id`,`sede_id`),
  ADD UNIQUE KEY `un_ventas_pedido` (`pedido_id`),
  ADD KEY `ind_ventas_sede_estado_fecha` (`sede_id`,`estado`,`fecha_venta`),
  ADD KEY `ind_ventas_cliente_fecha` (`cliente_id`,`fecha_venta`),
  ADD KEY `ind_ventas_caja_fecha` (`sesion_caja_id`,`fecha_venta`),
  ADD KEY `cf_ventas_sede_empresa` (`sede_id`,`empresa_id`),
  ADD KEY `cf_ventas_almacen_sede` (`almacen_id`,`sede_id`),
  ADD KEY `cf_ventas_usuario` (`usuario_id`),
  ADD KEY `cf_ventas_cliente_empresa` (`cliente_id`,`empresa_id`),
  ADD KEY `cf_ventas_pedido_ambito` (`pedido_id`,`empresa_id`,`sede_id`);

--
-- Indices de la tabla `versiones_inicializacion_control_acceso`
--
ALTER TABLE `versiones_inicializacion_control_acceso`
  ADD PRIMARY KEY (`codigo`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `almacenes`
--
ALTER TABLE `almacenes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `archivos_documentales`
--
ALTER TABLE `archivos_documentales`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `asientos_contables`
--
ALTER TABLE `asientos_contables`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cajas`
--
ALTER TABLE `cajas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `campanas_publicitarias`
--
ALTER TABLE `campanas_publicitarias`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `caracteristicas_productos`
--
ALTER TABLE `caracteristicas_productos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `carritos`
--
ALTER TABLE `carritos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `casos_soporte`
--
ALTER TABLE `casos_soporte`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `compras`
--
ALTER TABLE `compras`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `compra_detalles`
--
ALTER TABLE `compra_detalles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `configuraciones_sistema`
--
ALTER TABLE `configuraciones_sistema`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `configuraciones_tienda`
--
ALTER TABLE `configuraciones_tienda`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `contratos`
--
ALTER TABLE `contratos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cuentas_bancarias`
--
ALTER TABLE `cuentas_bancarias`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cuentas_por_cobrar`
--
ALTER TABLE `cuentas_por_cobrar`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cuentas_por_pagar`
--
ALTER TABLE `cuentas_por_pagar`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cupones`
--
ALTER TABLE `cupones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_carritos`
--
ALTER TABLE `detalles_carritos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_compras`
--
ALTER TABLE `detalles_compras`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_cotizaciones`
--
ALTER TABLE `detalles_cotizaciones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_devoluciones`
--
ALTER TABLE `detalles_devoluciones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_documentos_electronicos`
--
ALTER TABLE `detalles_documentos_electronicos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_guias_remision`
--
ALTER TABLE `detalles_guias_remision`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_pedidos`
--
ALTER TABLE `detalles_pedidos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_transferencias_existencias`
--
ALTER TABLE `detalles_transferencias_existencias`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `detalles_ventas`
--
ALTER TABLE `detalles_ventas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `devoluciones_garantias`
--
ALTER TABLE `devoluciones_garantias`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `direcciones_cliente`
--
ALTER TABLE `direcciones_cliente`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `dispositivos`
--
ALTER TABLE `dispositivos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `documentos_electronicos`
--
ALTER TABLE `documentos_electronicos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `elementos_menu`
--
ALTER TABLE `elementos_menu`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT de la tabla `empresas`
--
ALTER TABLE `empresas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `envios_pedidos`
--
ALTER TABLE `envios_pedidos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `envios_sunat`
--
ALTER TABLE `envios_sunat`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `eventos_campana`
--
ALTER TABLE `eventos_campana`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `eventos_casos_soporte`
--
ALTER TABLE `eventos_casos_soporte`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `eventos_envios_pedidos`
--
ALTER TABLE `eventos_envios_pedidos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `eventos_integracion`
--
ALTER TABLE `eventos_integracion`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `existencias_almacen`
--
ALTER TABLE `existencias_almacen`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `guias_remision`
--
ALTER TABLE `guias_remision`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `imagenes_variantes`
--
ALTER TABLE `imagenes_variantes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `integraciones`
--
ALTER TABLE `integraciones`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `intentos_pago`
--
ALTER TABLE `intentos_pago`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `lineas_asientos`
--
ALTER TABLE `lineas_asientos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `marcas`
--
ALTER TABLE `marcas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `medios_pago`
--
ALTER TABLE `medios_pago`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `mensajes_contacto`
--
ALTER TABLE `mensajes_contacto`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `menus`
--
ALTER TABLE `menus`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `migraciones_laravel`
--
ALTER TABLE `migraciones_laravel`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `modulos`
--
ALTER TABLE `modulos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT de la tabla `movimientos_bancarios`
--
ALTER TABLE `movimientos_bancarios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `movimientos_caja`
--
ALTER TABLE `movimientos_caja`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `movimientos_dispositivos`
--
ALTER TABLE `movimientos_dispositivos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `pantallas`
--
ALTER TABLE `pantallas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `perfil_campos`
--
ALTER TABLE `perfil_campos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `permisos`
--
ALTER TABLE `permisos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=183;

--
-- AUTO_INCREMENT de la tabla `planes_cuentas`
--
ALTER TABLE `planes_cuentas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `precios_mayoristas`
--
ALTER TABLE `precios_mayoristas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `productos_favoritos`
--
ALTER TABLE `productos_favoritos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `productos_resenas`
--
ALTER TABLE `productos_resenas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `proveedores`
--
ALTER TABLE `proveedores`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reembolsos`
--
ALTER TABLE `reembolsos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `referencias_imagenes_productos`
--
ALTER TABLE `referencias_imagenes_productos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=273;

--
-- AUTO_INCREMENT de la tabla `registros_auditoria`
--
ALTER TABLE `registros_auditoria`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `responsables_organizacionales`
--
ALTER TABLE `responsables_organizacionales`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sedes`
--
ALTER TABLE `sedes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `segmentos_clientes`
--
ALTER TABLE `segmentos_clientes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `series_documentos`
--
ALTER TABLE `series_documentos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sesiones_caja`
--
ALTER TABLE `sesiones_caja`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `sesiones_usuarios`
--
ALTER TABLE `sesiones_usuarios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT de la tabla `trabajos_fallidos`
--
ALTER TABLE `trabajos_fallidos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `trabajos_pendientes`
--
ALTER TABLE `trabajos_pendientes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `transferencias_existencias`
--
ALTER TABLE `transferencias_existencias`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `usuarios_perfiles`
--
ALTER TABLE `usuarios_perfiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios_perfil_campos`
--
ALTER TABLE `usuarios_perfil_campos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `variantes_productos`
--
ALTER TABLE `variantes_productos`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `almacenes`
--
ALTER TABLE `almacenes`
  ADD CONSTRAINT `cf_almacenes_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`);

--
-- Filtros para la tabla `aplicaciones_cobro`
--
ALTER TABLE `aplicaciones_cobro`
  ADD CONSTRAINT `cf_aplicaciones_cobro_cuenta` FOREIGN KEY (`cuenta_cobrar_id`) REFERENCES `cuentas_por_cobrar` (`id`),
  ADD CONSTRAINT `cf_aplicaciones_cobro_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`);

--
-- Filtros para la tabla `aplicaciones_pago`
--
ALTER TABLE `aplicaciones_pago`
  ADD CONSTRAINT `cf_aplicaciones_pago_cuenta` FOREIGN KEY (`cuenta_pagar_id`) REFERENCES `cuentas_por_pagar` (`id`),
  ADD CONSTRAINT `cf_aplicaciones_pago_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`);

--
-- Filtros para la tabla `archivos_documentales`
--
ALTER TABLE `archivos_documentales`
  ADD CONSTRAINT `cf_archivos_contrato` FOREIGN KEY (`contrato_id`) REFERENCES `contratos` (`id`),
  ADD CONSTRAINT `cf_archivos_devolucion` FOREIGN KEY (`devolucion_id`) REFERENCES `devoluciones_garantias` (`id`),
  ADD CONSTRAINT `cf_archivos_documento` FOREIGN KEY (`documento_electronico_id`) REFERENCES `documentos_electronicos` (`id`),
  ADD CONSTRAINT `cf_archivos_guia` FOREIGN KEY (`guia_id`) REFERENCES `guias_remision` (`id`),
  ADD CONSTRAINT `cf_archivos_usuario` FOREIGN KEY (`cargado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `asientos_contables`
--
ALTER TABLE `asientos_contables`
  ADD CONSTRAINT `cf_asientos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_asientos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_asientos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_asientos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `cajas`
--
ALTER TABLE `cajas`
  ADD CONSTRAINT `cf_cajas_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`);

--
-- Filtros para la tabla `campanas_publicitarias`
--
ALTER TABLE `campanas_publicitarias`
  ADD CONSTRAINT `cf_campanas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `campanas_segmentos`
--
ALTER TABLE `campanas_segmentos`
  ADD CONSTRAINT `cf_campana_segmento_campana` FOREIGN KEY (`campana_id`) REFERENCES `campanas_publicitarias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cf_campana_segmento_segmento` FOREIGN KEY (`segmento_id`) REFERENCES `segmentos_clientes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `caracteristicas_productos`
--
ALTER TABLE `caracteristicas_productos`
  ADD CONSTRAINT `cf_producto_caracteristicas_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `carritos`
--
ALTER TABLE `carritos`
  ADD CONSTRAINT `cf_carritos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `cf_carritos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_carritos_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  ADD CONSTRAINT `cf_carritos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_carritos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_carritos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `casos_soporte`
--
ALTER TABLE `casos_soporte`
  ADD CONSTRAINT `cf_casos_asignado` FOREIGN KEY (`asignado_a_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_casos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_casos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_casos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_casos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`);

--
-- Filtros para la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD CONSTRAINT `cf_categorias_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD CONSTRAINT `cf_clientes_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_clientes_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `compras`
--
ALTER TABLE `compras`
  ADD CONSTRAINT `cf_compras_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_compras_almacen_sede` FOREIGN KEY (`almacen_id`,`sede_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_compras_creador` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_compras_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_compras_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`),
  ADD CONSTRAINT `cf_compras_proveedor_empresa` FOREIGN KEY (`proveedor_id`,`empresa_id`) REFERENCES `proveedores` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_compras_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_compras_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`);

--
-- Filtros para la tabla `configuraciones_sistema`
--
ALTER TABLE `configuraciones_sistema`
  ADD CONSTRAINT `cf_configuraciones_sistema_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_configuraciones_sistema_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_configuraciones_sistema_usuario` FOREIGN KEY (`actualizado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `configuraciones_tienda`
--
ALTER TABLE `configuraciones_tienda`
  ADD CONSTRAINT `cf_configuraciones_tienda_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_configuraciones_tienda_usuario` FOREIGN KEY (`actualizado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `contratos`
--
ALTER TABLE `contratos`
  ADD CONSTRAINT `cf_contratos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `cf_contratos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_contratos_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`),
  ADD CONSTRAINT `cf_contratos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_contratos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_contratos_usuario` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD CONSTRAINT `cf_cotizaciones_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `cf_cotizaciones_cliente_empresa` FOREIGN KEY (`cliente_id`,`empresa_id`) REFERENCES `clientes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_cotizaciones_creador` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_cotizaciones_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_cotizaciones_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_cotizaciones_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`);

--
-- Filtros para la tabla `cuentas_bancarias`
--
ALTER TABLE `cuentas_bancarias`
  ADD CONSTRAINT `cf_cuentas_bancarias_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `cuentas_por_cobrar`
--
ALTER TABLE `cuentas_por_cobrar`
  ADD CONSTRAINT `cf_cuentas_cobrar_documento` FOREIGN KEY (`documento_electronico_id`) REFERENCES `documentos_electronicos` (`id`);

--
-- Filtros para la tabla `cuentas_por_pagar`
--
ALTER TABLE `cuentas_por_pagar`
  ADD CONSTRAINT `cf_cuentas_pagar_compra` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`);

--
-- Filtros para la tabla `cupones`
--
ALTER TABLE `cupones`
  ADD CONSTRAINT `cf_cupones_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `detalles_carritos`
--
ALTER TABLE `detalles_carritos`
  ADD CONSTRAINT `cf_carrito_detalles_carrito` FOREIGN KEY (`carrito_id`) REFERENCES `carritos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cf_carrito_detalles_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_carrito_detalles_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_carrito_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `detalles_compras`
--
ALTER TABLE `detalles_compras`
  ADD CONSTRAINT `cf_compra_detalles_compra` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`),
  ADD CONSTRAINT `cf_compra_detalles_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_compra_detalles_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_compra_detalles_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `detalles_compras_dispositivos`
--
ALTER TABLE `detalles_compras_dispositivos`
  ADD CONSTRAINT `cf_compra_dispositivo_detalle` FOREIGN KEY (`detalle_compra_id`) REFERENCES `detalles_compras` (`id`),
  ADD CONSTRAINT `cf_compra_dispositivo_dispositivo` FOREIGN KEY (`dispositivo_id`) REFERENCES `dispositivos` (`id`);

--
-- Filtros para la tabla `detalles_cotizaciones`
--
ALTER TABLE `detalles_cotizaciones`
  ADD CONSTRAINT `cf_cotizacion_detalles_cotizacion` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`),
  ADD CONSTRAINT `cf_cotizacion_detalles_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_cotizacion_detalles_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_cotizacion_detalles_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `detalles_devoluciones`
--
ALTER TABLE `detalles_devoluciones`
  ADD CONSTRAINT `cf_devolucion_detalles_devolucion` FOREIGN KEY (`devolucion_id`) REFERENCES `devoluciones_garantias` (`id`),
  ADD CONSTRAINT `cf_devolucion_detalles_dispositivo` FOREIGN KEY (`dispositivo_id`) REFERENCES `dispositivos` (`id`),
  ADD CONSTRAINT `cf_devolucion_detalles_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_devolucion_detalles_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_devolucion_detalles_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`),
  ADD CONSTRAINT `cf_devolucion_detalles_venta` FOREIGN KEY (`detalle_venta_id`) REFERENCES `detalles_ventas` (`id`);

--
-- Filtros para la tabla `detalles_documentos_electronicos`
--
ALTER TABLE `detalles_documentos_electronicos`
  ADD CONSTRAINT `cf_documento_detalle_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos_electronicos` (`id`),
  ADD CONSTRAINT `cf_documento_detalle_venta` FOREIGN KEY (`detalle_venta_id`) REFERENCES `detalles_ventas` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `detalles_envios_pedidos`
--
ALTER TABLE `detalles_envios_pedidos`
  ADD CONSTRAINT `cf_envio_detalles_envio` FOREIGN KEY (`envio_pedido_id`,`pedido_id`) REFERENCES `envios_pedidos` (`id`, `pedido_id`),
  ADD CONSTRAINT `cf_envio_detalles_pedido_detalle` FOREIGN KEY (`detalle_pedido_id`,`pedido_id`) REFERENCES `detalles_pedidos` (`id`, `pedido_id`);

--
-- Filtros para la tabla `detalles_guias_remision`
--
ALTER TABLE `detalles_guias_remision`
  ADD CONSTRAINT `cf_guia_detalles_guia` FOREIGN KEY (`guia_id`) REFERENCES `guias_remision` (`id`),
  ADD CONSTRAINT `cf_guia_detalles_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_guia_detalles_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_guia_detalles_venta` FOREIGN KEY (`detalle_venta_id`) REFERENCES `detalles_ventas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_guia_remision_detalles_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `detalles_pedidos`
--
ALTER TABLE `detalles_pedidos`
  ADD CONSTRAINT `cf_detalle_pedidos_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  ADD CONSTRAINT `cf_detalle_pedidos_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_detalle_pedidos_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_detalle_pedidos_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `detalles_transferencias_existencias`
--
ALTER TABLE `detalles_transferencias_existencias`
  ADD CONSTRAINT `cf_transferencia_detalle_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_transferencia_detalle_transferencia` FOREIGN KEY (`transferencia_id`) REFERENCES `transferencias_existencias` (`id`),
  ADD CONSTRAINT `cf_transferencia_detalle_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_transferencia_existencias_detalles_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `detalles_ventas`
--
ALTER TABLE `detalles_ventas`
  ADD CONSTRAINT `cf_venta_detalles_pedido_detalle` FOREIGN KEY (`detalle_pedido_id`) REFERENCES `detalles_pedidos` (`id`),
  ADD CONSTRAINT `cf_venta_detalles_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_venta_detalles_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_venta_detalles_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`),
  ADD CONSTRAINT `cf_venta_detalles_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`);

--
-- Filtros para la tabla `detalles_ventas_dispositivos`
--
ALTER TABLE `detalles_ventas_dispositivos`
  ADD CONSTRAINT `cf_venta_dispositivo_detalle` FOREIGN KEY (`detalle_venta_id`) REFERENCES `detalles_ventas` (`id`),
  ADD CONSTRAINT `cf_venta_dispositivo_dispositivo` FOREIGN KEY (`dispositivo_id`) REFERENCES `dispositivos` (`id`);

--
-- Filtros para la tabla `devoluciones_garantias`
--
ALTER TABLE `devoluciones_garantias`
  ADD CONSTRAINT `cf_devoluciones_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `cf_devoluciones_creador` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_devoluciones_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_devoluciones_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  ADD CONSTRAINT `cf_devoluciones_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_devoluciones_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_devoluciones_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_devoluciones_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`);

--
-- Filtros para la tabla `direcciones_cliente`
--
ALTER TABLE `direcciones_cliente`
  ADD CONSTRAINT `cf_direcciones_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`);

--
-- Filtros para la tabla `dispositivos`
--
ALTER TABLE `dispositivos`
  ADD CONSTRAINT `cf_dispositivos_almacen` FOREIGN KEY (`almacen_actual_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_dispositivos_compra_detalle` FOREIGN KEY (`detalle_compra_id`) REFERENCES `detalles_compras` (`id`),
  ADD CONSTRAINT `cf_dispositivos_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_dispositivos_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_dispositivos_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `documentos_electronicos`
--
ALTER TABLE `documentos_electronicos`
  ADD CONSTRAINT `cf_documentos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_documentos_referencia` FOREIGN KEY (`documento_referencia_id`) REFERENCES `documentos_electronicos` (`id`),
  ADD CONSTRAINT `cf_documentos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_documentos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_documentos_serie` FOREIGN KEY (`serie_documento_id`) REFERENCES `series_documentos` (`id`),
  ADD CONSTRAINT `cf_documentos_serie_contexto` FOREIGN KEY (`serie_documento_id`,`empresa_id`,`sede_id`,`tipo_documento_id`,`serie`) REFERENCES `series_documentos` (`id`, `empresa_id`, `sede_id`, `tipo_documento_id`, `serie`),
  ADD CONSTRAINT `cf_documentos_tipo` FOREIGN KEY (`tipo_documento_id`) REFERENCES `tipos_documento_electronico` (`codigo`),
  ADD CONSTRAINT `cf_documentos_usuario` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_documentos_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`),
  ADD CONSTRAINT `cf_documentos_venta_ambito` FOREIGN KEY (`venta_id`,`empresa_id`,`sede_id`) REFERENCES `ventas` (`id`, `empresa_id`, `sede_id`);

--
-- Filtros para la tabla `elementos_menu`
--
ALTER TABLE `elementos_menu`
  ADD CONSTRAINT `cf_elementos_menu_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`),
  ADD CONSTRAINT `cf_elementos_menu_padre` FOREIGN KEY (`padre_id`) REFERENCES `elementos_menu` (`id`),
  ADD CONSTRAINT `cf_elementos_menu_padre_menu` FOREIGN KEY (`padre_id`,`menu_id`) REFERENCES `elementos_menu` (`id`, `menu_id`),
  ADD CONSTRAINT `cf_elementos_menu_pantalla` FOREIGN KEY (`pantalla_id`) REFERENCES `pantallas` (`id`),
  ADD CONSTRAINT `cf_elementos_menu_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`),
  ADD CONSTRAINT `cf_elementos_menu_permiso_pantalla` FOREIGN KEY (`permiso_id`,`pantalla_id`) REFERENCES `permisos` (`id`, `pantalla_id`);

--
-- Filtros para la tabla `envios_pedidos`
--
ALTER TABLE `envios_pedidos`
  ADD CONSTRAINT `cf_envios_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_envios_almacen_sede` FOREIGN KEY (`almacen_id`,`sede_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_envios_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_envios_guia` FOREIGN KEY (`guia_remision_id`) REFERENCES `guias_remision` (`id`),
  ADD CONSTRAINT `cf_envios_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  ADD CONSTRAINT `cf_envios_pedido_ambito` FOREIGN KEY (`pedido_id`,`empresa_id`,`sede_id`) REFERENCES `pedidos` (`id`, `empresa_id`, `sede_id`),
  ADD CONSTRAINT `cf_envios_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_envios_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_envios_usuario` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `envios_sunat`
--
ALTER TABLE `envios_sunat`
  ADD CONSTRAINT `cf_envios_sunat_documento` FOREIGN KEY (`documento_id`) REFERENCES `documentos_electronicos` (`id`);

--
-- Filtros para la tabla `eventos_campana`
--
ALTER TABLE `eventos_campana`
  ADD CONSTRAINT `cf_eventos_campana_campana` FOREIGN KEY (`campana_id`) REFERENCES `campanas_publicitarias` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cf_eventos_campana_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_eventos_campana_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `eventos_casos_soporte`
--
ALTER TABLE `eventos_casos_soporte`
  ADD CONSTRAINT `cf_caso_eventos_caso` FOREIGN KEY (`caso_soporte_id`) REFERENCES `casos_soporte` (`id`),
  ADD CONSTRAINT `cf_caso_eventos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `eventos_envios_pedidos`
--
ALTER TABLE `eventos_envios_pedidos`
  ADD CONSTRAINT `cf_eventos_envio` FOREIGN KEY (`envio_pedido_id`) REFERENCES `envios_pedidos` (`id`);

--
-- Filtros para la tabla `eventos_integracion`
--
ALTER TABLE `eventos_integracion`
  ADD CONSTRAINT `cf_eventos_integracion_integracion` FOREIGN KEY (`integracion_id`) REFERENCES `integraciones` (`id`);

--
-- Filtros para la tabla `existencias_almacen`
--
ALTER TABLE `existencias_almacen`
  ADD CONSTRAINT `cf_existencias_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_existencias_almacen_sede` FOREIGN KEY (`almacen_id`,`sede_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_existencias_producto_empresa` FOREIGN KEY (`producto_id`,`empresa_id`) REFERENCES `productos` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_existencias_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_existencias_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`),
  ADD CONSTRAINT `cf_existencias_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `guias_remision`
--
ALTER TABLE `guias_remision`
  ADD CONSTRAINT `cf_guias_almacen` FOREIGN KEY (`almacen_origen_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_guias_almacen_sede` FOREIGN KEY (`almacen_origen_id`,`sede_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_guias_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_guias_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_guias_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_guias_usuario` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_guias_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`),
  ADD CONSTRAINT `cf_guias_venta_ambito` FOREIGN KEY (`venta_id`,`empresa_id`,`sede_id`) REFERENCES `ventas` (`id`, `empresa_id`, `sede_id`);

--
-- Filtros para la tabla `imagenes_variantes`
--
ALTER TABLE `imagenes_variantes`
  ADD CONSTRAINT `cf_variante_imagenes_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `integraciones`
--
ALTER TABLE `integraciones`
  ADD CONSTRAINT `cf_integraciones_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `intentos_pago`
--
ALTER TABLE `intentos_pago`
  ADD CONSTRAINT `cf_intentos_pago_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_intentos_pago_medio` FOREIGN KEY (`medio_pago_id`) REFERENCES `medios_pago` (`id`),
  ADD CONSTRAINT `cf_intentos_pago_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`),
  ADD CONSTRAINT `cf_intentos_pago_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`);

--
-- Filtros para la tabla `lineas_asientos`
--
ALTER TABLE `lineas_asientos`
  ADD CONSTRAINT `cf_asiento_lineas_asiento` FOREIGN KEY (`asiento_id`) REFERENCES `asientos_contables` (`id`),
  ADD CONSTRAINT `cf_asiento_lineas_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `planes_cuentas` (`id`);

--
-- Filtros para la tabla `logistica_mayorista`
--
ALTER TABLE `logistica_mayorista`
  ADD CONSTRAINT `cf_logistica_mayorista_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`);

--
-- Filtros para la tabla `marcas`
--
ALTER TABLE `marcas`
  ADD CONSTRAINT `cf_marcas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `movimientos_bancarios`
--
ALTER TABLE `movimientos_bancarios`
  ADD CONSTRAINT `cf_movimientos_bancarios_cuenta` FOREIGN KEY (`cuenta_bancaria_id`) REFERENCES `cuentas_bancarias` (`id`),
  ADD CONSTRAINT `cf_movimientos_bancarios_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`);

--
-- Filtros para la tabla `movimientos_caja`
--
ALTER TABLE `movimientos_caja`
  ADD CONSTRAINT `cf_movimientos_caja_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`),
  ADD CONSTRAINT `cf_movimientos_caja_sesion` FOREIGN KEY (`sesion_caja_id`) REFERENCES `sesiones_caja` (`id`),
  ADD CONSTRAINT `cf_movimientos_caja_usuario` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `movimientos_dispositivos`
--
ALTER TABLE `movimientos_dispositivos`
  ADD CONSTRAINT `cf_dispositivo_movimiento_dispositivo` FOREIGN KEY (`dispositivo_id`) REFERENCES `dispositivos` (`id`),
  ADD CONSTRAINT `cf_dispositivo_movimiento_existencias` FOREIGN KEY (`movimiento_inventario_id`) REFERENCES `movimientos_inventario` (`id`);

--
-- Filtros para la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  ADD CONSTRAINT `cf_movimientos_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_movimientos_almacen_sede` FOREIGN KEY (`almacen_id`,`sede_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_movimientos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_movimientos_inventario_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`),
  ADD CONSTRAINT `cf_movimientos_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  ADD CONSTRAINT `cf_movimientos_producto_empresa` FOREIGN KEY (`producto_id`,`empresa_id`) REFERENCES `productos` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_movimientos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_movimientos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_movimientos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_movimientos_variante` FOREIGN KEY (`variante_id`) REFERENCES `variantes_productos` (`id`);

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `cf_pagos_banco_empresa` FOREIGN KEY (`cuenta_bancaria_id`,`empresa_id`) REFERENCES `cuentas_bancarias` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_pagos_compra` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`),
  ADD CONSTRAINT `cf_pagos_compra_ambito` FOREIGN KEY (`compra_id`,`empresa_id`,`sede_id`) REFERENCES `compras` (`id`, `empresa_id`, `sede_id`),
  ADD CONSTRAINT `cf_pagos_cuenta_bancaria` FOREIGN KEY (`cuenta_bancaria_id`) REFERENCES `cuentas_bancarias` (`id`),
  ADD CONSTRAINT `cf_pagos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_pagos_medio` FOREIGN KEY (`medio_pago_id`) REFERENCES `medios_pago` (`id`),
  ADD CONSTRAINT `cf_pagos_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  ADD CONSTRAINT `cf_pagos_pedido_ambito` FOREIGN KEY (`pedido_id`,`empresa_id`,`sede_id`) REFERENCES `pedidos` (`id`, `empresa_id`, `sede_id`),
  ADD CONSTRAINT `cf_pagos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_pagos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_pagos_sesion_caja` FOREIGN KEY (`sesion_caja_id`) REFERENCES `sesiones_caja` (`id`),
  ADD CONSTRAINT `cf_pagos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_pagos_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`),
  ADD CONSTRAINT `cf_pagos_venta_ambito` FOREIGN KEY (`venta_id`,`empresa_id`,`sede_id`) REFERENCES `ventas` (`id`, `empresa_id`, `sede_id`);

--
-- Filtros para la tabla `pantallas`
--
ALTER TABLE `pantallas`
  ADD CONSTRAINT `cf_pantallas_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`);

--
-- Filtros para la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `cf_pedidos_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_pedidos_almacen_sede` FOREIGN KEY (`almacen_id`,`sede_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_pedidos_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `cf_pedidos_cliente_empresa` FOREIGN KEY (`cliente_id`,`empresa_id`) REFERENCES `clientes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_pedidos_cotizacion` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`),
  ADD CONSTRAINT `cf_pedidos_cupon` FOREIGN KEY (`cupon_id`) REFERENCES `cupones` (`id`),
  ADD CONSTRAINT `cf_pedidos_cupon_empresa` FOREIGN KEY (`cupon_id`,`empresa_id`) REFERENCES `cupones` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_pedidos_direccion_entrega` FOREIGN KEY (`cliente_id`,`direccion_entrega_id`) REFERENCES `direcciones_cliente` (`cliente_id`, `id`),
  ADD CONSTRAINT `cf_pedidos_direccion_facturacion` FOREIGN KEY (`cliente_id`,`direccion_facturacion_id`) REFERENCES `direcciones_cliente` (`cliente_id`, `id`),
  ADD CONSTRAINT `cf_pedidos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_pedidos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_pedidos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_pedidos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `perfiles_inteligentes_productos`
--
ALTER TABLE `perfiles_inteligentes_productos`
  ADD CONSTRAINT `cf_perfil_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD CONSTRAINT `cf_permisos_modulo` FOREIGN KEY (`modulo_id`) REFERENCES `modulos` (`id`),
  ADD CONSTRAINT `cf_permisos_pantalla` FOREIGN KEY (`pantalla_id`) REFERENCES `pantallas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_permisos_pantalla_modulo` FOREIGN KEY (`pantalla_id`,`modulo_id`) REFERENCES `pantallas` (`id`, `modulo_id`);

--
-- Filtros para la tabla `planes_cuentas`
--
ALTER TABLE `planes_cuentas`
  ADD CONSTRAINT `cf_plan_cuentas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_plan_cuentas_padre` FOREIGN KEY (`cuenta_padre_id`) REFERENCES `planes_cuentas` (`id`),
  ADD CONSTRAINT `cf_plan_cuentas_padre_empresa` FOREIGN KEY (`cuenta_padre_id`,`empresa_id`) REFERENCES `planes_cuentas` (`id`, `empresa_id`);

--
-- Filtros para la tabla `precios_mayoristas`
--
ALTER TABLE `precios_mayoristas`
  ADD CONSTRAINT `cf_precios_mayoristas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_precios_mayoristas_producto_empresa` FOREIGN KEY (`producto_id`,`empresa_id`) REFERENCES `productos` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_precios_mayoristas_usuario` FOREIGN KEY (`creado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_precios_mayoristas_variante_producto` FOREIGN KEY (`variante_id`,`producto_id`) REFERENCES `variantes_productos` (`id`, `producto_id`);

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `cf_productos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`),
  ADD CONSTRAINT `cf_productos_categoria_empresa` FOREIGN KEY (`categoria_id`,`empresa_id`) REFERENCES `categorias` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_productos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `productos_favoritos`
--
ALTER TABLE `productos_favoritos`
  ADD CONSTRAINT `productos_favoritos_producto_id_foreign` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `productos_favoritos_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `productos_proveedores`
--
ALTER TABLE `productos_proveedores`
  ADD CONSTRAINT `cf_producto_proveedor_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cf_producto_proveedor_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`);

--
-- Filtros para la tabla `productos_resenas`
--
ALTER TABLE `productos_resenas`
  ADD CONSTRAINT `productos_resenas_producto_id_foreign` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `productos_resenas_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `proveedores`
--
ALTER TABLE `proveedores`
  ADD CONSTRAINT `cf_proveedores_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `reembolsos`
--
ALTER TABLE `reembolsos`
  ADD CONSTRAINT `cf_reembolsos_autorizador` FOREIGN KEY (`autorizado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_reembolsos_devolucion` FOREIGN KEY (`devolucion_id`) REFERENCES `devoluciones_garantias` (`id`),
  ADD CONSTRAINT `cf_reembolsos_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`);

--
-- Filtros para la tabla `referencias_imagenes_productos`
--
ALTER TABLE `referencias_imagenes_productos`
  ADD CONSTRAINT `cf_producto_imagen_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `registros_auditoria`
--
ALTER TABLE `registros_auditoria`
  ADD CONSTRAINT `cf_auditoria_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_auditoria_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_auditoria_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_auditoria_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `responsables_organizacionales`
--
ALTER TABLE `responsables_organizacionales`
  ADD CONSTRAINT `cf_responsables_almacen_sede` FOREIGN KEY (`almacen_id`,`sede_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_responsables_asignador` FOREIGN KEY (`asignado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_responsables_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_responsables_relevo_contexto` FOREIGN KEY (`reemplaza_asignacion_id`,`empresa_id`,`sede_id`) REFERENCES `responsables_organizacionales` (`id`, `empresa_id`, `sede_id`),
  ADD CONSTRAINT `cf_responsables_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_responsables_usuario` FOREIGN KEY (`responsable_usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `roles_menus`
--
ALTER TABLE `roles_menus`
  ADD CONSTRAINT `cf_roles_menus_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`),
  ADD CONSTRAINT `cf_roles_menus_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);

--
-- Filtros para la tabla `roles_perfil_campos`
--
ALTER TABLE `roles_perfil_campos`
  ADD CONSTRAINT `roles_perfil_campos_perfil_campo_id_foreign` FOREIGN KEY (`perfil_campo_id`) REFERENCES `perfil_campos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `roles_perfil_campos_rol_id_foreign` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `roles_permisos`
--
ALTER TABLE `roles_permisos`
  ADD CONSTRAINT `cf_rol_permiso_alcance` FOREIGN KEY (`rol_id`,`alcance`) REFERENCES `roles` (`id`, `alcance_permitido`),
  ADD CONSTRAINT `cf_rol_permiso_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`),
  ADD CONSTRAINT `cf_rol_permiso_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);

--
-- Filtros para la tabla `sedes`
--
ALTER TABLE `sedes`
  ADD CONSTRAINT `cf_sedes_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`);

--
-- Filtros para la tabla `series_documentos`
--
ALTER TABLE `series_documentos`
  ADD CONSTRAINT `cf_series_documentos_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_series_documentos_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_series_documentos_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_series_documentos_tipo` FOREIGN KEY (`tipo_documento_id`) REFERENCES `tipos_documento_electronico` (`codigo`);

--
-- Filtros para la tabla `sesiones_aplicacion`
--
ALTER TABLE `sesiones_aplicacion`
  ADD CONSTRAINT `cf_sesiones_aplicacion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `sesiones_caja`
--
ALTER TABLE `sesiones_caja`
  ADD CONSTRAINT `cf_sesiones_caja_apertura` FOREIGN KEY (`usuario_apertura_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `cf_sesiones_caja_caja` FOREIGN KEY (`caja_id`) REFERENCES `cajas` (`id`),
  ADD CONSTRAINT `cf_sesiones_caja_cierre` FOREIGN KEY (`usuario_cierre_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `sesiones_usuarios`
--
ALTER TABLE `sesiones_usuarios`
  ADD CONSTRAINT `cf_sesiones_usuario_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `transferencias_existencias`
--
ALTER TABLE `transferencias_existencias`
  ADD CONSTRAINT `cf_transferencias_almacen_destino` FOREIGN KEY (`almacen_destino_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_transferencias_almacen_destino_sede` FOREIGN KEY (`almacen_destino_id`,`sede_destino_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_transferencias_almacen_origen` FOREIGN KEY (`almacen_origen_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_transferencias_almacen_origen_sede` FOREIGN KEY (`almacen_origen_id`,`sede_origen_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_transferencias_aprobador` FOREIGN KEY (`aprobado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_transferencias_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_transferencias_sede_destino` FOREIGN KEY (`sede_destino_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_transferencias_sede_destino_empresa` FOREIGN KEY (`sede_destino_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_transferencias_sede_origen` FOREIGN KEY (`sede_origen_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_transferencias_sede_origen_empresa` FOREIGN KEY (`sede_origen_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_transferencias_solicitante` FOREIGN KEY (`solicitado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `usuarios_perfiles`
--
ALTER TABLE `usuarios_perfiles`
  ADD CONSTRAINT `usuarios_perfiles_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios_perfil_campos`
--
ALTER TABLE `usuarios_perfil_campos`
  ADD CONSTRAINT `usuarios_perfil_campos_perfil_campo_id_foreign` FOREIGN KEY (`perfil_campo_id`) REFERENCES `perfil_campos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `usuarios_perfil_campos_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `usuarios_roles`
--
ALTER TABLE `usuarios_roles`
  ADD CONSTRAINT `cf_usuario_roles_asignador` FOREIGN KEY (`asignado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_usuario_roles_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`),
  ADD CONSTRAINT `cf_usuario_roles_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `usuarios_sedes_roles`
--
ALTER TABLE `usuarios_sedes_roles`
  ADD CONSTRAINT `cf_usuario_sede_rol_alcance` FOREIGN KEY (`rol_id`,`alcance_asignacion`) REFERENCES `roles` (`id`, `alcance_permitido`),
  ADD CONSTRAINT `cf_usuario_sede_roles_asignador` FOREIGN KEY (`asignado_por_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cf_usuario_sede_roles_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`),
  ADD CONSTRAINT `cf_usuario_sede_roles_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_usuario_sede_roles_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `variantes_productos`
--
ALTER TABLE `variantes_productos`
  ADD CONSTRAINT `cf_variantes_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `cf_ventas_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes` (`id`),
  ADD CONSTRAINT `cf_ventas_almacen_sede` FOREIGN KEY (`almacen_id`,`sede_id`) REFERENCES `almacenes` (`id`, `sede_id`),
  ADD CONSTRAINT `cf_ventas_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `cf_ventas_cliente_empresa` FOREIGN KEY (`cliente_id`,`empresa_id`) REFERENCES `clientes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_ventas_empresa` FOREIGN KEY (`empresa_id`) REFERENCES `empresas` (`id`),
  ADD CONSTRAINT `cf_ventas_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos` (`id`),
  ADD CONSTRAINT `cf_ventas_pedido_ambito` FOREIGN KEY (`pedido_id`,`empresa_id`,`sede_id`) REFERENCES `pedidos` (`id`, `empresa_id`, `sede_id`),
  ADD CONSTRAINT `cf_ventas_sede` FOREIGN KEY (`sede_id`) REFERENCES `sedes` (`id`),
  ADD CONSTRAINT `cf_ventas_sede_empresa` FOREIGN KEY (`sede_id`,`empresa_id`) REFERENCES `sedes` (`id`, `empresa_id`),
  ADD CONSTRAINT `cf_ventas_sesion_caja` FOREIGN KEY (`sesion_caja_id`) REFERENCES `sesiones_caja` (`id`),
  ADD CONSTRAINT `cf_ventas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;
COMMIT;


-- Extensiones de esquema posteriores al volcado.
-- Technology Cell SAC - actualización segura para MariaDB 10.4.32
-- No elimina bases, tablas, columnas ni registros. Ejecutar sobre la base seleccionada.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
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

CREATE TABLE IF NOT EXISTS reclamaciones (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, empresa_id bigint(20) UNSIGNED NOT NULL, sede_id bigint(20) UNSIGNED DEFAULT NULL, cliente_id int(10) UNSIGNED DEFAULT NULL,
  numero_correlativo bigint(20) UNSIGNED NOT NULL, codigo varchar(40) NOT NULL, token_acceso_publico char(64) NOT NULL, nombres_apellidos varchar(180) NOT NULL,
  tipo_documento varchar(5) NOT NULL, numero_documento varchar(30) NOT NULL, celular varchar(30) NOT NULL, correo_electronico varchar(180) NOT NULL, domicilio varchar(255) NOT NULL,
  es_menor_edad tinyint(1) NOT NULL DEFAULT 0, representante_nombres varchar(180) DEFAULT NULL, representante_tipo_documento varchar(5) DEFAULT NULL, representante_numero_documento varchar(30) DEFAULT NULL,
  tipo varchar(20) NOT NULL, bien_tipo varchar(20) NOT NULL, bien_descripcion varchar(255) NOT NULL, monto_reclamado decimal(12,2) DEFAULT NULL, detalle text NOT NULL, solucion_solicitada text NOT NULL,
  conformidad tinyint(1) NOT NULL DEFAULT 0, conformidad_registrada_en datetime(6) NOT NULL, proveedor_razon_social varchar(180) NOT NULL, proveedor_ruc varchar(20) DEFAULT NULL, proveedor_domicilio varchar(255) DEFAULT NULL,
  registrado_en datetime(6) NOT NULL DEFAULT current_timestamp(6), fecha_limite_respuesta date NOT NULL, estado varchar(20) NOT NULL DEFAULT 'pendiente', correo_confirmacion_solicitado tinyint(1) NOT NULL DEFAULT 0, correo_confirmacion_enviado tinyint(1) NOT NULL DEFAULT 0,
  created_at timestamp NULL DEFAULT NULL, updated_at timestamp NULL DEFAULT NULL, PRIMARY KEY (id), UNIQUE KEY un_reclamaciones_empresa_correlativo (empresa_id, numero_correlativo), UNIQUE KEY un_reclamaciones_codigo (codigo), UNIQUE KEY un_reclamaciones_token (token_acceso_publico),
  KEY ix_reclamaciones_empresa_estado_fecha (empresa_id, estado, registrado_en), KEY ix_reclamaciones_sede_estado (sede_id, estado), CONSTRAINT cf_reclamaciones_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
  CONSTRAINT cf_reclamaciones_sede FOREIGN KEY (sede_id) REFERENCES sedes (id) ON DELETE SET NULL, CONSTRAINT cf_reclamaciones_cliente FOREIGN KEY (cliente_id) REFERENCES clientes (id) ON DELETE SET NULL,
  CONSTRAINT ck_reclamaciones_tipo CHECK (tipo IN ('reclamo','queja')), CONSTRAINT ck_reclamaciones_bien CHECK (bien_tipo IN ('producto','servicio')), CONSTRAINT ck_reclamaciones_estado CHECK (estado IN ('pendiente','en_atencion','respondida')),
  CONSTRAINT ck_reclamaciones_conformidad CHECK (conformidad = 1), CONSTRAINT ck_reclamaciones_menor_representante CHECK (es_menor_edad = 0 OR representante_nombres IS NOT NULL), CONSTRAINT ck_reclamaciones_monto CHECK (monto_reclamado IS NULL OR monto_reclamado >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS reclamacion_respuestas (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, reclamacion_id bigint(20) UNSIGNED NOT NULL, usuario_id bigint(20) UNSIGNED DEFAULT NULL, respuesta text NOT NULL, acciones_adoptadas text NOT NULL, respondida_en datetime(6) NOT NULL, comunicada_en datetime(6) DEFAULT NULL, evidencia_comunicacion varchar(255) DEFAULT NULL,
  PRIMARY KEY (id), KEY ix_reclamacion_respuestas_reclamacion (reclamacion_id, respondida_en), CONSTRAINT cf_reclamacion_respuestas_reclamacion FOREIGN KEY (reclamacion_id) REFERENCES reclamaciones (id) ON DELETE CASCADE, CONSTRAINT cf_reclamacion_respuestas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS reclamacion_historial (
  id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, reclamacion_id bigint(20) UNSIGNED NOT NULL, usuario_id bigint(20) UNSIGNED DEFAULT NULL, accion varchar(80) NOT NULL, estado_anterior varchar(20) DEFAULT NULL, estado_nuevo varchar(20) DEFAULT NULL, detalle varchar(500) DEFAULT NULL, creado_en datetime(6) NOT NULL DEFAULT current_timestamp(6),
  PRIMARY KEY (id), KEY ix_reclamacion_historial_reclamacion (reclamacion_id, creado_en), CONSTRAINT cf_reclamacion_historial_reclamacion FOREIGN KEY (reclamacion_id) REFERENCES reclamaciones (id) ON DELETE CASCADE, CONSTRAINT cf_reclamacion_historial_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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


-- Verificacion posterior a la instalacion.
COMMIT;
SET SESSION FOREIGN_KEY_CHECKS = 1;
SET SESSION UNIQUE_CHECKS = 1;
SET SESSION check_constraint_checks = 1;
SELECT TABLE_TYPE, COUNT(*) AS total
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
GROUP BY TABLE_TYPE;

SELECT COUNT(*) AS total_triggers FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = DATABASE();

SELECT COUNT(*) AS total_claves_foraneas
FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE();

SELECT 'productos' AS componente, COUNT(*) AS total FROM productos
UNION ALL SELECT 'categorias', COUNT(*) FROM categorias
UNION ALL SELECT 'marcas', COUNT(*) FROM marcas
UNION ALL SELECT 'roles', COUNT(*) FROM roles
UNION ALL SELECT 'permisos', COUNT(*) FROM permisos
UNION ALL SELECT 'menus', COUNT(*) FROM menus
UNION ALL SELECT 'elementos_menu', COUNT(*) FROM elementos_menu
UNION ALL SELECT 'usuarios', COUNT(*) FROM usuarios
UNION ALL SELECT 'modulos', COUNT(*) FROM modulos
UNION ALL SELECT 'referencias_imagenes_productos', COUNT(*) FROM referencias_imagenes_productos
UNION ALL SELECT 'existencias_almacen', COUNT(*) FROM existencias_almacen;

SELECT 'CELL SAC: fin del archivo de instalacion' AS estado;
