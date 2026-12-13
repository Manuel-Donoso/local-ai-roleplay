# ============================================================
# MINIPROYECTO 02 - API PHP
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
# EXTENSIONES PHP
# ------------------------------------------------------------

# Instalamos extensiones necesarias para el desarrollo.
#
# curl:
# Permite realizar peticiones HTTP a Ollama.
#
# mbstring:
# Facilita el tratamiento de cadenas y texto UTF-8.
#
# ------------------------------------------------------------

RUN apt-get update && apt-get install -y \
    libcurl4-openssl-dev \
    libonig-dev \
    && docker-php-ext-install \
    mbstring \
    && apt-get clean \
    && docker-php-ext-install curl mbstring \
    && rm -rf /var/lib/apt/lists/*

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
# PUERTO DEL SERVIDOR
# ------------------------------------------------------------

# Apache escucha en el puerto 80 dentro del contenedor.
EXPOSE 80

# ------------------------------------------------------------
# ARRANQUE
# ------------------------------------------------------------

# La imagen oficial ya incluye el comando de inicio de Apache.
