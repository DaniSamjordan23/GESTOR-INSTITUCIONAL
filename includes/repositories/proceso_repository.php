<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Repositorio de Procesos (nivel 1).
 */

/**
 * Todos los procesos activos.
 */
function gi_obtener_procesos() {
    global $wpdb;
    $t = gi_tabla('procesos');
    return $wpdb->get_results(
        "SELECT id, nombre, descripcion, estado, fecha_creacion
         FROM $t WHERE estado = 1 ORDER BY nombre ASC",
        ARRAY_A
    );
}

/**
 * Un proceso activo por ID.
 */
function gi_obtener_proceso_por_id($proceso_id) {
    global $wpdb;
    $proceso_id = intval($proceso_id);
    if ($proceso_id <= 0) {
        return null;
    }
    $t = gi_tabla('procesos');
    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id, nombre, descripcion, estado, fecha_creacion
             FROM $t WHERE id = %d AND estado = 1",
            $proceso_id
        ),
        ARRAY_A
    );
}

/**
 * ¿Existe un proceso activo con ese nombre?
 *
 * Devuelve el registro que choca (array con id y nombre) o null. Así el
 * controlador puede decir exactamente con cuál se repite.
 */
function gi_existe_proceso($nombre, $excluir_id = 0) {
    global $wpdb;

    $objetivo = gi_normalizar_nombre($nombre);
    if ($objetivo === '') {
        return null;
    }

    $t = gi_tabla('procesos');
    $filas = $wpdb->get_results("SELECT id, nombre FROM $t WHERE estado = 1", ARRAY_A);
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
 * Crear proceso. Devuelve ID o false.
 */
function gi_crear_proceso($nombre, $descripcion = '') {
    global $wpdb;
    $nombre = gi_sanitizar_texto($nombre);
    $descripcion = gi_sanitizar_descripcion($descripcion);
    if ($nombre === '') {
        return false;
    }
    $t = gi_tabla('procesos');
    $ok = $wpdb->insert(
        $t,
        array(
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'estado' => 1,
            'fecha_creacion' => current_time('mysql'),
        ),
        array('%s', '%s', '%d', '%s')
    );
    return $ok === false ? false : intval($wpdb->insert_id);
}

/**
 * Actualizar proceso.
 */
function gi_actualizar_proceso($proceso_id, $nombre, $descripcion = '') {
    global $wpdb;
    $proceso_id = intval($proceso_id);
    $nombre = gi_sanitizar_texto($nombre);
    $descripcion = gi_sanitizar_descripcion($descripcion);
    if ($proceso_id <= 0 || $nombre === '') {
        return false;
    }
    $t = gi_tabla('procesos');
    $ok = $wpdb->update(
        $t,
        array('nombre' => $nombre, 'descripcion' => $descripcion),
        array('id' => $proceso_id, 'estado' => 1),
        array('%s', '%s'),
        array('%d', '%d')
    );
    return $ok !== false;
}

/**
 * Eliminar proceso (lógico). Desactiva en cascada subdirecciones,
 * departamentos, asignaciones y documentos que dependan de él.
 */
function gi_eliminar_proceso($proceso_id) {
    global $wpdb;
    $proceso_id = intval($proceso_id);
    if ($proceso_id <= 0) {
        return false;
    }

    $t_proc = gi_tabla('procesos');
    $t_sub  = gi_tabla('subdirecciones');
    $t_dep  = gi_tabla('departamentos');
    $t_td   = gi_tabla('tipo_departamento');
    $t_doc  = gi_tabla('documentos');

    // Subdirecciones del proceso.
    $sub_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t_sub WHERE proceso_id = %d AND estado = 1", $proceso_id));

    if (!empty($sub_ids)) {
        $m_sub = implode(',', array_fill(0, count($sub_ids), '%d'));

        // Departamentos de esas subdirecciones.
        $dep_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t_dep WHERE subdireccion_id IN ($m_sub) AND estado = 1", $sub_ids));

        if (!empty($dep_ids)) {
            $m_dep = implode(',', array_fill(0, count($dep_ids), '%d'));

            // Pares tipo-departamento de esos departamentos.
            $td_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t_td WHERE departamento_id IN ($m_dep) AND estado = 1", $dep_ids));

            if (!empty($td_ids)) {
                $m_td = implode(',', array_fill(0, count($td_ids), '%d'));
                // Documentos de esos pares.
                $wpdb->query($wpdb->prepare("UPDATE $t_doc SET estado = 0 WHERE tipo_departamento_id IN ($m_td)", $td_ids));
                // Los pares.
                $wpdb->query($wpdb->prepare("UPDATE $t_td SET estado = 0 WHERE id IN ($m_td)", $td_ids));
            }

            $wpdb->query($wpdb->prepare("UPDATE $t_dep SET estado = 0 WHERE id IN ($m_dep)", $dep_ids));
        }

        $wpdb->query($wpdb->prepare("UPDATE $t_sub SET estado = 0 WHERE id IN ($m_sub)", $sub_ids));
    }

    $ok = $wpdb->update($t_proc, array('estado' => 0), array('id' => $proceso_id), array('%d'), array('%d'));
    return $ok !== false;
}
