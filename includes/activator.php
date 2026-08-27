<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Se ejecuta al activar el plugin: crea las tablas.
 */
function gi_activar_plugin() {
    gi_crear_tablas();
    // Crear el rol de colaborador y repartir la capacidad del plugin.
    gi_asegurar_roles_y_capacidades();
}

/**
 * Verificación idempotente del esquema en cada carga del admin.
 * Si la versión guardada no coincide, vuelve a correr dbDelta (que solo
 * agrega lo que falte, sin tocar datos).
 */
function gi_verificar_esquema() {
    if (get_option('gi_db_version') !== GI_VERSION) {
        gi_crear_tablas();
    }
}
