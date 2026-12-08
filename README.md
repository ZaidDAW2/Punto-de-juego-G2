# Punto de juego: Grupo 2
Portal web de Punto de Juego, asociación de juegos de mesa del Maresme.

Versión actual (fase 5): los mismos servicios también se pueden desplegar en contenedores con Docker Compose (carpeta `docker/`). El despliegue nativo de las fases anteriores se mantiene.

Servicios: portal PHP y gestor de torneos en Java sobre la misma base de datos.

- Portal PHP: Apache HTTP Server recibe las peticiones y PHP-FPM genera las páginas con los datos de MariaDB.
- Gestor de torneos (Java): Tomcat ejecuta `tornejos.war`, que consulta las rondas y registra los resultados de las partidas en MariaDB.

Como las dos aplicaciones usan la misma base, un resultado guardado desde Java se ve en el portal PHP sin volver a introducirlo.

## Integrantes:

- Zaid · [evidencias](docs/evidencias/Zaid/README.md)

## Estructura
- `portal/` — páginas de la web; se copian a la raíz documental de Apache (`/var/www/html`)
  - `index.php` — portada, actividades y clasificación del torneo
  - `activitats.php` — actividades
  - `torneig.php` — participantes, rondas, resultados y clasificación del torneo 2
  - `resultats.php` — formulario de escritura del prototipo; desactivado (responde 403)
  - `style.css` — estilos
- `portal/src/funciones.php` — conexión con MariaDB, función `h()` para mostrar texto de forma segura y cálculo de la clasificación. Se despliega **fuera** de la raíz documental (`/var/www/src`): las páginas lo cargan con `require`, pero no se puede pedir por URL
- `sql/` — scripts de la base de datos
  - `01-esquema.sql` — crea la base `puntdejoc` y sus cinco tablas
  - `02-datos.sql` — datos iniciales
  - `03-consultas.sql` — consultas del encargo y pruebas de restricciones
- `java/tornejos.war` — gestor de torneos (aplicación cerrada del Encargo 4); se despliega en Tomcat, nunca en la raíz de Apache
- `docker/` — despliegue en contenedores (fase 5): `compose.yaml`, un Dockerfile por servicio (web, php, db, java), SQL de inicialización, `estatica/` (web de la fase 1) y `.env.example`. El `.env` con las contraseñas no se sube (`docker/.gitignore`)
- `scripts/deploy.sh` — copia `portal/` (sin `src/`) a `/var/www/html` y `portal/src/` a `/var/www/src`
- `docs/evidencias/Zaid/` — índice y documentación de cada fase (`fase-1.md`, `fase-2.md`…)

## Requisitos

- Apache HTTP Server
- PHP-FPM (`php-fpm`), PHP CLI (`php-cli`) y la extensión `pdo_mysql` (paquete `php-mysqlnd`)
- Integración Apache–PHP-FPM: en Fedora, `/etc/httpd/conf.d/php.conf` envía los `.php` a FPM por el socket `/run/php-fpm/www.sock`
- MariaDB Server y cliente (`mariadb-server`, `mariadb`)
- SELinux (Fedora): permitir que la web se conecte a la base con `sudo setsebool -P httpd_can_network_connect_db on`
- Para el gestor de torneos: Java 17 o 21 y Apache Tomcat 10.1. En Fedora 42 el paquete `tomcat` es la versión 9, que no sirve (la aplicación usa Jakarta Servlet 6.0): hay que instalar Tomcat 10.1 desde https://tomcat.apache.org
- Para el despliegue en contenedores: Docker Engine con el plugin Compose (en Fedora, desde el repositorio oficial de Docker) y los puertos 8081 y 8082 libres
- XAMPP detenido: su Apache y su MariaDB usarían los mismos puertos (80 y 3306) que los servicios del sistema

## Despliegue

1. Clonar repositorio
2. Arrancar los servicios y activarlos al inicio: `sudo systemctl enable --now httpd php-fpm mariadb`
3. Crear la base y cargar los datos (con la cuenta de administración):
   ```
   sudo mariadb < sql/01-esquema.sql
   sudo mariadb < sql/02-datos.sql
   ```
   Solo sobre una base vacía: repetir `02-datos.sql` sobre los mismos IDs da error de duplicados.
4. Crear la cuenta de la web, solo lectura y solo desde local:
   ```sql
   CREATE USER 'puntdejoc_web'@'127.0.0.1' IDENTIFIED BY '***';
   GRANT SELECT ON puntdejoc.* TO 'puntdejoc_web'@'127.0.0.1';
   ```
5. Configurar la conexión en el pool de FPM (`/etc/php-fpm.d/www.conf`) y reiniciar FPM (`sudo systemctl restart php-fpm`):
   ```ini
   env[DB_HOST] = 127.0.0.1
   env[DB_PORT] = 3306
   env[DB_USER] = puntdejoc_web
   env[DB_PASSWORD] = ***
   env[ALLOW_LAB_WRITE] = 0
   ```
   No basta con `export` en una terminal: las variables tienen que estar en el servicio que ejecuta el PHP.
6. Dar permiso de ejecución al script: chmod +x scripts/deploy.sh
7. Desplegar mediante el script: ./scripts/deploy.sh
8. Abrir localhost en el navegador

Las contraseñas no se guardan en el repositorio: cada ordenador usa la suya.

### Gestor de torneos (Java)

1. Instalar Tomcat 10.1 en `/opt/tomcat`, como servicio `tomcat` y escuchando solo en local (`address="127.0.0.1"` en el conector 8080 de `conf/server.xml`)
2. Crear la cuenta de Java: lectura de la base y cambio únicamente de `resultat`:
   ```sql
   CREATE USER 'puntdejoc_java'@'127.0.0.1' IDENTIFIED BY '***';
   GRANT SELECT ON puntdejoc.* TO 'puntdejoc_java'@'127.0.0.1';
   GRANT UPDATE (resultat) ON puntdejoc.partides TO 'puntdejoc_java'@'127.0.0.1';
   ```
3. Configurar la conexión fuera del WAR y de Git, en `/opt/tomcat/conf/Catalina/localhost/tornejos.xml` (propietario `root:tomcat`, permisos `640`):
   ```xml
   <Context>
     <Environment name="jdbcUrl" value="jdbc:mariadb://127.0.0.1:3306/puntdejoc" type="java.lang.String" override="false"/>
     <Environment name="jdbcUser" value="puntdejoc_java" type="java.lang.String" override="false"/>
     <Environment name="jdbcPassword" value="***" type="java.lang.String" override="false"/>
   </Context>
   ```
4. Desplegar: copiar `java/tornejos.war` a `/opt/tomcat/webapps/` (propietario `tomcat`)
5. Abrir http://127.0.0.1:8080/tornejos/

**Recomendación:** las primeras veces, desplegad a mano para entender
qué hace cada paso (ver [despliegue manual](#despliegue-manual)).
Después, usad el script: hace la misma copia y evita errores habituales,
como olvidar archivos, dejar en Apache archivos borrados del repo
o perder permisos y etiqueta SELinux.

## Despliegue en contenedores

Desde la carpeta `docker/`:

1. Crear el archivo de contraseñas y rellenar `DB_ROOT_PASSWORD`, `PHP_DB_PASSWORD` y `JAVA_DB_PASSWORD`, cada una con un valor distinto generado con `openssl rand -hex 16`:
   ```
   cp .env.example .env
   chmod 600 .env
   sudo docker compose config --quiet
   ```
2. Arrancar los servicios por orden:
   ```
   sudo docker compose up --build -d db      # esperar a que esté healthy
   sudo docker compose up --build -d web     # arranca también php
   sudo docker compose up --build -d java
   sudo docker compose ps
   ```
3. Abrir el portal PHP en http://127.0.0.1:8081/ y el gestor de torneos en http://127.0.0.1:8082/tornejos/

Notas:
- Solo se publican 8081 (web) y 8082 (java), y solo en `127.0.0.1`. PHP-FPM (`php:9000`) y MariaDB (`db:3306`) solo son accesibles dentro de la red de Docker.
- Los datos viven en el volumen `dades`. `sudo docker compose down` lo conserva; **no usar `down -v`**, que lo borra.
- Los SQL de `docker/sql/` solo se aplican la primera vez, con el volumen vacío. Esta base es independiente del MariaDB nativo.
- Si cambian las páginas de `docker/php/public/`, reconstruir con `sudo docker compose up --build -d web php`.
- En Fedora, para montar una carpeta del ordenador en un contenedor hay que añadir `z` al montaje (SELinux), por ejemplo `-v "$(pwd)/estatica:/usr/local/apache2/htdocs:ro,z"`.

## Despliegue Manual

1. Copiar las páginas de portal/ (sin src/) a la raiz documental (/var/www/html)
2. Copiar portal/src/ a /var/www/src, fuera de la raiz documental
3. Dar permisos de lectura
4. Poner la etiqueta SELinux
5. Comprobacion de respuesta

Copiar páginas:
+ sudo rsync -av --delete --exclude 'src/' portal/ /var/www/html/

Copiar código interno:
+ sudo rsync -av --delete portal/src/ /var/www/src/

Permisos de lectura:
+ Directorios: sudo find /var/www/html /var/www/src -type d -exec chmod 755 {} +
+ Archivos: sudo find /var/www/html /var/www/src -type f -exec chmod 644 {} +

Poner etiqueta SELinux:
+ sudo restorecon -Rv /var/www/html /var/www/src

Comprobación de respuesta:
+ curl -I http://localhost/

**Deberia devolver 200 OK.** Un 503 indica que PHP no puede conectar con MariaDB: revisar `/var/log/php-fpm/www-error.log`.

Comprobación de archivos protegidos:
+ curl -I http://localhost/src/funciones.php → **404**
+ curl -I http://localhost/resultats.php → **403**

## Forma de trabajo

+ La rama main contiene la última fase cerrada y funcionando
+ Cada fase se trabaja en su propia rama (`fase-N`) y, al cerrarla, se une a main con `git merge --no-ff fase-N`, que crea un commit de merge propio para que en el historial se vea dónde empieza y acaba cada fase
+ Ese commit de merge se marca con un tag (`fase-N`)
+ Commits **pequeños** con comentario explicativo
+ Despues de cada cambio en `portal/`, ejecutar el script de despliegue para actualizar Apache

### Mensajes de commit

Formato: `tipo: descripción`

| Tipo | Uso |
|---|---|
| `feat` | Algo nuevo visible en la web |
| `fix` | Corrección de un error |
| `docs` | Solo documentación |
| `style` | Formato del código sin cambiar su comportamiento |
| `refactor` | Reorganización de código sin cambiar lo que hace |
| `chore` | Mantenimiento (`.gitignore`, estructura) |
| `build` | Scripts y herramientas de despliegue |

Ejemplo: `docs: documenta instalación de httpd`

## Versiones

+ `fase-1` — Portal estático servido con Apache HTTP Server
+ `fase-2` — Portal dinámico con PHP-FPM
+ `fase-3` — Datos persistentes en MariaDB
+ `fase-4` — Gestor de torneos en Java con Tomcat
+ `fase-5` — Despliegue en contenedores con Docker Compose (versión actual)

Artefacto Java: `tornejos.war` del Encargo 4 (MariaDB Connector/J 3.5.11 incluido). Se ha sustituido solo su `style.css` para aplicar la identidad visual del portal; `index.jsp` y el resto del WAR no cambian. SHA-256 del WAR original: `6d3f2de0da6cb940daee139d019a32bba57f68dc35b735a87dbf5a7c3bdf062c`; del WAR con estilos: `a7c006106847066de847ae640fcb9f39e3f79153eefd78c43ce0a17c37eca391`. Probado con Tomcat 10.1.62 y Java 21.0.11.
