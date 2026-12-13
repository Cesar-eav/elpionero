{{-- Todo pasa en el navegador: los correos pegados no se envían al servidor --}}
<x-panel titulo="Limpiador de correos" intro="Pega texto con correos, en cualquier formato, y saca la lista sin repetidos, en grupos de 100. Nada se envía al servidor.">
    <div class="grid gap-x-10 gap-y-10 lg:grid-cols-2">
        <div class="min-w-0 space-y-4">
            <div>
                <div class="mb-1.5 flex flex-wrap items-baseline justify-between gap-x-4">
                    <label for="input-emails" class="font-bold">Pega tus correos aquí</label>
                    <span class="menor">Correos detectados: <strong id="input-count">0</strong></span>
                </div>
                <textarea id="input-emails" rows="15" class="campo block resize-y !font-mono !text-sm" oninput="actualizarContadorEntrada()"
                    placeholder="ejemplo@mail.com&#10;Juan Pérez <juan@mail.com>&#10;maria@mail.com, pedro@mail.com&#10;<contacto@empresa.cl>"></textarea>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="button" onclick="limpiarCorreos()" class="boton-tinta flex-1">Limpiar y extraer correos</button>
                <button type="button" onclick="limpiarTodo()" class="boton-linea">Borrar todo</button>
            </div>

            <div id="correos-gubernamentales" class="border-l-4 border-rojo bg-pliego p-4" style="display: none;">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-bold">Correos gubernamentales: <span id="count-gubernamentales">0</span></h2>
                    <button type="button" onclick="copiarGubernamentales()" class="boton-linea">Copiar</button>
                </div>
                <textarea id="lista-gubernamentales" readonly rows="8" aria-label="Correos gubernamentales" class="campo block resize-y !font-mono !text-xs"></textarea>
                <p class="menor mt-2">Dominios detectados: .gob.cl, .gov.cl, .presidencia.cl, .congreso.cl y otros organismos públicos.</p>
            </div>

            <div id="seccion-eliminar" class="border-t border-filete pt-4" style="display: none;">
                <label for="input-eliminar" class="mb-1.5 block font-bold">Sacar correos del listado</label>
                <textarea id="input-eliminar" rows="4" class="campo block resize-y !font-mono !text-sm"
                    placeholder="Uno o varios, separados por línea, coma o espacio"></textarea>
                <button type="button" onclick="eliminarCorreo()" class="boton-linea mt-3 w-full">Sacar del listado</button>
                <div id="correos-eliminados-container" class="mt-3" style="display: none;">
                    <p class="menor mb-2">Correos sacados: <strong id="count-eliminados">0</strong></p>
                    <div id="lista-eliminados" class="flex flex-wrap gap-2"></div>
                </div>
            </div>
        </div>

        <div class="min-w-0 space-y-4">
            <div>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="font-bold">Correos únicos encontrados: <span id="email-count">0</span></p>
                    <div id="botones-acciones" class="flex flex-wrap gap-2" style="display: none;">
                        <button type="button" onclick="descargarExcel()" class="boton-linea">Descargar para Excel</button>
                        <button type="button" onclick="copiarTodos()" class="boton-tinta">Copiar todos</button>
                    </div>
                </div>

                <div id="grupos-container" class="max-h-[600px] space-y-3 overflow-y-auto">
                    <p class="border border-filete py-8 text-center text-gris">Los correos únicos aparecerán aquí, agrupados de 100 en 100.</p>
                </div>
            </div>

            <dl class="grid grid-cols-3 gap-x-4 border-t-2 border-tinta">
                <div class="py-3">
                    <dt class="menor">Total procesados</dt>
                    <dd id="total-procesados" class="font-lectura text-3xl font-semibold">0</dd>
                </div>
                <div class="py-3">
                    <dt class="menor">Únicos</dt>
                    <dd id="total-unicos" class="font-lectura text-3xl font-semibold">0</dd>
                </div>
                <div class="py-3">
                    <dt class="menor">Repetidos</dt>
                    <dd id="total-duplicados" class="font-lectura text-3xl font-semibold">0</dd>
                </div>
            </dl>
        </div>
    </div>

    @push('final')
    <script>
        function extraerCorreos(texto) {
            // Expresión regular para extraer correos electrónicos
            const regexEmail = /\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b/g;
            const correos = texto.match(regexEmail) || [];
            return correos;
        }

        function actualizarContadorEntrada() {
            const inputText = document.getElementById('input-emails').value;
            const correos = extraerCorreos(inputText);
            document.getElementById('input-count').textContent = correos.length.toLocaleString();

            // Detectar correos gubernamentales en tiempo real
            detectarCorreosGubernamentales(correos);
        }

        function esCorreoGubernamental(email) {
            const dominiosGubernamentales = [
                '.gob.cl',
                '.gov.cl',
                '.presidencia.cl',
                '.congreso.cl',
                '.senado.cl',
                '.camara.cl',
                '.ejercito.cl',
                '.armada.cl',
                '.fach.cl',
                '.carabineros.cl',
                '.pdi.cl',
                '.interior.gob.cl',
                '.minsal.cl',
                '.mineduc.cl',
                '.minjusticia.cl',
                '.minrel.gob.cl',
                '.mop.gob.cl',
                '.minvu.gob.cl',
                '.economia.gob.cl',
                '.hacienda.cl',
                '.sii.cl',
                '.tesoreria.cl',
                '.suseso.cl',
                '.chileatiende.gob.cl',
                '.serviciocivil.cl',
                '.registrocivil.cl',
                '.consejodefensa.cl',
                '.contraloria.cl',
                '.tcchile.cl',
                '.tribunalconstitucional.cl',
                '.pjud.cl',
                '.poderjudicial.cl',
                '.defensoria.cl',
                '.fiscaliadechile.cl'
            ];

            const emailLower = email.toLowerCase();
            return dominiosGubernamentales.some(dominio => emailLower.includes(dominio));
        }

        function detectarCorreosGubernamentales(correos) {
            const correosGob = correos.filter(email => esCorreoGubernamental(email));
            const correosGobUnicos = [...new Set(correosGob.map(email => email.toLowerCase()))].sort();

            const seccionGob = document.getElementById('correos-gubernamentales');
            const listaGob = document.getElementById('lista-gubernamentales');
            const countGob = document.getElementById('count-gubernamentales');

            if (correosGobUnicos.length > 0) {
                seccionGob.style.display = 'block';
                listaGob.value = correosGobUnicos.join('\n');
                countGob.textContent = correosGobUnicos.length;
            } else {
                seccionGob.style.display = 'none';
                listaGob.value = '';
                countGob.textContent = '0';
            }
        }

        function copiarGubernamentales() {
            const texto = document.getElementById('lista-gubernamentales').value;
            if (!texto.trim()) {
                alert('No hay correos gubernamentales para copiar.');
                return;
            }

            navigator.clipboard.writeText(texto).then(() => {
                const count = texto.split('\n').filter(l => l.trim()).length;
                mostrarNotificacion(`${count} correo(s) gubernamental(es) copiado(s) al portapapeles`, 'success');
            }).catch(err => {
                alert('Error al copiar: ' + err);
            });
        }

        let correosGlobales = [];
        let correosEliminados = [];

        function limpiarCorreos() {
            const inputText = document.getElementById('input-emails').value;

            if (!inputText.trim()) {
                alert('Por favor, pega algunos correos primero.');
                return;
            }

            // Mostrar indicador de procesamiento para grandes volúmenes
            const botonProcesar = event.target;
            const textoOriginal = botonProcesar.textContent;
            botonProcesar.textContent = 'Procesando...';
            botonProcesar.disabled = true;

            // Usar setTimeout para permitir que la UI se actualice
            setTimeout(() => {
                try {
                    // Extraer todos los correos del texto
                    const correosEncontrados = extraerCorreos(inputText);

                    // Convertir a minúsculas y eliminar duplicados usando Set (muy eficiente)
                    const correosUnicos = [...new Set(correosEncontrados.map(email => email.toLowerCase()))];

                    // Ordenar alfabéticamente
                    correosUnicos.sort();

                    // Guardar en variable global
                    correosGlobales = correosUnicos;

                    // Aplicar correos eliminados si existen
                    aplicarCorreosEliminados();

                    // Crear grupos de 100
                    mostrarGrupos(correosGlobales);

                    // Actualizar estadísticas
                    const totalProcesados = correosEncontrados.length;
                    const totalUnicos = correosGlobales.length;
                    const totalDuplicados = totalProcesados - totalUnicos - correosEliminados.length;

                    document.getElementById('email-count').textContent = totalUnicos.toLocaleString();
                    document.getElementById('total-procesados').textContent = totalProcesados.toLocaleString();
                    document.getElementById('total-unicos').textContent = totalUnicos.toLocaleString();
                    document.getElementById('total-duplicados').textContent = totalDuplicados.toLocaleString();

                    // Mostrar botones de acciones
                    document.getElementById('botones-acciones').style.display = 'flex';

                    // Mostrar sección de eliminar
                    document.getElementById('seccion-eliminar').style.display = 'block';

                    // Mostrar mensaje de éxito
                    if (totalDuplicados > 0) {
                        mostrarNotificacion(`Se eliminaron ${totalDuplicados.toLocaleString()} correo(s) duplicado(s)`, 'success');
                    } else {
                        mostrarNotificacion('No se encontraron duplicados', 'info');
                    }
                } catch (error) {
                    alert('Error al procesar los correos: ' + error.message);
                } finally {
                    // Restaurar botón
                    botonProcesar.textContent = textoOriginal;
                    botonProcesar.disabled = false;
                }
            }, 50);
        }

        function mostrarGrupos(correos) {
            const container = document.getElementById('grupos-container');
            container.innerHTML = '';

            const tamanioGrupo = 100;
            const totalGrupos = Math.ceil(correos.length / tamanioGrupo);

            for (let i = 0; i < totalGrupos; i++) {
                const inicio = i * tamanioGrupo;
                const fin = Math.min((i + 1) * tamanioGrupo, correos.length);
                const grupoCorreos = correos.slice(inicio, fin);

                const grupoDiv = document.createElement('div');
                grupoDiv.className = 'border border-filete p-4';

                grupoDiv.innerHTML = `
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-bold">
                            Grupo ${i + 1} de ${totalGrupos}
                            <span class="menor">(${inicio + 1} - ${fin})</span>
                        </h2>
                        <button type="button" onclick="copiarGrupo(${i})" class="boton-linea">Copiar estos ${grupoCorreos.length}</button>
                    </div>
                    <textarea id="grupo-${i}" readonly rows="5" aria-label="Correos del grupo ${i + 1}"
                        class="campo block resize-y !font-mono !text-xs">${grupoCorreos.join('\n')}</textarea>
                    <p class="menor mt-2">${grupoCorreos.length} correo(s) en este grupo</p>
                `;

                container.appendChild(grupoDiv);
            }
        }

        function copiarGrupo(indice) {
            const textarea = document.getElementById(`grupo-${indice}`);
            const texto = textarea.value;

            navigator.clipboard.writeText(texto).then(() => {
                mostrarNotificacion(`Grupo ${indice + 1} copiado al portapapeles`, 'success');
            }).catch(err => {
                alert('Error al copiar: ' + err);
            });
        }

        function copiarTodos() {
            if (correosGlobales.length === 0) {
                alert('No hay correos para copiar.');
                return;
            }

            const texto = correosGlobales.join('\n');
            navigator.clipboard.writeText(texto).then(() => {
                mostrarNotificacion(`${correosGlobales.length.toLocaleString()} correos copiados al portapapeles`, 'success');
            }).catch(err => {
                alert('Error al copiar: ' + err);
            });
        }

        function descargarExcel() {
            if (correosGlobales.length === 0) {
                alert('No hay correos para descargar.');
                return;
            }

            // Crear contenido CSV (compatible con Excel)
            let csvContent = '\ufeff'; // BOM para UTF-8
            csvContent += 'Correo Electrónico\n'; // Encabezado

            // Agregar cada correo en una fila
            correosGlobales.forEach(correo => {
                csvContent += correo + '\n';
            });

            // Crear blob y descargar
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);

            // Generar nombre de archivo con fecha
            const fecha = new Date().toISOString().split('T')[0];
            const nombreArchivo = `correos_unicos_${fecha}.csv`;

            link.setAttribute('href', url);
            link.setAttribute('download', nombreArchivo);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            mostrarNotificacion(`Archivo Excel descargado: ${nombreArchivo}`, 'success');
        }

        function limpiarTodo() {
            document.getElementById('input-emails').value = '';
            document.getElementById('input-count').textContent = '0';
            document.getElementById('email-count').textContent = '0';
            document.getElementById('total-procesados').textContent = '0';
            document.getElementById('total-unicos').textContent = '0';
            document.getElementById('total-duplicados').textContent = '0';
            document.getElementById('botones-acciones').style.display = 'none';

            const container = document.getElementById('grupos-container');
            container.innerHTML = '<p class="border border-filete py-8 text-center text-gris">Los correos únicos aparecerán aquí, agrupados de 100 en 100.</p>';

            // Limpiar sección gubernamental
            document.getElementById('correos-gubernamentales').style.display = 'none';
            document.getElementById('lista-gubernamentales').value = '';
            document.getElementById('count-gubernamentales').textContent = '0';

            // Limpiar sección eliminar
            document.getElementById('seccion-eliminar').style.display = 'none';
            document.getElementById('input-eliminar').value = '';
            document.getElementById('correos-eliminados-container').style.display = 'none';
            document.getElementById('lista-eliminados').innerHTML = '';
            document.getElementById('count-eliminados').textContent = '0';

            correosGlobales = [];
            correosEliminados = [];
        }

        function eliminarCorreo() {
            const input = document.getElementById('input-eliminar');
            const textoIngresado = input.value.trim();

            if (!textoIngresado) {
                alert('Por favor, ingresa uno o más correos para eliminar.');
                return;
            }

            // Extraer todos los correos del texto ingresado
            const regexEmail = /\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Z|a-z]{2,}\b/g;
            const correosDetectados = textoIngresado.match(regexEmail) || [];
            const correosAEliminar = [...new Set(correosDetectados.map(e => e.toLowerCase()))];

            if (correosAEliminar.length === 0) {
                mostrarNotificacion('No se detectaron correos válidos en el texto ingresado', 'info');
                return;
            }

            let eliminados = 0;
            correosAEliminar.forEach(correo => {
                const indice = correosGlobales.indexOf(correo);
                if (indice !== -1) {
                    correosGlobales.splice(indice, 1);
                    eliminados++;
                }
                if (!correosEliminados.includes(correo)) {
                    correosEliminados.push(correo);
                }
            });

            // Actualizar la vista
            mostrarGrupos(correosGlobales);
            actualizarListaEliminados();
            actualizarEstadisticas();

            // Limpiar textarea
            input.value = '';

            if (eliminados > 0) {
                mostrarNotificacion(`${eliminados} correo(s) eliminado(s) del listado`, 'success');
            } else {
                mostrarNotificacion(`Ninguno de los ${correosAEliminar.length} correo(s) estaba en el listado`, 'info');
            }
        }

        function actualizarListaEliminados() {
            const container = document.getElementById('correos-eliminados-container');
            const lista = document.getElementById('lista-eliminados');
            const count = document.getElementById('count-eliminados');

            if (correosEliminados.length > 0) {
                container.style.display = 'block';
                count.textContent = correosEliminados.length;

                lista.innerHTML = '';
                correosEliminados.forEach((correo, index) => {
                    const badge = document.createElement('span');
                    badge.className = 'inline-flex items-center gap-2 border border-filete bg-pliego px-2 py-1 text-xs [overflow-wrap:anywhere]';
                    badge.innerHTML = `
                        ${correo}
                        <button type="button" onclick="restaurarCorreo(${index})" class="font-bold underline underline-offset-4">Devolver</button>
                    `;
                    lista.appendChild(badge);
                });
            } else {
                container.style.display = 'none';
            }
        }

        function restaurarCorreo(index) {
            const correo = correosEliminados[index];

            // Eliminar de la lista de eliminados
            correosEliminados.splice(index, 1);

            // Agregar de vuelta a la lista global y ordenar
            correosGlobales.push(correo);
            correosGlobales.sort();

            // Actualizar la vista
            mostrarGrupos(correosGlobales);
            actualizarListaEliminados();
            actualizarEstadisticas();

            mostrarNotificacion('Correo restaurado', 'success');
        }

        function aplicarCorreosEliminados() {
            if (correosEliminados.length > 0) {
                correosGlobales = correosGlobales.filter(correo => !correosEliminados.includes(correo));
            }
        }

        function actualizarEstadisticas() {
            document.getElementById('email-count').textContent = correosGlobales.length.toLocaleString();
            document.getElementById('total-unicos').textContent = correosGlobales.length.toLocaleString();
        }

        function mostrarNotificacion(mensaje, tipo) {
            // Crear notificación temporal
            const notificacion = document.createElement('div');
            notificacion.setAttribute('role', 'status');
            notificacion.className = `fixed right-4 top-4 z-50 max-w-[calc(100%-2rem)] px-5 py-3 font-bold ${
                tipo === 'success' ? 'bg-tinta text-papel' : 'bg-sol text-tinta'
            }`;
            notificacion.textContent = mensaje;
            document.body.appendChild(notificacion);

            // Eliminar después de 3 segundos
            setTimeout(() => {
                notificacion.remove();
            }, 3000);
        }

        // Atajo de teclado: Ctrl+Enter para limpiar
        document.getElementById('input-emails').addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                limpiarCorreos();
            }
        });
    </script>
    @endpush
</x-panel>
