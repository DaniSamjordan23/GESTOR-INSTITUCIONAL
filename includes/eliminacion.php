<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Eliminaciones con confirmación escrita.
 * ---------------------------------------------------------------------------
 * Antes el sistema BLOQUEABA cualquier borrado que arrastrara documentos. Ahora
 * sí se puede borrar, pero a cambio hay que atravesar tres puertas:
 *
 *   1. "¿Seguro?"
 *   2. El detalle exacto de lo que se va a perder (contado en la base de datos,
 *      no estimado).
 *   3. Escribir el nombre exacto de lo que se elimina.
 *
 * El tercer paso es el que de verdad protege: obliga a leer el nombre y a
 * teclearlo, así que un clic de más no puede borrar una rama entera.
 *
 * IMPORTANTE: el paso 3 se valida AQUÍ, en el servidor. La ventana de
 * confirmación del navegador es una comodidad, no la protección: si alguien
 * desactiva JavaScript o envía el formulario a mano, el borrado se rechaza
 * igual porque falta el texto correcto.
 */

/* =========================================================
   RESUMEN DE LO QUE SE VA A ELIMINAR
   ========================================================= */

/**
 * Contar todo lo que cuelga de una entidad antes de borrarla.
 *
 * @param string $entidad 'proceso' | 'subdireccion' | 'departamento' | 'par'
 * @param int    $id      ID de la entidad.
 * @return array|null Con claves: nombre, etiqueta, contexto, impacto (array de
 *                    líneas legibles), total_documentos.
 */
function gi_resumen_eliminacion($entidad, $id) {
    global $wpdb;

    $id = intval($id);
    if ($id <= 0) {
        return null;
    }

    $t_sub = gi_tabla('subdirecciones');
    $t_dep = gi_tabla('departamentos');
    $t_td  = gi_tabla('tipo_departamento');

    switch ($entidad) {

        case 'proceso':
            $proceso = gi_obtener_proceso_por_id($id);
            if (!$proceso) {
                return null;
            }

            $subs = intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $t_sub WHERE proceso_id = %d AND estado = 1",
                $id
            )));
            $deps = intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $t_dep d
                 INNER JOIN $t_sub s ON d.subdireccion_id = s.id
                 WHERE s.proceso_id = %d AND d.estado = 1 AND s.estado = 1",
                $id
            )));
            $tipos = intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $t_td td
                 INNER JOIN $t_dep d ON td.departamento_id = d.id
                 INNER JOIN $t_sub s ON d.subdireccion_id = s.id
                 WHERE s.proceso_id = %d AND td.estado = 1 AND d.estado = 1 AND s.estado = 1",
                $id
            )));
            $docs = gi_contar_documentos_de_proceso($id);

            return array(
                'nombre'            => $proceso['nombre'],
                'etiqueta'          => 'proceso',
                'articulo'          => 'el',
                'contexto'          => '',
                'impacto'           => gi_lineas_impacto(array(
                    array($subs,  'subdirección',      'subdirecciones'),
                    array($deps,  'departamento',      'departamentos'),
                    array($tipos, 'tipo asignado',     'tipos asignados'),
                    array($docs,  'documento',         'documentos'),
                )),
                'total_documentos'  => $docs,
            );

        case 'subdireccion':
            $sub = gi_obtener_subdireccion_por_id($id);
            if (!$sub) {
                return null;
            }

            $proceso = isset($sub['proceso_id']) ? gi_obtener_proceso_por_id($sub['proceso_id']) : null;

            $deps = intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $t_dep WHERE subdireccion_id = %d AND estado = 1",
                $id
            )));
            $tipos = intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $t_td td
                 INNER JOIN $t_dep d ON td.departamento_id = d.id
                 WHERE d.subdireccion_id = %d AND td.estado = 1 AND d.estado = 1",
                $id
            )));
            $docs = gi_contar_documentos_de_subdireccion($id);

            return array(
                'nombre'           => $sub['nombre'],
                'etiqueta'         => 'subdirección',
                'articulo'         => 'la',
                'contexto'         => $proceso ? 'del proceso ' . $proceso['nombre'] : '',
                'impacto'          => gi_lineas_impacto(array(
                    array($deps,  'departamento',  'departamentos'),
                    array($tipos, 'tipo asignado', 'tipos asignados'),
                    array($docs,  'documento',     'documentos'),
                )),
                'total_documentos' => $docs,
            );

        case 'departamento':
            $dep = gi_obtener_departamento_por_id($id);
            if (!$dep) {
                return null;
            }

            $sub = isset($dep['subdireccion_id']) ? gi_obtener_subdireccion_por_id($dep['subdireccion_id']) : null;
            $proceso = ($sub && isset($sub['proceso_id'])) ? gi_obtener_proceso_por_id($sub['proceso_id']) : null;

            $tipos = intval($wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $t_td WHERE departamento_id = %d AND estado = 1",
                $id
            )));
            $docs = gi_contar_documentos_de_departamento($id);

            $contexto = array();
            if ($sub) {
                $contexto[] = 'de la subdirección ' . $sub['nombre'];
            }
            if ($proceso) {
                $contexto[] = 'del proceso ' . $proceso['nombre'];
            }

            return array(
                'nombre'           => $dep['nombre'],
                'etiqueta'         => 'departamento',
                'articulo'         => 'el',
                'contexto'         => implode(', ', $contexto),
                'impacto'          => gi_lineas_impacto(array(
                    array($tipos, 'tipo de documento asignado', 'tipos de documento asignados'),
                    array($docs,  'documento',                  'documentos'),
                )),
                'total_documentos' => $docs,
            );

        case 'tipo_catalogo':
            $tipo = gi_obtener_tipo_documento_por_id($id);
            if (!$tipo) {
                return null;
            }
            // Solo se llega a borrar si está libre (sin documentos ni
            // asignaciones), así que no arrastra nada.
            return array(
                'nombre'           => $tipo['nombre'],
                'etiqueta'         => 'tipo de documento',
                'articulo'         => 'el',
                'contexto'         => 'del catálogo',
                'impacto'          => array(),
                'total_documentos' => 0,
                'nota'             => 'Solo se elimina del catálogo. No afecta a ningún documento ni departamento porque no está en uso.',
            );

        case 'par':
            $par = gi_obtener_par_tipo_departamento($id);
            if (!$par) {
                return null;
            }

            $dep = gi_obtener_departamento_por_id($par['departamento_id']);
            $sub = ($dep && isset($dep['subdireccion_id'])) ? gi_obtener_subdireccion_por_id($dep['subdireccion_id']) : null;
            $proceso = ($sub && isset($sub['proceso_id'])) ? gi_obtener_proceso_por_id($sub['proceso_id']) : null;

            $docs = gi_contar_documentos_de_par($id);

            $contexto = array();
            if ($dep) {
                $contexto[] = 'del departamento ' . $dep['nombre'] . ' (' . $dep['sigla'] . ')';
            }
            if ($sub) {
                $contexto[] = 'de la subdirección ' . $sub['nombre'];
            }
            if ($proceso) {
                $contexto[] = 'del proceso ' . $proceso['nombre'];
            }

            return array(
                'nombre'           => $par['nombre_tipo'],
                'etiqueta'         => 'tipo de documento',
                'articulo'         => 'el',
                'contexto'         => implode(', ', $contexto),
                'impacto'          => gi_lineas_impacto(array(
                    array($docs, 'documento', 'documentos'),
                )),
                'total_documentos' => $docs,
                // Solo se quita el tipo de ESTE departamento; el tipo sigue en
                // el catálogo y en los demás departamentos que lo tengan.
                'nota'             => 'El tipo seguirá existiendo en el catálogo y en los demás departamentos que lo tengan asignado.',
            );
    }

    return null;
}

/**
 * Convertir pares (cantidad, singular, plural) en líneas legibles,
 * descartando lo que esté en cero.
 */
function gi_lineas_impacto($items) {
    $lineas = array();
    foreach ($items as $item) {
        $n = intval($item[0]);
        if ($n <= 0) {
            continue;
        }
        $lineas[] = $n . ' ' . ($n === 1 ? $item[1] : $item[2]);
    }
    return $lineas;
}

/**
 * Frase corta con todo lo que se perderá, para el aviso y para el diálogo.
 */
function gi_texto_impacto($resumen) {
    if (empty($resumen['impacto'])) {
        return 'No arrastra ningún elemento: está vacío.';
    }
    return 'Se eliminarán también: ' . implode(', ', $resumen['impacto']) . '.';
}

/* =========================================================
   VALIDACIÓN DE LA CONFIRMACIÓN ESCRITA
   ========================================================= */

/**
 * Comprobar que la persona escribió el nombre exacto.
 *
 * Solo se recortan los espacios de los extremos, porque son invisibles y sería
 * injusto exigirlos. Todo lo demás debe coincidir, mayúsculas incluidas: de eso
 * se trata la última puerta.
 *
 * @return true|string  true si coincide; si no, el mensaje de error.
 */
function gi_validar_confirmacion_escrita($nombre_esperado, $campo = 'gi_confirmacion_texto') {
    $escrito = isset($_POST[$campo]) ? trim(wp_unslash($_POST[$campo])) : '';
    $esperado = trim((string) $nombre_esperado);

    if ($escrito === '') {
        return 'Para eliminar, escribe el nombre exacto en la casilla de confirmación. '
            . 'Si no ves la casilla, activa JavaScript en el navegador.';
    }

    if ($escrito !== $esperado) {
        return 'El texto escrito no coincide con <strong>' . esc_html($esperado) . '</strong>. '
            . 'No se eliminó nada.';
    }

    return true;
}

/**
 * Atributos HTML para enganchar un formulario a la cadena de confirmación.
 *
 * Centralizado aquí para que las cuatro pantallas (proceso, subdirección,
 * departamento y tipo) se comporten igual sin repetir el mismo bloque.
 */
function gi_atributos_confirmacion($entidad, $id, $clases_extra = '') {
    $resumen = gi_resumen_eliminacion($entidad, $id);
    if (!$resumen) {
        return '';
    }

    $articulo = isset($resumen['articulo']) ? $resumen['articulo'] : 'el';
    $entidad_legible = $articulo . ' ' . $resumen['etiqueta'] . ' "' . $resumen['nombre'] . '"';

    $clases = trim('gi-form-confirmar ' . $clases_extra);

    $atributos = array(
        'class'                   => $clases,
        'data-gi-confirmaciones'  => '3',
        'data-gi-accion'          => 'eliminar',
        'data-gi-entidad'         => $entidad_legible,
        'data-gi-etiqueta'        => $resumen['etiqueta'],
        'data-gi-articulo'        => $articulo,
        'data-gi-nombre'          => $resumen['nombre'],
        'data-gi-contexto'        => $resumen['contexto'],
        // La lista viaja separada por barras, no como frase: parsear prosa
        // en el navegador se rompe en cuanto el texto cambia.
        'data-gi-impacto'         => implode('|', $resumen['impacto']),
        'data-gi-nota'            => isset($resumen['nota']) ? $resumen['nota'] : '',
        // Presencia de este atributo = el último paso pide escribir el nombre.
        'data-gi-escribir'        => $resumen['nombre'],
    );

    $salida = '';
    foreach ($atributos as $clave => $valor) {
        $salida .= ' ' . $clave . '="' . esc_attr($valor) . '"';
    }
    return $salida;
}

/**
 * Atributos de confirmación para EDITAR/ACTUALIZAR el nombre de algo.
 *
 * Mismo patrón que al eliminar, pero adaptado a la edición: dos confirmaciones
 * y, en la última, hay que escribir el nombre ACTUAL (el que la entidad tiene
 * antes de guardar) para demostrar que se sabe qué se está modificando.
 *
 * @param string $etiqueta      'proceso', 'subdirección', etc. (para los textos)
 * @param string $articulo      'el' o 'la'
 * @param string $nombre_actual Nombre vigente que habrá que teclear.
 * @param string $contexto      Texto opcional ("del proceso X").
 */
function gi_atributos_confirmacion_editar($etiqueta, $articulo, $nombre_actual, $contexto = '') {
    $nombre_actual = (string) $nombre_actual;
    if ($nombre_actual === '') {
        // Sin nombre actual (no debería pasar al editar), no forzamos el paso.
        return ' class="gi-form-confirmar" data-gi-confirmaciones="2" data-gi-accion="actualizar"';
    }

    $entidad_legible = $articulo . ' ' . $etiqueta . ' "' . $nombre_actual . '"';

    $atributos = array(
        'class'                   => 'gi-form-confirmar',
        'data-gi-confirmaciones'  => '2',
        'data-gi-accion'          => 'actualizar',
        'data-gi-entidad'         => $entidad_legible,
        'data-gi-etiqueta'        => $etiqueta,
        'data-gi-articulo'        => $articulo,
        'data-gi-nombre'          => $nombre_actual,
        'data-gi-contexto'        => $contexto,
        'data-gi-impacto'         => '',
        'data-gi-nota'            => 'Escribe el nombre actual para confirmar que quieres modificar este registro.',
        // El último paso pide teclear el nombre ACTUAL.
        'data-gi-escribir'        => $nombre_actual,
    );

    $salida = '';
    foreach ($atributos as $clave => $valor) {
        $salida .= ' ' . $clave . '="' . esc_attr($valor) . '"';
    }
    return $salida;
}
