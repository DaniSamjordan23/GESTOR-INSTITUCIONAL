<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Pestaña "Procesos / Subdirecciones" (niveles 1 y 2).
 *
 * Los listados NO se muestran de entrada: cada apartado tiene un botón
 * "Ver registro" que abre una ventana con la tabla, su buscador y las
 * acciones de editar y eliminar. Así la pantalla queda despejada para lo
 * que de verdad se hace aquí, que es dar de alta.
 */
?>

<div id="gi-tab-estructura" class="gi-tab-contenido <?php echo $tab_activa === 'gi-tab-estructura' ? 'gi-tab-visible' : ''; ?>">

    <!-- ============ NIVEL 1: PROCESOS ============ -->
    <div class="gi-nivel-encabezado">
        <span class="gi-nivel-num">1</span>
        <div>
            <h2 class="gi-nivel-titulo">Procesos</h2>
            <p class="gi-nivel-ayuda">El primer nivel de la estructura. Todo cuelga de aquí.</p>
        </div>
    </div>

    <div class="gi-card">
        <div class="gi-apartado-acciones">
            <?php echo gi_boton_limpiar(''); ?>
            <button type="button" class="button gi-ver-registro" data-gi-ventana="gi-ventana-procesos">
                Ver registro de procesos (<?php echo count($procesos); ?>)
            </button>
        </div>

        <h2><?php echo $proceso_editar ? 'Editar proceso' : 'Registrar tipo de proceso'; ?></h2>

        <?php if ($proceso_editar) : ?>
            <div class="gi-modo-edicion">Estás editando el proceso: <strong><?php echo esc_html($proceso_editar['nombre']); ?></strong></div>
        <?php endif; ?>

        <?php gi_mostrar_aviso($mensaje_proceso); ?>
        <?php gi_mostrar_aviso($mensaje_actualizar_proceso); ?>
        <?php gi_mostrar_aviso($mensaje_eliminar_proceso); ?>

        <form method="POST" <?php echo $proceso_editar ? gi_atributos_confirmacion_editar('proceso', 'el', $proceso_editar['nombre']) : ''; ?>>
            <?php if ($proceso_editar) : ?>
                <?php wp_nonce_field('gi_actualizar_proceso_' . $proceso_editar['id'], 'gi_actualizar_proceso_nonce'); ?>
                <input type="hidden" name="proceso_id_editar" value="<?php echo esc_attr($proceso_editar['id']); ?>">
            <?php else : ?>
                <?php wp_nonce_field('gi_guardar_proceso', 'gi_proceso_nonce'); ?>
            <?php endif; ?>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="nombre_proceso">Nombre del proceso</label></th>
                    <td><input type="text" id="nombre_proceso" name="nombre_proceso" class="regular-text" value="<?php echo $proceso_editar ? esc_attr($proceso_editar['nombre']) : ''; ?>" placeholder="Ejemplo: Procesos de Dirección" required></td>
                </tr>
                <tr>
                    <th scope="row"><label for="descripcion_proceso">Descripción (opcional)</label></th>
                    <td><textarea id="descripcion_proceso" name="descripcion_proceso" class="large-text" rows="2"><?php echo $proceso_editar ? esc_textarea($proceso_editar['descripcion']) : ''; ?></textarea></td>
                </tr>
            </table>

            <p>
                <?php if ($proceso_editar) : ?>
                    <button type="submit" name="gi_actualizar_proceso" class="button button-primary">Actualizar proceso</button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional')); ?>" class="button">Cancelar edición</a>
                <?php else : ?>
                    <button type="submit" name="gi_guardar_proceso" class="button button-primary">Guardar proceso</button>
                <?php endif; ?>
            </p>
        </form>
    </div>

    <!-- ============ NIVEL 2: SUBDIRECCIONES ============ -->
    <div class="gi-nivel-encabezado">
        <span class="gi-nivel-num">2</span>
        <div>
            <h2 class="gi-nivel-titulo">Subdirecciones</h2>
            <p class="gi-nivel-ayuda">Cada subdirección pertenece a un proceso.</p>
        </div>
    </div>

    <div class="gi-card">
        <div class="gi-apartado-acciones">
            <button type="button" class="button gi-ver-registro" data-gi-ventana="gi-ventana-subdirecciones">
                Ver registro de subdirecciones (<?php echo count($subdirecciones); ?>)
            </button>
        </div>

        <h2><?php echo $subdireccion_editar ? 'Editar subdirección' : 'Registrar subdirección'; ?></h2>

        <?php if ($subdireccion_editar) : ?>
            <div class="gi-modo-edicion">Estás editando la subdirección: <strong><?php echo esc_html($subdireccion_editar['nombre']); ?></strong></div>
        <?php endif; ?>

        <?php gi_mostrar_aviso($mensaje_subdireccion); ?>
        <?php gi_mostrar_aviso($mensaje_actualizar_subdireccion); ?>
        <?php gi_mostrar_aviso($mensaje_eliminar_subdireccion); ?>

        <?php if (empty($procesos)) : ?>
            <p>Primero debes registrar un proceso para poder crear subdirecciones.</p>
        <?php else : ?>
            <form method="POST" <?php echo $subdireccion_editar ? gi_atributos_confirmacion_editar('subdirección', 'la', $subdireccion_editar['nombre']) : ''; ?>>
                <?php if ($subdireccion_editar) : ?>
                    <?php wp_nonce_field('gi_actualizar_subdireccion_' . $subdireccion_editar['id'], 'gi_actualizar_subdireccion_nonce'); ?>
                    <input type="hidden" name="subdireccion_id_editar" value="<?php echo esc_attr($subdireccion_editar['id']); ?>">
                <?php else : ?>
                    <?php wp_nonce_field('gi_guardar_subdireccion', 'gi_subdireccion_nonce'); ?>
                <?php endif; ?>

                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="subdireccion_proceso_id">Proceso</label></th>
                        <td>
                            <select id="subdireccion_proceso_id" name="subdireccion_proceso_id" required
                                    <?php echo $subdireccion_editar ? 'disabled' : ''; ?>>
                                <option value="">Selecciona un proceso</option>
                                <?php foreach ($procesos as $proc) : ?>
                                    <option value="<?php echo esc_attr($proc['id']); ?>" <?php selected($subdireccion_editar ? intval($subdireccion_editar['proceso_id']) : 0, intval($proc['id'])); ?>><?php echo esc_html($proc['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($subdireccion_editar) : ?>
                                <?php // Al editar, el proceso queda fijo. El select va "disabled" (no se
                                      // envía), así que se manda el valor original por un campo oculto. ?>
                                <input type="hidden" name="subdireccion_proceso_id" value="<?php echo esc_attr($subdireccion_editar['proceso_id']); ?>">
                                <p class="description">No se puede cambiar el proceso al editar. Para moverla, elimínala y créala en el proceso deseado.</p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="nombre_subdireccion">Nombre de la subdirección</label></th>
                        <td><input type="text" id="nombre_subdireccion" name="nombre_subdireccion" class="regular-text" value="<?php echo $subdireccion_editar ? esc_attr($subdireccion_editar['nombre']) : ''; ?>" placeholder="Ejemplo: Dirección general" required></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="descripcion_subdireccion">Descripción (opcional)</label></th>
                        <td><textarea id="descripcion_subdireccion" name="descripcion_subdireccion" class="large-text" rows="2"><?php echo $subdireccion_editar ? esc_textarea($subdireccion_editar['descripcion']) : ''; ?></textarea></td>
                    </tr>
                </table>

                <p>
                    <?php if ($subdireccion_editar) : ?>
                        <button type="submit" name="gi_actualizar_subdireccion" class="button button-primary">Actualizar subdirección</button>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional')); ?>" class="button">Cancelar edición</a>
                    <?php else : ?>
                        <button type="submit" name="gi_guardar_subdireccion" class="button button-primary">Guardar subdirección</button>
                    <?php endif; ?>
                </p>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- ============ VENTANA: REGISTRO DE PROCESOS ============ -->
<div class="gi-ventana" id="gi-ventana-procesos" aria-hidden="true">
    <div class="gi-ventana-panel" role="dialog" aria-modal="true">
        <div class="gi-ventana-cabecera">
            <div>
                <span class="gi-ventana-kicker">Registro</span>
                <h2>Procesos</h2>
            </div>
            <button type="button" class="gi-ventana-x gi-ventana-cerrar" aria-label="Cerrar">&times;</button>
        </div>

        <div class="gi-ventana-cuerpo">
            <?php if (empty($procesos)) : ?>
                <p>No hay procesos registrados todavía.</p>
            <?php else : ?>
                <div class="gi-ventana-buscador">
                    <input type="search" placeholder="Buscar proceso..." data-gi-filtra="gi-lista-procesos">
                </div>
                <p class="gi-ventana-sin-resultados" hidden>No se encontraron procesos con ese texto.</p>

                <table class="widefat striped">
                    <thead><tr><th>Nombre</th><th>Fecha de creación</th><th>Acciones</th></tr></thead>
                    <tbody id="gi-lista-procesos">
                        <?php foreach ($procesos as $proc) : ?>
                            <tr data-gi-texto="<?php echo esc_attr($proc['nombre']); ?>">
                                <td><strong><?php echo esc_html($proc['nombre']); ?></strong></td>
                                <td><?php echo esc_html($proc['fecha_creacion']); ?></td>
                                <td>
                                    <div class="gi-acciones">
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional&editar_proceso=' . $proc['id'])); ?>" class="button button-small">Editar</a>
                                        <form method="POST" <?php echo gi_atributos_confirmacion('proceso', $proc['id']); ?>>
                                            <?php wp_nonce_field('gi_eliminar_proceso_' . $proc['id'], 'gi_eliminar_proceso_nonce'); ?>
                                            <input type="hidden" name="proceso_id_eliminar" value="<?php echo esc_attr($proc['id']); ?>">
                                            <button type="submit" name="gi_eliminar_proceso" class="button button-small gi-btn-eliminar">Eliminar</button>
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

<!-- ============ VENTANA: REGISTRO DE SUBDIRECCIONES ============ -->
<div class="gi-ventana" id="gi-ventana-subdirecciones" aria-hidden="true">
    <div class="gi-ventana-panel" role="dialog" aria-modal="true">
        <div class="gi-ventana-cabecera">
            <div>
                <span class="gi-ventana-kicker">Registro</span>
                <h2>Subdirecciones</h2>
            </div>
            <button type="button" class="gi-ventana-x gi-ventana-cerrar" aria-label="Cerrar">&times;</button>
        </div>

        <div class="gi-ventana-cuerpo">
            <?php if (empty($subdirecciones)) : ?>
                <p>No hay subdirecciones registradas todavía.</p>
            <?php else : ?>
                <div class="gi-ventana-buscador">
                    <input type="search" placeholder="Buscar subdirección o proceso..." data-gi-filtra="gi-lista-subdirecciones">
                </div>
                <p class="gi-ventana-sin-resultados" hidden>No se encontraron subdirecciones con ese texto.</p>

                <table class="widefat striped">
                    <thead><tr><th>Proceso</th><th>Subdirección</th><th>Fecha de creación</th><th>Acciones</th></tr></thead>
                    <tbody id="gi-lista-subdirecciones">
                        <?php foreach ($subdirecciones as $sub) : ?>
                            <tr data-gi-texto="<?php echo esc_attr($sub['nombre'] . ' ' . $sub['nombre_proceso']); ?>">
                                <td><?php echo esc_html($sub['nombre_proceso']); ?></td>
                                <td><strong><?php echo esc_html($sub['nombre']); ?></strong></td>
                                <td><?php echo esc_html($sub['fecha_creacion']); ?></td>
                                <td>
                                    <div class="gi-acciones">
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional&editar_subdireccion=' . $sub['id'])); ?>" class="button button-small">Editar</a>
                                        <form method="POST" <?php echo gi_atributos_confirmacion('subdireccion', $sub['id']); ?>>
                                            <?php wp_nonce_field('gi_eliminar_subdireccion_' . $sub['id'], 'gi_eliminar_subdireccion_nonce'); ?>
                                            <input type="hidden" name="subdireccion_id_eliminar" value="<?php echo esc_attr($sub['id']); ?>">
                                            <button type="submit" name="gi_eliminar_subdireccion" class="button button-small gi-btn-eliminar">Eliminar</button>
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
