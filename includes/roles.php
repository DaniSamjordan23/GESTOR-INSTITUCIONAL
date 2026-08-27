<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Rol "Colaborador del Gestor".
 * ---------------------------------------------------------------------------
 * QUÉ ES Y POR QUÉ ES SEGURO
 *
 * El colaborador usa el panel del plugin con la MISMA funcionalidad del
 * administrador (crear procesos, subir documentos, eliminar con las tres
 * confirmaciones, etc.), pero NO puede tocar nada del propio WordPress:
 * ajustes, usuarios, plugins, temas, herramientas.
 *
 * La seguridad NO viene de esconderle menús. Viene de que su rol carece de la
 * capacidad `manage_options` (y de todas las peligrosas). WordPress mismo
 * bloquea cada página nativa de administración cuando falta la capacidad — no
 * lo hace este plugin, lo hace el núcleo, que es código probado por millones de
 * sitios. Si el colaborador teclea a mano /wp-admin/users.php o
 * /wp-admin/plugins.php, WordPress le responde "no tienes permiso", porque de
 * verdad no lo tiene.
 *
 * Lo único que sí puede es el plugin, y solo porque le concedemos una capacidad
 * propia, `gi_gestionar`, que no da acceso a nada más.
 *
 * Contraste (lo que NO hacemos): darle rol de administrador y ocultarle los
 * menús con CSS. Eso sería falso — con la capacidad puesta, las URLs directas
 * seguirían funcionando. Esconder un enlace nunca es control de acceso.
 */

/**
 * Capacidad propia del plugin. Tenerla = poder gestionar el gestor documental.
 */
function gi_capacidad_gestion() {
    return 'gi_gestionar';
}

/**
 * Slug del rol de colaborador.
 */
function gi_rol_colaborador() {
    return 'gi_colaborador';
}

/**
 * Crear el rol y repartir la capacidad. Idempotente.
 *
 * - El administrador recibe `gi_gestionar` (para que siga entrando al plugin
 *   ahora que la puerta ya no es `manage_options`).
 * - El colaborador se crea con `read` + `gi_gestionar` y NADA más. Sin
 *   `manage_options`, sin `edit_posts`, sin `install_plugins`, etc.
 */
function gi_asegurar_roles_y_capacidades() {
    $cap = gi_capacidad_gestion();

    // El administrador siempre debe poder gestionar el plugin.
    $admin = get_role('administrator');
    if ($admin && !$admin->has_cap($cap)) {
        $admin->add_cap($cap);
    }

    // El rol "Colaborador" nativo de WordPress (contributor) comparte nombre
    // con el nuestro y es fácil elegirlo por error. Para que en ese caso el
    // plugin funcione igual, le damos la capacidad de gestión (y solo esa;
    // no gana ningún otro permiso).
    $contributor = get_role('contributor');
    if ($contributor && !$contributor->has_cap($cap)) {
        $contributor->add_cap($cap);
    }

    // Crear o actualizar el rol de colaborador.
    $colab = get_role(gi_rol_colaborador());
    if (!$colab) {
        add_role(
            gi_rol_colaborador(),
            'Colaborador del Gestor',
            array(
                'read'        => true,   // mínimo para iniciar sesión
                $cap          => true,   // gestionar el plugin
            )
        );
    } else {
        // Por si el rol quedó de una instalación previa sin la capacidad.
        if (!$colab->has_cap($cap)) {
            $colab->add_cap($cap);
        }
        // Asegurar que NO tenga capacidades peligrosas heredadas por error.
        foreach (array('manage_options', 'edit_posts', 'install_plugins', 'edit_themes', 'list_users', 'create_users') as $peligrosa) {
            if ($colab->has_cap($peligrosa)) {
                $colab->remove_cap($peligrosa);
            }
        }
    }
}
// Se ejecuta en cada carga admin: barato y garantiza que las capacidades
// existan aunque el plugin se haya actualizado sin reactivar.
add_action('admin_init', 'gi_asegurar_roles_y_capacidades', 1);

/**
 * ¿El usuario actual es colaborador (y no algo más alto)?
 */
function gi_usuario_es_colaborador($usuario = null) {
    if ($usuario === null) {
        $usuario = wp_get_current_user();
    }
    if (!($usuario instanceof WP_User) || !$usuario->exists()) {
        return false;
    }
    // Un administrador nunca se trata como colaborador, aunque tuviera el rol.
    if (user_can($usuario, 'manage_options')) {
        return false;
    }
    // Alguien que pueda editar entradas es un rol de contenido de WordPress
    // (autor, editor); no es nuestro colaborador documental.
    if (user_can($usuario, 'edit_others_posts') || user_can($usuario, 'publish_posts')) {
        return false;
    }

    $roles = (array) $usuario->roles;

    // Reconocemos como colaborador del gestor a:
    //  - nuestro rol propio,
    //  - quien tenga la capacidad del plugin,
    //  - y también el rol "Colaborador" nativo de WordPress (subscriber /
    //    contributor), porque su nombre se confunde con el nuestro en el
    //    desplegable y es un error de asignación muy fácil de cometer.
    return in_array(gi_rol_colaborador(), $roles, true)
        || user_can($usuario, gi_capacidad_gestion())
        || in_array('contributor', $roles, true);
}

/* =========================================================
   LIMPIEZA DEL PANEL PARA EL COLABORADOR
   Nada de esto es "seguridad": es orden. La seguridad ya la
   dio el núcleo al negarle las capacidades. Esto solo evita
   que vea escritorio, avisos y menús que no le sirven.
   ========================================================= */

/**
 * Quitar la barra superior de administración.
 */
function gi_colaborador_sin_barra($mostrar) {
    if (gi_usuario_es_colaborador()) {
        return false;
    }
    return $mostrar;
}
add_filter('show_admin_bar', 'gi_colaborador_sin_barra');

/**
 * Dejar en el menú lateral únicamente el plugin.
 *
 * WordPress ya le impediría abrir las otras páginas; esto solo las retira de la
 * vista para que el panel se vea limpio y enfocado.
 */
function gi_colaborador_menu_limpio() {
    if (!gi_usuario_es_colaborador()) {
        return;
    }

    global $menu;
    $conservar = array('gestor-institucional');

    if (is_array($menu)) {
        foreach ($menu as $pos => $item) {
            // $item[2] es el slug de la página del menú.
            $slug = isset($item[2]) ? $item[2] : '';
            if ($slug !== '' && !in_array($slug, $conservar, true)) {
                remove_menu_page($slug);
            }
        }
    }
}
add_action('admin_menu', 'gi_colaborador_menu_limpio', 999);

/**
 * Si el colaborador abre cualquier página de wp-admin que no sea el plugin,
 * llevarlo al plugin. (admin-ajax y admin-post se dejan pasar: los usa el
 * propio WordPress por detrás.)
 */
function gi_colaborador_encauzar() {
    if (wp_doing_ajax() || wp_doing_cron()) {
        return;
    }
    if (!gi_usuario_es_colaborador()) {
        return;
    }

    $script = isset($_SERVER['PHP_SELF']) ? basename(wp_unslash($_SERVER['PHP_SELF'])) : '';
    if (in_array($script, array('admin-ajax.php', 'admin-post.php'), true)) {
        return;
    }

    // ¿Ya está en la página del plugin? Entonces no hacer nada.
    $pagina_actual = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
    if ($pagina_actual === 'gestor-institucional') {
        return;
    }

    // Cualquier otra pantalla del panel (escritorio, perfil, ajustes, usuarios,
    // plugins…) se encauza al plugin. WordPress ya bloquea por capacidad las
    // páginas peligrosas; esto solo evita que el colaborador vea el escritorio.
    wp_safe_redirect(admin_url('admin.php?page=gestor-institucional'));
    exit;
}
add_action('admin_init', 'gi_colaborador_encauzar', 5);

/**
 * Tras iniciar sesión, mandar al colaborador directo al plugin.
 */
function gi_colaborador_login_redirect($destino, $destino_pedido, $usuario) {
    if (($usuario instanceof WP_User) && gi_usuario_es_colaborador($usuario)) {
        return admin_url('admin.php?page=gestor-institucional');
    }
    return $destino;
}
// Prioridad 5: antes que la del suscriptor, para que un colaborador no acabe
// tratado como suscriptor.
add_filter('login_redirect', 'gi_colaborador_login_redirect', 5, 3);

/**
 * Vaciar el escritorio del colaborador y llevarlo al plugin cuanto antes.
 *
 * Se engancha temprano en admin_init: si el colaborador cae en el escritorio
 * (index.php), lo redirige al plugin antes de que se dibuje nada. Y por si
 * alguna vez no redirige, quita también los widgets para que no vea la
 * actividad del sitio.
 */
function gi_colaborador_escritorio_limpio() {
    if (!gi_usuario_es_colaborador()) {
        return;
    }

    remove_action('welcome_panel', 'wp_welcome_panel');

    // Quitar todos los widgets del escritorio.
    add_action('wp_dashboard_setup', function () {
        global $wp_meta_boxes;
        $wp_meta_boxes['dashboard'] = array();
    }, 999);
}
add_action('admin_init', 'gi_colaborador_escritorio_limpio');
