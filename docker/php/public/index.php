<?php
// Los datos salen de MariaDB. La conexión (db), h() y el cálculo de la
// clasificación están en funciones.php, fuera de la raíz documental.
require __DIR__ . '/../src/funciones.php';

try {
    $pdo = db();
    $activitats = $pdo->query(
        "SELECT a.id, a.titol, a.tipus, a.estat, a.data, a.lloc, a.places, j.nom AS joc
         FROM activitats a JOIN jocs j ON j.id = a.joc_id
         WHERE a.estat <> 'borrador' ORDER BY a.id"
    )->fetchAll();
    $participants = $pdo->query('SELECT id, alias FROM inscripcions WHERE activitat_id = 2')->fetchAll();
    $partides = $pdo->query('SELECT p.* FROM partides p JOIN rondes r ON r.id = p.ronda_id WHERE r.activitat_id = 2 ORDER BY r.numero, p.id')->fetchAll();
    $ranking = classificacio($participants, $partides);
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
    <title>Punto de Juego</title>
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
                <a href="index.php" aria-current="page">Inicio</a>
                <a href="activitats.php">Actividades</a>
                <a href="torneig.php">Torneo</a>
            </nav>
        </div>
    </header>
    <section class="portada">
        <div class="piezas" aria-hidden="true">♜ ♞ ♝ ♛ ♚ ♝ ♞ ♜</div>
        <h1>Punto de Juego</h1>
        <p>Asociación de juegos de mesa del Maresme. Nos reunimos para jugar, aprender y competir en torno a un tablero.</p>
        <a class="boton" href="activitats.php">Ver próximas actividades</a>
    </section>
    <main>
        <h2>Quiénes somos</h2>
        <p class="intro">Punto de Juego nació en 2019 cuando un grupo de aficionados de Mataró empezó a quedar los sábados en un bar para jugar al ajedrez. Hoy somos más de sesenta socios de distintas edades que compartimos mesa cada semana en nuestro local.</p>
        <p>Organizamos tardes de juego libre, talleres para quien empieza y torneos internos con clasificación. No hace falta experiencia: siempre hay alguien dispuesto a explicar las reglas.</p>

        <h2>Actividades</h2>
        <div class="rejilla">
            <?php foreach ($activitats as $a): ?>
                <article class="tarjeta">
                    <span class="icono" aria-hidden="true"><?= h($icono[$a['tipus']] ?? '♟') ?></span>
                    <span class="etiqueta"><?= h($tipus[$a['tipus']] ?? $a['tipus']) ?></span>
                    <h3><?= h($a['titol']) ?></h3>
                    <ul class="datos">
                        <li><strong>Juego:</strong> <?= h($a['joc']) ?></li>
                        <li><strong>Estado:</strong> <?= h($estat[$a['estat']] ?? $a['estat']) ?></li>
                        <li><strong>Fecha:</strong> <?= h($a['data']) ?></li>
                        <li><strong>Lugar:</strong> <?= h($a['lloc']) ?></li>
                        <li><strong>Plazas:</strong> <?= h((string) $a['places']) ?></li>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>

        <h2>Clasificación del torneo de demostración</h2>
        <table>
            <thead>
                <tr>
                    <th scope="col">Posición</th>
                    <th scope="col">Alias</th>
                    <th scope="col" class="num">Jugadas</th>
                    <th scope="col" class="num">V</th>
                    <th scope="col" class="num">E</th>
                    <th scope="col" class="num">D</th>
                    <th scope="col" class="num">Puntos</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ranking as $r): ?>
                    <tr<?= $r['posicio'] === 1 ? ' class="lider"' : '' ?>>
                        <td><?= h((string) $r['posicio']) ?></td>
                        <td><?= h($r['alias']) ?></td>
                        <td class="num"><?= h((string) $r['jugades']) ?></td>
                        <td class="num"><?= h((string) $r['victories']) ?></td>
                        <td class="num"><?= h((string) $r['empats']) ?></td>
                        <td class="num"><?= h((string) $r['derrotes']) ?></td>
                        <td class="num"><?= h((string) $r['punts']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2>Nuestros juegos</h2>
        <div class="rejilla">
            <article class="tarjeta">
                <span class="icono" aria-hidden="true">♞</span>
                <h3>Ajedrez</h3>
                <p>El juego central de la asociación. Partidas rápidas, clásicas y análisis en grupo.</p>
            </article>
            <article class="tarjeta">
                <span class="icono" aria-hidden="true">●○</span>
                <h3>Go</h3>
                <p>Tablero de 19×19 para los veteranos y de 9×9 para aprender en una sola tarde.</p>
            </article>
            <article class="tarjeta">
                <span class="icono" aria-hidden="true">⛀⛂</span>
                <h3>Damas</h3>
                <p>Variante internacional en tablero de 10×10. Sencillo de aprender, difícil de dominar.</p>
            </article>
            <article class="tarjeta">
                <span class="icono" aria-hidden="true">♖</span>
                <h3>Estrategia moderna</h3>
                <p>Juegos de tablero de gestión y estrategia para dos a cuatro jugadores.</p>
            </article>
        </div>

        <h2>Dónde estamos</h2>
        <p>Local de la asociación · Carrer de la Riera, Mataró (dirección ficticia).<br>
            Abierto martes y jueves de 18:00 a 21:30 y sábados de 10:00 a 14:00.</p>

        <aside>Los datos son ficticios. Las actividades y la clasificación se leen de MariaDB en cada petición.</aside>
        <p>Respuesta generada en el servidor: <?= date('H:i:s') ?></p>
    </main>
    <footer>
        <p>Punto de Juego · Asociación de juegos de mesa del Maresme</p>
        <p>DAW2 · AEA2 · RA1</p>
    </footer>
</body>

</html>