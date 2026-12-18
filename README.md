# nginx-balanceador

Infraestructura web en tres capas aisladas montada con Docker Compose. El proyecto integra un balanceador de carga NGINX como único punto de entrada, dos réplicas sin estado de una aplicación web en PHP con Apache y una base de datos relacional MariaDB, aplicando medidas de bastionado, mínimo privilegio, segmentación de red y auditoría de vulnerabilidades con Trivy.

## Arquitectura del sistema

La arquitectura se organiza en tres capas funcionales conectadas mediante dos redes internas aisladas en modo bridge y un único puerto publicado hacia el anfitrión.

### Capa de balanceo (NGINX)

El contenedor `nginx-lb` utiliza la imagen fija `nginx:1.30.9-alpine` y actúa como proxy inverso entre el cliente y las réplicas de aplicación. Es el único servicio con puerto expuesto al exterior (8080 por defecto, configurable desde `.env`). Recibe el tráfico HTTP, reparte las peticiones entre ambos nodos mediante balanceo round-robin y redirige la carga al nodo operativo si uno de ellos falla.

En `nginx.conf` (montado en solo lectura) se oculta la versión del servidor con `server_tokens off`, se añaden cabeceras de seguridad (`X-Content-Type-Options`, `X-Frame-Options` y `Referrer-Policy`), se limita el tamaño máximo de petición con `client_max_body_size` y se deniega el acceso a ficheros ocultos. El servicio corre sin root bajo el usuario `101:101`, con sistema de archivos raíz en solo lectura y `cap_drop: ALL`.

### Capa de aplicación (Apache + PHP)

Está formada por dos réplicas sin estado (`app-replica-1` y `app-replica-2`) construidas a partir de un `Dockerfile` propio sobre `ubuntu:24.04` con los paquetes actualizados mediante `apt-get upgrade -y`. Solo instala Apache2, PHP y el conector para MariaDB, evitando componentes o herramientas innecesarias.

Los contenedores escuchan internamente en el puerto 8081 sin publicar puertos al anfitrión, funcionan con el usuario `www-data`, tienen el sistema de archivos raíz en solo lectura y almacenan las rutas temporales y logs en `tmpfs`. La web muestra el `HOSTNAME` del nodo que responde cada petición y permite listar e insertar usuarios en MariaDB.

### Capa de datos (MariaDB)

El contenedor `mariadb-db` parte de `mariadb:13.1.2` mediante `Dockerfile.mariadb`, actualizando los paquetes base de Ubuntu y eliminando `/usr/local/bin/gosu`. Se ejecuta directamente como usuario `mysql` (`999:999`) sin puertos abiertos al exterior. Los datos se guardan de forma persistente en el volumen `mariadb_data` y las tablas iniciales se cargan con `init.sql`.

### Redes aisladas

Para segmentar el tráfico y limitar la posibilidad de pivotaje si un contenedor queda comprometido, los servicios se dividen en dos redes bridge separadas.

- `red_frontend` comunica únicamente a NGINX con `app-replica-1` y `app-replica-2` para el tráfico web.
- `red_backend` comunica únicamente a las dos réplicas PHP con `mariadb-db` para las consultas y escrituras en la base de datos, impidiendo el acceso directo desde NGINX o desde fuera.

## Estructura del repositorio y Gitflow

El repositorio separa `docker-compose.yaml`, `nginx.conf`, los ficheros de construcción (`Dockerfile` y `Dockerfile.mariadb`), la inicialización SQL (`init.sql`) y el código PHP dentro de `src/`. El fichero `.gitignore` excluye `.env` y archivos temporales para evitar exponer credenciales en GitHub.

El flujo de trabajo sigue Gitflow con commits firmados por GPG. Las ramas `main` y `develop` están protegidas contra push directo y reciben cambios por Pull Request desde ramas `feat/*`, `release/*` y `hotfix/*`.

## Comandos de despliegue

Antes de levantar el entorno hay que crear el fichero `.env` definiendo `HTTP_PORT`, `MARIADB_ROOT_PASSWORD`, `MARIADB_DATABASE`, `MARIADB_USER` y `MARIADB_PASSWORD`.

Validar la sintaxis de Docker Compose, construir las imágenes y levantar todos los servicios.

```bash
docker compose config --quiet && echo "OK" || echo "ERROR"
docker compose up -d --build
```

Una vez levantado, la aplicación queda accesible en `http://localhost:8080`.

## Comandos de verificación

Comprobar que los cuatro contenedores están en estado `healthy` y que solo NGINX expone el puerto 8080.

```bash
docker compose ps
```

Probar el balanceo de carga entre ambas réplicas.

```bash
for i in {1..6}; do
  echo -n "Petición $i -> "
  curl -s http://localhost:8080 | grep -o "app-replica-[12]"
done
```

Probar la alta disponibilidad parando una réplica y comprobando que el servicio sigue devolviendo HTTP 200 a través del nodo restante.

```bash
docker stop app-replica-1

for i in {1..4}; do
  echo -n "Petición $i -> "
  curl -s -o /dev/null -w "HTTP %{http_code} - " http://localhost:8080
  curl -s http://localhost:8080 | grep -o "app-replica-[12]"
done

docker start app-replica-1
```

Verificar que ningún servicio corre como root.

```bash
echo -n "nginx-lb: ";      docker exec nginx-lb id
echo -n "app-replica-1: "; docker exec app-replica-1 id
echo -n "app-replica-2: "; docker exec app-replica-2 id
docker exec mariadb-db ps -eo user,comm | grep mariadbd
```

Verificar la persistencia de datos bajando y levantando de nuevo los contenedores sin eliminar volúmenes tras haber añadido un registro en la web.

```bash
docker compose down
docker compose up -d
```

Ejecutar el escaneo de vulnerabilidades con Trivy sobre las imágenes finales del despliegue.

```bash
for img in nginx-balanceador-app-replica-1 nginx:1.30.9-alpine nginx-balanceador-mariadb; do
  echo "=== $img ==="
  docker run --rm -v /var/run/docker.sock:/var/run/docker.sock \
    aquasec/trivy:latest image --severity HIGH,CRITICAL "$img"
done > resultados.txt
```
