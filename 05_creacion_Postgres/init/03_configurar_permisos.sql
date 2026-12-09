-- ============================================================
-- MINIPROYECTO 05 - POSTGRESQL
-- 03 - CONFIGURAR PERMISOS
-- ============================================================

-- Permitir conectarse a la base de datos.
GRANT CONNECT ON DATABASE roleplay TO roleplay_app;

-- Permitir utilizar el esquema app.
GRANT USAGE, CREATE ON SCHEMA app TO roleplay_app;

-- Permisos sobre las tablas existentes.
GRANT SELECT, INSERT, UPDATE, DELETE
ON ALL TABLES IN SCHEMA app
TO roleplay_app;

-- Permisos sobre las secuencias existentes.
GRANT USAGE, SELECT, UPDATE
ON ALL SEQUENCES IN SCHEMA app
TO roleplay_app;

-- Permisos predeterminados para futuras tablas.
ALTER DEFAULT PRIVILEGES
FOR ROLE roleplay_app
IN SCHEMA app
GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO roleplay_app;

-- Permisos predeterminados para futuras secuencias.
ALTER DEFAULT PRIVILEGES
FOR ROLE roleplay_app
IN SCHEMA app
GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO roleplay_app;

-- Confirmación.
DO $$
BEGIN
    RAISE NOTICE 'Permisos de la aplicación configurados correctamente.';
END
$$;