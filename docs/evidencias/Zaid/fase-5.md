# Despliegue de Punto de Juego · Zaid Mouedden

## Fase 5 · Despliegue en contenedores

### Entorno

- Sistema: Fedora Linux 42 (Workstation Edition)
- Docker Engine 29.5.3 (Community), containerd v2.2.4, runc 1.3.5
- Docker Compose v5.1.4
- Portainer Community Edition 2.45.4 LTS
- Imágenes de los servicios:

| Servicio | Imagen base | Versión dentro del contenedor | Versión nativa |
|---|---|---|---|
| web | `httpd:2.4` | Apache 2.4.71 | Apache 2.4.66 |
| php | `php:8.3-fpm` (+ `pdo_mysql`) | PHP 8.3 | PHP 8.4.21 |
| db | `mariadb:10.11` | MariaDB 10.11.20 | MariaDB 10.11.16 |
| java | `tomcat:10.1-jdk17-temurin` | Java 17.0.21 | Java 21.0.11 |

El despliegue nativo de las fases anteriores se mantiene funcionando para comparar.

### Requisitos

1. Instalar Docker Engine, el plugin Compose y Portainer.
2. Servir la web estática en un primer contenedor (puerto 8081) y compararla con el Apache nativo.
3. Preparar el entorno de cuatro servicios (web, php, db, java) con Compose, con las contraseñas en `.env` fuera de Git.
4. Desplegar los servicios y explicar sus conexiones, puertos, red y volumen.
5. Probar colaboración entre PHP y Java, persistencia, fallo y recuperación de la base, e independencia respecto al MariaDB nativo.
6. Repositorio con configuración, código y guía de despliegue, sin `.env` ni contraseñas.

El encargo está planteado para equipos de tres. Trabajo en solitario: todo el despliegue, las pruebas y el repositorio son solo míos.

### Funcionamiento

#### Qué es un contenedor

Un contenedor es un entorno aislado que lleva un programa con todo lo que necesita para funcionar. Se crea a partir de una **imagen**, que es la plantilla: `httpd:2.4` es la imagen de Apache, y `aea2-apache` fue un contenedor creado a partir de ella. Como la imagen fija las versiones y la configuración, el mismo entorno se puede recrear en otro ordenador con los mismos comandos.

#### Diagrama de servicios

```
                                  Red Docker "aea2-contenedores_aplicacion" (172.18.0.0/16)
Navegador ──127.0.0.1:8081──> web (Apache) ──php:9000 (FastCGI)──> php (PHP-FPM) ──db:3306──┐
                                                                                            ├──> db (MariaDB) ──> volumen "dades"
Navegador ──127.0.0.1:8082──> java (Tomcat + tornejos.war) ──────────────────────db:3306───┘
```

Es la misma cadena que en el despliegue nativo, con cada programa en su propio contenedor.

#### Puertos

- **Publicados** (accesibles desde el ordenador, solo en `127.0.0.1`): `8081 → web:80` (portal PHP) y `8082 → java:8080` (gestor de torneos).
- **No publicados** (solo dentro de la red de Docker): `php:9000` y `db:3306`. Nadie de fuera puede conectarse a PHP-FPM ni a la base. Además, así no chocan con el MariaDB nativo, que ya usa el 3306.

#### Red

Compose crea la red `aea2-contenedores_aplicacion`. Dentro de ella, cada contenedor tiene su IP y Docker tiene un DNS interno que traduce el nombre del servicio a esa IP. Por eso PHP y Java se conectan a `db` y Apache a `php`, por su nombre. Desde PHP no se usa `localhost`: dentro de un contenedor, `localhost` es el propio contenedor, no la base.

Diferencia con el despliegue nativo: allí Apache y PHP-FPM se comunican por un socket Unix (`/run/php-fpm/www.sock`), porque están en la misma máquina y comparten disco. En contenedores no comparten disco, así que se comunican por TCP: Apache llama a `php:9000`.

#### Volumen y persistencia

Los datos de MariaDB se guardan en el volumen `aea2-contenedores_dades`, montado en `/var/lib/mysql` del contenedor `db`. El volumen vive fuera del contenedor (`/var/lib/docker/volumes/aea2-contenedores_dades/_data`), así que los datos sobreviven aunque se borre y se recree el contenedor. `docker compose down` borra contenedores y red, pero no el volumen. `down -v` sí lo borraría.

Los scripts SQL (`10-esquema.sql`, `20-datos.sql`, `30-permisos.sh`) solo se ejecutan la primera vez, cuando el volumen está vacío.

#### Montaje frente a copia

- **Fase estática**: la carpeta `estatica/` se **monta** en el contenedor. El contenedor lee los archivos del ordenador directamente, así que un cambio se ve al recargar.
- **Entorno completo**: las páginas PHP se **copian** dentro de la imagen al construirla (`COPY` en los Dockerfile). Un cambio en el código exige reconstruir (`docker compose up --build`).

### Procedimiento

#### 1. Instalar Docker en Fedora

El script del encargo es para Ubuntu (`apt`). En Fedora se sigue el procedimiento oficial de Docker:

```
sudo dnf remove docker docker-client docker-client-latest docker-common docker-latest docker-latest-logrotate docker-logrotate docker-selinux docker-engine-selinux docker-engine
sudo dnf config-manager addrepo --from-repofile https://download.docker.com/linux/fedora/docker-ce.repo
sudo dnf install docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo systemctl enable --now docker
sudo docker run hello-world
```

- `docker-ce`: el motor que ejecuta los contenedores.
- `docker-ce-cli`: el comando `docker`.
- `containerd.io`: los componentes de ejecución que usa el motor.
- `docker-buildx-plugin`: construye imágenes.
- `docker-compose-plugin`: el comando `docker compose`, para varios servicios.

Portainer (bloque 6 del script, igual en Fedora):

```
sudo docker volume create portainer_data
sudo docker run -d --name portainer --restart=always -p 127.0.0.1:9443:9443 -v /var/run/docker.sock:/var/run/docker.sock -v portainer_data:/data portainer/portainer-ce:lts
```

Portainer administra el mismo Docker que la terminal, a través de su socket. Por eso solo se publica en `127.0.0.1`.

#### 2. Web estática

Laboratorio en la carpeta `docker/` del repositorio. En `docker/estatica/` está la web de la fase 1, sacada de su tag:

```
git archive fase-1 portal | tar -x --strip-components=1 -C docker/estatica
cd docker
sudo docker run -d --name aea2-apache -p 127.0.0.1:8081:80 -v "$(pwd)/estatica:/usr/local/apache2/htdocs:ro,z" httpd:2.4
```

Al terminar: `sudo docker stop aea2-apache` y `sudo docker rm aea2-apache`.

#### 3. Preparar el entorno de cuatro servicios

Mi portal (fase 3) sustituye a las páginas del laboratorio, que usan el mismo `funciones.php` y `resultats.php`:

```
cp portal/index.php portal/activitats.php portal/torneig.php portal/style.css docker/php/public/
```

Contraseñas, desde `docker/`:

```
cp .env.example .env
chmod 600 .env
openssl rand -hex 16    # tres veces, una para cada variable
sudo docker compose config --quiet
git check-ignore -v .env
```

`.env` contiene `DB_ROOT_PASSWORD`, `PHP_DB_PASSWORD` y `JAVA_DB_PASSWORD` (valores omitidos). Git lo ignora gracias a `docker/.gitignore`.

#### 4. Desplegar

```
sudo docker compose up --build -d db      # esperar a healthy
sudo docker compose up --build -d web     # arranca también php
sudo docker compose up --build -d java
sudo docker compose ps
```

- Portal PHP: http://127.0.0.1:8081/
- Gestor de torneos: http://127.0.0.1:8082/tornejos/

### Pruebas

#### Web estática: Apache nativo frente a contenedor

El Apache nativo ya no sirve la web estática: desde la fase 3 sirve el portal PHP con datos. La comparación es entre la web de la fase 1 en el contenedor y la versión actual en nativo, que comparten diseño y navegación.

| Prueba | Apache nativo (`http://localhost/`) | Contenedor (`http://127.0.0.1:8081/`) |
|---|---|---|
| Contenido y aspecto | Portal PHP con el mismo diseño | Web de la fase 1, con textos, estilos y símbolos |
| Navegación | Menú a `index.php`, `activitats.php`, `torneig.php` | Menú a `index.html`, `activitats.html`, `torneig.html`, sin salir del 8081 |
| Recursos | `style.css` 200 | `style.css` 200 |
| Acceso directo a página interior | `activitats.php` 200 | `activitats.html` 200 |
| Ruta inexistente | 404 | `no-existe` 404 |

#### Comportamiento del contenedor estático

| Prueba | Esperado | Obtenido | Explicación |
|---|---|---|---|
| Montaje | Un cambio en `estatica/index.html` se ve al recargar | El texto cambiado ("Nos reunimos cada semana…") apareció sin tocar el contenedor (captura 1) | El contenedor lee la carpeta del ordenador, no una copia |
| Stop / Start en Portainer | Cambia la disponibilidad, no el archivo | Parado: `Could not connect`; arrancado: `200 OK` | Parar el contenedor detiene Apache; los archivos siguen en el ordenador |
| Identificación | Imagen, nombre, puertos | `httpd:2.4`, `aea2-apache`, `127.0.0.1:8081 → 80` (capturas 2 y 3) | |

#### Entorno completo

| Prueba | Esperado | Obtenido | Explicación |
|---|---|---|---|
| Inicialización de la base | Se ejecutan los SQL en un volumen nuevo | Logs: `running 10-esquema.sql`, `running 20-datos.sql`, `sourcing 30-permisos.sh`, sin errores | Solo ocurre con el volumen vacío |
| Cuatro servicios | web, php, db y java en marcha | `db` healthy; `web`, `php` y `java` running (captura 4) | |
| Portal PHP | Actividades y clasificación inicial | `/`, `activitats.php` y `torneig.php` 200; `resultats.php` 403; `src/funciones.php` 404; Aina 3, Cris 1, Dani 1, Biel 0 | Mi portal, con los datos de la base del contenedor |
| Java | Rondas y partidas del torneo 2 | 6 partidas en 3 rondas; `Java 17.0.21.1 · Contexto /tornejos` | |
| Colaboración | Victoria B en la partida 3 desde Java → Cris 4 en PHP | "Resultado guardado" en el 8082; Cris 4, Aina 3, Dani 1, Biel 0 en el 8081 (capturas 7 y 8) | Los dos contenedores usan la misma base `db` |
| Persistencia | Tras `down` y `up`, el resultado se mantiene | `down` borró los 4 contenedores y la red; tras `up`, la clasificación sigue con Cris 4 (comprobado con `curl`; en los logs de Apache, 200 a las 22:47:02, después del arranque de las 22:46:45) | El volumen `dades` no se borra con `down` |
| Fallo de la base | Con `db` parado, fallo controlado | PHP 503, Java 503. Log de PHP: `getaddrinfo for db failed: Name or service not known` | Con `db` parado, el DNS de Docker ya no resuelve el nombre `db` |
| Recuperación | Tras arrancar `db`, todo vuelve | PHP 200, Java 200, sin reiniciar PHP ni Java | Cada petición abre una conexión nueva |
| Independencia del MariaDB nativo | Dos bases distintas | Nativo: 10.11.16, cuentas `puntdejoc_web`/`puntdejoc_java`. Contenedor: 10.11.20, cuentas `portal_lectura`/`portal_java` | Nativo guarda en `/var/lib/mysql`; contenedor, en el volumen `aea2-contenedores_dades` |

Las cuentas del contenedor tienen host `%` porque PHP y Java se conectan desde IP de la red de Docker. No es accesible desde fuera porque el 3306 no está publicado.

#### Logs de Apache (contenedor `web`)

`sudo docker compose logs --tail 10 web`, después de visitar el portal:

```
[Tue Dec 08 22:46:45.076367 2026] [mpm_event:notice] [pid 1:tid 1] AH00489: Apache/2.4.71 (Unix) configured -- resuming normal operations
172.18.0.1 - - [08/Dec/2026:22:47:02 +0000] "GET / HTTP/1.1" 200 7977
172.18.0.1 - - [08/Dec/2026:22:47:12 +0000] "GET / HTTP/1.1" 200 7977
172.18.0.1 - - [08/Dec/2026:22:47:20 +0000] "GET / HTTP/1.1" 503 107
172.18.0.1 - - [08/Dec/2026:22:49:29 +0000] "GET / HTTP/1.1" 200 7977
```

Cada línea es una petición: quién la hizo, cuándo, qué pidió y qué respondió Apache. Por ejemplo, `172.18.0.1 ... "GET / HTTP/1.1" 200 7977` significa que se pidió la portada (`GET /`) y Apache respondió 200 (correcto) con 7977 bytes de HTML generado por PHP. La IP `172.18.0.1` es la puerta de enlace de la red de Docker: las peticiones del navegador entran por el puerto 8081 del ordenador y Docker las reenvía al contenedor desde esa dirección.

Los logs cuentan también las pruebas en orden:

- `22:46:45`: Apache arranca, tras recrear el entorno con `down` y `up`.
- `22:47:02` y `22:47:12`: 200. El portal funciona después de recrear el entorno, con el resultado conservado (prueba de persistencia).
- `22:47:20`: 503 con 107 bytes, el mensaje de error. Es la petición con `db` parado.
- `22:49:29`: 200 otra vez, tras arrancar `db` (recuperación).

### Capturas

1. ![](capturas-fase-5/01-estatica-portal-8081.png)
   Web estática de la fase 1 servida por el contenedor `aea2-apache` en `127.0.0.1:8081`. El texto "Nos reunimos cada semana" es el cambio hecho en `estatica/index.html` del ordenador: el montaje lo refleja sin tocar el contenedor.
2. ![](capturas-fase-5/02-estatica-portainer-lista.png)
   `aea2-apache` en Portainer: estado running, imagen `httpd:2.4` y puerto publicado `8081:80`.
3. ![](capturas-fase-5/03-estatica-portainer-montaje.png)
   Detalle de `aea2-apache`: la carpeta `docker/estatica` del anfitrión está montada en `/usr/local/apache2/htdocs`, la raíz documental del Apache del contenedor.
4. ![](capturas-fase-5/04-servicios-contenedores.png)
   Los cuatro servicios en marcha (`db` healthy, `java`, `php`, `web`), con `portainer` como contenedor de administración. Solo `web` (8081) y `java` (8082) publican puerto.
5. ![](capturas-fase-5/05-red-aplicacion.png)
   Red `aea2-contenedores_aplicacion` (172.18.0.0/16) con los cuatro servicios conectados, cada uno con su IP.
6. ![](capturas-fase-5/06-volumen-dades.png)
   Volumen `aea2-contenedores_dades`. Solo `aea2-contenedores-db-1` lo monta de verdad, en `/var/lib/mysql` (columna "Mounted At"); Portainer lista el resto de contenedores sin punto de montaje. `portainer_data` es de Portainer, no de la base.
7. ![](capturas-fase-5/07-java-resultado-guardado.png)
   Gestor de torneos del contenedor (`127.0.0.1:8082`): victoria B guardada en la partida 3 (Ronda 2 · Aina / Cris).
8. ![](capturas-fase-5/08-php-clasificacion-cris-4.png)
   Portal PHP del contenedor (`127.0.0.1:8081`) tras el cambio desde Java: Cris lidera con 4 puntos. Es la misma clasificación que se comprobó después de recrear el entorno con `down` y `up`.

### Incidencias y decisiones

#### SELinux y el montaje de la web estática

- **Problema**: en Fedora, SELinux no deja que un contenedor lea una carpeta del ordenador sin la etiqueta adecuada (respondería 403).
- **Decisión**: usar `-v "$(pwd)/estatica:/usr/local/apache2/htdocs:ro,z"` en vez del `--mount ... readonly` del enunciado. La opción `z` pone a la carpeta la etiqueta de SELinux que permite leerla desde contenedores, y `ro` la monta en solo lectura. `--mount` no admite esa opción.

#### Instalación en Fedora 42

- El script del encargo es para Ubuntu. Se siguió el procedimiento oficial de Docker para Fedora. La documentación oficial ya solo lista Fedora 43 a 45, pero los paquetes del repositorio de Docker se instalaron y funcionaron en Fedora 42.

#### Portainer bloqueado en el primer acceso

- **Síntoma**: "Your Portainer instance timed out for security purposes" y, después, error 403 al crear la cuenta.
- **Causa**: Portainer se bloquea si no se crea la cuenta de administrador en los primeros minutos, y esta versión exige un *setup token* que cambia en cada arranque. El 403 se debía a usar un token de un arranque anterior.
- **Solución**: `sudo docker restart portainer`, copiar el token del último arranque de `sudo docker logs portainer` y crear la cuenta enseguida.

#### Mi portal en los contenedores

- **Decisión**: sustituir las páginas del laboratorio en `docker/php/public/` por las de mi portal (fase 3), para mantener la identidad visual. Se comprobó antes que `funciones.php` y `resultats.php` del laboratorio son idénticos a los de mi fase 3, así que solo se copian `index.php`, `activitats.php`, `torneig.php` y `style.css`.

### Fuentes

- Enunciado del Encargo 5 y README del laboratorio.
- Docker Engine en Fedora: https://docs.docker.com/engine/install/fedora/
- Portainer CE: https://docs.portainer.io/start/install-ce

## Uso de IA

