-- ============================================================
-- MINIPROYECTO 05 - POSTGRESQL
-- 02 - CREAR ESQUEMA DE LA APLICACIÓN
-- ============================================================

-- Crear el esquema app.
-- El propietario será el usuario de aplicación.

CREATE SCHEMA app AUTHORIZATION roleplay_app;

-- Establecer el esquema app como primera opción
-- para las operaciones del usuario de aplicación.

ALTER ROLE roleplay_app
SET search_path TO app, public;

-- Mensaje informativo.
DO $$
BEGIN
    RAISE NOTICE 'Esquema app creado correctamente.';
END
$$;