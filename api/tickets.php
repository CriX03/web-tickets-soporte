<?php
// api/tickets.php 
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// Detectar si viene un ID en la URL: /api/tickets/5
$uri = $_SERVER['REQUEST_URI'];
$partes = explode('/', trim(parse_url($uri, PHP_URL_PATH), '/'));

// Buscar si hay un número al final de la URL
$id = null;
$ultimo = end($partes);
if (is_numeric($ultimo)) {
    $id = (int)$ultimo;
}

if ($method === 'GET') {

    $conn = getConexion();

    if ($id !== null) {
        // GET /api/tickets/id — detalle de un ticket específico
        $stmt = $conn->prepare("SELECT id, id AS codigo_ticket, codigo_usuario, nombre_usuario, categoria, descripcion, prioridad, tecnico_asignado, estado, fecha_creacion FROM tickets WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'Ticket no encontrado']);
        } else {
            $ticket = $resultado->fetch_assoc();
            echo json_encode($ticket);
        }

        $stmt->close();
    } else {
        // GET /api/tickets — todos los tickets
        $resultado = $conn->query("SELECT id, id AS codigo_ticket, codigo_usuario, nombre_usuario, categoria, prioridad, tecnico_asignado, estado FROM tickets ORDER BY id DESC");

        $tickets = [];
        while ($fila = $resultado->fetch_assoc()) {
            $tickets[] = $fila;
        }

        echo json_encode($tickets);
    }

    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}
