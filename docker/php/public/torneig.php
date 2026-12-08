<?php
// Los datos salen de MariaDB. La conexión (db), h() y el cálculo de la
// clasificación (classificacio) están en funciones.php, fuera de la raíz documental.
require __DIR__ . '/../src/funciones.php';

try {
    $pdo = db();
    $participants = $pdo->query('SELECT id, alias FROM inscripcions WHERE activitat_id = 2 ORDER BY alias')->fetchAll();
    $partides = $pdo->query(
        'SELECT p.*, r.numero, ia.alias AS alias_a, ib.alias AS alias_b
         FROM partides p
         JOIN rondes r ON r.id = p.ronda_id
         JOIN inscripcions ia ON ia.id = p.participant_a
         JOIN inscripcions ib ON ib.id = p.participant_b
         WHERE r.activitat_id = 2
         ORDER BY r.numero, p.id'
    )->fetchAll();
    $ranking = classificacio($participants, $partides);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(503);
    exit('No se puede consultar la base de datos. Comprueba el servicio, las credenciales y el registro del servidor.');
}

// Agrupa las partidas por número de ronda: [1 => [...], 2 => [...], 3 => [...]]
$rondes = [];
foreach ($partides as $p) {
    $rondes[(int) $p['numero']][] = $p;
}

// A = gana quien juega con blancas (participant_a), B = con negras, E = tablas, NULL = pendiente
$resultat = ['A' => 'Victoria blancas (1-0)', 'B' => 'Victoria negras (0-1)', 'E' => 'Tablas (½-½)'];
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Liga de demostración · Punto de Juego</title>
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
                <a href="activitats.php">Actividades</a>
                <a href="torneig.php" aria-current="page">Torneo</a>
            </nav>
        </div>
    </header>
    <main>
        <h1>Liga de demostración</h1>
        <p class="intro">Liga interna de ajedrez a ritmo rápido. Formato didáctico: victoria 3 puntos, empate 1, derrota 0. No es un reglamento oficial.</p>

        <h2>Participantes</h2>
        <ul class="participantes">
            <?php foreach ($participants as $p): ?>
                <li><?= h($p['alias']) ?></li>
            <?php endforeach; ?>
        </ul>

        <?php foreach ($rondes as $numero => $partidesRonda): ?>
            <h2>Ronda <?= h((string) $numero) ?></h2>
            <table>
                <thead>
                    <tr>
                        <th scope="col">Blancas</th>
                        <th scope="col">Negras</th>
                        <th scope="col">Resultado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($partidesRonda as $p): ?>
                        <tr>
                            <td><?= h($p['alias_a']) ?></td>
                            <td><?= h($p['alias_b']) ?></td>
                            <td><?= h($resultat[$p['resultat']] ?? 'Pendiente') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>

        <h2>Clasificación</h2>
        <table>
            <caption>Calculada con las partidas jugadas; las pendientes no cuentan</caption>
            <thead>
                <tr>
                    <th scope="col">Posición</th>
                    <th scope="col">Alias</th>
                    <th scope="col" class="num">Puntos</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ranking as $r): ?>
                    <tr<?= $r['posicio'] === 1 ? ' class="lider"' : '' ?>>
                        <td><?= h((string) $r['posicio']) ?></td>
                        <td><?= h($r['alias']) ?></td>
                        <td class="num"><?= h((string) $r['punts']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <aside>La clasificación se calcula en cada petición a partir de los resultados guardados en MariaDB.</aside>
    </main>
    <footer>
        <p>Punto de Juego · Asociación de juegos de mesa del Maresme</p>
        <p>DAW2 · AEA2 · RA1</p>
    </footer>
</body>

</html>