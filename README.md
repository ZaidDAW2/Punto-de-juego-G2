# Punto de juego: Grupo 2
Portal web de Punto de Juego, asociación de juegos de mesa del Maresme.

Versión actual (fase 3): portal con datos persistentes. Apache HTTP Server recibe las peticiones, PHP-FPM genera las páginas y los datos (actividades, torneo y resultados) se leen de MariaDB. Cambiar un dato en la base cambia la web sin editar el código.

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
- `scripts/deploy.sh` — copia `portal/` (sin `src/`) a `/var/www/html` y `portal/src/` a `/var/www/src`
- `docs/evidencias/Zaid/` — índice y documentación de cada fase (`fase-1.md`, `fase-2.md`…)

## Requisitos

- Apache HTTP Server
- PHP-FPM (`php-fpm`), PHP CLI (`php-cli`) y la extensión `pdo_mysql` (paquete `php-mysqlnd`)
- Integración Apache–PHP-FPM: en Fedora, `/etc/httpd/conf.d/php.conf` envía los `.php` a FPM por el socket `/run/php-fpm/www.sock`
- MariaDB Server y cliente (`mariadb-server`, `mariadb`)
- SELinux (Fedora): permitir que la web se conecte a la base con `sudo setsebool -P httpd_can_network_connect_db on`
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

**Recomendación:** las primeras veces, desplegad a mano para entender
qué hace cada paso (ver [despliegue manual](#despliegue-manual)).
Después, usad el script: hace la misma copia y evita errores habituales,
como olvidar archivos, dejar en Apache archivos borrados del repo
o perder permisos y etiqueta SELinux.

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
+ `fase-3` — Datos persistentes en MariaDB (versión actual)