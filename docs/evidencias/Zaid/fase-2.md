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

### Funcionamiento

PHP-FPM escucha en el socket compartido por ambos servicios a la espera de una peticion de procesamiento de archivos '.php'. Apache, al recibir una peticion HTTP que solicite un archivo .php, entrega la ruta del archivo a php-fpm, php-fpm procesa el archivo, entrega el resultado a Apache y Apache lo sirve al cliente.


#### Recorrido de la petición

1. Cliente -> Apache (HTTP: GET/index.php)
2. Apache -> PHP-FPM (SOCKET /index.php)
3. PHP-FPM -> Apache (SOCKET index.php -> procesado)
4. Apache -> Cliente (HTTP 200)


#### Diferencia entre: Codigo fuente, respuesta HTML y datos persistentes

- **Código fuente**: son las instrucciones escritas en un lenguaje que indican a la máquina qué hacer para obtener un resultado. En este proyecto es el PHP: el original está en portal/ en el repositorio y la copia desplegada en /var/www/html/. Es persistente: está guardado en disco y no se pierde aunque se paren los servicios o se apague la máquina. El navegador nunca lo recibe, solo el resultado de ejecutarlo. Si lo recibiera, vería el código como texto plano, con los bucles, las condiciones y las variables, y se expondrían datos sensibles.

- **Respuesta HTML**: Es el resultado del codigo fuente una vez ejecutado.En este proyecto son los archivos dentro de la carpeta portal/, excluyendo el archivo index.php ya que ese archivo se ejecuta dentro del servicio php-fpm el cual entrega el archivo .php ya ejecutado en formato .html. Es volátil: El servicio guarda en su memoria asignada el resultado del programa ejecutado, lo entrega a apache y apache al cliente. El navegador recibe 

- **Datos persistentes**: En este caso, al tener la lista de actividades dentro del codigo fuente podemos decir que hay cierta persistencia de datos ya que por mucho que
cerremos nuestra aplicacion o que apaguemos el sistema las actividades van a seguir viviendo en el archivo del codigo fuente.

### Procedimiento

1. Instalar php-fpm
```
sudo dnf install php-fpm php-cli
```
2. Configurar Apache para que envie los archivos php al servicio php-fpm mediante el socket compartido en el archivo de configuracion php.conf de Apache. (**/etc/httpd/conf.d/php.conf**)
```
#
# Redirect to local php-fpm (no mod_php in default configuration)
#
<IfModule !mod_php.c>
    # Enable http authorization headers
    SetEnvIfNoCase ^Authorization$ "(.+)" HTTP_AUTHORIZATION=$1

    <FilesMatch \.(php|phar)$>
        SetHandler "proxy:unix:/run/php-fpm/www.sock|fcgi://localhost"
    </FilesMatch>
</IfModule>
```
3. Configurar el mismo socket en el servicio php-fpm desde su archivo de configuracion (**/etc/php-fpm.d/www.conf**)

```
listen = /run/php-fpm/www.sock
```

4. Poner en ejecución ambos servicios.
```
systemctl start httpd.service
systemctl start php-fpm
```
### Configuraciones

- Socket entre PHP-FPM y Apache: /run/php-fpm/www.sock

- Configuracion de PHP-FPM: /etc/php-fpm/www.conf --> "listen = /run/php-fpm/www.sock"

- Configuracion de Apache: /etc/httpd/conf.d/php.conf

```
#
# Redirect to local php-fpm (no mod_php in default configuration)
#
<IfModule !mod_php.c>
    # Enable http authorization headers
    SetEnvIfNoCase ^Authorization$ "(.+)" HTTP_AUTHORIZATION=$1

    <FilesMatch \.(php|phar)$>
        SetHandler "proxy:unix:/run/php-fpm/www.sock|fcgi://localhost"
    </FilesMatch>
</IfModule>
```

### Pruebas


## Uso de IA
