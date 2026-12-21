# ============================================================
# MINIPROYECTO 08 - crear_personajes
# PHP 8.4 + Apache
# ============================================================

# Imagen oficial de PHP 8.4 con Apache integrado.
FROM php:8.4-apache

# ------------------------------------------------------------
# CONFIGURACIÓN DEL DIRECTORIO DE TRABAJO
# ------------------------------------------------------------

# Directorio raíz donde Apache servirá nuestra API.
WORKDIR /var/www/html



# ------------------------------------------------------------
# EXTENSIONES PHP Y CONTROLADORES DE BASES DE DATOS
# ------------------------------------------------------------

# Instalamos las dependencias del sistema necesarias.
#
# libcurl4-openssl-dev:
# Permite utilizar cURL desde PHP.
#
# libonig-dev:
# Dependencia de mbstring para trabajar con cadenas UTF-8.
#
# libpq-dev:
# Bibliotecas necesarias para PostgreSQL.
#
# libmariadb-dev:
# Bibliotecas necesarias para compilar pdo_mysql.
#
# libsqlite3-dev:
# Bibliotecas necesarias para SQLite.
#
# libjpeg62-turbo-dev, libpng-dev y libwebp-dev:
# Bibliotecas necesarias para compilar GD con soporte
# para JPEG, PNG y WebP.
#
RUN apt-get update && apt-get install -y \
    libcurl4-openssl-dev \
    libonig-dev \
    libpq-dev \
    libmariadb-dev \
    libsqlite3-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install \
    curl \
    mbstring \
    gd \
    pdo_pgsql \
    pdo_mysql \
    pdo_sqlite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*



# ------------------------------------------------------------
# CONTROLADORES PDO DISPONIBLES
# ------------------------------------------------------------
#
# PostgreSQL:
# pdo_pgsql
# DSN: pgsql:host=localhost;port=5432;dbname=mi_base
#
# MariaDB / MySQL:
# pdo_mysql
# DSN: mysql:host=localhost;port=3306;dbname=mi_base
#
# SQLite:
# pdo_sqlite
# DSN: sqlite:/ruta/mi_base.sqlite
#
# Los tres controladores pueden convivir en la misma imagen.
# Cada aplicación utilizará únicamente el que necesite.
#

# ------------------------------------------------------------
# CONFIGURACIÓN DE APACHE
# ------------------------------------------------------------

# Activamos mod_rewrite para permitir rutas amigables
# y futuras reglas de reescritura.
RUN a2enmod rewrite

# Configuramos Apache para permitir el uso de .htaccess.
RUN sed -i 's/AllowOverride None/AllowOverride All/g' \
    /etc/apache2/apache2.conf

# Cambiamos la raíz pública de Apache.
# Solo el contenido de api/public será accesible desde HTTP.
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' \
    /etc/apache2/sites-available/000-default.conf

# ------------------------------------------------------------
# CONFIGURACIÓN PHP
# ------------------------------------------------------------

# Configuraciones básicas para el desarrollo de la API.
RUN mv "$PHP_INI_DIR/php.ini-development" \
    "$PHP_INI_DIR/php.ini"


# ------------------------------------------------------------
# LÍMITES DE SUBIDA Y MEMORIA DE PHP
# ------------------------------------------------------------

# Tamaño máximo de cada archivo subido: 8 MB.
# Tamaño máximo de una petición POST: 12 MB.
# Memoria máxima disponible para PHP: 256 MB.
RUN printf '%s\n' \
    'upload_max_filesize = 8M' \
    'post_max_size = 12M' \
    'memory_limit = 256M' \
    > "$PHP_INI_DIR/conf.d/limites-subida.ini"


# ------------------------------------------------------------
# PUERTO DEL SERVIDOR
# ------------------------------------------------------------

# Apache escucha en el puerto 80 dentro del contenedor.
EXPOSE 80

# ------------------------------------------------------------
# ARRANQUE
# ------------------------------------------------------------

# La imagen oficial ya incluye el comando de inicio de Apache.