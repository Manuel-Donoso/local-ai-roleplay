<?php

/**
 * ============================================================
 * MINIPROYECTO 8 - SERVICIO PERSONAJE
 * ============================================================
 *
 * Responsabilidades:
 * - Gestionar la lógica de negocio de los personajes.
 * - Solicitar los datos al modelo Personaje.
 *
 * No ejecuta directamente consultas SQL.
 * No gestiona peticiones ni respuestas HTTP.
 *
 */

class PersonajeService
{
    // Modelo encargado de acceder a PostgreSQL.
    private Personaje $personaje;

    // Modelo encargado de recuperar las memorias.
    private Memoria $memoria;

    /**
     * Constructor del servicio.
     *
     * @param Memoria $memoria Modelo de acceso a las memorias.
     */
    public function __construct(Memoria $memoria)
    {
        $this->personaje = new Personaje();
        $this->memoria = $memoria;
    }

    /**
     * Obtiene todos los personajes.
     *
     * @return array Lista de personajes.
     */
    public function obtenerTodos(): array
    {
        return $this->personaje->obtenerTodos();
    }


    /**
     * Obtiene un personaje por su identificador.
     *
     * @param int $id Identificador del personaje.
     * @return array|null Datos del personaje o null si no existe.
     */
    public function obtenerPorId(int $id): ?array
    {
        // Recuperar los datos del personaje y sus imágenes.
        $personaje = $this->personaje->obtenerPorId($id);

        // Si el personaje no existe, devolver null.
        if ($personaje === null) {
            return null;
        }

        // Recuperar las memorias largas del personaje.
        $personaje['memorias'] = $this->memoria->obtenerMemoriasLargas($id);

        return $personaje;
    }


    /**
     * Crea un nuevo personaje.
     *
     * @param array $datos Datos recibidos para crear el personaje.
     * @return array Datos del personaje creado.
     */
    public function crear(array $datos): array
    {
        return $this->personaje->crear($datos);
    }


    /**
     * Actualiza un personaje existente.
     *
     * @param int $id Identificador del personaje.
     * @param array $datos Datos que queremos actualizar.
     * @return array|null Personaje actualizado o null si no existe.
     */
    public function actualizar(int $id, array $datos): ?array
    {
        return $this->personaje->actualizar($id, $datos);
    }

    /**
     * Elimina un personaje por su ID.
     */
    public function eliminar(int $id): ?array
    {
        return $this->personaje->eliminar($id);
    }
}
