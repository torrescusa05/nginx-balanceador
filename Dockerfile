# Dockerfile con la imagen de los contenedores de la capa de aplicación
# ---------------------------------------------------------------------
#
# Imagen base con versión definida
FROM ubuntu:24.04

# DEBIAN_FRONTEND=noninteractive: evita prompts interactivos de apt-get durante el build
# Las siguientes variables replican /etc/apache2/envvars de Debian, que no se carga
# automáticamente en un contenedor (no hay init system). Sin ellas, apache2ctl falla
# con "APACHE_RUN_DIR not set" o similar. 
ENV DEBIAN_FRONTEND=noninteractive \
    APACHE_RUN_USER=www-data \
    APACHE_RUN_GROUP=www-data \
    APACHE_LOG_DIR=/var/log/apache2 \
    APACHE_PID_FILE=/tmp/apache2.pid \
    APACHE_RUN_DIR=/tmp/apache2 \
    APACHE_LOCK_DIR=/tmp/lock/apache2

# Instalar solo Apache2, PHP y extensiones para MariaDB.
# Limpiar caché en la misma capa y cambiar el puerto de escucha al 8081 para que el usuario
# www-data tenga permisos para iniciar el puerto y lo lea la configuración virtual de Apache2.
RUN apt-get update \
    # Actualizamos el sistema para que contengan los parches de seguridad mas recientes
    # CVE-2026-150246 y paquetes dpkg.
    && apt-get upgrade -y \ 
    && apt-get install -y --no-install-recommends \
        apache2 \
        php \
        libapache2-mod-php \
        php-mysql \
        curl \
    && sed -i 's/Listen 80/Listen 8081/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8081>/' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/ServerTokens OS/ServerTokens Prod/' /etc/apache2/conf-available/security.conf \
    && sed -i 's/ServerSignature On/ServerSignature Off/' /etc/apache2/conf-available/security.conf \
    && rm -f /var/www/html/index.html \
    && rm -rf /var/lib/apt/lists/*

# Copiar código de la aplicación y ajustar permisos restrictivos a usuario no root
COPY --chown=www-data:www-data ./src /var/www/html
RUN chmod -R 0755 /var/www/html \
    && find /var/www/html -type f -exec chmod 0644 {} + \
    && mkdir -p /tmp/apache2 /tmp/lock/apache2 /var/log/apache2 \
    && chown -R www-data:www-data /tmp/apache2 /tmp/lock/apache2 /var/log/apache2 /var/www/html

# Usuario por defecto que tendrá la imagen
USER www-data

# Puerto abierto en la imagen
EXPOSE 8081

# HEALTHCHECK: Docker ejecuta esta comprobación periódicamente para determinar
# si el contenedor está "healthy" o "unhealthy".
#   --interval=10s   → cada 10 segundos se lanza la comprobación
#   --timeout=3s     → si curl no responde en 3s, se cuenta como fallo
#   --start-period=10s → los primeros 10s de arranque no cuentan como fallos
#                        (permite que Apache inicie sin marcarlo unhealthy)
#   --retries=3      → 3 fallos consecutivos → contenedor marcado como unhealthy
HEALTHCHECK --interval=10s --timeout=3s --start-period=10s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8081/ > /dev/null || exit 1

# CMD: proceso principal (PID 1) del contenedor.
# -D FOREGROUND → Apache se queda en primer plano en vez de daemonizar.
CMD ["sh", "-c", "mkdir -p /tmp/apache2 /tmp/lock/apache2 && exec /usr/sbin/apache2 -DFOREGROUND"]
