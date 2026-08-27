<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Pestaña "Departamentos / Tipos" (nivel 3 + asignación N:N).
 *
 * El listado se abre con el botón "Ver registro" para no saturar la pantalla,
 * y la gestión de tipos de un departamento se abre en su propia ventana, en
 * vez de expandir una fila y desplazar el resto de la tabla.
 */

// Todos los tipos asignados en UNA sola consulta (evita una por fila).
$gi_tipos_por_dep = gi_obtener_tipos_por_departamentos();
?>

<div id="gi-tab-departamentos" class="gi-tab-contenido <?php echo $tab_activa === 'gi-tab-departamentos' ? 'gi-tab-visible' : ''; ?>">

    <div class="gi-nivel-encabezado">
        <span class="gi-nivel-num">3</span>
        <div>
            <h2 class="gi-nivel-titulo">Departamentos / servicios</h2>
            <p class="gi-nivel-ayuda">Cada uno lleva una sigla única que formará el código de sus documentos.</p>
        </div>
    </div>

    <div class="gi-card">
        <div class="gi-apartado-acciones">
            <?php echo gi_boton_limpiar('ir_asignaciones'); ?>
            <button type="button" class="button gi-ver-registro" data-gi-ventana="gi-ventana-departamentos">
                Ver registro de departamentos (<?php echo count($departamentos); ?>)
            </button>
        </div>

        <h2><?php echo $departamento_editar ? 'Editar departamento / servicio' : 'Registrar departamento / servicio'; ?></h2>

        <?php if ($departamento_editar) : ?>
            <div class="gi-modo-edicion">Estás editando el departamento: <strong><?php echo esc_html($departamento_editar['nombre']); ?></strong></div>
        <?php endif; ?>

        <?php gi_mostrar_aviso($mensaje_departamento); ?>
        <?php gi_mostrar_aviso($mensaje_actualizar_departamento); ?>
        <?php gi_mostrar_aviso($mensaje_eliminar_departamento); ?>
        <?php gi_mostrar_aviso($mensaje_asignar); ?>
        <?php gi_mostrar_aviso($mensaje_quitar); ?>

        <?php if (empty($subdirecciones)) : ?>
            <p>Primero debes registrar un proceso y una subdirección para poder crear departamentos.</p>
        <?php else : ?>
            <form method="POST" <?php echo $departamento_editar ? gi_atributos_confirmacion_editar('departamento', 'el', $departamento_editar['nombre']) : ''; ?>>
                <?php if ($departamento_editar) : ?>
                    <?php wp_nonce_field('gi_actualizar_departamento_' . $departamento_editar['id'], 'gi_actualizar_departamento_nonce'); ?>
                    <input type="hidden" name="departamento_id_editar" value="<?php echo esc_attr($departamento_editar['id']); ?>">
                <?php else : ?>
                    <?php wp_nonce_field('gi_guardar_departamento', 'gi_departamento_nonce'); ?>
                <?php endif; ?>

                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="departamento_proceso_id">Proceso</label></th>
                        <td>
                            <select id="departamento_proceso_id" required <?php echo $departamento_editar ? 'disabled' : ''; ?>>
                                <option value="">Selecciona un proceso</option>
                                <?php foreach ($procesos as $proc) : ?>
                                    <option value="<?php echo esc_attr($proc['id']); ?>" <?php selected($departamento_editar ? intval($departamento_editar['proceso_id']) : 0, intval($proc['id'])); ?>><?php echo esc_html($proc['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="departamento_subdireccion_id">Subdirección</label></th>
                        <td>
                            <select id="departamento_subdireccion_id" name="departamento_subdireccion_id" required
                                    <?php echo $departamento_editar ? 'disabled data-gi-bloqueado="1"' : ''; ?>
                                    data-gi-cascada-padre="departamento_proceso_id"
                                    data-gi-seleccion="<?php echo $departamento_editar ? esc_attr($departamento_editar['subdireccion_id']) : ''; ?>">
                                <option value="">Primero selecciona un proceso</option>
                                <?php foreach ($subdirecciones as $sub) : ?>
                                    <option value="<?php echo esc_attr($sub['id']); ?>" data-gi-padre="<?php echo esc_attr($sub['proceso_id']); ?>"><?php echo esc_html($sub['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($departamento_editar) : ?>
                                <?php // Al editar, proceso y subdirección quedan fijos. Los selects van
                                      // "disabled" (no se envían), así que se manda la subdirección original
                                      // por un campo oculto. ?>
                                <input type="hidden" name="departamento_subdireccion_id" value="<?php echo esc_attr($departamento_editar['subdireccion_id']); ?>">
                                <p class="description">No se puede cambiar el proceso ni la subdirección al editar. Para mover el departamento, elimínalo y créalo donde corresponda.</p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="nombre_departamento">Nombre del departamento / servicio</label></th>
                        <td><input type="text" id="nombre_departamento" name="nombre_departamento" class="regular-text" value="<?php echo $departamento_editar ? esc_attr($departamento_editar['nombre']) : ''; ?>" placeholder="Ejemplo: Comunicaciones y Marketing" required></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="sigla_departamento">Sigla institucional</label></th>
                        <td>
                            <input type="text" id="sigla_departamento" name="sigla_departamento" class="regular-text" value="<?php echo $departamento_editar ? esc_attr($departamento_editar['sigla']) : ''; ?>" placeholder="Ejemplo: CM" maxlength="20" style="text-transform:uppercase;" required>
                            <p class="description">Debe ser única. Se usará para generar el código de los documentos (ejemplo: M-<strong>CM</strong>-1).</p>
                        </td>
                    </tr>
                </table>

                <p>
                    <?php if ($departamento_editar) : ?>
                        <button type="submit" name="gi_actualizar_departamento" class="button button-primary">Actualizar departamento</button>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional')); ?>" class="button">Cancelar edición</a>
                    <?php else : ?>
                        <button type="submit" name="gi_guardar_departamento" class="button button-primary">Guardar departamento</button>
                    <?php endif; ?>
                </p>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- ============ VENTANA: REGISTRO DE DEPARTAMENTOS ============ -->
<div class="gi-ventana" id="gi-ventana-departamentos" aria-hidden="true"
     <?php echo ($gi_dep_tipos_abierto > 0) ? 'data-gi-abrir="1"' : ''; ?>>
    <div class="gi-ventana-panel" role="dialog" aria-modal="true">
        <div class="gi-ventana-cabecera">
            <div>
                <span class="gi-ventana-kicker">Registro</span>
                <h2>Departamentos y sus tipos</h2>
            </div>
            <button type="button" class="gi-ventana-x gi-ventana-cerrar" aria-label="Cerrar">&times;</button>
        </div>

        <div class="gi-ventana-cuerpo">
            <?php if (empty($departamentos)) : ?>
                <p>No hay departamentos registrados todavía.</p>
            <?php else : ?>
                <div class="gi-ventana-buscador">
                    <input type="search" placeholder="Buscar departamento, sigla, subdirección o proceso..." data-gi-filtra="gi-lista-departamentos">
                </div>
                <p class="gi-ventana-sin-resultados" hidden>No se encontraron departamentos con ese texto.</p>

                <table class="widefat striped gi-tabla-departamentos">
                    <thead>
                        <tr><th>Proceso</th><th>Subdirección</th><th>Departamento</th><th>Sigla</th><th>Tipos asignados</th><th>Acciones</th></tr>
                    </thead>
                    <tbody id="gi-lista-departamentos">
                        <?php foreach ($departamentos as $dep) : ?>
                            <?php
                            $dep_id = intval($dep['id']);
                            $tipos_del_dep = isset($gi_tipos_por_dep[$dep_id]) ? $gi_tipos_por_dep[$dep_id] : array();
                            ?>
                            <tr data-gi-texto="<?php echo esc_attr($dep['nombre'] . ' ' . $dep['sigla'] . ' ' . $dep['nombre_subdireccion'] . ' ' . $dep['nombre_proceso']); ?>">
                                <td><?php echo esc_html($dep['nombre_proceso']); ?></td>
                                <td><?php echo esc_html($dep['nombre_subdireccion']); ?></td>
                                <td><strong><?php echo esc_html($dep['nombre']); ?></strong></td>
                                <td><span class="gi-sigla-chip"><?php echo esc_html($dep['sigla']); ?></span></td>
                                <td>
                                    <?php if (empty($tipos_del_dep)) : ?>
                                        <em class="gi-sin-tipos">Sin tipos — no puede recibir documentos</em>
                                    <?php else : ?>
                                        <?php foreach ($tipos_del_dep as $ta) : ?>
                                            <span class="gi-tipo-chip"><?php echo esc_html($ta['nombre'] . ' (' . $ta['sigla'] . ')'); ?></span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="gi-acciones">
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional&gi_tipos_dep=' . $dep_id)); ?>" class="button button-small">Gestionar tipos</a>
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional&editar_departamento=' . $dep_id)); ?>" class="button button-small">Editar</a>
                                        <form method="POST" <?php echo gi_atributos_confirmacion('departamento', $dep['id']); ?>>
                                            <?php wp_nonce_field('gi_eliminar_departamento_' . $dep_id, 'gi_eliminar_departamento_nonce'); ?>
                                            <input type="hidden" name="departamento_id_eliminar" value="<?php echo esc_attr($dep_id); ?>">
                                            <button type="submit" name="gi_eliminar_departamento" class="button button-small gi-btn-eliminar">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="gi-ventana-pie">
            <button type="button" class="button gi-ventana-cerrar">Cerrar</button>
        </div>
    </div>
</div>

<?php
// ============ VENTANA: GESTIONAR TIPOS DE UN DEPARTAMENTO ============
// Solo se construye la del departamento elegido, no una por cada fila.
if ($gi_dep_tipos_abierto > 0) :
    $gi_dep_actual = gi_obtener_departamento_por_id($gi_dep_tipos_abierto);
    if ($gi_dep_actual) :
        $gi_tipos_actuales = isset($gi_tipos_por_dep[$gi_dep_tipos_abierto]) ? $gi_tipos_por_dep[$gi_dep_tipos_abierto] : array();

        $gi_ids_asignados = array();
        foreach ($gi_tipos_actuales as $ta) {
            $gi_ids_asignados[intval($ta['tipo_documento_id'])] = true;
        }
        $gi_tipos_libres = array();
        foreach ($tipos as $t) {
            if (!isset($gi_ids_asignados[intval($t['id'])])) {
                $gi_tipos_libres[] = $t;
            }
        }
        ?>
        <div class="gi-ventana gi-ventana-tipos" id="gi-ventana-gestionar-tipos" aria-hidden="true" data-gi-abrir="1">
            <div class="gi-ventana-panel" role="dialog" aria-modal="true">
                <div class="gi-ventana-cabecera">
                    <div>
                        <span class="gi-ventana-kicker">Tipos de documento</span>
                        <h2><?php echo esc_html($gi_dep_actual['nombre'] . ' (' . $gi_dep_actual['sigla'] . ')'); ?></h2>
                    </div>
                    <button type="button" class="gi-ventana-x gi-ventana-cerrar" aria-label="Cerrar">&times;</button>
                </div>

                <div class="gi-ventana-cuerpo">
                    <?php if (empty($tipos)) : ?>
                        <p>El catálogo está vacío. Crea tipos en la pestaña <strong>Catálogo de tipos</strong>.</p>
                    <?php else : ?>

                        <?php if (empty($gi_tipos_libres)) : ?>
                            <p class="description">Este departamento ya tiene todos los tipos del catálogo.</p>
                        <?php else : ?>
                            <form method="POST">
                                <?php wp_nonce_field('gi_asignar_tipos', 'gi_asignar_tipos_nonce'); ?>
                                <input type="hidden" name="asignar_departamento_id" value="<?php echo esc_attr($gi_dep_tipos_abierto); ?>">

                                <p class="description">Marca los tipos que quieras añadir a este departamento:</p>
                                <div class="gi-checklist">
                                    <?php foreach ($gi_tipos_libres as $t) : ?>
                                        <label class="gi-checklist-item">
                                            <input type="checkbox" name="tipos_seleccionados[]" value="<?php echo esc_attr($t['id']); ?>">
                                            <span><strong><?php echo esc_html($t['nombre']); ?></strong>
                                                <span class="gi-sigla-chip"><?php echo esc_html($t['sigla']); ?></span>
                                                <br><small class="gi-codigo-previo">generará <?php echo esc_html($t['sigla'] . '-' . $gi_dep_actual['sigla'] . '-#'); ?></small>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p><button type="submit" name="gi_asignar_tipos" class="button button-primary">Añadir seleccionados</button></p>
                            </form>
                        <?php endif; ?>

                        <?php if (!empty($gi_tipos_actuales)) : ?>
                            <hr>
                            <p class="description">Tipos ya asignados:</p>
                            <table class="widefat striped gi-tabla-asignados">
                                <thead><tr><th>Tipo</th><th>Código base</th><th>Acción</th></tr></thead>
                                <tbody>
                                    <?php foreach ($gi_tipos_actuales as $ta) : ?>
                                        <tr>
                                            <td><strong><?php echo esc_html($ta['nombre']); ?></strong> <span class="gi-sigla-chip"><?php echo esc_html($ta['sigla']); ?></span></td>
                                            <td><code><?php echo esc_html($ta['sigla'] . '-' . $gi_dep_actual['sigla'] . '-#'); ?></code></td>
                                            <td>
                                                <form method="POST" <?php echo gi_atributos_confirmacion('par', $ta['tipo_departamento_id']); ?>>
                                                    <?php wp_nonce_field('gi_quitar_asignacion_' . $ta['tipo_departamento_id'], 'gi_quitar_asignacion_nonce'); ?>
                                                    <input type="hidden" name="tipo_departamento_id" value="<?php echo esc_attr($ta['tipo_departamento_id']); ?>">
                                                    <button type="submit" name="gi_quitar_asignacion" class="button button-small gi-btn-eliminar">Quitar</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                    <?php endif; ?>
                </div>

                <div class="gi-ventana-pie">
                    <button type="button" class="button gi-ventana-cerrar">Cerrar</button>
                </div>
            </div>
        </div>
        <?php
    endif;
endif;
