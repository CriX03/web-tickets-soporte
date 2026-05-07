<?php
// acciones.php — maneja las peticiones AJAX del frontend
header('Content-Type: application/json');
require_once 'config.php';

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

$conn = getConexion();

// ─── GUARDAR TICKET ───────────────────────────────────────────────
if ($accion === 'guardar_ticket') {
    $codigo_usuario   = trim($_POST['codigo_usuario'] ?? '');
    $nombre_usuario   = trim($_POST['nombre_usuario'] ?? '');
    $categoria        = trim($_POST['categoria'] ?? '');
    $descripcion      = trim($_POST['descripcion'] ?? '');
    $prioridad        = trim($_POST['prioridad'] ?? '');
    $tecnico_asignado = trim($_POST['tecnico_asignado'] ?? '');

    if (!$codigo_usuario || !$nombre_usuario || !$categoria || !$descripcion || !$prioridad || !$tecnico_asignado) {
        echo json_encode(['ok' => false, 'mensaje' => 'Todos los campos son obligatorios.']);
        exit;
    }

    $estado = 'ABIERTO';

    $stmt = $conn->prepare("INSERT INTO tickets (codigo_usuario, nombre_usuario, categoria, descripcion, prioridad, tecnico_asignado, estado) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('sssssss', $codigo_usuario, $nombre_usuario, $categoria, $descripcion, $prioridad, $tecnico_asignado, $estado);

    if ($stmt->execute()) {
        $nuevo_id = $stmt->insert_id;
        echo json_encode(['ok' => true, 'mensaje' => 'Ticket guardado correctamente.', 'id' => $nuevo_id]);
    } else {
        echo json_encode(['ok' => false, 'mensaje' => 'Error al guardar: ' . $conn->error]);
    }

    $stmt->close();

    // ─── CAMBIAR ESTADO DE UN TICKET ──────────────────────────────────
} elseif ($accion === 'cambiar_estado') {
    $id     = intval($_POST['id'] ?? 0);
    $estado = trim($_POST['estado'] ?? '');

    $estados_validos = ['ABIERTO', 'EN CURSO', 'CERRADO'];

    if (!$id || !in_array($estado, $estados_validos)) {
        echo json_encode(['ok' => false, 'mensaje' => 'Datos inválidos.']);
        exit;
    }

    $stmt = $conn->prepare("UPDATE tickets SET estado = ? WHERE id = ?");
    $stmt->bind_param('si', $estado, $id);

    if ($stmt->execute()) {
        echo json_encode(['ok' => true, 'mensaje' => 'Estado actualizado.']);
    } else {
        echo json_encode(['ok' => false, 'mensaje' => 'Error al actualizar: ' . $conn->error]);
    }

    $stmt->close();

    // ─── OBTENER NOMBRE DE USUARIO ────────────────────────────────────
} elseif ($accion === 'obtener_usuario') {
    $codigo_usuario = trim($_GET['codigo_usuario'] ?? '');

    if (!$codigo_usuario) {
        echo json_encode(['ok' => false, 'nombre' => '']);
        exit;
    }

    $stmt = $conn->prepare("SELECT nombre FROM usuarios WHERE codigo_usuario = ?");
    $stmt->bind_param('s', $codigo_usuario);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($fila = $resultado->fetch_assoc()) {
        echo json_encode(['ok' => true, 'nombre' => $fila['nombre']]);
    } else {
        echo json_encode(['ok' => false, 'nombre' => '']);
    }

    $stmt->close();

    // ─── LISTAR TODOS LOS TICKETS ─────────────────────────────────────
} elseif ($accion === 'listar_tickets') {
    $resultado = $conn->query("SELECT id, id AS codigo_ticket, nombre_usuario, categoria, prioridad, tecnico_asignado, estado FROM tickets ORDER BY id DESC");

    $tickets = [];
    while ($fila = $resultado->fetch_assoc()) {
        $tickets[] = $fila;
    }

    echo json_encode(['ok' => true, 'tickets' => $tickets]);

    // ─── ACCIÓN NO RECONOCIDA ─────────────────────────────────────────
} else {
    echo json_encode(['ok' => false, 'mensaje' => 'Acción no reconocida.']);
}

$conn->close();
