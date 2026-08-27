<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Controlador de Subdirecciones (nivel 2).
 */

function gi_procesar_crear_subdireccion() {
    if (!isset($_POST['gi_guardar_subdireccion'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    if (!isset($_POST['gi_subdireccion_nonce']) || !wp_verify_nonce($_POST['gi_subdireccion_nonce'], 'gi_guardar_subdireccion')) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }

    $proceso_id = isset($_POST['subdireccion_proceso_id']) ? intval($_POST['subdireccion_proceso_id']) : 0;
    $nombre = isset($_POST['nombre_subdireccion']) ? gi_sanitizar_texto($_POST['nombre_subdireccion']) : '';
    $descripcion = isset($_POST['descripcion_subdireccion']) ? gi_sanitizar_descripcion($_POST['descripcion_subdireccion']) : '';

    if ($proceso_id <= 0 || $nombre === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes elegir un proceso y escribir el nombre de la subdirección.');
    }
    $choque = gi_existe_subdireccion_en_proceso($proceso_id, $nombre);
    if ($choque) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Esa subdirección ya existe',
            'mensaje' => 'Ya hay una subdirección llamada <strong>' . esc_html($choque['nombre']) . '</strong>, '
                . 'dentro del proceso <strong>' . esc_html($choque['nombre_proceso']) . '</strong>. '
                . 'Los nombres de subdirección no se repiten en toda la institución.',
        );
    }
    if (!gi_crear_subdireccion($proceso_id, $nombre, $descripcion)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo guardar la subdirección.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Subdirección guardada correctamente.');
}

function gi_procesar_actualizar_subdireccion() {
    if (!isset($_POST['gi_actualizar_subdireccion'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para actualizar subdirecciones.');
    }
    $subdireccion_id = isset($_POST['subdireccion_id_editar']) ? intval($_POST['subdireccion_id_editar']) : 0;
    if ($subdireccion_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Subdirección no válida.');
    }
    if (!isset($_POST['gi_actualizar_subdireccion_nonce']) || !wp_verify_nonce($_POST['gi_actualizar_subdireccion_nonce'], 'gi_actualizar_subdireccion_' . $subdireccion_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la actualización.');
    }

    // Confirmación escrita: debe coincidir el nombre ACTUAL (validado en
    // servidor, no solo en el navegador).
    $gi_actual = gi_obtener_subdireccion_por_id($subdireccion_id);
    if (!$gi_actual) {
        return array('tipo' => 'error', 'mensaje' => 'El registro no existe o ya fue eliminado.');
    }
    $gi_ok = gi_validar_confirmacion_escrita($gi_actual['nombre']);
    if ($gi_ok !== true) {
        return array('tipo' => 'error', 'titulo' => 'Edición cancelada', 'mensaje' => $gi_ok);
    }
    // El proceso NO se puede cambiar al editar: se fuerza el original, ignorando
    // lo que llegue en el POST (defensa por si el formulario fue manipulado).
    $gi_sub_actual = gi_obtener_subdireccion_por_id($subdireccion_id);
    $proceso_id = $gi_sub_actual ? intval($gi_sub_actual['proceso_id']) : 0;
    $nombre = isset($_POST['nombre_subdireccion']) ? gi_sanitizar_texto($_POST['nombre_subdireccion']) : '';
    $descripcion = isset($_POST['descripcion_subdireccion']) ? gi_sanitizar_descripcion($_POST['descripcion_subdireccion']) : '';
    if ($proceso_id <= 0 || $nombre === '') {
        return array('tipo' => 'error', 'mensaje' => 'Debes elegir un proceso y escribir el nombre de la subdirección.');
    }
    $choque = gi_existe_subdireccion_en_proceso($proceso_id, $nombre, $subdireccion_id);
    if ($choque) {
        return array(
            'tipo' => 'error',
            'titulo' => 'Ese nombre ya está en uso',
            'mensaje' => 'Otra subdirección ya se llama <strong>' . esc_html($choque['nombre']) . '</strong>, '
                . 'en el proceso <strong>' . esc_html($choque['nombre_proceso']) . '</strong>.',
        );
    }
    if (!gi_actualizar_subdireccion($subdireccion_id, $proceso_id, $nombre, $descripcion)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo actualizar la subdirección.');
    }
    return array('tipo' => 'success', 'mensaje' => 'Subdirección actualizada correctamente.');
}

function gi_procesar_eliminar_subdireccion() {
    if (!isset($_POST['gi_eliminar_subdireccion'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para eliminar subdirecciones.');
    }
    $subdireccion_id = isset($_POST['subdireccion_id_eliminar']) ? intval($_POST['subdireccion_id_eliminar']) : 0;
    if ($subdireccion_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Subdirección no válida.');
    }
    if (!isset($_POST['gi_eliminar_subdireccion_nonce']) || !wp_verify_nonce($_POST['gi_eliminar_subdireccion_nonce'], 'gi_eliminar_subdireccion_' . $subdireccion_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la eliminación.');
    }
    $resumen = gi_resumen_eliminacion('subdireccion', $subdireccion_id);
    if (!$resumen) {
        return array('tipo' => 'error', 'mensaje' => 'La subdirección no existe o ya fue eliminada.');
    }

    $valido = gi_validar_confirmacion_escrita($resumen['nombre']);
    if ($valido !== true) {
        return array('tipo' => 'error', 'titulo' => 'Eliminación cancelada', 'mensaje' => $valido);
    }

    if (!gi_eliminar_subdireccion($subdireccion_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo eliminar la subdirección.');
    }

    return array(
        'tipo' => 'success',
        'mensaje' => 'Subdirección <strong>' . esc_html($resumen['nombre']) . '</strong> eliminada. '
            . esc_html(gi_texto_impacto($resumen)),
    );
}
