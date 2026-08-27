<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Normalizar una sigla: mayúsculas, sin acentos, solo letras y números.
 * "gc" y "GC" quedan iguales; "C.M." → "CM".
 */
function gi_normalizar_sigla($sigla) {
    $sigla = trim((string) $sigla);
    if ($sigla === '') {
        return '';
    }
    if (function_exists('remove_accents')) {
        $sigla = remove_accents($sigla);
    }
    $sigla = strtoupper($sigla);
    $sigla = preg_replace('/[^A-Z0-9]/', '', $sigla);
    return $sigla;
}

/**
 * Sanitizar texto de una línea (nombres).
 */
function gi_sanitizar_texto($valor) {
    return trim(sanitize_text_field((string) $valor));
}

/**
 * Sanitizar texto multilínea (descripciones).
 */
function gi_sanitizar_descripcion($valor) {
    return trim(sanitize_textarea_field((string) $valor));
}

/**
 * ¿El usuario actual puede administrar el gestor?
 * Por ahora, capacidad estándar de administración.
 */
function gi_usuario_puede_administrar() {
    // La puerta del plugin es la capacidad propia gi_gestionar, que tienen el
    // administrador y el colaborador. Se acepta también manage_options como
    // salvaguarda: así un administrador entra SIEMPRE por su condición de
    // admin, aunque por cualquier motivo aún no se le haya concedido la
    // capacidad nueva. Nunca puede quedarse fuera de su propio panel.
    return current_user_can('gi_gestionar') || current_user_can('manage_options');
}

/**
 * Mostrar un aviso en el panel.
 *
 * Acepta: array('tipo' => 'error|success|warning|info', 'mensaje' => '...',
 *               'titulo' => '(opcional)')
 */
function gi_mostrar_aviso($aviso) {
    if (!$aviso || empty($aviso['mensaje'])) {
        return;
    }

    $tipo = isset($aviso['tipo']) ? $aviso['tipo'] : 'info';
    $titulos = array(
        'error'   => 'No se pudo guardar',
        'success' => 'Listo',
        'warning' => 'Atención',
        'info'    => 'Información',
    );
    $iconos = array(
        'error'   => '!',
        'success' => '&#10003;',
        'warning' => '!',
        'info'    => 'i',
    );

    $titulo = !empty($aviso['titulo'])
        ? $aviso['titulo']
        : (isset($titulos[$tipo]) ? $titulos[$tipo] : 'Información');
    $icono = isset($iconos[$tipo]) ? $iconos[$tipo] : 'i';

    // Los avisos de éxito e información se ocultan solos tras unos segundos.
    // Los de error y atención se quedan hasta que el usuario los cierre, para
    // que un mensaje importante no desaparezca antes de leerlo.
    $auto = in_array($tipo, array('success', 'info'), true) ? '5000' : '0';

    printf(
        '<div class="gi-aviso gi-aviso-%1$s" role="alert" data-gi-aviso data-gi-autocierre="%5$s">
            <span class="gi-aviso-icono" aria-hidden="true">%2$s</span>
            <div class="gi-aviso-texto">
                <strong class="gi-aviso-titulo">%3$s</strong>
                <p class="gi-aviso-mensaje">%4$s</p>
            </div>
            <button type="button" class="gi-aviso-cerrar" aria-label="Cerrar aviso">&times;</button>
        </div>',
        esc_attr($tipo),
        $icono,
        esc_html($titulo),
        wp_kses($aviso['mensaje'], array('strong' => array(), 'em' => array(), 'code' => array())),
        esc_attr($auto)
    );
}

/**
 * Buscar la página publicada que contiene un shortcode dado.
 * Devuelve el ID de la página o 0.
 */
function gi_encontrar_pagina_por_shortcode($shortcode) {
    $paginas = get_posts(array(
        'post_type'        => 'page',
        'post_status'      => 'publish',
        'numberposts'      => 20,
        's'                => $shortcode,
        'fields'           => 'ids',
        'suppress_filters' => false,
    ));

    foreach ($paginas as $id) {
        $contenido = get_post_field('post_content', $id);
        if (has_shortcode($contenido, $shortcode)) {
            return intval($id);
        }
    }

    return 0;
}

/**
 * Página del portal público [gestor_institucional].
 */
function gi_encontrar_pagina_portal() {
    return gi_encontrar_pagina_por_shortcode('gestor_institucional');
}

/**
 * Página de usuario con tarjetas de acceso [gestor_institucional_usuario].
 */
function gi_encontrar_pagina_suscriptor() {
    return gi_encontrar_pagina_por_shortcode('gestor_institucional_usuario');
}

/**
 * Iconos en SVG en línea.
 *
 * Se usan SVG y no una fuente de iconos (como Dashicons) a propósito: estas
 * vistas se muestran tanto en el panel como en el frontend público, y en el
 * frontend las fuentes del admin no están disponibles. Así se ven igual en los
 * dos sitios sin cargar nada extra.
 */
function gi_icono($nombre, $tamano = 18) {
    $t = intval($tamano);
    $attr = 'width="' . $t . '" height="' . $t . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"';

    switch ($nombre) {
        case 'ojo':
            return '<svg ' . $attr . '><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';

        case 'descargar':
            return '<svg ' . $attr . '><path d="M12 3v12"/><path d="m7 12 5 5 5-5"/><path d="M4 21h16"/></svg>';

        case 'editar':
            return '<svg ' . $attr . '><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>';

        case 'mas':
            return '<svg ' . $attr . '><path d="M12 5v14"/><path d="M5 12h14"/></svg>';

        case 'subir':
            return '<svg ' . $attr . '><path d="M12 21V9"/><path d="m7 14 5-5 5 5"/><path d="M4 3h16"/></svg>';

        case 'cerrar':
            return '<svg ' . $attr . '><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

        case 'refrescar':
            return '<svg ' . $attr . '><path d="M23 4v6h-6"/><path d="M1 20v-6h6"/>'
                . '<path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10"/><path d="M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>';

        case 'papelera':
            return '<svg ' . $attr . '><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/>'
                . '<path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>';

        case 'archivo':
            return '<svg ' . $attr . '><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/></svg>';
    }

    return '';
}

/**
 * Clase CSS del distintivo según la extensión, para colorearlo por formato.
 */
function gi_clase_extension($extension) {
    switch (strtolower(trim($extension))) {
        case 'pdf': return 'gi-ext-pdf';
        case 'doc':
        case 'docx': return 'gi-ext-word';
        case 'xls':
        case 'xlsx': return 'gi-ext-excel';
        case 'ppt':
        case 'pptx': return 'gi-ext-ppt';
        case 'drawio': return 'gi-ext-drawio';
    }
    return 'gi-ext-otro';
}

/**
 * Versión de un archivo de assets, basada en su fecha de modificación.
 *
 * Sin esto, WordPress sirve siempre "archivo.css?ver=1.0.0" y el navegador se
 * queda con la copia que guardó la primera vez: los cambios en CSS y
 * JavaScript no llegan al usuario aunque el plugin sí se haya actualizado.
 * Usando la fecha del archivo, la dirección cambia sola en cada modificación.
 */
function gi_version_archivo($ruta_relativa) {
    $ruta = GI_PLUGIN_DIR . ltrim($ruta_relativa, '/');
    if (file_exists($ruta)) {
        return GI_VERSION . '.' . filemtime($ruta);
    }
    return GI_VERSION;
}

/**
 * Tamaño de archivo en forma legible (por ejemplo "2,4 MB").
 */
function gi_formato_tamano($bytes) {
    $bytes = intval($bytes);
    if ($bytes <= 0) {
        return '';
    }
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format_i18n($bytes / 1024, 0) . ' KB';
    }
    return number_format_i18n($bytes / 1048576, 1) . ' MB';
}

/**
 * Fecha corta y legible a partir de un DATETIME de la base de datos.
 */
function gi_formato_fecha($fecha) {
    if (empty($fecha) || $fecha === '0000-00-00 00:00:00') {
        return '';
    }
    $marca = strtotime($fecha);
    if (!$marca) {
        return '';
    }
    return date_i18n('d/m/Y', $marca);
}

/**
 * Normalizar un nombre para comparar duplicados.
 *
 * Deja fuera las diferencias que una persona NO consideraría un nombre
 * distinto: mayúsculas, acentos, y espacios de más (al principio, al final o
 * repetidos en medio).
 *
 *   "  Dirección   GENERAL " y "direccion general"  ->  "direccion general"
 *
 * Se hace en PHP a propósito: si se dejara a la base de datos, el resultado
 * dependería de su configuración de cotejamiento (collation), que cambia entre
 * instalaciones. Así el comportamiento es siempre el mismo.
 */
function gi_normalizar_nombre($texto) {
    $texto = trim((string) $texto);
    if ($texto === '') {
        return '';
    }
    if (function_exists('remove_accents')) {
        $texto = remove_accents($texto);
    }
    $texto = function_exists('mb_strtolower') ? mb_strtolower($texto, 'UTF-8') : strtolower($texto);
    $texto = preg_replace('/\s+/u', ' ', $texto);
    return trim($texto);
}

/**
 * Botón "Limpiar": devuelve una pestaña a su estado inicial.
 *
 * Dos comportamientos según la pestaña:
 *
 *  - Pestañas simples (Procesos, Departamentos, Catálogo): el reseteo es
 *    ligero (salir del modo edición y vaciar el formulario). Se hace al
 *    INSTANTE con JavaScript, sin recargar, y de paso se limpia la URL para
 *    que un refresco posterior no reviva el estado. Lleva data-gi-limpiar.
 *
 *  - Documentos: la pantalla tiene una cascada encadenada (proceso →
 *    subdirección → departamento → tipo → lista → subida). Limpiar eso a mano
 *    es frágil, así que se recarga la vista desde el servidor: infalible.
 *    Es un enlace normal (sin data-gi-limpiar).
 *
 * @param string $tab_param  Parámetro que abre la pestaña ('ir_documentos',
 *                           'ir_asignaciones', 'ir_tipos') o '' por defecto.
 * @param string $texto      Texto del botón.
 * @param bool   $instantaneo true = limpiar con JS sin recargar (pestañas
 *                           simples); false = recargar (Documentos).
 */
function gi_boton_limpiar($tab_param = '', $texto = 'Limpiar', $instantaneo = true) {
    $url = admin_url('admin.php?page=gestor-institucional');
    if ($tab_param !== '') {
        $url .= '&' . $tab_param . '=1';
    }
    $attr_limpiar = $instantaneo ? ' data-gi-limpiar="1"' : '';
    return '<a href="' . esc_url($url) . '" class="gi-btn-limpiar"' . $attr_limpiar
        . ' title="Dejar esta ventana como al inicio">'
        . gi_icono('refrescar', 15) . ' ' . esc_html($texto) . '</a>';
}
