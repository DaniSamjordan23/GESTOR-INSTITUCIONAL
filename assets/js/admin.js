document.addEventListener('DOMContentLoaded', function () {

    /* ---------- Botón "Limpiar" instantáneo (pestañas simples) ---------- */
    (function () {
        var botones = document.querySelectorAll('.gi-btn-limpiar[data-gi-limpiar]');
        if (!botones.length) { return; }

        botones.forEach(function (boton) {
            boton.addEventListener('click', function (e) {
                // Solo intervenimos si el botón está dentro de una pestaña
                // (contenido) que podamos limpiar en el sitio.
                var pestana = boton.closest('.gi-tab-contenido');
                if (!pestana) { return; }

                e.preventDefault();

                // 1) Formularios: vaciar campos de texto y textareas.
                pestana.querySelectorAll('form input[type="text"], form textarea').forEach(function (campo) {
                    campo.value = '';
                });

                // 2) Selects: volver a la primera opción y desbloquear los que
                //    estaban bloqueados por el modo edición.
                pestana.querySelectorAll('form select').forEach(function (sel) {
                    sel.selectedIndex = 0;
                    if (sel.hasAttribute('data-gi-bloqueado')) {
                        sel.removeAttribute('data-gi-bloqueado');
                        sel.disabled = false;
                    }
                });

                // 3) Salir visualmente del modo edición: quitar el aviso azul y
                //    los campos ocultos de id de edición, que marcan "estoy
                //    editando esto".
                pestana.querySelectorAll('.gi-modo-edicion').forEach(function (el) { el.remove(); });
                pestana.querySelectorAll('input[type="hidden"][name$="_id_editar"]').forEach(function (el) { el.remove(); });

                // 4) Quitar de los formularios los atributos de confirmación de
                //    edición (para que un guardado posterior sea "crear", no
                //    "actualizar").
                pestana.querySelectorAll('form.gi-form-confirmar').forEach(function (f) {
                    ['data-gi-confirmaciones','data-gi-accion','data-gi-entidad','data-gi-etiqueta',
                     'data-gi-articulo','data-gi-nombre','data-gi-contexto','data-gi-impacto',
                     'data-gi-nota','data-gi-escribir'].forEach(function (a) { f.removeAttribute(a); });
                    f.classList.remove('gi-form-confirmar');
                });

                // 5) Limpiar la URL para que un refresco no reviva el estado.
                if (window.history && window.history.replaceState) {
                    var base = window.location.pathname + '?page=gestor-institucional';
                    window.history.replaceState({}, '', base);
                }

                // 6) Foco al primer campo, listo para escribir.
                var primero = pestana.querySelector('form input[type="text"], form select');
                if (primero) { primero.focus(); }
            });
        });
    })();

    /* ---------- Avisos: cerrar con X y auto-cierre ---------- */
    (function () {
        function ocultarAviso(aviso) {
            aviso.classList.add('gi-aviso-saliendo');
            // Quitar del DOM al terminar la transición para que no ocupe espacio.
            setTimeout(function () {
                if (aviso && aviso.parentNode) { aviso.parentNode.removeChild(aviso); }
            }, 320);
        }

        document.querySelectorAll('[data-gi-aviso]').forEach(function (aviso) {
            var cerrar = aviso.querySelector('.gi-aviso-cerrar');
            if (cerrar) {
                cerrar.addEventListener('click', function () { ocultarAviso(aviso); });
            }
            var ms = parseInt(aviso.getAttribute('data-gi-autocierre') || '0', 10);
            if (ms > 0) {
                setTimeout(function () { ocultarAviso(aviso); }, ms);
            }
        });
    })();

    /* ---------- Bienvenida del admin -> panel ---------- */
    (function () {
        var bienvenida = document.querySelector('[data-gi-bienvenida]');
        var panel = document.querySelector('[data-gi-panel-admin]');
        if (!bienvenida || !panel) { return; }

        var tarjeta = bienvenida.querySelector('[data-gi-abrir-panel]');
        if (tarjeta) {
            tarjeta.addEventListener('click', function () {
                bienvenida.hidden = true;
                panel.hidden = false;
                // Registrar en el historial para que "atrás" vuelva a la bienvenida.
                if (window.history && window.history.pushState) {
                    window.history.pushState({ giPanel: true }, '');
                }
                window.scrollTo({ top: 0, behavior: 'auto' });
            });
        }

        window.addEventListener('popstate', function () {
            // Al pulsar atrás, si el panel está visible, volver a la bienvenida.
            if (!panel.hidden) {
                panel.hidden = true;
                bienvenida.hidden = false;
            }
        });
    })();

    /* ---------- Pestañas ---------- */
    var botones = document.querySelectorAll('.gi-tab-btn');
    var paneles = document.querySelectorAll('.gi-tab-contenido');
    botones.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var destino = btn.getAttribute('data-tab');
            botones.forEach(function (b) { b.classList.toggle('gi-tab-activa', b === btn); });
            paneles.forEach(function (p) {
                p.classList.toggle('gi-tab-visible', p.id === destino);
            });
        });
    });

    /* ---------- Cascada dependiente ---------- */
    function aplicarCascada(selectHijo) {
        var selectPadre = document.getElementById(selectHijo.getAttribute('data-gi-cascada-padre'));
        if (!selectPadre) { return; }

        // Filtro opcional de dos niveles: por ejemplo, los departamentos se
        // pueden acotar por subdirección (padre) o, si no hay ninguna elegida,
        // por proceso (abuelo).
        var selectAbuelo = document.getElementById(selectHijo.getAttribute('data-gi-cascada-abuelo') || '');

        // Con "todos", un padre vacío muestra TODAS las opciones en vez de
        // bloquear el selector. Sin él (formularios de alta) se mantiene el
        // bloqueo, porque ahí elegir el padre es obligatorio.
        var permiteTodos = selectHijo.getAttribute('data-gi-cascada-todos') === '1';
        var textoTodos = selectHijo.getAttribute('data-gi-texto-todos') || 'Selecciona una opción';

        var opciones = Array.prototype.slice.call(selectHijo.querySelectorAll('option'))
            .filter(function (o) { return o.value !== ''; })
            .map(function (o) {
                return {
                    valor: o.value,
                    texto: o.textContent,
                    padre: o.getAttribute('data-gi-padre') || '',
                    abuelo: o.getAttribute('data-gi-abuelo') || ''
                };
            });

        var preseleccion = selectHijo.getAttribute('data-gi-seleccion') || '';

        function filtrar(limpiar) {
            var valorPadre = selectPadre.value;
            var valorAbuelo = selectAbuelo ? selectAbuelo.value : '';
            var previa = limpiar ? '' : (preseleccion || selectHijo.value);

            var hijos;
            if (valorPadre !== '') {
                hijos = opciones.filter(function (o) { return o.padre === valorPadre; });
            } else if (valorAbuelo !== '') {
                hijos = opciones.filter(function (o) { return o.abuelo === valorAbuelo; });
            } else if (permiteTodos) {
                hijos = opciones;
            } else {
                hijos = null; // sin padre y sin "todos": bloquear
            }

            selectHijo.innerHTML = '';

            var vacio = document.createElement('option');
            vacio.value = '';
            vacio.textContent = (hijos === null) ? 'Primero selecciona arriba' : textoTodos;
            selectHijo.appendChild(vacio);

            if (hijos === null) {
                selectHijo.disabled = true;
                preseleccion = '';
                return;
            }

            hijos.forEach(function (o) {
                var opt = document.createElement('option');
                opt.value = o.valor;
                opt.textContent = o.texto;
                if (o.padre !== '') { opt.setAttribute('data-gi-padre', o.padre); }
                if (o.abuelo !== '') { opt.setAttribute('data-gi-abuelo', o.abuelo); }
                selectHijo.appendChild(opt);
            });

            // Si el select está bloqueado a propósito (edición: la ubicación no
            // se cambia), la cascada no lo reactiva.
            if (selectHijo.hasAttribute('data-gi-bloqueado')) {
                selectHijo.disabled = true;
            } else {
                selectHijo.disabled = hijos.length === 0;
            }
            var existe = hijos.some(function (o) { return String(o.valor) === String(previa); });
            selectHijo.value = existe ? previa : '';
            preseleccion = '';
            selectHijo.dispatchEvent(new Event('change'));
        }

        selectPadre.addEventListener('change', function () { filtrar(true); });
        if (selectAbuelo) {
            selectAbuelo.addEventListener('change', function () { filtrar(true); });
        }
        filtrar(false);
    }

    document.querySelectorAll('select[data-gi-cascada-padre]').forEach(aplicarCascada);

    /* ---------- Autoenvío al cambiar un selector ----------
       Importante: la cascada rellena los desplegables y dispara un evento
       'change' por programa. Si enviáramos el formulario en ese caso, la
       página se recargaría sola en bucle. Por eso solo se envía cuando el
       cambio lo hizo una persona (isTrusted). */
    document.querySelectorAll('[data-gi-autoenviar]').forEach(function (select) {
        select.addEventListener('change', function (evento) {
            if (!evento.isTrusted) { return; }
            if (select.form) { select.form.submit(); }
        });
    });

    /* ---------- Carga rápida: cadena obligatoria y panel del destino ---------- */
    var selPar = document.getElementById('gi_sel_par');
    if (selPar) {
        var avisoSinDestino = document.getElementById('gi-sin-destino');

        // Si un nivel de la cadena se queda sin opciones, decir por qué y
        // hacia dónde ir, en vez de dejar un desplegable muerto.
        var eslabones = [
            { padre: 'gi_sel_proceso',      hijo: 'gi_sel_subdireccion', aviso: 'gi-vacio-sub' },
            { padre: 'gi_sel_subdireccion', hijo: 'gi_sel_departamento', aviso: 'gi-vacio-dep' },
            { padre: 'gi_sel_departamento', hijo: 'gi_sel_par',          aviso: 'gi-vacio-par' }
        ];

        function revisarEslabones() {
            eslabones.forEach(function (paso) {
                var padre = document.getElementById(paso.padre);
                var hijo = document.getElementById(paso.hijo);
                var aviso = document.getElementById(paso.aviso);
                if (!padre || !hijo || !aviso) { return; }

                var conOpciones = hijo.querySelectorAll('option[value]:not([value=""])').length;
                aviso.hidden = !(padre.value !== '' && conOpciones === 0);
            });
        }

        function mostrarPanelDestino() {
            var elegido = selPar.value;
            var hayUno = false;

            document.querySelectorAll('[data-gi-panel-par]').forEach(function (panel) {
                var coincide = elegido !== '' && panel.getAttribute('data-gi-panel-par') === elegido;
                panel.hidden = !coincide;
                if (coincide) { hayUno = true; }
            });

            if (avisoSinDestino) { avisoSinDestino.hidden = hayUno; }
            revisarEslabones();
        }

        ['gi_sel_proceso', 'gi_sel_subdireccion', 'gi_sel_departamento', 'gi_sel_par'].forEach(function (id) {
            var select = document.getElementById(id);
            if (select) { select.addEventListener('change', mostrarPanelDestino); }
        });

        mostrarPanelDestino();
    }

    /* ---------- Ventanas de registro ---------- */

    function abrirVentana(ventana) {
        if (!ventana) { return; }
        ventana.classList.add('gi-ventana-abierta');
        ventana.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        var buscador = ventana.querySelector('.gi-ventana-buscador input');
        if (buscador) { setTimeout(function () { buscador.focus(); }, 50); }
    }

    function cerrarVentana(ventana) {
        if (!ventana) { return; }
        ventana.classList.remove('gi-ventana-abierta');
        ventana.setAttribute('aria-hidden', 'true');
        // Solo liberar el desplazamiento si no queda otra ventana abierta.
        if (!document.querySelector('.gi-ventana.gi-ventana-abierta')) {
            document.body.style.overflow = '';
        }
    }

    document.addEventListener('click', function (evento) {
        var abrir = evento.target.closest('[data-gi-ventana]');
        if (abrir) {
            evento.preventDefault();
            abrirVentana(document.getElementById(abrir.getAttribute('data-gi-ventana')));
            return;
        }

        var cerrar = evento.target.closest('.gi-ventana-cerrar');
        if (cerrar) {
            evento.preventDefault();
            cerrarVentana(cerrar.closest('.gi-ventana'));
            return;
        }
    });

    // Clic en el fondo cierra la ventana
    document.querySelectorAll('.gi-ventana').forEach(function (ventana) {
        ventana.addEventListener('click', function (e) {
            if (e.target === ventana) { cerrarVentana(ventana); }
        });
    });

    // Escape cierra la ventana más alta (si no hay confirmación abierta)
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') { return; }
        if (document.querySelector('.gi-confirmar.gi-confirmar-visible')) { return; }
        var abiertas = document.querySelectorAll('.gi-ventana.gi-ventana-abierta');
        if (abiertas.length) { cerrarVentana(abiertas[abiertas.length - 1]); }
    });

    // Abrir automáticamente las ventanas que el servidor marque
    document.querySelectorAll('.gi-ventana[data-gi-abrir="1"]').forEach(abrirVentana);

    /* ---------- Buscadores dentro de las ventanas ---------- */

    function normalizarTexto(t) {
        return (t || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    document.querySelectorAll('[data-gi-filtra]').forEach(function (input) {
        input.addEventListener('input', function () {
            var termino = normalizarTexto(input.value.trim());
            var contenedor = document.getElementById(input.getAttribute('data-gi-filtra'));
            if (!contenedor) { return; }

            var filas = contenedor.querySelectorAll('[data-gi-texto]');
            var visibles = 0;

            filas.forEach(function (fila) {
                var coincide = termino === '' ||
                    normalizarTexto(fila.getAttribute('data-gi-texto')).indexOf(termino) !== -1;
                fila.style.display = coincide ? '' : 'none';
                if (coincide) { visibles++; }
            });

            var aviso = contenedor.closest('.gi-ventana-cuerpo');
            aviso = aviso ? aviso.querySelector('.gi-ventana-sin-resultados') : contenedor.parentElement.querySelector('.gi-ventana-sin-resultados');
            if (aviso) { aviso.hidden = visibles > 0; }
        });
    });

    /* ---------- Doble confirmación ---------- */
    var confirmados = new WeakSet();
    var dialogo = null;

    // Respaldo para navegadores sin evento.submitter: recordar el último botón
    // de envío pulsado dentro de un formulario con confirmación.
    var ultimoBoton = null;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('button[type="submit"], input[type="submit"]') : null;
        if (btn && btn.form && btn.form.classList && btn.form.classList.contains('gi-form-confirmar')) {
            ultimoBoton = btn;
        }
    }, true);

    function crearDialogo() {
        if (dialogo) { return dialogo; }
        dialogo = document.createElement('div');
        dialogo.className = 'gi-confirmar';
        dialogo.innerHTML =
            '<div class="gi-confirmar-panel" role="dialog" aria-modal="true">' +
                '<div class="gi-confirmar-icono" aria-hidden="true">!</div>' +
                '<p class="gi-confirmar-paso"></p>' +
                '<h2></h2>' +
                '<p class="gi-confirmar-texto"></p>' +
                '<ul class="gi-confirmar-impacto" hidden></ul>' +
                '<div class="gi-confirmar-escribir" hidden>' +
                    '<label class="gi-confirmar-escribir-label">' +
                        'Escribe <strong class="gi-confirmar-escribir-nombre"></strong> para confirmar' +
                    '</label>' +
                    '<input type="text" class="gi-confirmar-escribir-input" autocomplete="off" ' +
                           'autocapitalize="off" autocorrect="off" spellcheck="false">' +
                    '<p class="gi-confirmar-escribir-pista">Debe coincidir exactamente, mayúsculas incluidas.</p>' +
                '</div>' +
                '<div class="gi-confirmar-acciones">' +
                    '<button type="button" class="gi-confirmar-no">No, cancelar</button>' +
                    '<button type="button" class="gi-confirmar-si"></button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(dialogo);
        return dialogo;
    }

    /* Un paso de la cadena.
       opciones: { paso, total, accion, entidad, etiqueta, nombre, contexto,
                   detalle, escribir }
       "escribir" solo llega en el último paso: convierte el diálogo en una
       casilla donde hay que teclear el nombre exacto. */
    function preguntar(opciones, alConfirmar) {
        var d = crearDialogo();
        var no = d.querySelector('.gi-confirmar-no');
        var si = d.querySelector('.gi-confirmar-si');
        var caja = d.querySelector('.gi-confirmar-escribir');
        var campo = d.querySelector('.gi-confirmar-escribir-input');
        var lista = d.querySelector('.gi-confirmar-impacto');

        var esUltimo = opciones.paso === opciones.total;
        var pideTexto = esUltimo && !!opciones.escribir;

        function cerrar() {
            d.classList.remove('gi-confirmar-visible');
            document.removeEventListener('keydown', teclas);
            campo.value = '';
            campo.oninput = null;
            si.onclick = null;
            no.onclick = null;
        }
        function teclas(e) {
            if (e.key === 'Escape') { cerrar(); }
            if (e.key === 'Enter' && pideTexto && !si.disabled) { e.preventDefault(); si.click(); }
        }

        d.querySelector('.gi-confirmar-paso').textContent =
            'Confirmación ' + opciones.paso + ' de ' + opciones.total;

        /* --- Título --- */
        var h2 = d.querySelector('h2');
        if (opciones.paso === 1) {
            h2.textContent = '¿Seguro que deseas ' + opciones.accion + ' ' + opciones.entidad + '?';
        } else if (pideTexto) {
            h2.textContent = 'Confirma escribiendo el nombre';
        } else {
            h2.textContent = 'Revisa lo que se va a eliminar';
        }

        /* --- Texto --- */
        var texto = d.querySelector('.gi-confirmar-texto');
        var esEliminar = (opciones.accion === 'eliminar');
        if (pideTexto) {
            if (esEliminar) {
                texto.textContent = 'Estás eliminando ' + (opciones.articulo || 'el') + ' ' + (opciones.etiqueta || 'elemento') +
                    ' «' + opciones.nombre + '»' +
                    (opciones.contexto ? ' ' + opciones.contexto : '') + '. Esta acción no se puede deshacer.';
            } else {
                texto.textContent = 'Vas a modificar ' + (opciones.articulo || 'el') + ' ' + (opciones.etiqueta || 'elemento') +
                    ' «' + opciones.nombre + '»' +
                    (opciones.contexto ? ' ' + opciones.contexto : '') + '. Escribe su nombre actual para confirmar.';
            }
        } else if (opciones.paso > 1 && opciones.impacto && opciones.impacto.length) {
            texto.textContent = 'Se eliminará también todo lo siguiente. Esto no se puede deshacer.';
        } else if (opciones.paso > 1) {
            texto.textContent = 'No arrastra ningún elemento: está vacío.';
        } else if (opciones.paso < opciones.total) {
            texto.textContent = 'Se pedirá una confirmación más.';
        } else {
            texto.textContent = 'Última confirmación. El cambio se aplicará al continuar.';
        }

        /* --- Lista de impacto (solo en el paso intermedio) --- */
        if (!pideTexto && opciones.paso > 1 && opciones.impacto && opciones.impacto.length) {
            lista.innerHTML = '';
            opciones.impacto.forEach(function (linea) {
                var li = document.createElement('li');
                li.textContent = linea;
                lista.appendChild(li);
            });
            if (opciones.nota) {
                var liNota = document.createElement('li');
                liNota.className = 'gi-confirmar-nota';
                liNota.textContent = opciones.nota;
                lista.appendChild(liNota);
            }
            lista.hidden = false;
        } else {
            lista.hidden = true;
        }

        /* --- Casilla de texto --- */
        if (pideTexto) {
            d.querySelector('.gi-confirmar-escribir-nombre').textContent = opciones.escribir;
            caja.hidden = false;
            si.disabled = true;
            si.textContent = esEliminar ? 'Eliminar definitivamente' : 'Guardar cambios';
            campo.oninput = function () {
                si.disabled = campo.value.trim() !== opciones.escribir;
            };
        } else {
            caja.hidden = true;
            si.disabled = false;
            si.textContent = esUltimo ? 'Sí, ' + opciones.accion : 'Sí, continuar';
        }

        no.onclick = cerrar;
        si.onclick = function () {
            if (si.disabled) { return; }
            var escrito = pideTexto ? campo.value.trim() : null;
            cerrar();
            alConfirmar(escrito);
        };

        d.classList.add('gi-confirmar-visible');
        document.addEventListener('keydown', teclas);
        setTimeout(function () { (pideTexto ? campo : no).focus(); }, 30);
    }

    function cadenaConfirmaciones(config, form) {
        function paso(n) {
            var opciones = {
                paso: n,
                total: config.total,
                accion: config.accion,
                entidad: config.entidad,
                etiqueta: config.etiqueta,
                nombre: config.nombre,
                contexto: config.contexto,
                nota: config.nota,
                impacto: config.impacto,
                escribir: config.escribir
            };

            preguntar(opciones, function (escrito) {
                if (n < config.total) { paso(n + 1); return; }

                // El texto tecleado viaja al servidor, que lo vuelve a
                // comprobar: el diálogo es comodidad, no la protección.
                if (escrito !== null) {
                    var previo = form.querySelector('input[data-gi-confirmacion="1"]');
                    if (previo) { previo.remove(); }
                    var oculto = document.createElement('input');
                    oculto.type = 'hidden';
                    oculto.name = 'gi_confirmacion_texto';
                    oculto.value = escrito;
                    oculto.setAttribute('data-gi-confirmacion', '1');
                    form.appendChild(oculto);
                }

                confirmados.add(form);
                if (typeof form.requestSubmit === 'function') { form.requestSubmit(); }
                else { form.submit(); }
            });
        }
        paso(1);
    }

    document.addEventListener('submit', function (evento) {
        var form = evento.target;
        if (!form.classList || !form.classList.contains('gi-form-confirmar')) { return; }
        if (confirmados.has(form)) { return; }
        evento.preventDefault();

        // El botón que disparó el envío se pierde en un submit programático.
        // Lo capturamos y lo insertamos como campo oculto para que su name/value
        // llegue igual al servidor (los controladores dependen de ese name).
        var disparador = evento.submitter || ultimoBoton;
        if (disparador && disparador.name) {
            var previo = form.querySelector('input[type="hidden"][data-gi-boton="1"]');
            if (previo) { previo.remove(); }
            var oculto = document.createElement('input');
            oculto.type = 'hidden';
            oculto.name = disparador.name;
            oculto.value = disparador.value || '1';
            oculto.setAttribute('data-gi-boton', '1');
            form.appendChild(oculto);
        }

        var impacto = (form.getAttribute('data-gi-impacto') || '')
            .split('|')
            .map(function (x) { return x.trim(); })
            .filter(Boolean);

        cadenaConfirmaciones({
            total:    parseInt(form.getAttribute('data-gi-confirmaciones') || '2', 10),
            accion:   form.getAttribute('data-gi-accion') || 'continuar',
            entidad:  form.getAttribute('data-gi-entidad') || 'este elemento',
            etiqueta: form.getAttribute('data-gi-etiqueta') || '',
            articulo: form.getAttribute('data-gi-articulo') || 'el',
            nombre:   form.getAttribute('data-gi-nombre') || '',
            contexto: form.getAttribute('data-gi-contexto') || '',
            nota:     form.getAttribute('data-gi-nota') || '',
            impacto:  impacto,
            escribir: form.getAttribute('data-gi-escribir') || ''
        }, form);
    });
});
