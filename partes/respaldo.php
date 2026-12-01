<?php
/*
 * Funciones del respaldo JSON (exportar.php e importar.php).
 * validarRespaldo() no toca la base de datos: solo revisa el contenido del
 * archivo, así se puede probar sola y nunca se borra nada con datos dudosos.
 */

const RESPALDO_MAX_BYTES   = 1048576;   // 1 MB
const RESPALDO_MAX_EVENTOS = 1000;

/**
 * Revisa el arreglo ya decodificado del JSON.
 *
 * @param array<string,int> $categorias  nombre en minúsculas => id
 * @return array{0: array<int,array>, 1: string}  [eventos limpios, mensaje de error ('' si todo bien)]
 */
function validarRespaldo($datos, array $categorias, bool $horaAceptaNull, bool $categoriaAceptaNull): array
{
    // Acepta {"eventos":[...]} (nuestro formato) o directamente una lista [...]
    if (is_array($datos) && isset($datos['eventos']) && is_array($datos['eventos'])) {
        $lista = $datos['eventos'];
    } elseif (is_array($datos) && array_is_list($datos)) {
        $lista = $datos;
    } else {
        return [[], 'El archivo no tiene el formato de un respaldo de AgendaWeb.'];
    }

    if (count($lista) > RESPALDO_MAX_EVENTOS) {
        return [[], 'El respaldo tiene más de ' . RESPALDO_MAX_EVENTOS . ' eventos.'];
    }

    $primeraCategoria = $categorias ? min($categorias) : null;
    $limpios = [];

    foreach ($lista as $i => $ev) {
        $n = $i + 1;

        if (!is_array($ev)) {
            return [[], "Evento #$n: no es un evento válido."];
        }

        // Título: obligatorio, texto, máximo 150
        $titulo = $ev['titulo'] ?? null;
        if (!is_string($titulo) || trim($titulo) === '') {
            return [[], "Evento #$n: falta el título."];
        }
        $titulo = trim($titulo);
        if (mb_strlen($titulo) > 150) {
            return [[], "Evento #$n: el título pasa de 150 caracteres."];
        }

        // Fecha: obligatoria, AAAA-MM-DD real
        $fecha = $ev['fecha'] ?? null;
        $d = is_string($fecha) ? DateTime::createFromFormat('!Y-m-d', $fecha) : false;
        if (!$d || $d->format('Y-m-d') !== $fecha) {
            return [[], "Evento #$n: la fecha debe ser AAAA-MM-DD."];
        }

        // Hora: HH:MM o HH:MM:SS; vacía solo si la base lo permite
        $hora = $ev['hora'] ?? null;
        if ($hora === null || $hora === '') {
            if (!$horaAceptaNull) {
                $hora = '00:00:00';
            } else {
                $hora = null;
            }
        } elseif (!is_string($hora) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora)) {
            return [[], "Evento #$n: la hora debe ser HH:MM."];
        } elseif (strlen($hora) === 5) {
            $hora .= ':00';
        }

        // Categoría: por nombre. Si no existe, queda sin categoría
        // (o en la primera categoría, si la columna no admite vacío)
        $catId = null;
        $nombreCat = $ev['categoria'] ?? null;
        if (is_string($nombreCat)) {
            $catId = $categorias[mb_strtolower(trim($nombreCat))] ?? null;
        }
        if ($catId === null && !$categoriaAceptaNull) {
            $catId = $primeraCategoria;
        }

        // Descripción: opcional, texto
        $descripcion = $ev['descripcion'] ?? null;
        if ($descripcion !== null && !is_string($descripcion)) {
            return [[], "Evento #$n: la descripción debe ser texto."];
        }
        $descripcion = ($descripcion === null || trim($descripcion) === '')
            ? null
            : mb_substr(trim($descripcion), 0, 5000);

        $limpios[] = [
            'titulo'       => $titulo,
            'fecha'        => $fecha,
            'hora'         => $hora,
            'categoria_id' => $catId,
            'descripcion'  => $descripcion,
        ];
    }

    return [$limpios, ''];
}

/** ¿La columna de la tabla eventos acepta NULL? (tu base real puede variar) */
function columnaAceptaNull(mysqli $conn, string $columna): bool
{
    $stmt = $conn->prepare(
        "SELECT IS_NULLABLE FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'eventos' AND COLUMN_NAME = ?"
    );
    $stmt->bind_param('s', $columna);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return !$fila || $fila['IS_NULLABLE'] === 'YES';
}