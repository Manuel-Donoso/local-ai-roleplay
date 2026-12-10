
<?php

/**
 * ============================================================
 * MINIPROYECTO 05.2 - CONEXIÓN CON POSTGRESQL
 * ============================================================
 *
 * Gestiona la conexión entre PHP y PostgreSQL.
 *
 * Responsabilidades:
 * - Leer las variables de entorno.
 * - Crear la conexión PDO.
 * - Configurar el tratamiento de errores.
 * - Devolver la conexión cuando sea necesaria.
 *
 */

class Conexion
{
    /**
     * Almacena la conexión PDO.
     *
     * Evita crear varias conexiones durante una misma petición.
     */
    private static ?PDO $conexion = null;


    /**
     * Devuelve la conexión con PostgreSQL.
     *
     * @return PDO Conexión activa.
     */
    public static function obtener(): PDO
    {
        // Si ya existe una conexión, la reutilizamos.
        if (self::$conexion !== null) {
            return self::$conexion;
        }

        // Recuperamos la configuración desde las variables
        // de entorno proporcionadas por Docker Compose.
        $host = getenv('DB_HOST') ?: 'postgres';
        $puerto = getenv('DB_PORT') ?: '5432';
        $baseDatos = getenv('DB_DATABASE') ?: '';
        $usuario = getenv('DB_USERNAME') ?: '';
        $contrasena = getenv('DB_PASSWORD') ?: '';

        // Comprobamos que exista la configuración necesaria.
        if (
            $baseDatos === '' ||
            $usuario === '' ||
            $contrasena === ''
        ) {
            throw new RuntimeException(
                'Faltan variables de configuración de PostgreSQL.'
            );
        }

        // Construimos la cadena de conexión.
        $dsn = "pgsql:host={$host};port={$puerto};dbname={$baseDatos}";

        // Configuramos PDO.
        $opciones = [
            // Los errores se lanzan como excepciones.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // Los resultados se devuelven como arrays asociativos.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            // Las consultas preparadas se gestionan en el servidor.
            PDO::ATTR_EMULATE_PREPARES => false
        ];

        // Creamos y almacenamos la conexión.
        self::$conexion = new PDO(
            $dsn,
            $usuario,
            $contrasena,
            $opciones
        );

        return self::$conexion;
    }
}
