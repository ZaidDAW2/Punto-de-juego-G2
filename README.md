# Punto de juego: Grupo 2
Portal web de Punto de Juego, asociación de juegos de mesa del Maresme.

Versión actual (fase 2): portal dinámico. Apache HTTP Server recibe las peticiones y PHP-FPM genera la portada en el servidor.

## Integrantes:

- Zaid · [evidencias](docs/evidencias/Zaid/README.md)

## Estructura
- `portal/` — archivos de la web; es lo único que se copia a Apache
  - `index.php` — portada; las actividades se generan en el servidor a partir de una lista en el código
  - `activitats.html`, `torneig.html`, `style.css` — páginas y estilos estáticos
- `scripts/deploy.sh` — copia `portal/` a la raíz documental
- `docs/evidencias/Zaid/` — índice y documentación de cada fase (`fase-1.md`, `fase-2.md`…)

## Requisitos

- Apache HTTP Server instalado y en funcionamiento
- PHP-FPM (`php-fpm`) y PHP CLI (`php-cli`)
- Integración Apache–PHP-FPM: en Fedora, `/etc/httpd/conf.d/php.conf` envía los `.php` a FPM por el socket `/run/php-fpm/www.sock`

## Despliegue

1. Clonar repositorio
2. Arrancar los servicios y activarlos al inicio: `sudo systemctl enable --now httpd php-fpm`
3. Dar permiso de ejecución al script: chmod +x scripts/deploy.sh
4. Desplegar mediante el script: ./scripts/deploy.sh
5. Abrir localhost en el navegador

**Recomendación:** las primeras veces, desplegad a mano para entender
qué hace cada paso (ver [despliegue manual](#despliegue-manual)).
Después, usad el script: hace la misma copia y evita errores habituales,
como olvidar archivos, dejar en Apache archivos borrados del repo
o perder permisos y etiqueta SELinux.

## Despliegue Manual

1. Copiar el contenido de la carpeta portal/ a la raiz documental (/var/www/html)
2. Dar permisos de lectura
3. Poner la etiqueta SELinux
4. Comprobacion de respuesta

Copiar contenido:
+ sudo cp -r portal/. /var/www/html/

Permisos de lectura:
+ Directorios: sudo find /var/www/html -type d -exec chmod 755 {} +
+ Archivos: sudo find /var/www/html -type f -exec chmod 644 {} +

Poner etiqueta SELinux:
+ sudo restorecon -Rv /var/www/html

Comprobación de respuesta:
+ curl -I http://localhost/

**Deberia devolver 200 OK**

Comprobación de que PHP se ejecuta:
+ Sintaxis, desde el repo: php -l portal/index.php
+ curl -s http://localhost/ | grep -c '<?php'

**Deberia devolver 0**: el navegador recibe el HTML generado, no el código PHP.

## Forma de trabajo

+ La rama main contiene la última fase cerrada y funcionando
+ Cada fase se trabaja en su propia rama (`fase-N`) y se une a main con `git merge --no-ff`
+ Al cerrar una fase se marca el commit de merge con un tag (`fase-N`)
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
+ `fase-2` — Portal dinámico con PHP-FPM (versión actual)

Para ver una versión anterior: `git switch --detach fase-1`