<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Sistema de Tickets de Soporte</title>
    <link rel="stylesheet" href="estilos.css">
</head>

<body>
    <h1>Sistema de Tickets de Soporte Técnico</h1>

    <!-- FORMULARIO-->
    <div class="contenedor">
        <h2>Registrar Nuevo Ticket</h2>

        <label>Código del Ticket (autogenerado):</label>
        <input type="text" value="Se asignará al guardar" readonly style="background:#eee;">

        <label>Código del Usuario Solicitante:</label>
        <input type="text" id="codigo_usuario" placeholder="Ej: USR001">
        <button type="button" onclick="buscarUsuario()" style="margin-top:5px; background:#555;">Buscar usuario</button>

        <label>Nombre del Usuario:</label>
        <input type="text" id="nombre_usuario" readonly placeholder="Se carga al buscar usuario">

        <label>Categoría del Problema:</label>
        <select id="categoria">
            <option value="">-- Seleccionar --</option>
            <option value="Hardware">Hardware</option>
            <option value="Software">Software</option>
            <option value="Red">Red</option>
            <option value="Otro">Otro</option>
        </select>

        <label>Descripción del Problema:</label>
        <textarea id="descripcion" placeholder="Describe el problema..."></textarea>

        <label>Prioridad:</label>
        <select id="prioridad">
            <option value="">-- Seleccionar --</option>
            <option value="Alta">Alta</option>
            <option value="Media">Media</option>
            <option value="Baja">Baja</option>
        </select>

        <label>Personal Asignado:</label>
        <input type="text" id="tecnico_asignado" placeholder="Nombre del técnico">

        <br>
        <button type="button" onclick="guardarTicket()">Guardar Ticket</button>
        <div id="mensaje"></div>
    </div>

    <!--  TABLA DE TICKETS  -->
    <div class="contenedor">
        <h2>Tickets Registrados</h2>
        <button type="button" onclick="cargarTickets()">Actualizar tabla</button>
        <table>
            <thead>
                <tr>
                    <th>#Ticket</th>
                    <th>Nombre Usuario</th>
                    <th>Categoría</th>
                    <th>Prioridad</th>
                    <th>Técnico Asignado</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody id="tabla_tickets">
                <tr>
                    <td colspan="6">Cargando...</td>
                </tr>
            </tbody>
        </table>
    </div>

    <script>
        function mostrarMensaje(texto, color) {
            var msg = document.getElementById('mensaje');
            msg.style.color = color || 'red';
            msg.textContent = texto;
        }

        // ── Buscar usuario (síncrono) ──────────────────────────────────
        function buscarUsuario() {
            var codigo = document.getElementById('codigo_usuario').value.trim();
            document.getElementById('nombre_usuario').value = '';

            if (!codigo) {
                mostrarMensaje('Ingresa un código de usuario primero.', 'red');
                return;
            }

            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'acciones.php?accion=obtener_usuario&codigo_usuario=' + encodeURIComponent(codigo), false);
            xhr.send();

            if (xhr.status === 200) {
                try {
                    var r = JSON.parse(xhr.responseText);
                    if (r.ok) {
                        document.getElementById('nombre_usuario').value = r.nombre;
                        mostrarMensaje('Usuario encontrado: ' + r.nombre, 'green');
                    } else {
                        mostrarMensaje('Usuario no encontrado para el código: ' + codigo, 'red');
                    }
                } catch (e) {
                    mostrarMensaje('Error al procesar respuesta: ' + xhr.responseText, 'red');
                }
            } else {
                mostrarMensaje('Error de conexión. Status: ' + xhr.status, 'red');
            }
        }

        // ── Guardar ticket ─────────────────────────────────────────────
        function guardarTicket() {
            mostrarMensaje('', 'black');

            if (!document.getElementById('nombre_usuario').value.trim()) {
                buscarUsuario();
            }

            var codigo_usuario = document.getElementById('codigo_usuario').value.trim();
            var nombre_usuario = document.getElementById('nombre_usuario').value.trim();
            var categoria = document.getElementById('categoria').value;
            var descripcion = document.getElementById('descripcion').value.trim();
            var prioridad = document.getElementById('prioridad').value;
            var tecnico_asignado = document.getElementById('tecnico_asignado').value.trim();

            if (!codigo_usuario) {
                mostrarMensaje('Falta: Código del usuario.');
                return;
            }
            if (!nombre_usuario) {
                mostrarMensaje('No se encontró el usuario. Verifica el código.');
                return;
            }
            if (!categoria) {
                mostrarMensaje('Falta: Categoría del problema.');
                return;
            }
            if (!descripcion) {
                mostrarMensaje('Falta: Descripción del problema.');
                return;
            }
            if (!prioridad) {
                mostrarMensaje('Falta: Prioridad.');
                return;
            }
            if (!tecnico_asignado) {
                mostrarMensaje('Falta: Personal asignado.');
                return;
            }

            var datos = 'accion=guardar_ticket' +
                '&codigo_usuario=' + encodeURIComponent(codigo_usuario) +
                '&nombre_usuario=' + encodeURIComponent(nombre_usuario) +
                '&categoria=' + encodeURIComponent(categoria) +
                '&descripcion=' + encodeURIComponent(descripcion) +
                '&prioridad=' + encodeURIComponent(prioridad) +
                '&tecnico_asignado=' + encodeURIComponent(tecnico_asignado);

            mostrarMensaje('Guardando...', 'blue');

            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'acciones.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var r = JSON.parse(xhr.responseText);
                        if (r.ok) {
                            mostrarMensaje('Ticket #' + r.id + ' guardado. Estado: ABIERTO', 'green');
                            limpiarFormulario();
                            cargarTickets();
                        } else {
                            mostrarMensaje('Error: ' + r.mensaje, 'red');
                        }
                    } catch (e) {
                        mostrarMensaje('Respuesta inesperada: ' + xhr.responseText, 'red');
                    }
                } else {
                    mostrarMensaje('Error HTTP: ' + xhr.status, 'red');
                }
            };
            xhr.onerror = function() {
                mostrarMensaje('Error de red.', 'red');
            };
            xhr.send(datos);
        }

        // ── Cambiar estado de un ticket directamente desde la tabla ────
        function cambiarEstado(id, nuevoEstado, selectElem) {
            var msgElem = document.getElementById('msg-estado-' + id);
            msgElem.style.color = 'blue';
            msgElem.textContent = 'Guardando...';

            var datos = 'accion=cambiar_estado&id=' + encodeURIComponent(id) + '&estado=' + encodeURIComponent(nuevoEstado);

            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'acciones.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var r = JSON.parse(xhr.responseText);
                        if (r.ok) {

                            var claseEstado = nuevoEstado.replace(' ', '_');
                            selectElem.className = 'select-estado ' + claseEstado;
                            msgElem.style.color = 'green';
                            msgElem.textContent = '✓ Guardado';
                            setTimeout(function() {
                                msgElem.textContent = '';
                            }, 2000);
                        } else {
                            msgElem.style.color = 'red';
                            msgElem.textContent = 'Error: ' + r.mensaje;
                        }
                    } catch (e) {
                        msgElem.style.color = 'red';
                        msgElem.textContent = 'Error inesperado.';
                    }
                }
            };
            xhr.send(datos);
        }

        function limpiarFormulario() {
            document.getElementById('codigo_usuario').value = '';
            document.getElementById('nombre_usuario').value = '';
            document.getElementById('categoria').value = '';
            document.getElementById('descripcion').value = '';
            document.getElementById('prioridad').value = '';
            document.getElementById('tecnico_asignado').value = '';
        }

        // ── Cargar tickets y pintar la tabla
        function cargarTickets() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'acciones.php?accion=listar_tickets', true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var r = JSON.parse(xhr.responseText);
                        var tbody = document.getElementById('tabla_tickets');
                        tbody.innerHTML = '';

                        if (r.ok && r.tickets.length > 0) {
                            r.tickets.forEach(function(t) {
                                var claseEstado = t.estado.replace(' ', '_');

                                // Select de estado con el valor actual seleccionado
                                var selectHTML = '<select ' +
                                    'class="select-estado ' + claseEstado + '" ' +
                                    'onchange="cambiarEstado(' + t.id + ', this.value, this)">' +
                                    '<option value="ABIERTO"' + (t.estado === 'ABIERTO' ? ' selected' : '') + '>ABIERTO</option>' +
                                    '<option value="EN CURSO"' + (t.estado === 'EN CURSO' ? ' selected' : '') + '>EN CURSO</option>' +
                                    '<option value="CERRADO"' + (t.estado === 'CERRADO' ? ' selected' : '') + '>CERRADO</option>' +
                                    '</select>' +
                                    '<span id="msg-estado-' + t.id + '" class="msg-estado"></span>';

                                tbody.innerHTML += '<tr>' +
                                    '<td>' + t.codigo_ticket + '</td>' +
                                    '<td>' + t.nombre_usuario + '</td>' +
                                    '<td>' + t.categoria + '</td>' +
                                    '<td>' + t.prioridad + '</td>' +
                                    '<td>' + t.tecnico_asignado + '</td>' +
                                    '<td>' + selectHTML + '</td>' +
                                    '</tr>';
                            });
                        } else {
                            tbody.innerHTML = '<tr><td colspan="6">No hay tickets registrados.</td></tr>';
                        }
                    } catch (e) {
                        document.getElementById('tabla_tickets').innerHTML = '<tr><td colspan="6">Error al cargar tickets.</td></tr>';
                    }
                }
            };
            xhr.send();
        }

        window.onload = function() {
            cargarTickets();
        };
    </script>

</body>

</html>