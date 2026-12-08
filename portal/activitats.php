<?php
// Los datos salen de MariaDB. La conexión (db) y h() están en funciones.php,
// fuera de la raíz documental.
require __DIR__ . '/../src/funciones.php';

try {
    $activitats = db()->query(
        "SELECT a.id, a.titol, a.tipus, a.estat, a.data, a.lloc, a.places, j.nom AS joc
         FROM activitats a JOIN jocs j ON j.id = a.joc_id
         WHERE a.estat <> 'borrador' ORDER BY a.id"
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(503);
    exit('No se puede consultar la base de datos. Comprueba el servicio, las credenciales y el registro del servidor.');
}

// Textos para los valores internos de la base
$tipus = ['trobada' => 'Encuentro', 'torneig' => 'Torneo'];
$estat = ['oberta' => 'Inscripción abierta', 'en_curs' => 'En curso', 'finalitzada' => 'Finalizada'];
$icono = ['trobada' => '♞', 'torneig' => '♛'];
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Actividades · Punto de Juego</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header class="cabecera">
        <div class="cabecera-interior">
            <a class="marca" href="index.php">
                <svg viewBox="0 0 40 40" aria-hidden="true">
                    <rect width="40" height="40" fill="#f6f1e7"/>
                    <rect width="20" height="20" fill="#b08d57"/>
                    <rect x="20" y="20" width="20" height="20" fill="#b08d57"/>
                    <rect x="1" y="1" width="38" height="38" fill="none" stroke="#b08d57" stroke-width="2"/>
                    <text x="20" y="31" text-anchor="middle" font-size="30" fill="#1f3a2e">&#9822;</text>
                </svg>
                Punto de Juego
            </a>
            <nav aria-label="Principal">
                <a href="index.php">Inicio</a>
                <a href="activitats.php" aria-current="page">Actividades</a>
                <a href="torneig.php">Torneo</a>
            </nav>
        </div>
    </header>
    <main>
        <h1>Actividades</h1>
        <p class="intro">Próximos encuentros y torneos en el local de la asociación. Las plazas son limitadas.</p>
        <div class="rejilla">
            <?php foreach ($activitats as $a): ?>
                <article class="tarjeta">
                    <span class="icono" aria-hidden="true"><?= h($icono[$a['tipus']] ?? '♟') ?></span>
                    <span class="etiqueta"><?= h($tipus[$a['tipus']] ?? $a['tipus']) ?></span>
                    <h2><?= h($a['titol']) ?></h2>
                    <ul class="datos">
                        <li><strong>Juego:</strong> <?= h($a['joc']) ?></li>
                        <li><strong>Estado:</strong> <?= h($estat[$a['estat']] ?? $a['estat']) ?></li>
                        <li><strong>Fecha:</strong> <?= h($a['data']) ?></li>
                        <li><strong>Lugar:</strong> <?= h($a['lloc']) ?></li>
                        <li><strong>Plazas:</strong> <?= h((string) $a['places']) ?></li>
                    </ul>
                    <?php if ((int) $a['id'] === 2): ?>
                        <a class="boton" href="torneig.php">Rondas y clasificación</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <aside>Los datos son ficticios. Las actividades se leen de MariaDB: para cambiarlas no hace falta editar el código.</aside>
    </main>
    <footer>
        <p>Punto de Juego · Asociación de juegos de mesa del Maresme</p>
        <p>DAW2 · AEA2 · RA1</p>
    </footer>
</body>

</html>