# Despliegue de Punto de Juego · Zaid Mouedden

## Fase 4 · Aplicación Java con Tomcat

### Entorno

- Sistema: Fedora Linux 42 (Workstation Edition)
- Java: OpenJDK 21.0.11 (el mismo que usa el servicio de Tomcat, según el pie de la aplicación)
- Apache Tomcat 10.1.62, instalado en `/opt/tomcat`, puerto 8080 solo en local
- Aplicación: `tornejos.war` del Encargo 4, con MariaDB Connector/J 3.5.11 incluido. SHA-256: `6d3f2de0da6cb940daee139d019a32bba57f68dc35b735a87dbf5a7c3bdf062c`
- Se mantienen Apache HTTP Server 2.4.66 (puerto 80), PHP-FPM 8.4.21 y MariaDB 10.11.16 (puerto 3306)

### Requisitos

1. Instalar JDK 17 o 21 y Tomcat 10.1, accesible solo en el equipo local, puerto 8080.
2. Crear una cuenta de MariaDB para Java con `SELECT` en `puntdejoc` y `UPDATE` únicamente de `resultat` en `partides`, sin usar root ni modificar la cuenta de PHP.
3. Configurar `jdbcUrl`, `jdbcUser` y `jdbcPassword` fuera del WAR.
4. Desplegar `tornejos.war` en Tomcat y comprobar el contexto y los registros.
5. Incorporar el artefacto y los requisitos al repositorio, sin credenciales.

El encargo está planteado para equipos de tres. Trabajo en solitario: el despliegue, las pruebas y el repositorio son solo míos.

### Funcionamiento

#### Diagrama de servicios

```
                     ┌── Apache :80 ──socket──> PHP-FPM ──┐
Navegador ──HTTP─────┤                                     ├──TCP 127.0.0.1:3306──> MariaDB (puntdejoc)
                     └── Tomcat :8080 (Java, tornejos) ────┘
```

Dos aplicaciones distintas, en dos servidores distintos, que usan la misma base de datos.

#### Qué es Tomcat

Apache con PHP-FPM no sabe ejecutar Java. Tomcat es un servidor escrito en Java que hace dos cosas: atiende las peticiones HTTP él mismo, en su propio puerto (8080), y ejecuta las aplicaciones Java en un proceso que está siempre en marcha. Es el equivalente a Apache y PHP-FPM juntos, pero para Java. Por eso `http://localhost/tornejos/` (Apache) da "Not found" y `http://127.0.0.1:8080/tornejos/` (Tomcat) funciona.

#### Recorrido Tomcat → JDBC → MariaDB

1. El navegador pide `http://127.0.0.1:8080/tornejos/` a Tomcat.
2. Tomcat ejecuta la aplicación `tornejos` (su página `index.jsp`).
3. La aplicación pide a Tomcat los valores `jdbcUrl`, `jdbcUser` y `jdbcPassword`, que Tomcat le entrega desde `tornejos.xml`.
4. Con esos datos abre una conexión con MariaDB mediante JDBC, la forma de Java de hablar con bases de datos (el equivalente a PDO en PHP), usando el driver MariaDB Connector/J que viene dentro del WAR.
5. Envía las consultas SQL: lee el torneo, sus rondas y partidas, y al guardar hace un `UPDATE` del resultado.
6. Genera el HTML y Tomcat lo envía al navegador.

#### Cambio observado en PHP

Al guardar en Java una victoria del segundo jugador en la partida 3, la aplicación cambia `resultat` en MariaDB. El portal PHP no guarda la clasificación: la calcula en cada petición a partir de las partidas de la base. Por eso, al recargar el portal, Cris pasa a tener 4 puntos sin tocar el PHP ni volver a introducir el dato.

#### Por qué el resultado se conserva al reiniciar Tomcat

El resultado está guardado en MariaDB, en disco. Tomcat no guarda datos: al reiniciarse pierde lo que tenía en memoria y vuelve a leer la base.

### Procedimiento

1. Comprobar Java: `java -version` → OpenJDK 21.0.11.
2. Comprobar la versión de Tomcat que ofrece Fedora: `dnf info tomcat` → 9.0.115. No sirve, porque la aplicación necesita Tomcat 10.1. Se instala desde la web oficial de Apache.
3. Crear un usuario del sistema para Tomcat, sin login:
   ```
   sudo useradd -r -U -d /opt/tomcat -s /sbin/nologin tomcat
   ```
4. Descargar Tomcat 10.1.62 y comprobar su integridad:
   ```
   curl -O https://dlcdn.apache.org/tomcat/tomcat-10/v10.1.62/bin/apache-tomcat-10.1.62.tar.gz
   curl -O https://downloads.apache.org/tomcat/tomcat-10/v10.1.62/bin/apache-tomcat-10.1.62.tar.gz.sha512
   sha512sum -c apache-tomcat-10.1.62.tar.gz.sha512
   ```
5. Descomprimir en `/opt/tomcat` y dárselo al usuario `tomcat`:
   ```
   sudo mkdir -p /opt/tomcat
   sudo tar xzf apache-tomcat-10.1.62.tar.gz -C /opt/tomcat --strip-components=1
   sudo chown -R tomcat:tomcat /opt/tomcat
   ```
6. Hacer que escuche solo en local (ver Configuraciones).
7. Crear el servicio `/etc/systemd/system/tomcat.service` (ver Configuraciones), arrancarlo y activarlo al inicio:
   ```
   sudo systemctl daemon-reload
   sudo systemctl enable --now tomcat
   ```
8. Crear la cuenta de Java en MariaDB (ver Configuraciones).
9. Crear `/opt/tomcat/conf/Catalina/localhost/tornejos.xml` con la conexión y protegerlo:
   ```
   sudo chown root:tomcat /opt/tomcat/conf/Catalina/localhost/tornejos.xml
   sudo chmod 640 /opt/tomcat/conf/Catalina/localhost/tornejos.xml
   ```
10. Desplegar el WAR: Tomcat lo descomprime y arranca la aplicación solo.
    ```
    sudo cp tornejos.war /opt/tomcat/webapps/
    sudo chown tomcat:tomcat /opt/tomcat/webapps/tornejos.war
    ```
11. Comprobar `http://127.0.0.1:8080/tornejos/`.

### Configuraciones

#### Tomcat

- Instalación: `/opt/tomcat`
- Configuración: `/opt/tomcat/conf/` (`server.xml`)
- Despliegue de aplicaciones: `/opt/tomcat/webapps/`
- Registros: `/opt/tomcat/logs/` — `catalina.out` (arranque y errores generales), `localhost.AAAA-MM-DD.log` (errores de las aplicaciones), `localhost_access_log.AAAA-MM-DD.txt` (una línea por petición)
- Contexto de la aplicación: `/tornejos`, que sale del nombre del archivo `tornejos.war`

Conector HTTP en `server.xml`, solo en local:

```xml
<Connector port="8080" protocol="HTTP/1.1" address="127.0.0.1"
           connectionTimeout="20000"
           redirectPort="8443" />
```

Servicio `/etc/systemd/system/tomcat.service`:

```ini
[Unit]
Description=Apache Tomcat 10.1
After=network.target mariadb.service

[Service]
Type=forking
User=tomcat
Group=tomcat
Environment=JAVA_HOME=***ruta de Java 21***
Environment=CATALINA_HOME=/opt/tomcat
Environment=CATALINA_BASE=/opt/tomcat
Environment=CATALINA_PID=/opt/tomcat/temp/tomcat.pid
ExecStart=/opt/tomcat/bin/startup.sh
ExecStop=/opt/tomcat/bin/shutdown.sh

[Install]
WantedBy=multi-user.target
```

#### Cuenta de Java en MariaDB

```sql
CREATE USER 'puntdejoc_java'@'127.0.0.1' IDENTIFIED BY '***';
GRANT SELECT ON puntdejoc.* TO 'puntdejoc_java'@'127.0.0.1';
GRANT UPDATE (resultat) ON puntdejoc.partides TO 'puntdejoc_java'@'127.0.0.1';
```

`UPDATE (resultat)` da permiso solo sobre esa columna de esa tabla: Java puede cambiar un resultado, pero no los jugadores de una partida ni ninguna otra cosa. Es una cuenta distinta de la de PHP (`puntdejoc_web`, solo lectura), que no se ha modificado.

#### Conexión de la aplicación (`/opt/tomcat/conf/Catalina/localhost/tornejos.xml`)

```xml
<Context>
  <Environment name="jdbcUrl" value="jdbc:mariadb://127.0.0.1:3306/puntdejoc" type="java.lang.String" override="false"/>
  <Environment name="jdbcUser" value="puntdejoc_java" type="java.lang.String" override="false"/>
  <Environment name="jdbcPassword" value="***" type="java.lang.String" override="false"/>
</Context>
```

Cada `Environment` es un valor que Tomcat entrega a la aplicación por su nombre (entradas JNDI). Es el equivalente a las variables `env[...]` del pool de PHP-FPM. Así la contraseña queda fuera del WAR y de Git. El archivo se llama `tornejos.xml` porque se aplica a la aplicación `/tornejos`. Está en `conf/`, fuera de `webapps/`, y solo lo pueden leer root y Tomcat (`640`, `root:tomcat`).

### Pruebas

| Prueba | Esperado | Obtenido | Explicación |
|---|---|---|---|
| 1. Tomcat activo, puerto, Java y contexto | Servicio activo, 8080 solo en local, Java 17/21, contexto `/tornejos` | `tomcat` active; `ss`: `[::ffff:127.0.0.1]:8080`; pie de la aplicación: `Java 21.0.11 · Contexto /tornejos` | `::ffff:127.0.0.1` es la forma IPv6 de escribir `127.0.0.1`: sigue siendo solo local |
| 2. Torneo 2 | 3 rondas y 6 partidas | Ronda 1: Aina/Biel, Cris/Dani · Ronda 2: Aina/Cris, Biel/Dani · Ronda 3: Aina/Dani, Biel/Cris | La aplicación lee las partidas de MariaDB con la cuenta de Java |
| 3a. Estado inicial | Partida 3 pendiente; en PHP Aina 3, Cris 1, Dani 1, Biel 0 | La partida 3 estaba en `B` por las pruebas del encargo 3. Se registró ese estado, se restauró a pendiente con la cuenta de administración y PHP mostró Aina 3, Cris 1, Dani 1, Biel 0 | El encargo pide registrar el estado inicial si se modificaron datos antes |
| 3b. Cambio desde Java | Victoria del segundo en la partida 3 → Cris 4 en PHP | PHP: Cris 4, Aina 3, Dani 1, Biel 0. Registro de accesos: `POST /tornejos/ 303` y `GET /tornejos/?torneo=2&guardado=1 200` | Java guarda en MariaDB y PHP calcula la clasificación con esos datos |
| 4. Reinicio de Tomcat | El resultado se conserva; Apache y PHP siguen funcionando | `tomcat`, `httpd`, `php-fpm` y `mariadb` active; Java muestra `Resultado: B`; PHP mantiene Cris 4 | El resultado está en MariaDB, en disco, no en Tomcat |
| 5a. Ruta inexistente | 404 y su línea en el registro de accesos | `curl -I` → 404; log: `"HEAD /tornejos/no-existe HTTP/1.1" 404` | Es `HEAD` porque `curl -I` solo pide las cabeceras |
| 5b. MariaDB detenido | Fallo controlado, localizado en los logs, y recuperación | `systemctl stop mariadb` → Tomcat 503 (y PHP 503). `/opt/tomcat/logs/localhost.2026-12-09.log`: `GRAVE ... No se puede completar la operación de torneos` / `java.sql.SQLNonTransientConnectionException: Socket fail to connect to 127.0.0.1. Conexión rehusada`. `systemctl start mariadb` → 200 en Tomcat y en Apache | La aplicación captura el error de conexión y responde 503 en vez de romperse |
| 6a. Permisos de la cuenta Java | Puede cambiar `resultat`, no puede borrar tablas | `CURRENT_USER()` = `puntdejoc_java@127.0.0.1`; `UPDATE resultat` → Rows matched: 1; `UPDATE participant_a` → `ERROR 1143 ... for column 'participant_a'`; `DROP TABLE` → `ERROR 1142 DROP command denied` | El permiso de `UPDATE` es solo sobre la columna `resultat`. "Changed: 0" porque ya valía `B` |
| 6b. WEB-INF y credenciales | No descargables por HTTP | `WEB-INF/web.xml` 404, `WEB-INF/lib/mariadb-java-client-3.5.11.jar` 404, `tornejos.xml` 404 | Tomcat nunca sirve `WEB-INF`; `tornejos.xml` está en `conf/`, fuera de `webapps/` |

### Incidencias

#### Fedora 42 solo ofrece Tomcat 9

- **Síntoma**: `dnf info tomcat` mostraba la versión 9.0.115.
- **Causa**: el cambio a Tomcat 10.1 en Fedora se aplazó a Fedora 43. La aplicación usa Jakarta Servlet 6.0, que necesita Tomcat 10 o superior.
- **Solución**: instalar Tomcat 10.1.62 desde la web oficial de Apache en `/opt/tomcat`, con su propio servicio de systemd. Las rutas cambian respecto al enunciado (`/etc/tomcat10/...` es de Ubuntu): la configuración de la aplicación va en `/opt/tomcat/conf/Catalina/localhost/tornejos.xml`.

#### "Not found" al abrir la aplicación

- **Síntoma**: `http://localhost/tornejos/` devolvía "Not found".
- **Causa**: sin puerto, el navegador usa el 80, que es Apache. La aplicación la sirve Tomcat en el 8080.
- **Solución**: usar `http://127.0.0.1:8080/tornejos/`.

#### Archivo con la contraseña copiado a `webapps/`

- **Síntoma**: por error, `tornejos.xml` (con la contraseña) acabó también en `/opt/tomcat/webapps/`.
- **Causa**: al fallar la copia del WAR (estaba en otra carpeta), se copió el archivo equivocado.
- **Solución**: borrarlo de `webapps/` y dejarlo solo en `conf/Catalina/localhost/`. Copiar el WAR con su ruta completa.

#### El 404 no aparecía en el registro de accesos

- **Síntoma**: justo después del `curl`, la petición no estaba en `localhost_access_log`.
- **Causa**: Tomcat no escribe cada petición al momento: las acumula y las vuelca cada pocos segundos.
- **Solución**: esperar unos segundos y buscarla con `grep`.

### Fuentes

- Enunciado del Encargo 4 y README de la aplicación.
- Apache Tomcat 10.1, descargas: https://tomcat.apache.org/download-10.cgi
- Paquete `tomcat` en Fedora: https://packages.fedoraproject.org/pkgs/tomcat/tomcat/
- MariaDB: GRANT — https://mariadb.com/kb/en/grant/

## Uso de IA