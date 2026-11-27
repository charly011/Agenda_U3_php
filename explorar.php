<?php
require __DIR__ . '/partes/sesion.php';   // página: sin sesión → login
requiere_login();

function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

// Las categorías del filtro: son pocas y no cambian, las pone PHP
require __DIR__ . '/conexion.php';
$categorias = $mysqli->query('SELECT id, nombre FROM categoria ORDER BY nombre')
                     ->fetch_all(MYSQLI_ASSOC);
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Explorar | AgendaWeb</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/explorar.css">
</head>

<body>

    <header class="header">

        <div class="logo">Agenda<span>Web</span></div>

        <div class="acciones-header">

            <a href="index.php" class="btn-cerrar-sesion">Mi Agenda</a>

            <a href="explorar.php" class="btn-cerrar-sesion is-active" aria-current="page">Explorar</a>

            <a href="p1.php" class="btn-agregar">
                <span class="icono">+</span>
                Agregar Evento
            </a>

            <a href="logout.php" class="btn-cerrar-sesion">Cerrar sesión</a>

        </div>

    </header>

    <main>
        <section class="contenedor">

            <div class="encabezado-agenda">
                <div>
                    <h1>Explorar</h1>
                    <p id="estado" role="status">Cargando eventos…</p>
                </div>
            </div>

            <form class="filtros" id="filtros" role="search">

                <div>
                    <label for="q">Buscar evento</label>
                    <input type="search" id="q" maxlength="60"
                           placeholder="Escribe para buscar…">
                </div>

                <div>
                    <label for="categoria">Categoría</label>
                    <select id="categoria">
                        <option value="0">Todas las categorías</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>"><?= e($cat['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </form>

            <div class="eventos" id="lista" aria-label="Eventos" aria-live="polite"></div>

        </section>
    </main>

    <footer>
        © 2026 AgendaWeb · Organiza tu tiempo · Juan Carlos Gutiérrez López
    </footer>

    <script src="js/explorar.js"></script>
</body>
</html>