<?php
/* exportar.php · descarga MIS eventos como archivo JSON */

session_start();

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}

require __DIR__ . '/conexion.php';

$usuarioId = (int) $_SESSION['uid'];

// Solo mis eventos, y la categoría por nombre (así el archivo sirve en cualquier base)
$stmt = $conn->prepare(
    "SELECT e.titulo, e.fecha, TIME_FORMAT(e.hora, '%H:%i') AS hora,
            c.nombre AS categoria, e.descripcion
       FROM eventos e
       LEFT JOIN categoria c ON c.id = e.categoria_id
      WHERE e.usuario_id = ?
      ORDER BY e.fecha, e.hora"
);
$stmt->bind_param('i', $usuarioId);
$stmt->execute();
$eventos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$respaldo = [
    'app'       => 'AgendaWeb',
    'version'   => 1,
    'exportado' => date('c'),
    'usuario'   => $_SESSION['nombre'] ?? '',
    'total'     => count($eventos),
    'eventos'   => $eventos,
];

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="agenda-respaldo-' . date('Y-m-d') . '.json"');
header('Cache-Control: no-store');

echo json_encode($respaldo, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);