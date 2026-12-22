<?php

/**
 * ============================================================
 * MINIPROYECTO 08 - MODELO PERSONAJE
 * ============================================================
 *
 * Responsabilidades:
 * - Consultar los personajes almacenados en PostgreSQL.
 * - Recuperar las imágenes asociadas a cada personaje.
 * - Devolver sus datos mediante PDO.
 *
 * No gestiona peticiones HTTP.
 * No contiene lógica de negocio.
 *
 */

class Personaje
{
    // Conexión con PostgreSQL.
    private PDO $conexion;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->conexion = Conexion::obtener();
    }

    /**
     * Obtiene todos los personajes.
     *
     * @return array Lista de personajes.
     */
    public function obtenerTodos(): array
    {
        $sql = "
            SELECT *
            FROM app.personajes
            ORDER BY id
        ";

        $consulta = $this->conexion->query($sql);

        return $consulta->fetchAll();
    }

    /**
     * Obtiene un personaje por su identificador,
     * incluyendo sus imágenes activas.
     *
     * @param int $id Identificador del personaje.
     * @return array|null Datos del personaje o null si no existe.
     */
    public function obtenerPorId(int $id): ?array
    {
        // Recuperar los datos principales del personaje.
        $sql = "
            SELECT *
            FROM app.personajes
            WHERE id = :id
        ";

        $consulta = $this->conexion->prepare($sql);

        $consulta->execute([
            ':id' => $id
        ]);

        $personaje = $consulta->fetch();

        // Si no existe, devolver null.
        if (!$personaje) {
            return null;
        }

        // Recuperar las imágenes activas del personaje.
        $sqlImagenes = "
            SELECT
                id,
                personaje_id,
                ruta,
                es_principal,
                es_referencia,
                descripcion,
                prompt,
                origen,
                metadatos,
                orden,
                activa,
                creado_en
            FROM app.personajes_imagenes
            WHERE personaje_id = :personaje_id
              AND activa = TRUE
            ORDER BY orden, id
        ";

        $consultaImagenes = $this->conexion->prepare($sqlImagenes);

        $consultaImagenes->execute([
            ':personaje_id' => $id
        ]);

        // Añadir las imágenes al resultado del personaje.
        $personaje['imagenes'] = $consultaImagenes->fetchAll();

        return $personaje;
    }
}
