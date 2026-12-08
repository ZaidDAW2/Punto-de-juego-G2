-- Punto de Juego · Consultas y pruebas (encargo 3)
-- Ejecutar bloque a bloque en el cliente, con la cuenta autorizada (sudo mariadb),
-- no como script entero: el UPDATE cambia la clasificación y las pruebas de
-- restricciones terminan en error a propósito.

USE puntdejoc;

-- ----------------------------------------------------------------------------
-- 1. Actividades abiertas con su juego
-- ----------------------------------------------------------------------------
SELECT a.id, a.titol, j.nom AS joc, a.data, a.lloc, a.places
FROM activitats a
JOIN jocs j ON j.id = a.joc_id
WHERE a.estat = 'oberta'
ORDER BY a.data;
-- Esperado: 2 filas (1 Tarde de juegos · Juego de cartas, 3 Torneo de damas · Damas)

-- ----------------------------------------------------------------------------
-- 2. Participantes del torneo 2
-- ----------------------------------------------------------------------------
SELECT i.id, i.alias
FROM inscripcions i
WHERE i.activitat_id = 2
ORDER BY i.alias;
-- Esperado: Aina, Biel, Cris, Dani

-- ----------------------------------------------------------------------------
-- 3. Partidas pendientes con su ronda y el alias de ambos jugadores
--    inscripcions aparece dos veces (ia, ib) porque cada partida tiene
--    dos referencias distintas a esa tabla: participant_a y participant_b.
-- ----------------------------------------------------------------------------
SELECT p.id AS partida, r.numero AS ronda,
       ia.alias AS jugador_a, ib.alias AS jugador_b
FROM partides p
JOIN rondes r        ON r.id  = p.ronda_id
JOIN inscripcions ia ON ia.id = p.participant_a
JOIN inscripcions ib ON ib.id = p.participant_b
WHERE p.resultat IS NULL
ORDER BY r.numero, p.id;
-- Esperado antes del UPDATE: partidas 3, 4, 5 y 6

-- ----------------------------------------------------------------------------
-- 4. Registrar un resultado: la partida 3 (Aina - Cris) la gana B (Cris)
--    Hacerlo DESPUÉS de comprobar la clasificación inicial en el portal.
-- ----------------------------------------------------------------------------
UPDATE partides SET resultat = 'B' WHERE id = 3;

SELECT id, ronda_id, participant_a, participant_b, resultat
FROM partides WHERE id = 3;
-- Esperado: resultat = B. En el portal, Cris pasa a liderar con 4 puntos.

-- ============================================================================
-- Pruebas de restricciones: cada sentencia DEBE fallar.
-- Ejecutarlas de una en una y guardar el error que devuelve MariaDB.
-- ============================================================================

-- 5a. Referencia inexistente: el juego 99 no existe en jocs (FOREIGN KEY)
INSERT INTO activitats (id, joc_id, titol, tipus, estat, data, lloc, places)
VALUES (10, 99, 'Prueba FK', 'trobada', 'oberta', '2026-12-20', 'Local', 10);
-- Esperado: ERROR 1452 ... a foreign key constraint fails

-- 5b. Plazas no positivas (CHECK places > 0)
INSERT INTO activitats (id, joc_id, titol, tipus, estat, data, lloc, places)
VALUES (11, 1, 'Prueba plazas', 'trobada', 'oberta', '2026-12-20', 'Local', 0);
-- Esperado: ERROR 4025 ... CONSTRAINT ... failed

-- 5c. Alias duplicado dentro de la misma actividad (UNIQUE activitat_id, alias)
INSERT INTO inscripcions (id, activitat_id, alias)
VALUES (10, 2, 'Aina');
-- Esperado: ERROR 1062 Duplicate entry '2-Aina' ...

-- 5d. Partida de un participante contra sí mismo (CHECK participant_a <> participant_b)
INSERT INTO partides (id, ronda_id, participant_a, participant_b, resultat)
VALUES (10, 3, 1, 1, NULL);
-- Esperado: ERROR 4025 ... CONSTRAINT ... failed

-- Comprobación: ninguna prueba ha insertado nada
SELECT
    (SELECT COUNT(*) FROM activitats)   AS activitats,   -- 3
    (SELECT COUNT(*) FROM inscripcions) AS inscripcions, -- 4
    (SELECT COUNT(*) FROM partides)     AS partides;     -- 6
