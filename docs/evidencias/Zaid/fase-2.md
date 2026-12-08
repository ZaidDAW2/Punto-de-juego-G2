# Despliegue de Punto de Juego · Zaid Mouedden

## Fase 2 · Portal dinámico con PHP

### Entorno

- NAME="Fedora Linux"
- VERSION="42 (Workstation Edition)"
- Puerto: 80
- Server version: Apache/2.4.66 (Fedora Linux)
- PHP-FPM v8.4.21

### Requisitos

1. Portal PHP desplegado y funcionando.
2. Explicación del recorrido de la petición y de la diferencia entre código fuente, respuesta HTML y datos persistentes.
3. README actualizado.

El encargo está planteado para equipos de tres. Trabajo en solitario: el despliegue, las pruebas y el repositorio son solo míos.

### Funcionamiento

PHP-FPM escucha en el socket compartido por ambos servicios a la espera de peticiones de ejecución. Apache, al recibir una petición HTTP que solicite un archivo .php, entrega la ruta del archivo a PHP-FPM; PHP-FPM lee el archivo de esa ruta, ejecuta su código, entrega el HTML generado a Apache por la misma conexión, y Apache lo sirve al cliente.

El filtro por extensión (`.php`) lo hace Apache, no PHP-FPM: está en la configuración de Apache (`php.conf`).

#### Recorrido de la petición

1. Cliente → Apache (HTTP, puerto 80): `GET /index.php`
2. Apache → PHP-FPM (socket `/run/php-fpm/www.sock`, FastCGI): la ruta del archivo, `/var/www/html/index.php`
3. PHP-FPM → Apache (por el mismo socket): el HTML generado
4. Apache → Cliente (HTTP): respuesta `200` con el HTML generado
5. Cliente → Apache (HTTP): `GET /style.css`, que el navegador pide al leer el HTML. Apache lo envía tal cual, sin pasar por PHP-FPM: es un recurso estático.

Cada petición HTTP pide un solo recurso. Una página completa son varias peticiones: el HTML y después el CSS.

El navegador sabe que recibe HTML por la cabecera de la respuesta `Content-Type: text/html`, no por la extensión de la URL, que sigue siendo `.php`.

#### Diferencia entre: Codigo fuente, respuesta HTML y datos persistentes

- **Código fuente**: son las instrucciones escritas en un lenguaje que indican a la máquina qué hacer para obtener un resultado. En este proyecto es el PHP: el original está en portal/ en el repositorio y la copia desplegada en /var/www/html/. Es persistente: está guardado en disco y no se pierde aunque se paren los servicios o se apague la máquina. El navegador nunca lo recibe, solo el resultado de ejecutarlo. Si lo recibiera, vería el código como texto plano, con los bucles, las condiciones y las variables, y se expondrían datos sensibles.

- **Respuesta HTML**: es lo que produce PHP-FPM al ejecutar el código fuente. No es ningún archivo: es texto que se genera en memoria en cada petición. PHP-FPM lo construye en su memoria, lo escribe en la conexión con Apache, Apache lo recibe en la suya y lo envía al navegador. Es temporal: cuando la respuesta termina, el servidor no guarda nada, y en la siguiente petición se genera otra nueva (por eso cambia la hora que muestra la página). Es lo único que recibe el navegador: lo que se ve con "Ver código fuente" es esta respuesta, no el PHP.

- **Datos persistentes**: en esta versión no hay. Las actividades están escritas en un array dentro del código fuente: en cada petición PHP-FPM crea ese array en memoria y desaparece al terminar la respuesta. La web no puede guardar nada entre una petición y otra (por ejemplo, una inscripción), y para cambiar una actividad hay que editar `index.php` y volver a desplegar. Lo que se conserva en disco es el código, no unos datos que la aplicación gestione. Para tener datos persistentes hace falta una base de datos, que llega en la fase 3 con MariaDB.

### Procedimiento

1. Instalar PHP-FPM y PHP CLI:
   ```
   sudo dnf install php-fpm php-cli
   ```
2. Arrancar PHP-FPM y activarlo al inicio:
   ```
   sudo systemctl enable --now php-fpm
   ```
3. Comprobar la integración de Apache con PHP-FPM. En Fedora no hay que escribirla: la instala el paquete en `/etc/httpd/conf.d/php.conf` (ver Configuraciones). Se comprobó que envía los `.php` al mismo socket en el que escucha PHP-FPM (`listen` de `/etc/php-fpm.d/www.conf`).
4. Reiniciar Apache para que lea la configuración de `php.conf`:
   ```
   sudo systemctl enable --now httpd
   sudo systemctl restart httpd
   ```
5. Convertir la portada en PHP: `index.html` pasa a ser `index.php`, con las actividades en un array y generadas con `foreach`, escapando el texto con `h()`. Los enlaces de inicio de las demás páginas apuntan a `index.php`.
6. Actualizar `scripts/deploy.sh` para que compruebe `index.php` en lugar de `index.html` antes de copiar, y desplegar:
   ```
   ./scripts/deploy.sh
   ```
   El `rsync --delete` del script borra del servidor el `index.html` antiguo.

### Configuraciones

- Socket entre PHP-FPM y Apache: `/run/php-fpm/www.sock`
- Configuración de PHP-FPM: `/etc/php-fpm.d/www.conf`
  ```
  listen = /run/php-fpm/www.sock
  ```
- Configuración de Apache: `/etc/httpd/conf.d/php.conf`
  ```
  DirectoryIndex index.php

  <IfModule !mod_php.c>
      <FilesMatch \.(php|phar)$>
          SetHandler "proxy:unix:/run/php-fpm/www.sock|fcgi://localhost"
      </FilesMatch>
  </IfModule>
  ```

- `FilesMatch`: las peticiones de archivos terminados en `.php` o `.phar` pasan a PHP-FPM.
- `SetHandler`: se envían por el socket `/run/php-fpm/www.sock` con el protocolo FastCGI. Es la misma ruta que el `listen` de PHP-FPM, así que las dos partes coinciden.
- `IfModule !mod_php.c`: solo se aplica si no está cargado `mod_php`, para que no haya dos formas de ejecutar PHP a la vez.
- `DirectoryIndex index.php`: al pedir un directorio (por ejemplo `http://localhost/`), Apache sirve su `index.php`.

### Pruebas

Las pruebas se repitieron al final del proyecto sobre el portal desplegado, que mantiene la portada en PHP generada en el servidor.

| Prueba | Esperado | Obtenido | Explicación |
|---|---|---|---|
| Sintaxis | Sin errores | `php -l portal/index.php` → `No syntax errors detected` | PHP CLI comprueba la sintaxis; no prueba la integración web |
| Portada por HTTP | 200, como HTML | `/` → `200 text/html; charset=UTF-8`; `index.php` → `200 text/html; charset=UTF-8` | `DirectoryIndex` sirve `index.php` al pedir `/` |
| CSS | Se descarga como recurso estático | `style.css` → `200 text/css` | Apache lo envía sin pasar por PHP-FPM |
| La página se genera en cada petición | La hora cambia al recargar | `generada en el servidor: 23:06:07` y, 3 s después, `23:06:10` | Cada petición ejecuta de nuevo el PHP |
| El navegador no recibe PHP | Ni `<?php` ni `foreach` en la respuesta | `0` coincidencias | Se recibe el HTML generado, no el código fuente |
| Registro | La petición aparece en el log de Apache | `/var/log/httpd/access_log`: `"GET / HTTP/1.1" 200 7977` | 200 con 7977 bytes de HTML generado |

La hora de la página va una hora por detrás de la del log (23:06 frente a 00:06 +0100) porque PHP usa UTC al no tener configurada la zona horaria.

### Incidencias

#### El menú llevaba a `index.html` (caché del navegador)

- **Síntoma**: el enlace "Inicio" llevaba a `/index.html` (404), aunque todas las páginas enlazaban a `index.php`.
- **Causa**: el navegador mostraba una copia en caché de la página con los enlaces antiguos.
- **Comprobación**: `grep -rn 'href="index' /var/www/html` y `curl` mostraban `index.php`, así que Apache servía la versión correcta.
- **Solución**: recargar sin caché (DevTools → Network → Disable cache).

#### El script de despliegue se detenía

- **Síntoma**: `deploy.sh` terminaba con un error sin copiar nada.
- **Causa**: antes de copiar comprobaba que existiera `portal/index.html`, que ya se había sustituido por `index.php`.
- **Solución**: cambiar la comprobación a `index.php`.

#### El despliegue no mostraba el código HTTP

- **Síntoma**: el script se paraba en "Comprobando respuesta HTTP..." sin mostrar el código.
- **Causa**: Apache estaba parado (no estaba activado al inicio) y el `curl` fallaba; con `set -e` el script terminaba sin mensaje.
- **Solución**: `sudo systemctl enable --now httpd`.

## Uso de IA

