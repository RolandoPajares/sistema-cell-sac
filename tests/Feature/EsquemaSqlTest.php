<?php

it('includes the current application schema in the fresh-install SQL', function (): void {
    $schema = file_get_contents(base_path('database/schema/bd_cell.sql'));

    expect($schema)->toBeString()
        ->toContain('CREATE TABLE `configuraciones_sistema`')
        ->toContain('CREATE TABLE `productos_favoritos`')
        ->toContain('CREATE TABLE `productos_resenas`')
        ->toContain('CREATE TABLE `perfil_campos`')
        ->toContain('CREATE TABLE `roles_perfil_campos`')
        ->toContain('CREATE TABLE `usuarios_perfil_campos`')
        ->toContain('CREATE TABLE `password_reset_tokens`')
        ->toContain('CREATE TABLE `cuentas_por_pagar`')
        ->toContain('CREATE TABLE `precios_mayoristas`')
        ->toContain('ADD COLUMN IF NOT EXISTS vence_en date DEFAULT NULL')
        ->toContain('`cantidad_devuelta` decimal(18,6)')
        ->toContain('`cliente_invitado_nombre` varchar(160)')
        ->toContain('ADD COLUMN IF NOT EXISTS canal varchar(30) DEFAULT NULL')
        ->toContain('ADD COLUMN IF NOT EXISTS observaciones varchar(500) DEFAULT NULL')
        ->toContain('sede_unicidad bigint(20) UNSIGNED GENERATED ALWAYS')
        ->toContain('categoria_padre_id int(10) UNSIGNED DEFAULT NULL')
        ->toContain('CHECK (valoracion BETWEEN 1 AND 5)');
});

it('keeps the SQL updater non-destructive and safe to reexecute', function (): void {
    $update = file_get_contents(base_path('database/schema/actualizar_bd_cell.sql'));

    expect($update)->toBeString()
        ->toContain('ADD COLUMN IF NOT EXISTS vence_en date')
        ->toContain('ADD COLUMN IF NOT EXISTS cantidad_devuelta')
        ->toContain('ADD COLUMN IF NOT EXISTS canal varchar(30)')
        ->toContain('ADD COLUMN IF NOT EXISTS cliente_invitado_nombre')
        ->toContain('CREATE TABLE IF NOT EXISTS password_reset_tokens')
        ->toContain('CREATE TABLE IF NOT EXISTS precios_mayoristas')
        ->toContain('CREATE TABLE IF NOT EXISTS perfil_campos')
        ->toContain('configuraciones_sistema_scope_unique')
        ->toContain('un_productos_favoritos_producto_usuario')
        ->toContain('cf_productos_favoritos_producto')
        ->toContain('cf_productos_favoritos_usuario')
        ->toContain('un_productos_resenas_producto_usuario')
        ->toContain('cf_productos_resenas_producto')
        ->toContain('cf_productos_resenas_usuario')
        ->toContain('favoritos_duplicados')
        ->toContain('resenas_duplicadas')
        ->not->toMatch('/\b(?:DROP\s+DATABASE|DROP\s+TABLE|TRUNCATE)\b/i');
});
