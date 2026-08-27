<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Encolar CSS y JS del panel de administración del Gestor Institucional.
 * Solo carga en las páginas del plugin (hook contiene 'gestor-institucional').
 */
function gi_cargar_assets_admin($hook) {
    if (strpos($hook, 'gestor-institucional') === false) {
        return;
    }

    wp_enqueue_style('gi-admin-base', GI_PLUGIN_URL . 'assets/css/admin-base.css', array(), gi_version_archivo('assets/css/admin-base.css'));
    wp_enqueue_style('gi-admin-pulido', GI_PLUGIN_URL . 'assets/css/admin-pulido.css', array('gi-admin-base'), gi_version_archivo('assets/css/admin-pulido.css'));

    // Estilos de la pantalla de bienvenida del admin (reutiliza los del suscriptor).
    wp_enqueue_style('gi-suscriptor-css', GI_PLUGIN_URL . 'assets/css/suscriptor.css', array(), gi_version_archivo('assets/css/suscriptor.css'));

    // Script del panel: pestañas, cascada dependiente y confirmaciones múltiples.
    wp_enqueue_script('gi-admin-js', GI_PLUGIN_URL . 'assets/js/admin.js', array(), gi_version_archivo('assets/js/admin.js'), true);

    // La pestaña "Organización" muestra la misma estructura del portal, así que
    // necesita sus estilos y su comportamiento (cards, modales, acordeón, visor).
    wp_enqueue_style('gi-front-css', GI_PLUGIN_URL . 'assets/css/frontend.css', array(), gi_version_archivo('assets/css/frontend.css'));
    wp_enqueue_script('gi-front-js', GI_PLUGIN_URL . 'assets/js/frontend.js', array(), gi_version_archivo('assets/js/frontend.js'), true);
}
add_action('admin_enqueue_scripts', 'gi_cargar_assets_admin');
