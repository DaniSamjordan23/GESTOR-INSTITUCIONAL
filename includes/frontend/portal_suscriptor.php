<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Portal del suscriptor.
 * ---------------------------------------------------------------------------
 * Shortcode: [gestor_institucional_usuario]
 *
 * Dos vistas dentro de una sola página:
 *
 *   INICIO      Saludo + rejilla de tarjetas de acceso (estilo Moodle).
 *   DOCUMENTOS  El árbol documental completo, en solo lectura, con botón
 *               para volver al inicio.
 *
 * El árbol se dibuja con gi_render_estructura_documental(), la misma función
 * que usan el portal y la pestaña "Organización" del panel. Así las tres
 * pantallas no se pueden desincronizar.
 *
 * PERSONALIZACIÓN (en wp-config.php):
 *
 *   define('GI_LOGO_INSTITUCIONAL', 'https://tusitio/wp-content/uploads/logo.png');
 *   define('GI_ICONO_CALIDAD', 'https://tusitio/wp-content/uploads/icono.svg');
 *
 * Si no defines nada, se usa el logo del sitio (Apariencia → Personalizar) y,
 * a falta de eso, un recuadro vacío reservado para el logo.
 */

/**
 * Registrar CSS y JS del portal del suscriptor.
 */
function gi_registrar_assets_suscriptor() {
    wp_register_style(
        'gi-suscriptor-css',
        GI_PLUGIN_URL . 'assets/css/suscriptor.css',
        array(),
        gi_version_archivo('assets/css/suscriptor.css')
    );
    wp_register_script(
        'gi-suscriptor-js',
        GI_PLUGIN_URL . 'assets/js/suscriptor.js',
        array(),
        gi_version_archivo('assets/js/suscriptor.js'),
        true
    );
}
add_action('wp_enqueue_scripts', 'gi_registrar_assets_suscriptor');

/**
 * Logo institucional. Devuelve HTML ya escapado.
 *
 * Orden: constante GI_LOGO_INSTITUCIONAL → logo del sitio → hueco reservado.
 */
function gi_logo_institucional() {
    if (defined('GI_LOGO_INSTITUCIONAL') && GI_LOGO_INSTITUCIONAL) {
        $interior = '<img class="gi-sus-logo-img" src="' . esc_url(GI_LOGO_INSTITUCIONAL) . '" '
            . 'alt="' . esc_attr(get_bloginfo('name')) . '">';
        return '<span class="gi-sus-logo">' . $interior . '</span>';
    }

    $logo_wp = function_exists('get_custom_logo') ? get_custom_logo() : '';
    if (!empty($logo_wp)) {
        return '<span class="gi-sus-logo"><span class="gi-sus-logo-wp">' . $logo_wp . '</span></span>';
    }

    // Hueco reservado: se ve intencional, no roto.
    return '<span class="gi-sus-logo">'
        . '<span class="gi-sus-logo-hueco" role="img" aria-label="Espacio reservado para el logo institucional">'
        . '<span>Logo</span></span></span>';
}

/**
 * Icono de la tarjeta de documentos. Devuelve HTML ya escapado.
 */
function gi_icono_calidad() {
    if (defined('GI_ICONO_CALIDAD') && GI_ICONO_CALIDAD) {
        return '<img class="gi-sus-tarjeta-icono-img" src="' . esc_url(GI_ICONO_CALIDAD) . '" alt="">';
    }

    // Documento con visto bueno: el sello de "calidad" del propio contenido.
    return '<svg class="gi-sus-tarjeta-icono-svg" viewBox="0 0 48 48" fill="none" '
        . 'stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" '
        . 'aria-hidden="true" focusable="false">'
        . '<path d="M28 5H13a4 4 0 0 0-4 4v30a4 4 0 0 0 4 4h22a4 4 0 0 0 4-4V16z"/>'
        . '<path d="M28 5v11h11"/>'
        . '<path d="M17 27l5 5 10-10"/>'
        . '</svg>';
}

/**
 * Tarjetas del inicio.
 *
 * Hoy solo hay una, "Documentos de Calidad". La rejilla está pensada para
 * crecer: se pueden añadir más accesos (incluso a sistemas externos) sin tocar
 * el plugin, con el filtro 'gi_tarjetas_suscriptor'. Ejemplo:
 *
 *   add_filter('gi_tarjetas_suscriptor', function ($tarjetas) {
 *       $tarjetas[] = array(
 *           'id'          => 'intranet',
 *           'titulo'      => 'Intranet',
 *           'descripcion' => 'Portal interno del personal.',
 *           'meta'        => '',
 *           'icono'       => '',
 *           'tipo'        => 'enlace',
 *           'url'         => 'https://intranet.ejemplo.hn',
 *       );
 *       return $tarjetas;
 *   });
 *
 * @param array $arbol Árbol documental ya cargado.
 * @return array
 */
function gi_tarjetas_suscriptor($arbol) {
    $tarjetas = array(
        array(
            'id'      => 'documentos-calidad',
            'titulo'  => 'Documentos de Calidad',
            'icono'   => gi_icono_calidad(),
            'tipo'    => 'vista',
            'destino' => 'documentos',
        ),
    );

    return (array) apply_filters('gi_tarjetas_suscriptor', $tarjetas, $arbol);
}

/**
 * Pintar una tarjeta de la rejilla.
 */
function gi_render_tarjeta_suscriptor($tarjeta) {
    $titulo      = isset($tarjeta['titulo']) ? $tarjeta['titulo'] : '';
    $descripcion = isset($tarjeta['descripcion']) ? $tarjeta['descripcion'] : '';
    $meta        = isset($tarjeta['meta']) ? $tarjeta['meta'] : '';
    $icono       = isset($tarjeta['icono']) && $tarjeta['icono'] !== '' ? $tarjeta['icono'] : gi_icono_calidad();
    $tipo        = isset($tarjeta['tipo']) ? $tarjeta['tipo'] : 'vista';

    ob_start();

    $cuerpo = '<span class="gi-sus-tarjeta-icono">' . $icono . '</span>'
        . '<span class="gi-sus-tarjeta-titulo">' . esc_html($titulo) . '</span>'
        . ($descripcion !== '' ? '<span class="gi-sus-tarjeta-desc">' . esc_html($descripcion) . '</span>' : '')
        . ($meta !== '' ? '<span class="gi-sus-tarjeta-meta">' . esc_html($meta) . '</span>' : '');

    if ($tipo === 'enlace' && !empty($tarjeta['url'])) {
        printf(
            '<a class="gi-sus-tarjeta" href="%s">%s</a>',
            esc_url($tarjeta['url']),
            $cuerpo
        );
    } else {
        $destino = isset($tarjeta['destino']) ? $tarjeta['destino'] : 'documentos';
        printf(
            '<button type="button" class="gi-sus-tarjeta" data-gi-ir="%s">%s</button>',
            esc_attr($destino),
            $cuerpo
        );
    }

    return ob_get_clean();
}

/**
 * Render del shortcode [gestor_institucional_usuario].
 */
function gi_render_portal_suscriptor($atts) {
    $atts = shortcode_atts(
        array(
            'titulo'    => 'Gestión Documental',
            'subtitulo' => 'Seleccione el sistema al que desea acceder.',
        ),
        $atts,
        'gestor_institucional_usuario'
    );

    wp_enqueue_style('gi-suscriptor-css');
    wp_enqueue_script('gi-suscriptor-js');

    // El árbol trae los estilos y el comportamiento del portal (cards,
    // modales, acordeón y visor de PDF).
    wp_enqueue_style('gi-front-css');
    wp_enqueue_script('gi-front-js');

    // ---- Puerta de sesión -------------------------------------------------
    if (!is_user_logged_in()) {
        $url_actual = home_url(
            add_query_arg(
                array(),
                isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : ''
            )
        );

        ob_start();
        ?>
        <div class="gi-suscriptor">
            <div class="gi-sus-panel gi-sus-puerta-caja">
                <span class="gi-sus-puerta-logo"><?php echo gi_logo_institucional(); ?></span>
                <h1><?php echo esc_html($atts['titulo']); ?></h1>
                <p>Inicie sesión para consultar los documentos institucionales.</p>
                <a class="gi-sus-boton-primario" href="<?php echo esc_url(wp_login_url($url_actual)); ?>">
                    Iniciar sesión
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // ---- Datos ------------------------------------------------------------
    $usuario = wp_get_current_user();
    $nombre  = '';
    if ($usuario instanceof WP_User) {
        $nombre = $usuario->first_name !== '' ? $usuario->first_name : $usuario->display_name;
    }

    // Inicial para el avatar de la banda superior.
    $inicial = '';
    if ($nombre !== '') {
        $inicial = function_exists('mb_substr')
            ? mb_strtoupper(mb_substr($nombre, 0, 1, 'UTF-8'), 'UTF-8')
            : strtoupper(substr($nombre, 0, 1));
    }

    $arbol    = gi_obtener_arbol_documental();
    $tarjetas = gi_tarjetas_suscriptor($arbol);

    // Permite entrar directo a los documentos con ?gi_vista=documentos
    $vista_inicial = (isset($_GET['gi_vista']) && $_GET['gi_vista'] === 'documentos') ? 'documentos' : 'inicio';

    ob_start();
    ?>
    <div class="gi-suscriptor" data-gi-suscriptor data-gi-vista-inicial="<?php echo esc_attr($vista_inicial); ?>">
      <div class="gi-sus-panel">

        <header class="gi-sus-barra">
            <div class="gi-sus-marca">
                <?php echo gi_logo_institucional(); ?>
                <span class="gi-sus-marca-texto">
                    <strong><?php echo esc_html(get_bloginfo('name')); ?></strong>
                    <small><?php echo esc_html($atts['titulo']); ?></small>
                </span>
            </div>

            <div class="gi-sus-sesion">
                <span class="gi-sus-sesion-nombre">
                    <span class="gi-sus-avatar" aria-hidden="true"><?php echo esc_html($inicial); ?></span>
                    <?php echo esc_html($usuario->display_name); ?>
                </span>
                <a class="gi-sus-salir" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">
                    Cerrar sesión
                </a>
            </div>
        </header>

        <div class="gi-sus-cuerpo">

        <!-- ============ VISTA: INICIO ============ -->
        <section class="gi-sus-vista" data-gi-panel="inicio"
                 <?php echo $vista_inicial === 'inicio' ? '' : 'hidden'; ?>>

            <div class="gi-sus-bienvenida">
                <h1 class="gi-sus-saludo">
                    Hola, <span class="gi-sus-saludo-nombre"><?php echo esc_html($nombre); ?></span>
                </h1>
                <p class="gi-sus-bienvenida-sub"><?php echo esc_html($atts['subtitulo']); ?></p>
            </div>

            <div class="gi-sus-grid">
                <?php foreach ($tarjetas as $tarjeta) : ?>
                    <?php echo gi_render_tarjeta_suscriptor($tarjeta); ?>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ============ VISTA: DOCUMENTOS ============ -->
        <section class="gi-sus-vista" data-gi-panel="documentos"
                 <?php echo $vista_inicial === 'documentos' ? '' : 'hidden'; ?>>

            <div class="gi-sus-encabezado-vista">
                <button type="button" class="gi-sus-volver" data-gi-volver>
                    <span class="gi-sus-volver-flecha" aria-hidden="true">&larr;</span>
                    Volver al inicio
                </button>
                <div class="gi-sus-encabezado-textos">
                    <h1>Documentos de Calidad</h1>
                    <p>Consulte y descargue los documentos vigentes de cada departamento.</p>
                </div>
            </div>

            <?php echo gi_render_estructura_documental($arbol); ?>
        </section>

        </div><!-- .gi-sus-cuerpo -->
      </div><!-- .gi-sus-panel -->
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('gestor_institucional_usuario', 'gi_render_portal_suscriptor');
