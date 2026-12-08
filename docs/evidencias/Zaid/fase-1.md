# Despliegue de Punto de Juego · Zaid Mouedden

## Fase 1 · Portal estático con Apache

### Entorno
OS:
- NAME="Fedora Linux"
- VERSION="42 (Workstation Edition)"
- Server version: Apache/2.4.66 (Fedora Linux)

### Requisitos

- Apache Web Server

### Procedimiento

0. Comprobación previa: `httpd -v` o `apache2 -v` y `sudo ss -tlnp | grep ':80 '`
1. Instalación de Apache HTTP Server mediante el comando: **dnf install httpd -y**
2. Activar el servicio mediante el comando: **systemctl start httpd.service**
3. Comprobar que el servicio está activo mediante el comando: **systemctl status httpd.service**
4. Copiar manualmente el contenido de la carpeta portal a la raiz documental **/var/www/html**
5. Acceder a **http://localhost:80** mediante el navegador

### Configuraciones

Configuracion por defecto de Apache. La unica modificación hasta ahora se ha realizado sobre la raíz documental.

- Se ha identificado el archivo de configuracion de Apache en la ruta: **/etc/httpd/conf**

### Pruebas

Al hacer una peticion a localhost nos devuelve el codigo 200 HTTP indicando que todo está correcto, aqui el resultado del comando **curl -i http://localhost:80**:

```
HTTP/1.1 200 OK
Date: Sun, 15 Nov 2026 09:39:05 GMT
Server: Apache/2.4.66 (Fedora Linux)
Last-Modified: Sun, 15 Nov 2026 09:02:57 GMT
ETag: "e6c-6604ced671240"
Accept-Ranges: bytes
Content-Length: 3692
Content-Type: text/html; charset=UTF-8
```

![Pagina inicial](image.png)
![Pagina Actividades](image-1.png)
### Incidencias

1. CSS no cargaba a causa del caché del navegador: **Ctrl+Shift+R** soluciona el problema.

## Uso de IA

#### Script de despliegue: Apache

**Prompt**: "Creame un script en bash para copiar de manera automatica los archivos de mi carpeta portal a la raiz documental de mi servidor Apache HTTP"

**Resumen:** pedí entender cómo mantener sincronizado el repo con /var/www/html; la IA explicó las opciones y después generó el script.

**Utilidad:** Con fin de facilitar y evitar futuros problemas con la sincronía entre el directorio de trabajo y la raíz documental (/var/www/html/), he usado la IA para crear un script que automatice la copia de archivos entre los dos directorios (punto_de_juego/scripts/deploy.sh).