<?php

if (!defined('ABSPATH')) {
    exit;
}
?>

<div id="gi-tab-tipos" class="gi-tab-contenido <?php echo $tab_activa === 'gi-tab-tipos' ? 'gi-tab-visible' : ''; ?>">
    <div class="gi-card">
        <div class="gi-apartado-acciones">
            <?php echo gi_boton_limpiar('ir_tipos'); ?>
        </div>
        <h2><?php echo $tipo_editar ? 'Editar tipo de documento' : 'Registrar tipo de documento'; ?></h2>

        <p class="description" style="max-width:760px;">
            Los tipos de documento son un catálogo reutilizable. Un mismo tipo (por ejemplo "Manual") puede usarse en
            varios departamentos sin volver a crearlo. Su sigla es fija (Manual = M en todos lados).
        </p>

        <?php if ($tipo_editar) : ?>
            <div class="gi-modo-edicion">Estás editando el tipo: <strong><?php echo esc_html($tipo_editar['nombre']); ?></strong></div>
        <?php endif; ?>

        <?php gi_mostrar_aviso($mensaje_tipo); ?>
        <?php gi_mostrar_aviso($mensaje_actualizar_tipo); ?>
        <?php gi_mostrar_aviso($mensaje_eliminar_tipo); ?>

        <form method="POST" <?php echo $tipo_editar ? gi_atributos_confirmacion_editar('tipo de documento', 'el', $tipo_editar['nombre']) : ''; ?>>
            <?php if ($tipo_editar) : ?>
                <?php wp_nonce_field('gi_actualizar_tipo_' . $tipo_editar['id'], 'gi_actualizar_tipo_nonce'); ?>
                <input type="hidden" name="tipo_id_editar" value="<?php echo esc_attr($tipo_editar['id']); ?>">
            <?php else : ?>
                <?php wp_nonce_field('gi_guardar_tipo', 'gi_tipo_nonce'); ?>
            <?php endif; ?>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="nombre_tipo">Nombre del tipo</label></th>
                    <td><input type="text" id="nombre_tipo" name="nombre_tipo" class="regular-text" value="<?php echo $tipo_editar ? esc_attr($tipo_editar['nombre']) : ''; ?>" placeholder="Ejemplo: Manual" required></td>
                </tr>
                <tr>
                    <th scope="row"><label for="sigla_tipo">Sigla</label></th>
                    <td>
                        <input type="text" id="sigla_tipo" name="sigla_tipo" class="regular-text" value="<?php echo $tipo_editar ? esc_attr($tipo_editar['sigla']) : ''; ?>" placeholder="Ejemplo: M" maxlength="20" style="text-transform:uppercase;" required>
                        <p class="description">Debe ser única. Se usará al inicio del código: <strong>M</strong>-CM-1.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="descripcion_tipo">Descripción (opcional)</label></th>
                    <td><textarea id="descripcion_tipo" name="descripcion_tipo" class="large-text" rows="3"><?php echo $tipo_editar ? esc_textarea($tipo_editar['descripcion']) : ''; ?></textarea></td>
                </tr>
            </table>

            <p>
                <?php if ($tipo_editar) : ?>
                    <button type="submit" name="gi_actualizar_tipo" class="button button-primary">Actualizar tipo</button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional')); ?>" class="button">Cancelar edición</a>
                <?php else : ?>
                    <button type="submit" name="gi_guardar_tipo" class="button button-primary">Guardar tipo</button>
                <?php endif; ?>
            </p>
        </form>
    </div>

    <div class="gi-card">
        <div class="gi-apartado-acciones">
            <button type="button" class="gi-btn-catalogo" data-gi-ventana="gi-ventana-catalogo">
                <span class="gi-btn-catalogo-icono" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                </span>
                <span class="gi-btn-catalogo-texto">
                    <strong>Ver catálogo de tipos</strong>
                    <small><?php echo count($tipos); ?> tipo(s) registrado(s)</small>
                </span>
                <span class="gi-btn-catalogo-flecha" aria-hidden="true">&rsaquo;</span>
            </button>
        </div>
    </div>
</div>

<!-- Ventana: Catálogo de tipos -->
<div class="gi-ventana" id="gi-ventana-catalogo" aria-hidden="true">
    <div class="gi-ventana-panel" role="dialog" aria-modal="true">
        <div class="gi-ventana-cabecera">
            <div>
                <span class="gi-ventana-kicker">Catálogo</span>
                <h2>Tipos de documento</h2>
            </div>
            <button type="button" class="gi-ventana-x gi-ventana-cerrar" aria-label="Cerrar">&times;</button>
        </div>
        <div class="gi-ventana-cuerpo">
            <?php if (empty($tipos)) : ?>
                <p>No hay tipos de documento registrados todavía.</p>
            <?php else : ?>
                <div class="gi-ventana-buscador">
                    <input type="search" placeholder="Buscar por nombre o sigla…" data-gi-filtra="gi-tabla-catalogo-body">
                </div>
                <p class="gi-ventana-sin-resultados" hidden>No se encontraron tipos con ese texto.</p>
                <table class="widefat striped">
                    <thead>
                        <tr><th>ID</th><th>Nombre</th><th>Sigla</th><th>Fecha de creación</th><th>Acciones</th></tr>
                    </thead>
                    <tbody id="gi-tabla-catalogo-body">
                        <?php foreach ($tipos as $tipo) : ?>
                            <tr data-gi-texto="<?php echo esc_attr(strtolower($tipo['nombre'] . ' ' . $tipo['sigla'])); ?>">
                                <td><?php echo esc_html($tipo['id']); ?></td>
                                <td><strong><?php echo esc_html($tipo['nombre']); ?></strong></td>
                                <td><strong><?php echo esc_html($tipo['sigla']); ?></strong></td>
                                <td><?php echo esc_html($tipo['fecha_creacion']); ?></td>
                                <td>
                                    <div class="gi-acciones">
                                        <a href="<?php echo esc_url(admin_url('admin.php?page=gestor-institucional&editar_tipo=' . $tipo['id'])); ?>" class="button">Editar</a>
                                        <form method="POST" <?php echo gi_atributos_confirmacion('tipo_catalogo', $tipo['id']); ?>>
                                            <?php wp_nonce_field('gi_eliminar_tipo_' . $tipo['id'], 'gi_eliminar_tipo_nonce'); ?>
                                            <input type="hidden" name="tipo_id_eliminar" value="<?php echo esc_attr($tipo['id']); ?>">
                                            <button type="submit" name="gi_eliminar_tipo" class="button gi-btn-eliminar">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
