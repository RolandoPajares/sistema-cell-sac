# Inventario técnico

Rutas 355; controladores 59; modelos 66; servicios 58; DAO 2; middleware 7; requests 111; policies 2; comandos Artisan 8; vistas 194; JS 91; CSS 106; pruebas 85.

SQL: 133 tablas, 8 triggers, 341 FKs, 105 índices únicos; 0 migraciones Laravel. La arquitectura real es MVC Laravel con servicios de dominio, RBAC dinámico, Eloquent y DAO PDO. La instalación depende de database/schema/bd_cell.sql y actualizar_bd_cell.sql.

Módulos: portal, catálogo, carrito, checkout, pedidos, autenticación, clientes, compras, cotizaciones, ventas, pagos, cajas, inventario, transferencias, IMEI, empresas, sedes, RBAC, reportes, respaldos, reclamos e IA. Riesgos: rutas legacy junto a modernas y pantallas de facturación sin integración fiscal real.
