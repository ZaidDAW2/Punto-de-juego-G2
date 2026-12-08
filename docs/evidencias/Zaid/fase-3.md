# Despliegue de Punto de Juego · Zaid Mouedden

## Fase 3 · Datos y clasificación con MariaDB

### Entorno

- Sistema: Fedora Linux 42 (Workstation Edition)
- Apache HTTP Server 2.4.66 (Fedora Linux), puerto 80
- PHP-FPM 8.4.21, con la extensión `pdo_mysql` (paquete `php-mysqlnd`)
- MariaDB 10.11.16, puerto 3306
- XAMPP detenido: no hay procesos de XAMPP; en los puertos 80 y 3306 escuchan `httpd` y `mariadbd` del sistema
- Servicios `httpd`, `php-fpm` y `mariadb` activos y activados al inicio

### Requisitos

1. Integrar la nueva versión en el repositorio, conservando identificables las entregas anteriores.
2. Instalar y configurar MariaDB (servidor y cliente) y la extensión `pdo_mysql` para PHP-FPM.
3. Crear la base `puntdejoc` (utf8mb4) con el modelo del encargo, cargar los datos y escribir las consultas en `sql/`.
4. Crear una cuenta de aplicación limitada a `SELECT` sobre la base y al origen local.
5. Desplegar el proyecto fuera de la carpeta pública y publicar solo las páginas, conservando la integración con PHP-FPM.
6. Configurar la conexión (`DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`) en el pool de FPM, con `ALLOW_LAB_WRITE=0`.
7. Demostrar el funcionamiento con las pruebas del encargo.
8. README actualizado y documento individual de evidencias.

El encargo está planteado para equipos de tres. Trabajo en solitario: la revisión del SQL, el despliegue y las pruebas las he hecho yo, y el repositorio solo tiene mis contribuciones.

### Funcionamiento

#### Diagrama de servicios

```
Navegador ──HTTP (puerto 80)──> Apache ──socket /run/php-fpm/www.sock──> PHP-FPM ──TCP 127.0.0.1:3306──> MariaDB
                                  │                                        │
                          sirve style.css                     ejecuta index.php, carga
                          directamente                        /var/www/src/funciones.php
                                                              y consulta con PDO
```

1. El navegador pide una página (por ejemplo `GET /index.php`) a Apache.
2. Apache ve que es un `.php` y se lo pasa a PHP-FPM por el socket.
3. PHP-FPM ejecuta la página. La página carga `funciones.php` del disco, abre una conexión con MariaDB mediante PDO y envía las consultas SQL.
4. MariaDB devuelve los datos. PHP-FPM genera el HTML con ellos y lo devuelve a Apache.
5. Apache envía el HTML al navegador.

#### Quién envía el SQL

PHP, desde PHP-FPM. Las páginas usan PDO, la forma común que tiene PHP de hablar con bases de datos, con el driver `pdo_mysql`, que es el que sabe comunicarse con MariaDB. El navegador nunca habla con MariaDB: solo recibe el HTML ya generado.

#### Cliente y servidor MariaDB

- **Servidor (`mariadbd`)**: el servicio que guarda los datos en disco, escucha conexiones en el puerto 3306 (y en un socket local) y ejecuta las consultas que recibe.
- **Cliente (`mariadb`)**: un programa que se conecta al servidor para enviarle consultas. Es el que uso yo en la terminal para crear la base y hacer pruebas.

PHP hace el mismo papel que el cliente `mariadb`: se conecta al servidor y le envía SQL, pero desde la web y con su propia cuenta.

#### Permisos que usa PHP

PHP se conecta con la cuenta `puntdejoc_web@127.0.0.1`, que solo tiene `SELECT` sobre `puntdejoc`. Puede leer, pero no modificar ni borrar nada. Si alguien encontrara un fallo en la web o la contraseña se filtrara, no podría cambiar los datos (principio de mínimo privilegio). Los cambios de resultados se hacen por SQL con la cuenta de administración.

#### Por qué la clasificación se conserva tras reiniciar

En la fase 2 las actividades estaban en un array dentro del código: se creaba en memoria en cada petición y desaparecía al terminarla. Ahora los resultados están guardados por MariaDB en disco, que es almacenamiento persistente. Al reiniciar MariaDB o PHP-FPM se pierde lo que había en memoria, pero no lo que está en disco. La clasificación no se guarda en ningún sitio: PHP la calcula en cada petición a partir de los resultados guardados, así que siempre refleja lo que hay en la base.

### Modelo de datos

#### Orden de creación de las tablas

Una clave foránea solo se puede crear si la tabla a la que apunta ya existe. Por eso el orden es:

1. `jocs`: no depende de nadie.
2. `activitats`: apunta a `jocs`.
3. `inscripcions` y `rondes`: apuntan a `activitats`.
4. `partides`: apunta a `rondes` y dos veces a `inscripcions` (participante A y participante B).

Los datos se cargan en el mismo orden, por el mismo motivo: no se puede insertar una fila que apunte a otra que todavía no existe.

#### Límites del modelo

Las claves foráneas no garantizan que los dos participantes de una partida estén inscritos en el torneo de esa ronda, ni que cada participante juegue una sola vez por ronda. Esas reglas necesitarían comprobaciones en la aplicación o otro diseño de tablas.

#### Repetir el proceso sin duplicar datos

Los scripts usan IDs explícitos y no borran nada. Si se ejecuta `02-datos.sql` sobre una base que ya tiene esos datos, MariaDB rechaza los `INSERT` por clave duplicada, así que no se pueden duplicar por accidente. Para repetir el proceso desde cero, la base tiene que estar vacía: `DROP DATABASE puntdejoc;` (borra la base entera, solo si se quiere empezar de nuevo) y después `01-esquema.sql` y `02-datos.sql`.

### Procedimiento

1. Instalar MariaDB:
   ```
   sudo dnf install mariadb-server mariadb
   ```
   - `mariadb-server`: el servidor, que guarda los datos y atiende las conexiones.
   - `mariadb`: el cliente de terminal, para conectarse al servidor y enviar SQL.
2. Arrancar MariaDB y activarlo al inicio:
   ```
   sudo systemctl enable --now mariadb
   ```
3. Instalar la extensión de PHP para MariaDB y reiniciar FPM para que la cargue:
   ```
   sudo dnf install php-mysqlnd
   sudo systemctl restart php-fpm
   ```
4. Crear la base y cargar los datos con la cuenta de administración:
   ```
   sudo mariadb < sql/01-esquema.sql
   sudo mariadb < sql/02-datos.sql
   ```
5. Crear la cuenta de la web:
   ```sql
   CREATE USER 'puntdejoc_web'@'127.0.0.1' IDENTIFIED BY '***';
   GRANT SELECT ON puntdejoc.* TO 'puntdejoc_web'@'127.0.0.1';
   ```
6. Añadir las variables de conexión al pool de FPM (ver Configuraciones) y reiniciar FPM.
7. Permitir en SELinux que la web se conecte a la base:
   ```
   sudo setsebool -P httpd_can_network_connect_db on
   ```
8. Desplegar con `./scripts/deploy.sh`: copia las páginas de `portal/` (sin `src/`) a `/var/www/html` y `portal/src/` a `/var/www/src`.
9. Comprobar con `curl` que las páginas responden 200, `src/funciones.php` 404 y `resultats.php` 403.

### Configuraciones

#### MariaDB

- Puerto: 3306
- Escucha en `0.0.0.0` (todas las direcciones) y en un socket local. Lo he dejado así en mi máquina de laboratorio; PHP se conecta por `127.0.0.1` y la cuenta web solo existe para ese origen, así que desde otro equipo no se puede usar. En un servidor real se limitaría con `bind-address = 127.0.0.1`.
- Configuración: `/etc/my.cnf` y `/etc/my.cnf.d/`
- Datos: `/var/lib/mysql`
- Registro: `/var/log/mariadb/mariadb.log`

#### Cuenta web

```
GRANT USAGE ON *.* TO `puntdejoc_web`@`127.0.0.1` IDENTIFIED BY PASSWORD '***'
GRANT SELECT ON `puntdejoc`.* TO `puntdejoc_web`@`127.0.0.1`
```

`USAGE` solo permite conectarse; el único permiso real es `SELECT` sobre `puntdejoc`. La cuenta es para `127.0.0.1` porque PHP se conecta por TCP a esa dirección: para MariaDB, conectarse por `127.0.0.1` (TCP) y por `localhost` (socket) son orígenes distintos.

#### Pool de PHP-FPM (`/etc/php-fpm.d/www.conf`)

```ini
env[DB_HOST] = 127.0.0.1
env[DB_PORT] = 3306
env[DB_USER] = puntdejoc_web
env[DB_PASSWORD] = ***
env[ALLOW_LAB_WRITE] = 0
```

Cada `env[...]` crea una variable de entorno para los procesos que ejecutan el PHP, y `funciones.php` la lee con `getenv()`. Un `export` en la terminal no serviría: solo existiría en esa terminal, no en el servicio. `ALLOW_LAB_WRITE=0` mantiene desactivado `resultats.php`.

#### Publicación en Apache

- DocumentRoot: `/var/www/html`, sin cambios respecto a las fases anteriores. Contiene solo las páginas (`index.php`, `activitats.php`, `torneig.php`, `resultats.php`, `style.css`).
- `funciones.php` está en `/var/www/src`, fuera del DocumentRoot.

Justificación: las páginas cargan `funciones.php` con `require __DIR__ . '/../src/funciones.php'`. Como `index.php` está en `/var/www/html`, esa ruta es `/var/www/src/funciones.php`. PHP-FPM lee el archivo directamente del disco, sin pasar por Apache, así que funciona aunque Apache no lo sirva. Y como está fuera del DocumentRoot, no se puede pedir por URL: si PHP-FPM fallara, Apache no podría enviar su código al navegador. La integración con PHP-FPM (`/etc/httpd/conf.d/php.conf`) no cambia.

#### SELinux

`httpd_can_network_connect_db = on`. Por defecto, SELinux no deja que Apache y PHP-FPM abran conexiones de red hacia una base de datos, aunque sea en la misma máquina. Este interruptor permite solo eso, sin desactivar SELinux.

### Pruebas

| Prueba | Esperado | Obtenido | Explicación |
|---|---|---|---|
| 1. Portal inicial | 3 actividades; Aina 3, Cris 1, Dani 1, Biel 0; posiciones 1, 2, 2, 4 | 3 actividades (Tarde de juegos, Liga de demostración, Torneo de damas); Aina 3 (1), Cris 1 (2), Dani 1 (2), Biel 0 (4) | Las páginas leen las actividades y las partidas de MariaDB y calculan la clasificación en cada petición |
| 2. Resultado desde SQL | Tras `UPDATE` de la partida 3 a `B`, Cris lidera con 4 | `UPDATE partides SET resultat='B' WHERE id=3` → `resultat = B`. PHP: Cris 4 (1), Aina 3 (2), Dani 1 (3), Biel 0 (4) | El cambio se hace solo en la base, con la cuenta de administración; el PHP no se modifica y la clasificación se recalcula en cada petición |
| 3. Persistencia | Tras reiniciar MariaDB y PHP-FPM, el resultado y la clasificación se mantienen | `systemctl restart mariadb php-fpm` → los dos `active`; PHP sigue mostrando Cris 4, Aina 3, Dani 1, Biel 0 | El resultado está en el disco de MariaDB; al reiniciar solo se pierde lo que había en memoria |
| 4. Permisos mínimos | `puntdejoc_web` puede hacer `SELECT` pero no `UPDATE`; la cuenta de administración sí puede hacer el `UPDATE` | `SELECT` correcto; `UPDATE` rechazado: `ERROR 1142 (42000): UPDATE command denied to user 'puntdejoc_web'@'localhost' for table puntdejoc.partides` | La cuenta solo tiene `SELECT`. El error muestra `localhost` porque es el nombre de la máquina de origen; la cuenta aplicada es `puntdejoc_web@127.0.0.1` |
| 5. Restricciones | Los 4 `INSERT` inválidos se rechazan | Referencia inexistente: `ERROR 1452 ... a foreign key constraint fails (... FOREIGN KEY (joc_id) REFERENCES jocs (id))`. Plazas 0: `ERROR 4025 ... CONSTRAINT CONSTRAINT_1 failed for puntdejoc.activitats`. Alias duplicado: `ERROR 1062 ... Duplicate entry '2-Aina' for key 'activitat_id'`. Partida contra uno mismo: `ERROR 4025 ... CONSTRAINT CONSTRAINT_1 failed for puntdejoc.partides`. Recuento final: 3 actividades, 4 inscripciones, 6 partidas | 1452: clave foránea (el juego 99 no existe). 4025 en `activitats`: `CHECK (places > 0)`. 1062: `UNIQUE (activitat_id, alias)`. 4025 en `partides`: `CHECK (participant_a <> participant_b)`. El recuento confirma que no se insertó nada |
| 6. Archivos protegidos | `src/funciones.php` y las credenciales no se pueden descargar por URL; `resultats.php` 403 | `/` 200, `activitats.php` 200, `torneig.php` 200, `resultats.php` 403, `src/funciones.php` 404 | `src/` está fuera del DocumentRoot; `resultats.php` responde 403 porque `ALLOW_LAB_WRITE` no vale 1 |
| 7. Incidencia controlada | Con MariaDB parado, 503; tras arrancarlo, el portal vuelve | `systemctl stop mariadb` → PHP 503. `/var/log/php-fpm/www-error.log`: `SQLSTATE[HY000] [2002] Connection refused`. `systemctl start mariadb` → PHP 200 | Con MariaDB parado nadie escucha en el puerto 3306 y el kernel rechaza la conexión. `index.php` captura el error, lo escribe en el log y responde 503 |

Las pruebas 2, 3, 5 y 7 se hicieron después del encargo 4, que había dejado la partida 3 en `B`. Antes de empezar se devolvió a pendiente (`UPDATE partides SET resultat=NULL WHERE id=3`) y se comprobó la clasificación inicial: Aina 3, Cris 1, Dani 1, Biel 0.

### Incidencias

#### 503 al conectar con MariaDB (SELinux)

- **Síntoma**: el portal devolvía 503 ("No se puede consultar la base de datos").
- **Causa**: SELinux bloqueaba la conexión de PHP-FPM a MariaDB por TCP.
- **Comprobación**: el log `/var/log/php-fpm/www-error.log` mostraba `SQLSTATE[HY000] [2002] Permission denied`. La cuenta, la contraseña y MariaDB estaban bien.
- **Solución**: `sudo setsebool -P httpd_can_network_connect_db on`.

#### Carpeta `src` dentro del DocumentRoot

- **Síntoma**: tras desplegar con el script, seguía existiendo `/var/www/html/src`.
- **Causa**: venía de una copia manual anterior. `rsync --exclude 'src/'` no copia `src/`, pero tampoco la borra con `--delete`.
- **Comprobación**: `ls -la /var/www/html`.
- **Solución**: borrarla a mano (`sudo rm -r /var/www/html/src`) y comprobar que `localhost/src/funciones.php` da 404.

#### Enlaces a páginas `.html` que ya no existen

- **Síntoma**: el menú llevaba a `activitats.html` y `torneig.html`.
- **Causa**: el `index.php` desplegado era una versión anterior a la actualización de los enlaces.
- **Comprobación**: `grep -n '\.html' /var/www/html/*.php`.
- **Solución**: corregir los enlaces en `portal/index.php` y volver a desplegar.

#### Prueba de permisos hecha con root

- **Síntoma**: el `UPDATE` que debía fallar con la cuenta web se ejecutó correctamente.
- **Causa**: la sesión del cliente era de root, no de `puntdejoc_web`.
- **Comprobación**: `SELECT CURRENT_USER();` devolvió `root@localhost`.
- **Solución**: devolver la partida 3 a pendiente (`UPDATE partides SET resultat = NULL WHERE id = 3;`) y repetir la prueba conectando con `mariadb -h 127.0.0.1 -u puntdejoc_web -p puntdejoc`.

#### Apache no activado al inicio

- **Síntoma**: `systemctl is-enabled httpd` devolvía `disabled`.
- **Causa**: Apache se arrancaba a mano pero no estaba activado para arrancar con el sistema.
- **Solución**: `sudo systemctl enable httpd`.

### Fuentes

- Enunciado del Encargo 3 y material de apoyo (prototipo, `MODEL-DADES.md`, SQL de creación y carga).
- MariaDB: CREATE USER — https://mariadb.com/kb/en/create-user/
- MariaDB: GRANT — https://mariadb.com/kb/en/grant/
- PHP: PDO — https://www.php.net/manual/es/book.pdo.php
- PHP-FPM: configuración del pool — https://www.php.net/manual/es/install.fpm.configuration.php

## Uso de IA