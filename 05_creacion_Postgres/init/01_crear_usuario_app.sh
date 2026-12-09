#!/bin/bash

# ============================================================
# MINIPROYECTO 05 - POSTGRESQL
# 01 - CREAR USUARIO DE APLICACIÓN
# ============================================================

set -e

echo "=========================================="
echo " Creando usuario de aplicación"
echo "=========================================="

# Comprobar que las variables están definidas.
if [ -z "${APP_DB_USER:-}" ] || [ -z "${APP_DB_PASSWORD:-}" ]; then
    echo "ERROR: Faltan las credenciales del usuario de aplicación."
    exit 1
fi

# Crear el usuario si todavía no existe.
psql \
    --username "$POSTGRES_USER" \
    --dbname "$POSTGRES_DB" \
    --set=app_user="$APP_DB_USER" \
    --set=app_password="$APP_DB_PASSWORD" \
    --set=ON_ERROR_STOP=1 \
    <<'SQL'

SELECT format(
    'CREATE ROLE %I LOGIN PASSWORD %L',
    :'app_user',
    :'app_password'
)
WHERE NOT EXISTS (
    SELECT 1
    FROM pg_roles
    WHERE rolname = :'app_user'
)
\gexec

SQL

echo "Usuario de aplicación creado correctamente."
