<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Repositorio de Subdirecciones (nivel 2). Cuelgan de un proceso.
 */

/**
 * Todas las subdirecciones activas, con su proceso.
 */
function gi_obtener_subdirecciones() {
    global $wpdb;
    $t_sub = gi_tabla('subdirecciones');
    $t_proc = gi_tabla('procesos');
    return $wpdb->get_results(
        "SELECT s.id, s.proceso_id, s.nombre, s.descripcion, s.estado, s.fecha_creacion,
                p.nombre AS nombre_proceso
         FROM $t_sub s
         INNER JOIN $t_proc p ON s.proceso_id = p.id
         WHERE s.estado = 1 AND p.estado = 1
         ORDER BY s.nombre ASC",
        ARRAY_A
    );
}

/**
 * Subdirecciones de un proceso concreto.
 */
function gi_obtener_subdirecciones_por_proceso($proceso_id) {
    global $wpdb;
    $proceso_id = intval($proceso_id);
    if ($proceso_id <= 0) {
        return array();
    }
    $t_sub = gi_tabla('subdirecciones');
    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT id, proceso_id, nombre, descripcion
             FROM $t_sub WHERE proceso_id = %d AND estado = 1 ORDER BY nombre ASC",
            $proceso_id
        ),
        ARRAY_A
    );
}

/**
 * Una subdirección activa por ID.
 */
function gi_obtener_subdireccion_por_id($subdireccion_id) {
    global $wpdb;
    $subdireccion_id = intval($subdireccion_id);
    if ($subdireccion_id <= 0) {
        return null;
    }
    $t_sub = gi_tabla('subdirecciones');
    $t_proc = gi_tabla('procesos');
    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT s.id, s.proceso_id, s.nombre, s.descripcion, s.estado, s.fecha_creacion,
                    p.nombre AS nombre_proceso
             FROM $t_sub s
             INNER JOIN $t_proc p ON s.proceso_id = p.id
             WHERE s.id = %d AND s.estado = 1 AND p.estado = 1",
            $subdireccion_id
        ),
        ARRAY_A
    );
}

/**
 * ¿Existe ya una subdirección con ese nombre?
 *
 * La comprobación es GLOBAL: no puede repetirse el nombre aunque sea en otro
 * proceso, porque tener dos "Dirección General" en la institución confunde a
 * quien consulta. Devuelve el registro que choca (con su proceso) o null.
 */
function gi_existe_subdireccion_en_proceso($proceso_id, $nombre, $excluir_id = 0) {
    global $wpdb;

    $objetivo = gi_normalizar_nombre($nombre);
    if ($objetivo === '') {
        return null;
    }

    $t_sub = gi_tabla('subdirecciones');
    $t_proc = gi_tabla('procesos');
    $filas = $wpdb->get_results(
        "SELECT s.id, s.nombre, s.proceso_id, p.nombre AS nombre_proceso
         FROM $t_sub s
         INNER JOIN $t_proc p ON s.proceso_id = p.id
         WHERE s.estado = 1 AND p.estado = 1",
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
 * Crear subdirección.
 */
function gi_crear_subdireccion($proceso_id, $nombre, $descripcion = '') {
    global $wpdb;
    $proceso_id = intval($proceso_id);
    $nombre = gi_sanitizar_texto($nombre);
    $descripcion = gi_sanitizar_descripcion($descripcion);
    if ($proceso_id <= 0 || $nombre === '') {
        return false;
    }
    $t_sub = gi_tabla('subdirecciones');
    $ok = $wpdb->insert(
        $t_sub,
        array(
            'proceso_id' => $proceso_id,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'estado' => 1,
            'fecha_creacion' => current_time('mysql'),
        ),
        array('%d', '%s', '%s', '%d', '%s')
    );
    return $ok === false ? false : intval($wpdb->insert_id);
}

/**
 * Actualizar subdirección.
 */
function gi_actualizar_subdireccion($subdireccion_id, $proceso_id, $nombre, $descripcion = '') {
    global $wpdb;
    $subdireccion_id = intval($subdireccion_id);
    $proceso_id = intval($proceso_id);
    $nombre = gi_sanitizar_texto($nombre);
    $descripcion = gi_sanitizar_descripcion($descripcion);
    if ($subdireccion_id <= 0 || $proceso_id <= 0 || $nombre === '') {
        return false;
    }
    $t_sub = gi_tabla('subdirecciones');
    $ok = $wpdb->update(
        $t_sub,
        array('proceso_id' => $proceso_id, 'nombre' => $nombre, 'descripcion' => $descripcion),
        array('id' => $subdireccion_id, 'estado' => 1),
        array('%d', '%s', '%s'),
        array('%d', '%d')
    );
    return $ok !== false;
}

/**
 * Eliminar subdirección (lógico). Cascada a departamentos, pares y documentos.
 */
function gi_eliminar_subdireccion($subdireccion_id) {
    global $wpdb;
    $subdireccion_id = intval($subdireccion_id);
    if ($subdireccion_id <= 0) {
        return false;
    }

    $t_sub = gi_tabla('subdirecciones');
    $t_dep = gi_tabla('departamentos');
    $t_td  = gi_tabla('tipo_departamento');
    $t_doc = gi_tabla('documentos');

    $dep_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t_dep WHERE subdireccion_id = %d AND estado = 1", $subdireccion_id));

    if (!empty($dep_ids)) {
        $m_dep = implode(',', array_fill(0, count($dep_ids), '%d'));
        $td_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t_td WHERE departamento_id IN ($m_dep) AND estado = 1", $dep_ids));

        if (!empty($td_ids)) {
            $m_td = implode(',', array_fill(0, count($td_ids), '%d'));
            $wpdb->query($wpdb->prepare("UPDATE $t_doc SET estado = 0 WHERE tipo_departamento_id IN ($m_td)", $td_ids));
            $wpdb->query($wpdb->prepare("UPDATE $t_td SET estado = 0 WHERE id IN ($m_td)", $td_ids));
        }

        $wpdb->query($wpdb->prepare("UPDATE $t_dep SET estado = 0 WHERE id IN ($m_dep)", $dep_ids));
    }

    $ok = $wpdb->update($t_sub, array('estado' => 0), array('id' => $subdireccion_id), array('%d'), array('%d'));
    return $ok !== false;
}
