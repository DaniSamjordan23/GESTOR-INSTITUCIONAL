<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Controlador de asignación de Tipos de documento a Departamentos (relación N:N).
 *
 * El usuario elige un departamento y marca con casillas qué tipos tendrá. Un
 * mismo tipo puede estar en varios departamentos; un departamento, varios tipos.
 */

/**
 * Añadir (asignar) varios tipos a un departamento de una vez.
 */
function gi_procesar_asignar_tipos() {
    if (!isset($_POST['gi_asignar_tipos'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    if (!isset($_POST['gi_asignar_tipos_nonce']) || !wp_verify_nonce($_POST['gi_asignar_tipos_nonce'], 'gi_asignar_tipos')) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }

    $departamento_id = isset($_POST['asignar_departamento_id']) ? intval($_POST['asignar_departamento_id']) : 0;
    if ($departamento_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Debes seleccionar un departamento.');
    }

    $dep = gi_obtener_departamento_por_id($departamento_id);
    if (!$dep) {
        return array('tipo' => 'error', 'mensaje' => 'El departamento seleccionado no existe.');
    }

    $tipos_ids = isset($_POST['tipos_seleccionados']) && is_array($_POST['tipos_seleccionados'])
        ? array_map('intval', $_POST['tipos_seleccionados'])
        : array();

    if (empty($tipos_ids)) {
        return array('tipo' => 'error', 'mensaje' => 'Debes marcar al menos un tipo de documento para añadir.');
    }

    $añadidos = 0;
    $ya_estaban = 0;
    foreach ($tipos_ids as $tipo_id) {
        if ($tipo_id <= 0) {
            continue;
        }
        // ¿Ya estaba activo?
        $previa = gi_buscar_asignacion($tipo_id, $departamento_id);
        $era_activa = $previa && intval($previa['estado']) === 1;

        $resultado = gi_asignar_tipo_a_departamento($tipo_id, $departamento_id);
        if ($resultado) {
            if ($era_activa) {
                $ya_estaban++;
            } else {
                $añadidos++;
            }
        }
    }

    if ($añadidos === 0 && $ya_estaban > 0) {
        return array('tipo' => 'info', 'mensaje' => 'Esos tipos ya estaban asignados a ' . esc_html($dep['nombre']) . '.');
    }

    $msg = $añadidos . ' tipo(s) añadido(s) a ' . esc_html($dep['nombre']) . '.';
    if ($ya_estaban > 0) {
        $msg .= ' (' . $ya_estaban . ' ya estaban asignados.)';
    }
    return array('tipo' => 'success', 'mensaje' => $msg);
}

/**
 * Quitar una asignación concreta (un tipo de un departamento).
 */
function gi_procesar_quitar_asignacion() {
    if (!isset($_POST['gi_quitar_asignacion'])) {
        return null;
    }
    if (!gi_usuario_puede_administrar()) {
        return array('tipo' => 'error', 'mensaje' => 'No tienes permisos para realizar esta acción.');
    }
    $tipo_departamento_id = isset($_POST['tipo_departamento_id']) ? intval($_POST['tipo_departamento_id']) : 0;
    if ($tipo_departamento_id <= 0) {
        return array('tipo' => 'error', 'mensaje' => 'Asignación no válida.');
    }
    if (!isset($_POST['gi_quitar_asignacion_nonce']) || !wp_verify_nonce($_POST['gi_quitar_asignacion_nonce'], 'gi_quitar_asignacion_' . $tipo_departamento_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo validar la solicitud.');
    }
    $resumen = gi_resumen_eliminacion('par', $tipo_departamento_id);
    if (!$resumen) {
        return array('tipo' => 'error', 'mensaje' => 'Esa asignación no existe o ya fue eliminada.');
    }

    $valido = gi_validar_confirmacion_escrita($resumen['nombre']);
    if ($valido !== true) {
        return array('tipo' => 'error', 'titulo' => 'Eliminación cancelada', 'mensaje' => $valido);
    }

    if (!gi_quitar_asignacion($tipo_departamento_id)) {
        return array('tipo' => 'error', 'mensaje' => 'No se pudo quitar el tipo del departamento.');
    }

    $mensaje = 'Tipo <strong>' . esc_html($resumen['nombre']) . '</strong> quitado ' . esc_html($resumen['contexto']) . '.';
    if ($resumen['total_documentos'] > 0) {
        $mensaje .= ' ' . esc_html(gi_texto_impacto($resumen));
    }

    return array('tipo' => 'success', 'mensaje' => $mensaje);
}
