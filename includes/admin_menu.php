<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registrar el menú del plugin en el admin de WordPress.
 */
function gi_registrar_menu_admin() {
    add_menu_page(
        'Gestor Institucional',
        'Gestor Institucional',
        'gi_gestionar',
        'gestor-institucional',
        'gi_renderizar_pagina_admin',
        'dashicons-portfolio',
        26
    );
}
add_action('admin_menu', 'gi_registrar_menu_admin');

/**
 * Renderizar la página principal (con pestañas).
 */
function gi_renderizar_pagina_admin() {
    if (!gi_usuario_puede_administrar()) {
        wp_die('No tienes permisos para acceder a esta página.');
    }

    // Procesar formularios (procesos).
    $mensaje_proceso = gi_procesar_crear_proceso();
    $mensaje_actualizar_proceso = gi_procesar_actualizar_proceso();
    $mensaje_eliminar_proceso = gi_procesar_eliminar_proceso();

    // Procesar formularios (subdirecciones).
    $mensaje_subdireccion = gi_procesar_crear_subdireccion();
    $mensaje_actualizar_subdireccion = gi_procesar_actualizar_subdireccion();
    $mensaje_eliminar_subdireccion = gi_procesar_eliminar_subdireccion();

    // Procesar formularios (departamentos).
    $mensaje_departamento = gi_procesar_crear_departamento();
    $mensaje_actualizar_departamento = gi_procesar_actualizar_departamento();
    $mensaje_eliminar_departamento = gi_procesar_eliminar_departamento();

    // Procesar formularios (tipos de documento).
    $mensaje_tipo = gi_procesar_crear_tipo();
    $mensaje_actualizar_tipo = gi_procesar_actualizar_tipo();
    $mensaje_eliminar_tipo = gi_procesar_eliminar_tipo();

    // Procesar formularios (asignaciones tipo-departamento).
    $mensaje_asignar = gi_procesar_asignar_tipos();
    $mensaje_quitar = gi_procesar_quitar_asignacion();

    // Procesar formularios (documentos).
    $mensaje_doc_crear = gi_procesar_crear_documento();
    $mensaje_doc_renombrar = gi_procesar_renombrar_documento();
    $mensaje_doc_sustituir = gi_procesar_sustituir_archivo();

    // Datos.
    $procesos = gi_obtener_procesos();
    $subdirecciones = gi_obtener_subdirecciones();
    $departamentos = gi_obtener_departamentos();
    $tipos = gi_obtener_tipos_documento();

    // Departamento seleccionado en la pestaña de asignaciones (y sus tipos).
    $departamento_asignar = null;
    $tipos_asignados = array();
    $id_dep_asignar = 0;
    if (isset($_POST['asignar_departamento_id'])) {
        $id_dep_asignar = intval($_POST['asignar_departamento_id']);
    } elseif (isset($_GET['departamento_asignar'])) {
        $id_dep_asignar = intval($_GET['departamento_asignar']);
    }
    if ($id_dep_asignar > 0) {
        $departamento_asignar = gi_obtener_departamento_por_id($id_dep_asignar);
        if ($departamento_asignar) {
            $tipos_asignados = gi_obtener_tipos_de_departamento($id_dep_asignar);
        }
    }

    // Fila de "Gestionar tipos" abierta en la pestaña de departamentos.
    $gi_dep_tipos_abierto = 0;
    if (isset($_POST['asignar_departamento_id'])) {
        $gi_dep_tipos_abierto = intval($_POST['asignar_departamento_id']);
    } elseif (isset($_POST['tipo_departamento_id'])) {
        $gi_par_tmp = gi_obtener_par_tipo_departamento(intval($_POST['tipo_departamento_id']));
        if ($gi_par_tmp) {
            $gi_dep_tipos_abierto = intval($gi_par_tmp['departamento_id']);
        }
    } elseif (isset($_GET['gi_tipos_dep'])) {
        $gi_dep_tipos_abierto = intval($_GET['gi_tipos_dep']);
    }

    // --- Navegación de la pestaña de Documentos ---
    $doc_departamento = null;
    $doc_tipos_asignados = array();
    $doc_par_seleccionado = null;
    $doc_lista = array();
    $doc_editar = null;
    $doc_siguiente_correlativo = 1;

    $id_dep_doc = 0;
    if (isset($_POST['documento_tipo_departamento_id'])) {
        // Tras crear/editar, recuperar el departamento desde el par.
        $par_tmp = gi_obtener_par_tipo_departamento(intval($_POST['documento_tipo_departamento_id']));
        if ($par_tmp) {
            $id_dep_doc = intval($par_tmp['departamento_id']);
        }
    }
    if ($id_dep_doc <= 0 && isset($_GET['doc_departamento'])) {
        $id_dep_doc = intval($_GET['doc_departamento']);
    }

    if ($id_dep_doc > 0) {
        $doc_departamento = gi_obtener_departamento_por_id($id_dep_doc);
        if ($doc_departamento) {
            $doc_tipos_asignados = gi_obtener_tipos_de_departamento($id_dep_doc);

            $id_par_doc = 0;
            if (isset($_POST['documento_tipo_departamento_id'])) {
                $id_par_doc = intval($_POST['documento_tipo_departamento_id']);
            } elseif (isset($_GET['doc_par'])) {
                $id_par_doc = intval($_GET['doc_par']);
            }

            if ($id_par_doc > 0) {
                $doc_par_seleccionado = gi_obtener_par_tipo_departamento($id_par_doc);
                if ($doc_par_seleccionado) {
                    $doc_lista = gi_obtener_documentos_por_par($id_par_doc);
                    $doc_siguiente_correlativo = gi_siguiente_correlativo($id_par_doc);

                    if (isset($_GET['editar_documento'])) {
                        $doc_editar = gi_obtener_documento_por_id(intval($_GET['editar_documento']));
                    }
                }
            }
        }
    }

    // Edición.
    $proceso_editar = null;
    if (!$mensaje_actualizar_proceso && isset($_GET['editar_proceso'])) {
        $proceso_editar = gi_obtener_proceso_por_id(intval($_GET['editar_proceso']));
    }
    $subdireccion_editar = null;
    if (!$mensaje_actualizar_subdireccion && isset($_GET['editar_subdireccion'])) {
        $subdireccion_editar = gi_obtener_subdireccion_por_id(intval($_GET['editar_subdireccion']));
    }
    $departamento_editar = null;
    if (!$mensaje_actualizar_departamento && isset($_GET['editar_departamento'])) {
        $departamento_editar = gi_obtener_departamento_por_id(intval($_GET['editar_departamento']));
    }
    $tipo_editar = null;
    if (!$mensaje_actualizar_tipo && isset($_GET['editar_tipo'])) {
        $tipo_editar = gi_obtener_tipo_documento_por_id(intval($_GET['editar_tipo']));
    }

    // Pestaña activa.
    $tab_activa = 'gi-tab-estructura';
    if ($mensaje_subdireccion || $mensaje_actualizar_subdireccion || $mensaje_eliminar_subdireccion || $subdireccion_editar) {
        $tab_activa = 'gi-tab-estructura';
    }
    if ($mensaje_departamento || $mensaje_actualizar_departamento || $mensaje_eliminar_departamento || $departamento_editar || $gi_dep_tipos_abierto > 0) {
        $tab_activa = 'gi-tab-departamentos';
    }
    if ($mensaje_tipo || $mensaje_actualizar_tipo || $mensaje_eliminar_tipo || $tipo_editar || isset($_GET['ir_tipos'])) {
        $tab_activa = 'gi-tab-tipos';
    }
    if ($mensaje_asignar || $mensaje_quitar || $departamento_asignar || isset($_GET['ir_asignaciones'])) {
        $tab_activa = 'gi-tab-departamentos';
    }
    if ($mensaje_doc_crear || $mensaje_doc_renombrar || $mensaje_doc_sustituir || $doc_departamento || isset($_GET['ir_documentos'])) {
        $tab_activa = 'gi-tab-documentos';
    }

    // Si la acción vino desde el modal de "Organización" (crear documento,
    // renombrar, sustituir archivo o crear departamento), hay que quedarse en
    // esa pestaña: de lo contrario el panel saltaría a otra y se perdería el
    // contexto donde estaba trabajando la persona.
    if (isset($_POST['gi_volver_modal']) || isset($_POST['gi_asignar_tipos'])) {
        $tab_activa = 'gi-tab-organizacion';
    }
    ?>
    <div class="wrap gi-admin-page">

        <?php
        // Pantalla de bienvenida del administrador (misma estética que la del
        // suscriptor). Se ve primero; al pulsar la tarjeta se revela el panel.
        $gi_admin_usuario = wp_get_current_user();
        $gi_admin_nombre = ($gi_admin_usuario instanceof WP_User)
            ? ($gi_admin_usuario->first_name !== '' ? $gi_admin_usuario->first_name : $gi_admin_usuario->display_name)
            : '';
        $gi_admin_inicial = $gi_admin_nombre !== ''
            ? (function_exists('mb_substr') ? mb_strtoupper(mb_substr($gi_admin_nombre, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($gi_admin_nombre, 0, 1)))
            : 'A';

        // Si alguna acción dejó un mensaje que mostrar, o venimos de editar,
        // saltar la bienvenida y mostrar el panel directo (con el resultado).
        $gi_hay_mensaje = $mensaje_proceso || $mensaje_actualizar_proceso || $mensaje_eliminar_proceso
            || $mensaje_subdireccion || $mensaje_actualizar_subdireccion || $mensaje_eliminar_subdireccion
            || $mensaje_departamento || $mensaje_actualizar_departamento || $mensaje_eliminar_departamento
            || $mensaje_tipo || $mensaje_actualizar_tipo || $mensaje_eliminar_tipo
            || $mensaje_asignar || $mensaje_quitar
            || $mensaje_doc_crear || $mensaje_doc_renombrar || $mensaje_doc_sustituir;

        $gi_saltar_bienvenida = $gi_hay_mensaje
            || isset($_GET['editar_documento']) || isset($_GET['editar_proceso'])
            || isset($_GET['editar_subdireccion']) || isset($_GET['editar_departamento'])
            || isset($_GET['editar_tipo']) || isset($_GET['gi_volver_modal'])
            || isset($_GET['ir_documentos']) || isset($_GET['ir_asignaciones'])
            || isset($_GET['ir_tipos'])
            || isset($_GET['departamento_asignar']);
        ?>

        <div class="gi-bienvenida-admin gi-suscriptor" data-gi-bienvenida <?php echo $gi_saltar_bienvenida ? 'hidden' : ''; ?>>
            <div class="gi-sus-panel">
                <header class="gi-sus-barra">
                    <div class="gi-sus-marca">
                        <?php echo gi_logo_institucional(); ?>
                        <span class="gi-sus-marca-texto">
                            <strong><?php echo esc_html(get_bloginfo('name')); ?></strong>
                            <small>Gestión Documental</small>
                        </span>
                    </div>
                    <div class="gi-sus-sesion">
                        <span class="gi-sus-sesion-nombre">
                            <span class="gi-sus-avatar" aria-hidden="true"><?php echo esc_html($gi_admin_inicial); ?></span>
                            <?php echo esc_html($gi_admin_usuario->display_name); ?>
                        </span>
                    </div>
                </header>
                <div class="gi-sus-cuerpo">
                    <div class="gi-sus-bienvenida">
                        <h1 class="gi-sus-saludo">Hola, <span class="gi-sus-saludo-nombre"><?php echo esc_html($gi_admin_nombre); ?></span></h1>
                        <p class="gi-sus-bienvenida-sub">Bienvenido al panel de administración documental.</p>
                    </div>
                    <div class="gi-sus-grid">
                        <button type="button" class="gi-sus-tarjeta" data-gi-abrir-panel>
                            <span class="gi-sus-tarjeta-icono">
                                <svg class="gi-sus-tarjeta-icono-svg" viewBox="0 0 48 48" fill="none"
                                     stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M28 5H13a4 4 0 0 0-4 4v30a4 4 0 0 0 4 4h22a4 4 0 0 0 4-4V16z"/>
                                    <path d="M28 5v11h11"/><path d="M17 27l5 5 10-10"/>
                                </svg>
                            </span>
                            <span class="gi-sus-tarjeta-titulo">Documentos de Calidad</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="gi-panel-admin" data-gi-panel-admin <?php echo $gi_saltar_bienvenida ? '' : 'hidden'; ?>>
        <div class="gi-admin-encabezado">
            <h1>Gestor Institucional</h1>
        </div>


        <div class="gi-tabs">
            <button type="button" class="gi-tab-btn <?php echo $tab_activa === 'gi-tab-estructura' ? 'gi-tab-activa' : ''; ?>" data-tab="gi-tab-estructura">Procesos / Subdirecciones</button>
            <button type="button" class="gi-tab-btn <?php echo $tab_activa === 'gi-tab-departamentos' ? 'gi-tab-activa' : ''; ?>" data-tab="gi-tab-departamentos">Departamentos / Tipos</button>
            <button type="button" class="gi-tab-btn <?php echo $tab_activa === 'gi-tab-tipos' ? 'gi-tab-activa' : ''; ?>" data-tab="gi-tab-tipos">Catálogo de tipos</button>
            <button type="button" class="gi-tab-btn <?php echo $tab_activa === 'gi-tab-documentos' ? 'gi-tab-activa' : ''; ?>" data-tab="gi-tab-documentos">Documentos</button>
            <button type="button" class="gi-tab-btn <?php echo $tab_activa === 'gi-tab-organizacion' ? 'gi-tab-activa' : ''; ?>" data-tab="gi-tab-organizacion">Organización</button>
        </div>

        <?php require GI_PLUGIN_DIR . 'includes/vistas/pestanas/pestana_estructura.php'; ?>
        <?php require GI_PLUGIN_DIR . 'includes/vistas/pestanas/pestana_departamentos.php'; ?>
        <?php require GI_PLUGIN_DIR . 'includes/vistas/pestanas/pestana_tipos.php'; ?>
        <?php require GI_PLUGIN_DIR . 'includes/vistas/pestanas/pestana_documentos.php'; ?>
        <?php require GI_PLUGIN_DIR . 'includes/vistas/pestanas/pestana_organizacion.php'; ?>
        </div>
    </div>
    <?php
}
