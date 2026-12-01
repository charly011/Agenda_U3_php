<?php
/* importar.php · REEMPLAZA mis eventos con los de un respaldo JSON */

session_start();

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

require __DIR__ . '/partes/respaldo.php';

// Aviso que mostrará index.php (texto fijo nuestro, nunca el contenido del archivo)
function volver(string $tipo, string $titulo, string $texto): void
{
    $_SESSION['flash_import'] = ['tipo' => $tipo, 'titulo' => $titulo, 'texto' => $texto];
    header('Location: index.php');
    exit;
}

// 1 · Token: esta acción borra datos, que no la dispare otra página
$token = $_POST['csrf'] ?? '';
if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
    volver('error', 'No se pudo importar', 'La solicitud no es válida. Recarga la página e inténtalo de nuevo.');
}

// 2 · Archivo recibido
$archivo = $_FILES['respaldo'] ?? null;
if (!$archivo || $archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
    volver('error', 'No se pudo importar', 'No se recibió el archivo. Elige un respaldo .json.');
}
if ($archivo['size'] > RESPALDO_MAX_BYTES) {
    volver('error', 'No se pudo importar', 'El archivo pesa más de 1 MB.');
}

// 3 · Es JSON
try {
    $datos = json_decode(file_get_contents($archivo['tmp_name']), true, 8, JSON_THROW_ON_ERROR);
} catch (JsonException $e) {
    volver('error', 'No se pudo importar', 'El archivo no es un JSON válido.');
}

require __DIR__ . '/conexion.php';

// 4 · Revisar TODO antes de borrar nada
$categorias = [];
$resultado = $conn->query('SELECT id, nombre FROM categoria');
while ($fila = $resultado->fetch_assoc()) {
    $categorias[mb_strtolower(trim($fila['nombre']))] = (int) $fila['id'];
}

[$eventos, $error] = validarRespaldo(
    $datos,
    $categorias,
    columnaAceptaNull($conn, 'hora'),
    columnaAceptaNull($conn, 'categoria_id')
);
if ($error !== '') {
    $conn->close();
    volver('error', 'No se pudo importar', $error . ' No se cambió ningún evento.');
}

// 5 · Reemplazar: borrar los míos e insertar los del archivo, todo o nada
$usuarioId = (int) $_SESSION['uid'];

try {
    $conn->begin_transaction();

    $borrar = $conn->prepare('DELETE FROM eventos WHERE usuario_id = ?');
    $borrar->bind_param('i', $usuarioId);
    $borrar->execute();
    $borrar->close();

    $insertar = $conn->prepare(
        'INSERT INTO eventos (usuario_id, titulo, fecha, hora, categoria_id, descripcion)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($eventos as $ev) {
        $insertar->bind_param(
            'isssis',
            $usuarioId, $ev['titulo'], $ev['fecha'], $ev['hora'], $ev['categoria_id'], $ev['descripcion']
        );
        if (!$insertar->execute()) {
            throw new RuntimeException('insert');
        }
    }
    $insertar->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    $conn->close();
    volver('error', 'No se pudo importar', 'Ocurrió un error al guardar. Tus eventos no se modificaron.');
}

$conn->close();

$n = count($eventos);
volver('exito', '¡Respaldo importado!', $n === 1 ? 'Se importó 1 evento.' : "Se importaron $n eventos.");