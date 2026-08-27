<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Portero de descargas.
 * ---------------------------------------------------------------------------
 * ESTE ES EL ÚNICO CAMINO por el que se puede llegar al archivo de un documento.
 *
 * Antes los PDF vivían en una URL pública de /uploads/ y el enlace apuntaba
 * directo al archivo: cualquiera con ese enlace lo descargaba, incluso sin
 * sesión, y bastaba reenviarlo por correo para sacarlo del sistema.
 *
 * Ahora la carpeta está bloqueada (.htaccess) y el enlace ya no es el archivo,
 * sino una petición al plugin: /?gi_documento=15&gi_modo=ver|descargar.
 * El plugin la atiende, comprueba la sesión y solo entonces lee el archivo del
 * disco y lo envía. Sin sesión, no entrega nada.
 *
 * La comprobación se hace AQUÍ, en el servidor. No depende de ocultar botones
 * ni de JavaScript: aunque alguien arme el enlace a mano, si no hay sesión el
 * archivo se niega.
 */

/**
 * Construir el enlace de entrega de un documento.
 *
 * @param int    $documento_id ID del documento.
 * @param string $modo         'ver' (abre en el visor) o 'descargar'.
 */
function gi_url_entrega($documento_id, $modo = 'descargar') {
    $documento_id = intval($documento_id);
    if ($documento_id <= 0) {
        return '';
    }
    $modo = ($modo === 'ver') ? 'ver' : 'descargar';

    $url = add_query_arg(
        array(
            'gi_documento' => $documento_id,
            'gi_modo'      => $modo,
        ),
        home_url('/')
    );

    // Un enlace relativo conserva siempre el mismo host con el que el usuario
    // abrió el portal (por ejemplo, con o sin www). Esto evita perder la cookie
    // de sesión por una discrepancia entre home_url y la URL visible.
    return wp_make_link_relative($url);
}

/**
 * ¿El usuario actual puede ver este documento?
 * ---------------------------------------------------------------------------
 * PUNTO ÚNICO DE DECISIÓN. Tanto el listado como la entrega del archivo
 * preguntan aquí, así que nunca pueden desincronizarse (que se vea en pantalla
 * algo que no se puede descargar, o al revés).
 *
 * Regla actual: basta con haber iniciado sesión.
 *
 * Cuando quieras que cada usuario vea solo los documentos de su área, este es
 * el único sitio que hay que tocar (o el filtro de abajo). Por ejemplo:
 *   - leer el departamento asignado al usuario (get_user_meta),
 *   - compararlo con el departamento del documento.
 *
 * @param array $documento Fila del documento.
 * @return bool
 */
function gi_usuario_puede_ver_documento($documento) {
    if (!is_user_logged_in()) {
        return false;
    }
    return (bool) apply_filters('gi_puede_ver_documento', true, $documento, wp_get_current_user());
}

/**
 * Interceptar la petición de un archivo y servirlo si procede.
 */
function gi_atender_peticion_archivo() {
    if (!isset($_GET['gi_documento'])) {
        return;
    }

    $documento_id = intval($_GET['gi_documento']);
    if ($documento_id <= 0) {
        gi_descarga_error(400, 'Documento no válido.');
    }

    $modo = (isset($_GET['gi_modo']) && $_GET['gi_modo'] === 'ver') ? 'ver' : 'descargar';

    // 1) Sesión. Sin sesión no se entrega nada: al login y de vuelta.
    if (!is_user_logged_in()) {
        wp_safe_redirect(wp_login_url(gi_url_entrega($documento_id, $modo)));
        exit;
    }

    // 2) El documento debe existir y estar activo.
    $documento = gi_obtener_documento_por_id($documento_id);
    if (!$documento) {
        gi_descarga_error(404, 'El documento no existe o fue dado de baja.');
    }

    // 3) Permiso sobre ESTE documento.
    if (!gi_usuario_puede_ver_documento($documento)) {
        gi_descarga_error(403, 'No tienes permiso para acceder a este documento.');
    }

    // 4) El archivo debe existir y estar dentro de la carpeta del plugin.
    //    Esto evita que una ruta manipulada sirva un archivo de otro lugar.
    $ruta = isset($documento['archivo_ruta']) ? $documento['archivo_ruta'] : '';
    if ($ruta === '' || !gi_ruta_esta_en_subidas($ruta) || !file_exists($ruta)) {
        gi_descarga_error(404, 'Este documento no tiene un archivo disponible.');
    }

    $extension = isset($documento['archivo_extension']) ? strtolower($documento['archivo_extension']) : '';

    // Solo el PDF se muestra dentro del navegador. Todo lo demás se descarga:
    // abrir un HTML/SVG en línea desde nuestro dominio permitiría ejecutar
    // scripts con la sesión del usuario.
    $en_linea = ($modo === 'ver' && gi_extension_es_visualizable($extension));

    gi_enviar_archivo($ruta, $documento, $en_linea);
}
add_action('template_redirect', 'gi_atender_peticion_archivo');

/**
 * Enviar el archivo al navegador con las cabeceras correctas.
 */
function gi_enviar_archivo($ruta, $documento, $en_linea) {
    // Nombre legible para la descarga: código + nombre original.
    $nombre_descarga = !empty($documento['archivo_nombre_original'])
        ? $documento['archivo_nombre_original']
        : 'documento';
    if (!empty($documento['codigo'])) {
        $nombre_descarga = $documento['codigo'] . ' - ' . $nombre_descarga;
    }
    $nombre_descarga = str_replace(array('"', "\r", "\n"), '', $nombre_descarga);

    $tipo = !empty($documento['archivo_tipo']) ? $documento['archivo_tipo'] : 'application/octet-stream';
    if (!$en_linea) {
        // Para lo que no se visualiza, no anunciamos un tipo que el navegador
        // pudiera intentar interpretar.
        $tipo = 'application/octet-stream';
    }

    $disposicion = $en_linea ? 'inline' : 'attachment';

    // Limpiar cualquier salida previa para no corromper el archivo.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    nocache_headers();
    header('Content-Type: ' . $tipo);
    header(
        'Content-Disposition: ' . $disposicion . '; '
        . 'filename="' . rawurlencode($nombre_descarga) . '"; '
        . "filename*=UTF-8''" . rawurlencode($nombre_descarga)
    );
    header('Content-Length: ' . filesize($ruta));
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: no-referrer');

    if (function_exists('set_time_limit')) {
        @set_time_limit(0);
    }

    readfile($ruta);
    exit;
}

/**
 * Cortar la petición con un código HTTP y un mensaje legible.
 */
function gi_descarga_error($codigo, $mensaje) {
    status_header($codigo);
    nocache_headers();
    wp_die(
        esc_html($mensaje),
        esc_html__('Acceso no permitido', 'gestor-institucional'),
        array('response' => $codigo, 'back_link' => true)
    );
}
