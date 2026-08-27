<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Repositorio de Departamentos / servicios (nivel 3). Cuelgan de subdirección.
 * La sigla es obligatoria y única entre departamentos activos.
 */

/**
 * Todos los departamentos activos, con subdirección y proceso.
 */
function gi_obtener_departamentos() {
    global $wpdb;
    $t_dep = gi_tabla('departamentos');
    $t_sub = gi_tabla('subdirecciones');
    $t_proc = gi_tabla('procesos');
    return $wpdb->get_results(
        "SELECT d.id, d.subdireccion_id, d.nombre, d.sigla, d.descripcion, d.estado, d.fecha_creacion,
                s.nombre AS nombre_subdireccion, s.proceso_id,
                p.nombre AS nombre_proceso
         FROM $t_dep d
         INNER JOIN $t_sub s ON d.subdireccion_id = s.id
         INNER JOIN $t_proc p ON s.proceso_id = p.id
         WHERE d.estado = 1 AND s.estado = 1 AND p.estado = 1
         ORDER BY d.nombre ASC",
        ARRAY_A
    );
}

/**
 * Departamentos de una subdirección concreta.
 */
function gi_obtener_departamentos_por_subdireccion($subdireccion_id) {
    global $wpdb;
    $subdireccion_id = intval($subdireccion_id);
    if ($subdireccion_id <= 0) {
        return array();
    }
    $t_dep = gi_tabla('departamentos');
    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, subdireccion_id, nombre, sigla, descripcion
             FROM $t_dep WHERE subdireccion_id = %d AND estado = 1 ORDER BY nombre ASC",
            $subdireccion_id
        ),
        ARRAY_A
    );
}

/**
 * Un departamento activo por ID.
 */
function gi_obtener_departamento_por_id($departamento_id) {
    global $wpdb;
    $departamento_id = intval($departamento_id);
    if ($departamento_id <= 0) {
        return null;
    }
    $t_dep = gi_tabla('departamentos');
    $t_sub = gi_tabla('subdirecciones');
    $t_proc = gi_tabla('procesos');
    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT d.id, d.subdireccion_id, d.nombre, d.sigla, d.descripcion, d.estado, d.fecha_creacion,
                    s.nombre AS nombre_subdireccion, s.proceso_id,
                    p.nombre AS nombre_proceso
             FROM $t_dep d
             INNER JOIN $t_sub s ON d.subdireccion_id = s.id
             INNER JOIN $t_proc p ON s.proceso_id = p.id
             WHERE d.id = %d AND d.estado = 1 AND s.estado = 1 AND p.estado = 1",
            $departamento_id
        ),
        ARRAY_A
    );
}

/**
 * ¿Existe ya un departamento con esa sigla? (única global entre activos)
 */
function gi_existe_sigla_departamento($sigla, $excluir_id = 0) {
    global $wpdb;
    $t_dep = gi_tabla('departamentos');
    $sigla = gi_normalizar_sigla($sigla);
    $excluir_id = intval($excluir_id);
    if ($sigla === '') {
        return false;
    }
    $total = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $t_dep
             WHERE UPPER(sigla) = %s AND estado = 1 AND id != %d",
            $sigla,
            $excluir_id
        )
    );
    return intval($total) > 0;
}

/**
 * ¿Existe un departamento con ese nombre dentro de la MISMA subdirección?
 *
 * Aquí la regla sí es por subdirección: dos subdirecciones distintas pueden
 * tener cada una su propio "Almacén" sin que sea un error. Devuelve el
 * registro que choca o null.
 */
function gi_existe_departamento_en_subdireccion($subdireccion_id, $nombre, $excluir_id = 0) {
    global $wpdb;

    $subdireccion_id = intval($subdireccion_id);
    $objetivo = gi_normalizar_nombre($nombre);
    if ($subdireccion_id <= 0 || $objetivo === '') {
        return null;
    }

    $t_dep = gi_tabla('departamentos');
    $filas = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, nombre, sigla FROM $t_dep WHERE subdireccion_id = %d AND estado = 1",
            $subdireccion_id
        ),
        ARRAY_A
    );
    $excluir_id = intval($excluir_id);

    foreach ($filas as $fila) {
        if (intval($fila['id']) === $excluir_id) {
            continue;
        }
        if (gi_normalizar_nombre($fila['nombre']) === $objetivo) {
            return $fila;
        }
    }

    return null;
}

/**
 * Crear departamento.
 */
function gi_crear_departamento($subdireccion_id, $nombre, $sigla, $descripcion = '') {
    global $wpdb;
    $subdireccion_id = intval($subdireccion_id);
    $nombre = gi_sanitizar_texto($nombre);
    $sigla = gi_normalizar_sigla($sigla);
    $descripcion = gi_sanitizar_descripcion($descripcion);
    if ($subdireccion_id <= 0 || $nombre === '' || $sigla === '') {
        return false;
    }
    $t_dep = gi_tabla('departamentos');
    $ok = $wpdb->insert(
        $t_dep,
        array(
            'subdireccion_id' => $subdireccion_id,
            'nombre' => $nombre,
            'sigla' => $sigla,
            'descripcion' => $descripcion,
            'estado' => 1,
            'fecha_creacion' => current_time('mysql'),
        ),
        array('%d', '%s', '%s', '%s', '%d', '%s')
    );
    return $ok === false ? false : intval($wpdb->insert_id);
}

/**
 * Actualizar departamento.
 */
function gi_actualizar_departamento($departamento_id, $subdireccion_id, $nombre, $sigla, $descripcion = '') {
    global $wpdb;
    $departamento_id = intval($departamento_id);
    $subdireccion_id = intval($subdireccion_id);
    $nombre = gi_sanitizar_texto($nombre);
    $sigla = gi_normalizar_sigla($sigla);
    $descripcion = gi_sanitizar_descripcion($descripcion);
    if ($departamento_id <= 0 || $subdireccion_id <= 0 || $nombre === '' || $sigla === '') {
        return false;
    }
    $t_dep = gi_tabla('departamentos');
    $ok = $wpdb->update(
        $t_dep,
        array('subdireccion_id' => $subdireccion_id, 'nombre' => $nombre, 'sigla' => $sigla, 'descripcion' => $descripcion),
        array('id' => $departamento_id, 'estado' => 1),
        array('%d', '%s', '%s', '%s'),
        array('%d', '%d')
    );
    return $ok !== false;
}

/**
 * Eliminar departamento (lógico). Cascada a pares y documentos.
 */
function gi_eliminar_departamento($departamento_id) {
    global $wpdb;
    $departamento_id = intval($departamento_id);
    if ($departamento_id <= 0) {
        return false;
    }

    $t_dep = gi_tabla('departamentos');
    $t_td  = gi_tabla('tipo_departamento');
    $t_doc = gi_tabla('documentos');

    $td_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t_td WHERE departamento_id = %d AND estado = 1", $departamento_id));

    if (!empty($td_ids)) {
        $m_td = implode(',', array_fill(0, count($td_ids), '%d'));
        $wpdb->query($wpdb->prepare("UPDATE $t_doc SET estado = 0 WHERE tipo_departamento_id IN ($m_td)", $td_ids));
        $wpdb->query($wpdb->prepare("UPDATE $t_td SET estado = 0 WHERE id IN ($m_td)", $td_ids));
    }

    $ok = $wpdb->update($t_dep, array('estado' => 0), array('id' => $departamento_id), array('%d'), array('%d'));
    return $ok !== false;
}
