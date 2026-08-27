<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Árbol jerárquico completo para el portal público.
 *
 * Devuelve la estructura anidada:
 *   Proceso → Subdirección → Departamento → Tipo (asignado) → Documentos
 *
 * Se arma con pocas consultas (una por nivel) y luego se anida en PHP, en vez
 * de consultar dentro de bucles, para que el portal cargue rápido.
 */
function gi_obtener_arbol_documental() {
    global $wpdb;

    $t_proc = gi_tabla('procesos');
    $t_sub  = gi_tabla('subdirecciones');
    $t_dep  = gi_tabla('departamentos');
    $t_tipo = gi_tabla('tipos_documento');
    $t_td   = gi_tabla('tipo_departamento');
    $t_doc  = gi_tabla('documentos');

    $procesos = $wpdb->get_results(
        "SELECT id, nombre, descripcion FROM $t_proc WHERE estado = 1 ORDER BY nombre ASC",
        ARRAY_A
    );
    if (empty($procesos)) {
        return array();
    }

    $subdirecciones = $wpdb->get_results(
        "SELECT id, proceso_id, nombre FROM $t_sub WHERE estado = 1 ORDER BY nombre ASC",
        ARRAY_A
    );

    $departamentos = $wpdb->get_results(
        "SELECT id, subdireccion_id, nombre, sigla FROM $t_dep WHERE estado = 1 ORDER BY nombre ASC",
        ARRAY_A
    );

    // Pares tipo-departamento activos, con el nombre y sigla del tipo.
    $pares = $wpdb->get_results(
        "SELECT td.id AS par_id, td.departamento_id, td.tipo_documento_id, t.nombre AS nombre_tipo, t.sigla AS sigla_tipo
         FROM $t_td td
         INNER JOIN $t_tipo t ON td.tipo_documento_id = t.id
         WHERE td.estado = 1 AND t.estado = 1
         ORDER BY t.nombre ASC",
        ARRAY_A
    );

    $documentos = $wpdb->get_results(
        "SELECT id, tipo_departamento_id, codigo, correlativo, nombre, version,
                archivo_nombre_original, archivo_nombre_guardado, archivo_extension,
                archivo_tamano, fecha_creacion, fecha_actualizacion
         FROM $t_doc
         WHERE estado = 1
         ORDER BY correlativo ASC",
        ARRAY_A
    );

    // Indexar documentos por par.
    $docs_por_par = array();
    foreach ($documentos as $doc) {
        $docs_por_par[intval($doc['tipo_departamento_id'])][] = $doc;
    }

    // Indexar pares (tipos) por departamento, con sus documentos.
    $tipos_por_dep = array();
    foreach ($pares as $par) {
        $par_id = intval($par['par_id']);
        $par['documentos'] = isset($docs_por_par[$par_id]) ? $docs_por_par[$par_id] : array();
        $par['total_documentos'] = count($par['documentos']);
        $tipos_por_dep[intval($par['departamento_id'])][] = $par;
    }

    // Indexar departamentos por subdirección.
    $deps_por_sub = array();
    foreach ($departamentos as $dep) {
        $dep_id = intval($dep['id']);
        $dep['tipos'] = isset($tipos_por_dep[$dep_id]) ? $tipos_por_dep[$dep_id] : array();
        $total = 0;
        foreach ($dep['tipos'] as $t) {
            $total += $t['total_documentos'];
        }
        $dep['total_documentos'] = $total;
        $deps_por_sub[intval($dep['subdireccion_id'])][] = $dep;
    }

    // Indexar subdirecciones por proceso.
    $subs_por_proc = array();
    foreach ($subdirecciones as $sub) {
        $sub_id = intval($sub['id']);
        $sub['departamentos'] = isset($deps_por_sub[$sub_id]) ? $deps_por_sub[$sub_id] : array();
        $total = 0;
        foreach ($sub['departamentos'] as $d) {
            $total += $d['total_documentos'];
        }
        $sub['total_documentos'] = $total;
        $subs_por_proc[intval($sub['proceso_id'])][] = $sub;
    }

    // Anidar en los procesos.
    $arbol = array();
    foreach ($procesos as $proc) {
        $proc_id = intval($proc['id']);
        $proc['subdirecciones'] = isset($subs_por_proc[$proc_id]) ? $subs_por_proc[$proc_id] : array();
        $total = 0;
        foreach ($proc['subdirecciones'] as $s) {
            $total += $s['total_documentos'];
        }
        $proc['total_documentos'] = $total;
        $arbol[] = $proc;
    }

    return $arbol;
}

/**
 * URL pública del archivo vigente de un documento.
 */
/**
 * Enlace del archivo vigente de un documento.
 *
 * IMPORTANTE: ya no es una URL pública de /uploads/. Apunta al portero que
 * comprueba la sesión antes de entregar el archivo (ver includes/descargas.php).
 *
 * @param array  $documento Fila del documento.
 * @param string $modo      'ver' (visor de PDF) o 'descargar'.
 */
function gi_url_archivo_documento($documento, $modo = 'descargar') {
    if (empty($documento['archivo_nombre_guardado']) || empty($documento['id'])) {
        return '';
    }
    return gi_url_entrega(intval($documento['id']), $modo);
}
