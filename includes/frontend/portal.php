<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Portal público del Gestor Institucional.
 *
 * Uso: colocar el shortcode [gestor_institucional] en una página.
 *
 * Diseño reutilizado del gestor anterior:
 *   Proceso  → etiqueta azul + caja gris (grupo)
 *   Subdirección → cards azules grandes  → al hacer clic abren un modal
 *   Departamento → cards blancas pequeñas dentro del modal
 *   Tipo de documento → acordeón (1 - Nombre (N))
 *   Documento → código destacado + nombre + versión + acciones
 */

/**
 * Registrar los recursos del portal.
 */
function gi_registrar_assets_frontend() {
    wp_register_style('gi-front-css', GI_PLUGIN_URL . 'assets/css/frontend.css', array(), gi_version_archivo('assets/css/frontend.css'));
    wp_register_script('gi-front-js', GI_PLUGIN_URL . 'assets/js/frontend.js', array(), gi_version_archivo('assets/js/frontend.js'), true);
}
add_action('wp_enqueue_scripts', 'gi_registrar_assets_frontend');

/**
 * Términos de búsqueda de una subdirección (para el buscador del portal).
 */
function gi_terminos_busqueda_subdireccion($proceso, $sub) {
    $terminos = array($proceso['nombre'], $sub['nombre']);

    foreach ($sub['departamentos'] as $dep) {
        $terminos[] = $dep['nombre'];
        $terminos[] = $dep['sigla'];
        foreach ($dep['tipos'] as $tipo) {
            $terminos[] = $tipo['nombre_tipo'];
            $terminos[] = $tipo['sigla_tipo'];
            foreach ($tipo['documentos'] as $doc) {
                $terminos[] = isset($doc['codigo']) ? $doc['codigo'] : '';
                $terminos[] = isset($doc['nombre']) ? $doc['nombre'] : '';
            }
        }
    }

    return trim(implode(' ', array_filter($terminos)));
}

/**
 * Estructura documental reutilizable (cards + modales + visor).
 *
 * La usan DOS pantallas distintas, para que nunca se desincronicen:
 *  - El portal público (shortcode [gestor_institucional]).
 *  - La pestaña "Organización" del panel de administración.
 *
 * No incluye el encabezado de sesión: eso solo aplica al portal público.
 */
function gi_render_estructura_documental($arbol, $opciones = array()) {
    // Interruptor clave: en el portal público NO se muestran acciones de
    // administración; en la pestaña "Organización" del panel, sí. Así ambas
    // vistas comparten el mismo código sin exponer botones a los usuarios.
    $gi_modo_admin = !empty($opciones['admin']) && gi_usuario_puede_administrar();

    // Catálogo completo de tipos: se consulta UNA vez y se reutiliza en todos
    // los departamentos, para calcular cuáles faltan por asignar en cada uno.
    $gi_catalogo_tipos = $gi_modo_admin ? gi_obtener_tipos_documento() : array();

    ob_start();
    ?>
    <div class="gi-front" id="gi-front"<?php
        // Tras crear o editar un documento desde "Organización", la página se
        // recarga y el modal se cerraría. Este dato le dice al JS cuál reabrir.
        $gi_reabrir = isset($_POST['gi_volver_modal']) ? intval($_POST['gi_volver_modal']) : 0;
        if ($gi_modo_admin && $gi_reabrir > 0) {
            echo ' data-gi-reabrir="' . esc_attr($gi_reabrir) . '"';
        }
    ?>>
        <div class="gi-front-card">
            <!-- Buscador general del portal -->
            <div class="gi-front-buscador">
                <label for="gi-front-buscar-portal" class="gi-front-buscador-label">Buscar documento</label>
                <div class="gi-front-buscador-campo">
                    <span class="gi-front-buscador-icono" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                    </span>
                    <input type="search" id="gi-front-buscar-portal" class="gi-front-buscador-input"
                           placeholder="Código, documento, departamento o tipo…">
                </div>
                <p class="gi-front-buscador-ayuda">Filtra en tiempo real por cualquier dato del documento.</p>
            </div>

            <?php if (empty($arbol)) : ?>
                <p class="gi-front-vacio">Todavía no hay procesos registrados.</p>
            <?php else : ?>

                <div class="gi-front-grupos">
                    <?php foreach ($arbol as $proceso) : ?>
                        <section class="gi-front-grupo" data-gi-buscar-proceso="<?php echo esc_attr($proceso['nombre']); ?>">
                            <div class="gi-front-grupo-label">
                                <?php echo esc_html($proceso['nombre']); ?>
                                <span style="opacity:.75; font-weight:500;">
                                    &nbsp;|&nbsp; <?php echo count($proceso['subdirecciones']); ?> subdirección(es)
                                </span>
                            </div>
                            <div class="gi-front-grupo-caja">
                                <?php if (empty($proceso['subdirecciones'])) : ?>
                                    <p class="gi-front-vacio">Sin subdirecciones.</p>
                                <?php else : ?>
                                    <div class="gi-front-cards">
                                        <?php foreach ($proceso['subdirecciones'] as $sub) : ?>
                                            <?php
                                            $sub_id = intval($sub['id']);
                                            $total_tipos = 0;
                                            foreach ($sub['departamentos'] as $d) {
                                                $total_tipos += count($d['tipos']);
                                            }
                                            ?>
                                            <button type="button"
                                                    class="gi-front-card-sub gi-front-abrir"
                                                    data-modal="gi-front-modal-<?php echo esc_attr($sub_id); ?>"
                                                    data-gi-buscar="<?php echo esc_attr(gi_terminos_busqueda_subdireccion($proceso, $sub)); ?>">
                                                <span class="gi-front-card-nombre"><?php echo esc_html($sub['nombre']); ?></span>
                                                <span class="gi-front-card-conteo"><?php echo intval($sub['total_documentos']); ?> documento(s)</span>
                                                <span style="font-size:13px; opacity:.85;"><?php echo count($sub['departamentos']); ?> departamento(s)</span>
                                                <span style="font-size:12px; font-weight:700; margin-top:6px; align-self:flex-end;">Abrir &rsaquo;</span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>

                <div class="gi-front-buscador-vacio" hidden>
                    <strong>No encontramos coincidencias.</strong>
                    <span>Prueba con otro nombre, código, proceso, departamento o tipo de documento.</span>
                </div>

            <?php endif; ?>
        </div>

        <!-- Un modal por subdirección -->
        <?php foreach ($arbol as $proceso) : ?>
            <?php foreach ($proceso['subdirecciones'] as $sub) : ?>
                <?php $sub_id = intval($sub['id']); ?>
                <div class="gi-front-modal" id="gi-front-modal-<?php echo esc_attr($sub_id); ?>" aria-hidden="true">
                    <div class="gi-front-modal-panel" role="dialog" aria-modal="true">

                        <div class="gi-front-modal-head">
                            <div class="gi-front-modal-head-textos">
                                <span class="gi-front-modal-kicker">Subdirección</span>
                                <h2><?php echo esc_html($sub['nombre']); ?></h2>
                                <span class="gi-front-modal-sub"><?php echo esc_html($proceso['nombre']); ?></span>
                            </div>
                            <button type="button" class="gi-front-modal-x gi-front-cerrar" aria-label="Cerrar">&times;</button>
                        </div>

                        <div class="gi-front-modal-body">

                            <div class="gi-front-buscar">
                                <label>Ingrese nombre del documento a buscar</label>
                                <input type="text" class="gi-front-buscar-input" placeholder="">
                            </div>

                                <!-- Cards pequeñas: departamentos -->
                                <div class="gi-front-deps-cabecera">
                                    <p class="gi-front-deps-titulo">Departamentos / servicios</p>
                                    <?php if ($gi_modo_admin) : ?>
                                        <button type="button" class="gi-front-btn gi-front-btn-agregar-dep"
                                                data-gi-agregar-dep="<?php echo esc_attr($sub_id); ?>">
                                            <?php echo gi_icono('mas', 15); ?> Agregar departamento
                                        </button>
                                    <?php endif; ?>
                                </div>

                                <?php if ($gi_modo_admin) : ?>
                                    <form method="POST" class="gi-front-form-dep"
                                          data-gi-form-dep="<?php echo esc_attr($sub_id); ?>" hidden>
                                        <?php wp_nonce_field('gi_guardar_departamento', 'gi_departamento_nonce'); ?>
                                        <input type="hidden" name="departamento_subdireccion_id" value="<?php echo esc_attr($sub_id); ?>">
                                        <input type="hidden" name="gi_volver_modal" value="<?php echo esc_attr($sub_id); ?>">

                                        <p class="gi-front-form-dep-titulo">
                                            Nuevo departamento en <strong><?php echo esc_html($sub['nombre']); ?></strong>
                                        </p>

                                        <div class="gi-front-form-fila">
                                            <label>Nombre</label>
                                            <input type="text" name="nombre_departamento" placeholder="Ejemplo: Contabilidad" required>
                                        </div>
                                        <div class="gi-front-form-fila">
                                            <label>Sigla</label>
                                            <input type="text" name="sigla_departamento" placeholder="Ejemplo: CON" maxlength="20" style="text-transform:uppercase;" required>
                                        </div>
                                        <p class="gi-front-agregar-ayuda">La sigla debe ser única: formará el código de los documentos de este departamento.</p>
                                        <p>
                                            <button type="submit" name="gi_guardar_departamento" class="gi-front-btn gi-front-btn-ver">Crear departamento</button>
                                            <button type="button" class="gi-front-btn gi-front-btn-cancelar-dep">Cancelar</button>
                                        </p>
                                    </form>
                                <?php endif; ?>

                                <?php if (empty($sub['departamentos'])) : ?>
                                    <p class="gi-front-vacio">Esta subdirección todavía no tiene departamentos.</p>
                                <?php endif; ?>

                                <div class="gi-front-deps">
                                    <?php foreach ($sub['departamentos'] as $indice_dep => $dep) : ?>
                                        <button type="button"
                                                class="gi-front-card-dep<?php echo $indice_dep === 0 ? ' gi-front-dep-activo' : ''; ?>"
                                                data-gi-dep="<?php echo esc_attr(intval($dep['id'])); ?>">
                                            <span class="gi-front-card-dep-nombre"><?php echo esc_html($dep['nombre']); ?></span>
                                            <span class="gi-front-card-dep-sigla"><?php echo esc_html($dep['sigla']); ?></span>
                                            <span class="gi-front-card-dep-conteo"><?php echo intval($dep['total_documentos']); ?> doc.</span>
                                        </button>
                                    <?php endforeach; ?>
                                </div>

                                <hr class="gi-front-dep-separador">

                                <!-- Acordeón de tipos, uno por departamento -->
                                <?php foreach ($sub['departamentos'] as $indice_dep => $dep) : ?>
                                    <div class="gi-front-tipos-panel"
                                         data-gi-dep-panel="<?php echo esc_attr(intval($dep['id'])); ?>"
                                         <?php echo $indice_dep === 0 ? '' : 'hidden'; ?>>

                                        <?php
                                        // Tipos del catálogo que este departamento AÚN no tiene.
                                        // Mostrar los ya asignados solo serviría para confundir.
                                        $gi_ids_asignados = array();
                                        foreach ($dep['tipos'] as $gi_t) {
                                            $gi_ids_asignados[] = intval($gi_t['tipo_documento_id']);
                                        }
                                        $gi_tipos_disponibles = array();
                                        foreach ($gi_catalogo_tipos as $gi_ct) {
                                            if (!in_array(intval($gi_ct['id']), $gi_ids_asignados, true)) {
                                                $gi_tipos_disponibles[] = $gi_ct;
                                            }
                                        }
                                        ?>

                                        <div class="gi-front-tipos-cabecera">
                                            <p class="gi-front-tipos-encabezado">
                                                Tipos de documento — <?php echo esc_html($dep['nombre'] . ' (' . $dep['sigla'] . ')'); ?>
                                            </p>
                                            <?php if ($gi_modo_admin && !empty($gi_tipos_disponibles)) : ?>
                                                <button type="button" class="gi-front-btn gi-front-btn-agregar-tipos"
                                                        data-gi-agregar-tipos="<?php echo esc_attr(intval($dep['id'])); ?>">
                                                    <?php echo gi_icono('mas', 15); ?> Agregar tipos de documento
                                                </button>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($gi_modo_admin) : ?>
                                            <?php if (empty($gi_tipos_disponibles)) : ?>
                                                <p class="gi-front-tipos-nota">
                                                    <?php if (empty($gi_catalogo_tipos)) : ?>
                                                        Todavía no hay tipos en el catálogo. Créalos en la pestaña
                                                        <strong>Catálogo de tipos</strong>.
                                                    <?php else : ?>
                                                        Este departamento ya tiene asignados todos los tipos del catálogo.
                                                    <?php endif; ?>
                                                </p>
                                            <?php else : ?>
                                                <form method="POST" class="gi-front-form-tipos"
                                                      data-gi-form-tipos="<?php echo esc_attr(intval($dep['id'])); ?>" hidden>
                                                    <?php wp_nonce_field('gi_asignar_tipos', 'gi_asignar_tipos_nonce'); ?>
                                                    <input type="hidden" name="asignar_departamento_id" value="<?php echo esc_attr(intval($dep['id'])); ?>">
                                                    <?php // Sin gi_volver_modal: al añadir tipos el modal se cierra y se
                                                          // vuelve a la organización, mostrando el aviso de confirmación. ?>

                                                    <p class="gi-front-form-dep-titulo">
                                                        Agregar tipos a <strong><?php echo esc_html($dep['nombre']); ?></strong>
                                                    </p>
                                                    <p class="gi-front-agregar-ayuda">
                                                        Solo aparecen los tipos que este departamento todavía no tiene.
                                                    </p>

                                                    <label class="gi-front-seleccionar-todos">
                                                        <input type="checkbox" data-gi-seleccionar-todos>
                                                        <span>Seleccionar todos</span>
                                                    </label>

                                                    <ul class="gi-front-tipos-lista">
                                                        <?php foreach ($gi_tipos_disponibles as $gi_ct) : ?>
                                                            <li>
                                                                <label class="gi-front-tipo-check">
                                                                    <input type="checkbox" name="tipos_seleccionados[]"
                                                                           value="<?php echo esc_attr(intval($gi_ct['id'])); ?>">
                                                                    <span class="gi-front-tipo-check-nombre"><?php echo esc_html($gi_ct['nombre']); ?></span>
                                                                    <span class="gi-front-tipo-check-sigla"><?php echo esc_html($gi_ct['sigla']); ?></span>
                                                                </label>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>

                                                    <p>
                                                        <button type="submit" name="gi_asignar_tipos" class="gi-front-btn gi-front-btn-ver">
                                                            Añadir seleccionados
                                                        </button>
                                                        <button type="button" class="gi-front-btn gi-front-btn-cancelar-tipos">Cancelar</button>
                                                    </p>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <div class="gi-front-tipos">
                                            <?php if (empty($dep['tipos'])) : ?>
                                                <p class="gi-front-vacio">Este departamento no tiene tipos de documento asignados.</p>
                                            <?php else : ?>
                                                <?php $n_tipo = 0; ?>
                                                <?php foreach ($dep['tipos'] as $tipo) : ?>
                                                    <?php
                                                    $n_tipo++;
                                                    $docs = !empty($tipo['documentos']) ? $tipo['documentos'] : array();
                                                    ?>
                                                    <div class="gi-front-tipo">
                                                        <div class="gi-front-tipo-fila">
                                                            <button type="button" class="gi-front-tipo-head">
                                                                <span class="gi-front-tipo-titulo">
                                                                    <?php echo esc_html($n_tipo . ' - ' . $tipo['nombre_tipo']); ?>
                                                                    (<?php echo count($docs); ?>)
                                                                </span>
                                                                <span class="gi-front-caret"></span>
                                                            </button>

                                                            <?php if ($gi_modo_admin) : ?>
                                                                <form method="POST"
                                                                      <?php echo gi_atributos_confirmacion('par', $tipo['par_id'], 'gi-front-tipo-quitar'); ?>>
                                                                    <?php wp_nonce_field('gi_quitar_asignacion_' . $tipo['par_id'], 'gi_quitar_asignacion_nonce'); ?>
                                                                    <input type="hidden" name="tipo_departamento_id" value="<?php echo esc_attr($tipo['par_id']); ?>">
                                                                    <input type="hidden" name="gi_volver_modal" value="<?php echo esc_attr($sub_id); ?>">
                                                                    <button type="submit" name="gi_quitar_asignacion"
                                                                            class="gi-front-icono-btn gi-front-icono-eliminar"
                                                                            title="Quitar este tipo del departamento"
                                                                            aria-label="Quitar el tipo <?php echo esc_attr($tipo['nombre_tipo']); ?> de este departamento">
                                                                        <?php echo gi_icono('papelera'); ?>
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>

                                                        <div class="gi-front-tipo-body">
                                                            <?php if ($gi_modo_admin) : ?>
                                                                <div class="gi-front-agregar">
                                                                    <button type="button" class="gi-front-btn gi-front-btn-agregar" data-gi-agregar="<?php echo esc_attr($tipo['par_id']); ?>">
                                                                        <?php echo gi_icono('mas', 16); ?> Agregar documento
                                                                    </button>

                                                                    <form method="POST" enctype="multipart/form-data"
                                                                          class="gi-front-form-agregar"
                                                                          data-gi-form-agregar="<?php echo esc_attr($tipo['par_id']); ?>" hidden>
                                                                        <?php wp_nonce_field('gi_guardar_documento', 'gi_documento_nonce'); ?>
                                                                        <input type="hidden" name="documento_tipo_departamento_id" value="<?php echo esc_attr($tipo['par_id']); ?>">
                                                                        <input type="hidden" name="gi_volver_modal" value="<?php echo esc_attr($sub_id); ?>">

                                                                        <p class="gi-front-agregar-codigo">
                                                                            Se generará el código:
                                                                            <code><?php echo esc_html($tipo['sigla_tipo'] . '-' . $dep['sigla'] . '-' . gi_siguiente_correlativo($tipo['par_id'])); ?></code>
                                                                        </p>

                                                                        <div class="gi-front-form-fila">
                                                                            <label>Nombre del documento</label>
                                                                            <input type="text" name="nombre_documento" placeholder="Ejemplo: Manual de Comunicación" required>
                                                                        </div>
                                                                        <div class="gi-front-form-fila">
                                                                            <label>Archivo</label>
                                                                            <input type="file" name="archivo_documento" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.drawio" required>
                                                                        </div>
                                                                        <p class="gi-front-agregar-ayuda">PDF, Word, Excel, PowerPoint o Draw.io. Máximo 50 MB.</p>
                                                                        <p>
                                                                            <button type="submit" name="gi_guardar_documento" class="gi-front-btn gi-front-btn-ver">Crear documento</button>
                                                                            <button type="button" class="gi-front-btn gi-front-btn-cancelar-agregar">Cancelar</button>
                                                                        </p>
                                                                    </form>
                                                                </div>
                                                            <?php endif; ?>

                                                            <?php if (empty($docs)) : ?>
                                                                <p class="gi-front-vacio gi-front-vacio-doc">Sin documentos.</p>
                                                            <?php else : ?>
                                                                <div class="gi-front-tabla-cab" aria-hidden="true">
                                                                    <span class="gi-col-cod">Código</span>
                                                                    <span class="gi-col-doc">Documento</span>
                                                                    <span class="gi-col-fmt">Formato</span>
                                                                    <span class="gi-col-ver">Ver.</span>
                                                                    <span class="gi-col-tam">Tamaño</span>
                                                                    <span class="gi-col-fec">Fecha</span>
                                                                    <span class="gi-col-acc"></span>
                                                                </div>
                                                                <?php foreach ($docs as $documento) : ?>
                                                                    <?php
                                                                    $url_archivo = gi_url_archivo_documento($documento, 'descargar');
                                                                    $url_ver = gi_url_archivo_documento($documento, 'ver');
                                                                    $ext = isset($documento['archivo_extension']) ? $documento['archivo_extension'] : '';
                                                                    $es_pdf = gi_extension_es_visualizable($ext);
                                                                    ?>
                                                                    <div class="gi-front-doc"
                                                                         data-gi-doc="<?php echo esc_attr(strtolower($documento['codigo'] . ' ' . $documento['nombre'])); ?>">

                                                                        <span class="gi-front-doc-codigo" title="<?php echo esc_attr($documento['codigo']); ?>">
                                                                            <?php echo esc_html($documento['codigo']); ?>
                                                                        </span>

                                                                        <div class="gi-front-doc-info">
                                                                            <span class="gi-front-doc-nom"><?php echo esc_html($documento['nombre']); ?></span>
                                                                        </div>

                                                                        <?php
                                                                        $gi_tam = isset($documento['archivo_tamano']) ? gi_formato_tamano($documento['archivo_tamano']) : '';
                                                                        $gi_fecha = '';
                                                                        if (!empty($documento['fecha_actualizacion'])) {
                                                                            $gi_fecha = gi_formato_fecha($documento['fecha_actualizacion']);
                                                                        } elseif (!empty($documento['fecha_creacion'])) {
                                                                            $gi_fecha = gi_formato_fecha($documento['fecha_creacion']);
                                                                        }
                                                                        ?>

                                                                        <span class="gi-front-doc-cel gi-front-doc-cel-fmt">
                                                                            <span class="gi-front-doc-formato <?php echo esc_attr(gi_clase_extension($ext)); ?>">
                                                                                <?php echo esc_html($ext !== '' ? strtoupper($ext) : '—'); ?>
                                                                            </span>
                                                                        </span>
                                                                        <span class="gi-front-doc-cel gi-front-doc-cel-ver">
                                                                            <span class="gi-front-doc-etq">Ver.</span>v<?php echo intval($documento['version']); ?>
                                                                        </span>
                                                                        <span class="gi-front-doc-cel gi-front-doc-cel-tam">
                                                                            <span class="gi-front-doc-etq">Tamaño</span><?php echo esc_html($gi_tam !== '' ? $gi_tam : '—'); ?>
                                                                        </span>
                                                                        <span class="gi-front-doc-cel gi-front-doc-cel-fec">
                                                                            <span class="gi-front-doc-etq">Fecha</span><?php echo esc_html($gi_fecha !== '' ? $gi_fecha : '—'); ?>
                                                                        </span>

                                                                        <div class="gi-front-doc-acciones">
                                                                            <?php if ($url_archivo === '') : ?>
                                                                                <span class="gi-front-sin-archivo">Sin archivo</span>
                                                                            <?php else : ?>
                                                                                <span class="gi-front-iconos">
                                                                                    <?php if ($es_pdf) : ?>
                                                                                        <button type="button" class="gi-front-icono-btn gi-front-icono-ver"
                                                                                                data-gi-visor="<?php echo esc_url($url_ver); ?>"
                                                                                                data-gi-titulo="<?php echo esc_attr($documento['nombre']); ?>"
                                                                                                data-gi-codigo="<?php echo esc_attr($documento['codigo']); ?>"
                                                                                                title="Ver documento" aria-label="Ver documento">
                                                                                            <?php echo gi_icono('ojo'); ?>
                                                                                        </button>
                                                                                    <?php endif; ?>
                                                                                    <a class="gi-front-icono-btn"
                                                                                       href="<?php echo esc_url($url_archivo); ?>" download
                                                                                       title="Descargar" aria-label="Descargar">
                                                                                        <?php echo gi_icono('descargar'); ?>
                                                                                    </a>
                                                                                    <?php if ($gi_modo_admin) : ?>
                                                                                        <button type="button" class="gi-front-icono-btn gi-front-icono-editar"
                                                                                                data-gi-editar-doc="<?php echo esc_attr($documento['id']); ?>"
                                                                                                title="Editar documento" aria-label="Editar documento">
                                                                                            <?php echo gi_icono('editar'); ?>
                                                                                        </button>
                                                                                    <?php endif; ?>
                                                                                </span>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>

                                                                    <?php if ($gi_modo_admin) : ?>
                                                                        <div class="gi-front-doc-editor" data-gi-editor-doc="<?php echo esc_attr($documento['id']); ?>" hidden>
                                                                            <form method="POST" class="gi-front-form-inline"
                                                                                  <?php echo gi_atributos_confirmacion_editar('documento', 'el', $documento['nombre']); ?>>
                                                                                <?php wp_nonce_field('gi_renombrar_documento_' . $documento['id'], 'gi_renombrar_documento_nonce'); ?>
                                                                                <input type="hidden" name="documento_id_editar" value="<?php echo esc_attr($documento['id']); ?>">
                                                                                <input type="hidden" name="gi_volver_modal" value="<?php echo esc_attr($sub_id); ?>">
                                                                                <label>Nombre</label>
                                                                                <input type="text" name="nombre_documento" value="<?php echo esc_attr($documento['nombre']); ?>" required>
                                                                                <button type="submit" name="gi_renombrar_documento" class="gi-front-btn">Guardar</button>
                                                                            </form>

                                                                            <form method="POST" enctype="multipart/form-data" class="gi-front-form-inline">
                                                                                <?php wp_nonce_field('gi_sustituir_archivo_' . $documento['id'], 'gi_sustituir_archivo_nonce'); ?>
                                                                                <input type="hidden" name="documento_id_editar" value="<?php echo esc_attr($documento['id']); ?>">
                                                                                <input type="hidden" name="gi_volver_modal" value="<?php echo esc_attr($sub_id); ?>">
                                                                                <label>Sustituir archivo (pasará a v<?php echo intval($documento['version']) + 1; ?>)</label>
                                                                                <input type="file" name="archivo_documento" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.drawio" required>
                                                                                <button type="submit" name="gi_sustituir_archivo" class="gi-front-btn">Subir</button>
                                                                            </form>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                        </div>

                        <div class="gi-front-modal-pie">
                            <button type="button" class="gi-front-btn gi-front-cerrar">Cerrar</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <!-- Visor de PDF -->
        <div class="gi-visor" id="gi-front-visor" aria-hidden="true">
            <div class="gi-visor-panel" role="dialog" aria-modal="true" aria-labelledby="gi-visor-titulo">

                <header class="gi-visor-barra">
                    <div class="gi-visor-identidad">
                        <span class="gi-visor-icono" aria-hidden="true"><?php echo gi_icono('archivo', 20); ?></span>
                        <div class="gi-visor-textos">
                            <span class="gi-visor-codigo" id="gi-visor-codigo"></span>
                            <h2 class="gi-visor-titulo" id="gi-visor-titulo">Documento</h2>
                        </div>
                    </div>

                    <div class="gi-visor-acciones">
                        <a class="gi-visor-btn" id="gi-visor-descargar" href="#" download>
                            <?php echo gi_icono('descargar', 16); ?> <span>Descargar</span>
                        </a>
                        <a class="gi-visor-btn" id="gi-visor-nueva" href="#" target="_blank" rel="noopener">
                            <span>Abrir en pestaña</span>
                        </a>
                        <button type="button" class="gi-visor-btn gi-visor-btn-cerrar gi-front-visor-cerrar" aria-label="Cerrar visor">
                            <?php echo gi_icono('cerrar', 16); ?>
                        </button>
                    </div>
                </header>

                <div class="gi-visor-lienzo">
                    <div class="gi-visor-cargando" id="gi-visor-cargando">
                        <span class="gi-visor-spinner" aria-hidden="true"></span>
                        <p>Cargando documento...</p>
                    </div>
                    <iframe class="gi-visor-iframe" id="gi-visor-iframe" title="Documento PDF" src="about:blank"></iframe>
                    <noscript><p class="gi-visor-aviso">Activa JavaScript para usar el visor.</p></noscript>
                </div>

                <footer class="gi-visor-pie">
                    <span class="gi-visor-nota">Si el documento no se muestra, usa "Abrir en pestaña" o descárgalo.</span>
                    <button type="button" class="gi-visor-btn gi-front-visor-cerrar">Cerrar</button>
                </footer>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Render del shortcode del portal público.
 */
function gi_render_portal($atts) {
    $atts = shortcode_atts(array('titulo' => 'Gestor Documental Institucional'), $atts, 'gestor_institucional');
    $titulo = $atts['titulo'];

    wp_enqueue_style('gi-front-css');
    wp_enqueue_script('gi-front-js');

    if (!is_user_logged_in()) {
        $url_actual = home_url(add_query_arg(array(), isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : ''));
        $login = wp_login_url($url_actual);
        return '<div class="gi-front gi-front-login"><div class="gi-front-card">'
            . '<h1 class="gi-front-title">' . esc_html($titulo) . '</h1>'
            . '<p class="gi-front-aviso">Debes iniciar sesión para consultar los documentos.</p>'
            . '<p><a class="gi-front-btn-login" href="' . esc_url($login) . '">Iniciar sesión</a></p>'
            . '</div></div>';
    }

    $arbol = gi_obtener_arbol_documental();

    $usuario = wp_get_current_user();
    $nombre_usuario = $usuario instanceof WP_User ? $usuario->display_name : '';
    $logo_sitio = function_exists('get_custom_logo') ? get_custom_logo() : '';
    $url_inicio = home_url('/');
    $url_salir = wp_logout_url($url_inicio);

    ob_start();
    ?>
    <div class="gi-front gi-front-portal-publico">
        <div class="gi-front-card gi-front-card-hero">
            <header class="gi-front-hero">
                <div class="gi-front-hero-identidad">
                    <?php if ($logo_sitio !== '') : ?>
                        <div class="gi-front-hero-logo"><?php echo $logo_sitio; ?></div>
                    <?php else : ?>
                        <span class="gi-front-hero-marca" aria-hidden="true">GI</span>
                    <?php endif; ?>
                    <div class="gi-front-hero-texto">
                        <p class="gi-front-hero-saludo">Hola <?php echo esc_html($nombre_usuario); ?></p>
                        <h1 class="gi-front-hero-titulo"><?php echo esc_html($titulo); ?></h1>
                        <p class="gi-front-hero-descripcion">Consulta los documentos institucionales organizados por proceso, subdirección y departamento.</p>
                    </div>
                </div>
                <nav class="gi-front-sesion" aria-label="Navegación de la cuenta">
                    <a href="<?php echo esc_url($url_inicio); ?>" class="gi-front-sesion-inicio">
                        <span aria-hidden="true">&#8962;</span> Página principal
                    </a>
                    <a href="<?php echo esc_url($url_salir); ?>" class="gi-front-sesion-salir">
                        Cerrar sesión <span aria-hidden="true">&rarr;</span>
                    </a>
                </nav>
            </header>
        </div>
    </div>
    <?php
    $hero = ob_get_clean();

    return $hero . gi_render_estructura_documental($arbol);
}
add_shortcode('gestor_institucional', 'gi_render_portal');
