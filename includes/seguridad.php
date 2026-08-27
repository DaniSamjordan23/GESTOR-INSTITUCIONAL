<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Separación de roles: usuarios "solo portal" (suscriptores).
 * ---------------------------------------------------------------------------
 * Objetivo: que un suscriptor entre, aterrice en SU página y no vea ni pueda
 * entrar a nada de wp-admin. Ni el escritorio, ni la barra superior, ni el
 * panel del gestor.
 *
 * La página del gestor ya estaba protegida por capacidad (`manage_options`),
 * así que un suscriptor nunca pudo abrirla. Lo que se añade aquí es cerrar
 * wp-admin ENTERO para él y mandarlo siempre a su página.
 *
 * CÓMO INDICAR LA PÁGINA DEL SUSCRIPTOR
 * Cuando la crees, añade su ID en wp-config.php:
 *
 *     define('GI_PAGINA_SUSCRIPTOR', 42);   // 42 = ID de la página
 *
 * Si no defines nada, se usa automáticamente la página que contenga el
 * shortcode [gestor_institucional], y si tampoco existe, la portada del sitio.
 */

/**
 * Roles que solo pueden usar el portal (nunca wp-admin).
 * Ampliable con el filtro 'gi_roles_solo_portal'.
 */
function gi_roles_solo_portal() {
    return (array) apply_filters('gi_roles_solo_portal', array('subscriber'));
}

/**
 * ¿Este usuario es "solo portal"?
 *
 * Doble seguro: quien pueda administrar el sitio NUNCA se considera solo
 * portal, aunque además tenga el rol de suscriptor. Así es imposible que te
 * dejes fuera de tu propio panel por accidente.
 */
function gi_usuario_es_solo_portal($usuario = null) {
    if ($usuario === null) {
        $usuario = wp_get_current_user();
    }
    if (!($usuario instanceof WP_User) || !$usuario->exists()) {
        return false;
    }
    // Ni administradores ni colaboradores son "solo portal": ellos gestionan.
    if (user_can($usuario, 'manage_options') || user_can($usuario, 'edit_posts')
        || user_can($usuario, 'gi_gestionar')) {
        return false;
    }

    $roles = array_intersect(gi_roles_solo_portal(), (array) $usuario->roles);
    return !empty($roles);
}

/**
 * URL de la página donde debe aterrizar el suscriptor.
 */
function gi_url_pagina_suscriptor() {
    // 1) Constante explícita en wp-config.php (ID de página o URL completa).
    if (defined('GI_PAGINA_SUSCRIPTOR') && GI_PAGINA_SUSCRIPTOR) {
        $valor = GI_PAGINA_SUSCRIPTOR;
        if (is_numeric($valor)) {
            $enlace = get_permalink(intval($valor));
            if ($enlace) {
                return $enlace;
            }
        } elseif (filter_var($valor, FILTER_VALIDATE_URL)) {
            return $valor;
        }
    }

    // 2) La página del suscriptor [gestor_institucional_usuario].
    $pagina = gi_encontrar_pagina_suscriptor();
    if (!$pagina) {
        // 3) Si aún no existe, la del portal [gestor_institucional].
        $pagina = gi_encontrar_pagina_portal();
    }
    if ($pagina) {
        $enlace = get_permalink($pagina);
        if ($enlace) {
            return $enlace;
        }
    }

    // 4) Último recurso: la portada.
    return home_url('/');
}

/**
 * Ocultar la barra de administración a los usuarios solo portal.
 */
function gi_ocultar_barra_admin($mostrar) {
    if (gi_usuario_es_solo_portal()) {
        return false;
    }
    return $mostrar;
}
add_filter('show_admin_bar', 'gi_ocultar_barra_admin');

/**
 * Cerrar wp-admin a los usuarios solo portal.
 *
 * Importante: admin-ajax.php y admin-post.php se dejan pasar. Viven dentro de
 * /wp-admin/ pero los usa el frontend (WordPress, temas y plugins) y bloquearlos
 * rompería funcionalidad del sitio para el suscriptor.
 */
function gi_bloquear_wp_admin() {
    if (wp_doing_ajax() || wp_doing_cron()) {
        return;
    }

    $script = isset($_SERVER['PHP_SELF']) ? basename(wp_unslash($_SERVER['PHP_SELF'])) : '';
    if (in_array($script, array('admin-ajax.php', 'admin-post.php'), true)) {
        return;
    }

    if (!gi_usuario_es_solo_portal()) {
        return;
    }

    wp_safe_redirect(gi_url_pagina_suscriptor());
    exit;
}
add_action('admin_init', 'gi_bloquear_wp_admin', 1);

/**
 * Tras iniciar sesión, enviar al suscriptor a su página.
 *
 * Se respeta el destino que ya traía la petición (por ejemplo, si venía de
 * pedir un documento y se le pidió iniciar sesión), siempre que sea del propio
 * sitio y no apunte a wp-admin.
 */
function gi_redirigir_tras_login($destino, $destino_pedido, $usuario) {
    if (!($usuario instanceof WP_User)) {
        return $destino;
    }
    if (!gi_usuario_es_solo_portal($usuario)) {
        return $destino;
    }

    if (!empty($destino_pedido)) {
        $ruta = wp_parse_url($destino_pedido, PHP_URL_PATH);
        if ($ruta === null || strpos($ruta, '/wp-admin') === false) {
            return $destino_pedido;
        }
    }

    return gi_url_pagina_suscriptor();
}
add_filter('login_redirect', 'gi_redirigir_tras_login', 10, 3);
