<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Repositorio de Tipos de documento (catálogo reutilizable) y de su relación
 * N:N con departamentos (tabla puente gi_tipo_departamento).
 *
 * La sigla del tipo es propia y fija: "Manual" = M en todos los departamentos.
 */

/* =========================================================
   CATÁLOGO DE TIPOS
   ========================================================= */

/**
 * Todos los tipos de documento activos.
 */
function gi_obtener_tipos_documento() {
    global $wpdb;
    $t = gi_tabla('tipos_documento');
    return $wpdb->get_results(
        "SELECT id, nombre, sigla, descripcion, estado, fecha_creacion
         FROM $t WHERE estado = 1 ORDER BY nombre ASC",
        ARRAY_A
    );
}

/**
 * Un tipo activo por ID.
 */
function gi_obtener_tipo_documento_por_id($tipo_id) {
    global $wpdb;
    $tipo_id = intval($tipo_id);
    if ($tipo_id <= 0) {
        return null;
    }
    $t = gi_tabla('tipos_documento');
    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id, nombre, sigla, descripcion, estado, fecha_creacion
             FROM $t WHERE id = %d AND estado = 1",
            $tipo_id
        ),
        ARRAY_A
    );
}

/**
 * ¿Existe un tipo con esa sigla? (única en el catálogo, entre activos)
 */
function gi_existe_sigla_tipo($sigla, $excluir_id = 0) {
    global $wpdb;
    $t = gi_tabla('tipos_documento');
    $sigla = gi_normalizar_sigla($sigla);
    $excluir_id = intval($excluir_id);
    if ($sigla === '') {
        return false;
    }
    $total = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $t WHERE UPPER(sigla) = %s AND estado = 1 AND id != %d",
            $sigla,
            $excluir_id
        )
    );
    return intval($total) > 0;
}

/**
 * ¿Existe un tipo con ese nombre? (nombre único en el catálogo)
 */
function gi_existe_nombre_tipo($nombre, $excluir_id = 0) {
    global $wpdb;
    $t = gi_tabla('tipos_documento');
    $nombre = gi_sanitizar_texto($nombre);
    $excluir_id = intval($excluir_id);
    if ($nombre === '') {
        return false;
    }
    $total = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $t WHERE LOWER(nombre) = LOWER(%s) AND estado = 1 AND id != %d",
            $nombre,
            $excluir_id
        )
    );
    return intval($total) > 0;
}

/**
 * Crear tipo de documento.
 */
function gi_crear_tipo_documento($nombre, $sigla, $descripcion = '') {
    global $wpdb;
    $nombre = gi_sanitizar_texto($nombre);
    $sigla = gi_normalizar_sigla($sigla);
    $descripcion = gi_sanitizar_descripcion($descripcion);
    if ($nombre === '' || $sigla === '') {
        return false;
    }
    $t = gi_tabla('tipos_documento');
    $ok = $wpdb->insert(
        $t,
        array(
            'nombre' => $nombre,
            'sigla' => $sigla,
            'descripcion' => $descripcion,
            'estado' => 1,
            'fecha_creacion' => current_time('mysql'),
        ),
        array('%s', '%s', '%s', '%d', '%s')
    );
    return $ok === false ? false : intval($wpdb->insert_id);
}

/**
 * Actualizar tipo de documento.
 */
function gi_actualizar_tipo_documento($tipo_id, $nombre, $sigla, $descripcion = '') {
    global $wpdb;
    $tipo_id = intval($tipo_id);
    $nombre = gi_sanitizar_texto($nombre);
    $sigla = gi_normalizar_sigla($sigla);
    $descripcion = gi_sanitizar_descripcion($descripcion);
    if ($tipo_id <= 0 || $nombre === '' || $sigla === '') {
        return false;
    }
    $t = gi_tabla('tipos_documento');
    $ok = $wpdb->update(
        $t,
        array('nombre' => $nombre, 'sigla' => $sigla, 'descripcion' => $descripcion),
        array('id' => $tipo_id, 'estado' => 1),
        array('%s', '%s', '%s'),
        array('%d', '%d')
    );
    return $ok !== false;
}

/**
 * Eliminar tipo (lógico). Desactiva sus asignaciones a departamentos y los
 * documentos que dependan de esas asignaciones.
 */
function gi_eliminar_tipo_documento($tipo_id) {
    global $wpdb;
    $tipo_id = intval($tipo_id);
    if ($tipo_id <= 0) {
        return false;
    }
    $t   = gi_tabla('tipos_documento');
    $t_td = gi_tabla('tipo_departamento');
    $t_doc = gi_tabla('documentos');

    $td_ids = $wpdb->get_col($wpdb->prepare("SELECT id FROM $t_td WHERE tipo_documento_id = %d AND estado = 1", $tipo_id));
    if (!empty($td_ids)) {
        $m_td = implode(',', array_fill(0, count($td_ids), '%d'));
        $wpdb->query($wpdb->prepare("UPDATE $t_doc SET estado = 0 WHERE tipo_departamento_id IN ($m_td)", $td_ids));
        $wpdb->query($wpdb->prepare("UPDATE $t_td SET estado = 0 WHERE id IN ($m_td)", $td_ids));
    }

    $ok = $wpdb->update($t, array('estado' => 0), array('id' => $tipo_id), array('%d'), array('%d'));
    return $ok !== false;
}

/* =========================================================
   RELACIÓN N:N  (tipo asignado a departamento)
   ========================================================= */

/**
 * Tipos de documento asignados a un departamento (con datos del tipo).
 */
function gi_obtener_tipos_de_departamento($departamento_id) {
    global $wpdb;
    $departamento_id = intval($departamento_id);
    if ($departamento_id <= 0) {
        return array();
    }
    $t_td = gi_tabla('tipo_departamento');
    $t = gi_tabla('tipos_documento');
    return $wpdb->get_results(
        $wpdb->prepare(
            "SELECT td.id AS tipo_departamento_id, td.tipo_documento_id, td.departamento_id,
                    t.nombre, t.sigla
             FROM $t_td td
             INNER JOIN $t t ON td.tipo_documento_id = t.id
             WHERE td.departamento_id = %d AND td.estado = 1 AND t.estado = 1
             ORDER BY t.nombre ASC",
            $departamento_id
        ),
        ARRAY_A
    );
}

/**
 * Obtener el registro puente (par) por su ID, con siglas de tipo y departamento.
 * Lo usa la generación de código del documento.
 */
function gi_obtener_par_tipo_departamento($tipo_departamento_id) {
    global $wpdb;
    $tipo_departamento_id = intval($tipo_departamento_id);
    if ($tipo_departamento_id <= 0) {
        return null;
    }
    $t_td = gi_tabla('tipo_departamento');
    $t_tipo = gi_tabla('tipos_documento');
    $t_dep = gi_tabla('departamentos');
    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT td.id, td.tipo_documento_id, td.departamento_id,
                    t.nombre AS nombre_tipo, t.sigla AS sigla_tipo,
                    d.nombre AS nombre_departamento, d.sigla AS sigla_departamento
             FROM $t_td td
             INNER JOIN $t_tipo t ON td.tipo_documento_id = t.id
             INNER JOIN $t_dep d ON td.departamento_id = d.id
             WHERE td.id = %d
             AND td.estado = 1
             AND t.estado = 1
             AND d.estado = 1",
            $tipo_departamento_id
        ),
        ARRAY_A
    );
}

/**
 * ¿Un tipo ya está asignado a un departamento? Devuelve el registro (aunque
 * esté inactivo) para poder reactivarlo, o null.
 */
function gi_buscar_asignacion($tipo_documento_id, $departamento_id) {
    global $wpdb;
    $tipo_documento_id = intval($tipo_documento_id);
    $departamento_id = intval($departamento_id);
    if ($tipo_documento_id <= 0 || $departamento_id <= 0) {
        return null;
    }
    $t_td = gi_tabla('tipo_departamento');
    return $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id, estado FROM $t_td
             WHERE tipo_documento_id = %d AND departamento_id = %d
             ORDER BY id ASC LIMIT 1",
            $tipo_documento_id,
            $departamento_id
        ),
        ARRAY_A
    );
}

/**
 * Asignar un tipo a un departamento (idempotente: si ya existe activo, no
 * duplica; si existe inactivo, lo reactiva). Devuelve el ID del par o false.
 */
function gi_asignar_tipo_a_departamento($tipo_documento_id, $departamento_id) {
    global $wpdb;
    $tipo_documento_id = intval($tipo_documento_id);
    $departamento_id = intval($departamento_id);
    if ($tipo_documento_id <= 0 || $departamento_id <= 0) {
        return false;
    }

    $existente = gi_buscar_asignacion($tipo_documento_id, $departamento_id);
    $t_td = gi_tabla('tipo_departamento');

    if ($existente) {
        if (intval($existente['estado']) === 1) {
            return intval($existente['id']); // ya estaba asignado
        }
        // reactivar
        $wpdb->update($t_td, array('estado' => 1), array('id' => intval($existente['id'])), array('%d'), array('%d'));
        return intval($existente['id']);
    }

    $ok = $wpdb->insert(
        $t_td,
        array(
            'tipo_documento_id' => $tipo_documento_id,
            'departamento_id' => $departamento_id,
            'estado' => 1,
            'fecha_creacion' => current_time('mysql'),
        ),
        array('%d', '%d', '%d', '%s')
    );
    return $ok === false ? false : intval($wpdb->insert_id);
}

/**
 * Quitar una asignación (lógico). Desactiva también los documentos de ese par.
 */
function gi_quitar_asignacion($tipo_departamento_id) {
    global $wpdb;
    $tipo_departamento_id = intval($tipo_departamento_id);
    if ($tipo_departamento_id <= 0) {
        return false;
    }
    $t_td = gi_tabla('tipo_departamento');
    $t_doc = gi_tabla('documentos');

    $wpdb->query($wpdb->prepare("UPDATE $t_doc SET estado = 0 WHERE tipo_departamento_id = %d", $tipo_departamento_id));
    $ok = $wpdb->update($t_td, array('estado' => 0), array('id' => $tipo_departamento_id), array('%d'), array('%d'));
    return $ok !== false;
}

/**
 * Tipos asignados de TODOS los departamentos, en una sola consulta.
 *
 * Evita el problema de hacer una consulta por cada fila de la tabla: con
 * muchos departamentos eso se vuelve lento. Devuelve un array indexado por
 * departamento_id.
 */
function gi_obtener_tipos_por_departamentos() {
    global $wpdb;

    $t_td = gi_tabla('tipo_departamento');
    $t = gi_tabla('tipos_documento');

    $filas = $wpdb->get_results(
        "SELECT td.id AS tipo_departamento_id, td.tipo_documento_id, td.departamento_id,
                t.nombre, t.sigla
         FROM $t_td td
         INNER JOIN $t t ON td.tipo_documento_id = t.id
         WHERE td.estado = 1 AND t.estado = 1
         ORDER BY t.nombre ASC",
        ARRAY_A
    );

    $por_departamento = array();
    foreach ($filas as $fila) {
        $por_departamento[intval($fila['departamento_id'])][] = $fila;
    }

    return $por_departamento;
}
