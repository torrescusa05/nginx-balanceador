# nginx-balanceador

Infraestructura web en 3 capas aisladas con Docker Compose: balanceador NGINX, 2 réplicas stateless en PHP y MariaDB, aplicando criterios de hardening, aislamiento de red, mínimo privilegio y auditoría de vulnerabilidades con Trivy.

## Arquitectura del sistema

- **Capa de balanceo (`nginx`):** único punto de entrada expuesto al *host* (`8080` por defecto). Reparte el tráfico entre las réplicas de la aplicación.
- **Capa de aplicación (2 réplicas PHP):** contenedores sin estado (*stateless*) que consultan e insertan registros en MariaDB y muestran el `HOSTNAME` del contenedor que atiende cada petición.
- **Capa de datos (`mariadb`):** base de datos relacional con volumen persistente y sin puertos publicados al *host*.
- **Redes aisladas:**
  - Red frontal: conecta exclusivamente NGINX con las dos réplicas PHP.
  - Red de datos (*backend*): conecta exclusivamente las réplicas PHP con MariaDB.

## Flujo de trabajo (Gitflow)

- `main`: rama estable y final de entrega.
- `develop`: rama de integración de cambios en desarrollo.
- Ramas `feat/*` o `docs/*`: creadas desde `develop` e integradas mediante Pull Request aprobada por ti.

## Despliegue y verificación

```bash
# Preparar variables de entorno
cp .env.example .env

# Construir y levantar los servicios
docker compose up -d --build

# Verificar estado y puertos expuestos
docker compose ps

# Probar balanceo de carga (HOSTNAME)
for i in {1..6}; do curl -s http://localhost:8080; echo ""; done
