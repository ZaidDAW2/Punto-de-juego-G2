<?php
// Datos de las próximas actividades. Todavía no hay base de datos:
// para cambiar una actividad hay que editar esta lista y desplegar.
$activitats = [
    [
        'icono'       => '♞',
        'tipus'       => 'Encuentro',
        'titol'       => 'Tarde de juegos',
        'descripcion' => 'Juego libre con ajedrez, go y damas. Hay mesas reservadas para quien quiera aprender desde cero.',
        'fecha'       => '12 de noviembre de 2026',
        'lugar'       => 'Local de la asociación',
        'plazas'      => 16,
    ],
    [
        'icono'       => '♛',
        'tipus'       => 'Torneo',
        'titol'       => 'Liga de demostración',
        'descripcion' => 'Liga interna de ajedrez a ritmo rápido. Todos contra todos, una ronda por semana.',
        'fecha'       => '19 de noviembre de 2026',
        'lugar'       => 'Local de la asociación',
        'plazas'      => 4,
        'enlace'      => 'torneig.html',
    ],
    [
        'icono'       => '●○',
        'tipus'       => 'Taller',
        'titol'       => 'Iniciación al go',
        'descripcion' => 'Reglas básicas y primeras partidas en tablero de 9×9. Material incluido.',
        'fecha'       => '26 de noviembre de 2026',
        'lugar'       => 'Local de la asociación',
        'plazas'      => 10,
    ],
];

// Escapa el texto para mostrarlo en HTML sin que se interprete como etiquetas.
function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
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
                <a href="activitats.html">Actividades</a>
                <a href="torneig.html">Torneo</a>
            </nav>
        </div>
    </header>
    <section class="portada">
        <div class="piezas" aria-hidden="true">♜ ♞ ♝ ♛ ♚ ♝ ♞ ♜</div>
        <h1>Punto de Juego</h1>
        <p>Asociación de juegos de mesa del Maresme. Nos reunimos para jugar, aprender y competir en torno a un tablero.</p>
        <a class="boton" href="activitats.html">Ver próximas actividades</a>
    </section>
    <main>
        <h2>Quiénes somos</h2>
        <p class="intro">Punto de Juego nació en 2019 cuando un grupo de aficionados de Mataró empezó a quedar los sábados en un bar para jugar al ajedrez. Hoy somos más de sesenta socios de distintas edades que compartimos mesa cada semana en nuestro local.</p>
        <p>Organizamos tardes de juego libre, talleres para quien empieza y torneos internos con clasificación. No hace falta experiencia: siempre hay alguien dispuesto a explicar las reglas.</p>

        <h2>Próximas actividades</h2>
        <div class="rejilla">
            <?php foreach ($activitats as $activitat): ?>
                <article class="tarjeta">
                    <span class="icono" aria-hidden="true"><?= h($activitat['icono']) ?></span>
                    <span class="etiqueta"><?= h($activitat['tipus']) ?></span>
                    <h3><?= h($activitat['titol']) ?></h3>
                    <p><?= h($activitat['descripcion']) ?></p>
                    <ul class="datos">
                        <li><strong>Fecha:</strong> <?= h($activitat['fecha']) ?></li>
                        <li><strong>Lugar:</strong> <?= h($activitat['lugar']) ?></li>
                        <li><strong>Plazas:</strong> <?= h((string) $activitat['plazas']) ?></li>
                    </ul>
                    <?php if (isset($activitat['enlace'])): ?>
                        <a class="boton" href="<?= h($activitat['enlace']) ?>">Rondas y clasificación</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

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

        <aside>Los datos son ficticios. Las actividades se generan en el servidor a partir de una lista en el código; todavía no hay inscripciones ni resultados persistentes.</aside>
        <p>Respuesta generada en el servidor: <?= date('H:i:s') ?></p>
    </main>
    <footer>
        <p>Punto de Juego · Asociación de juegos de mesa del Maresme</p>
        <p>DAW2 · AEA2 · RA1</p>
    </footer>
</body>

</html>