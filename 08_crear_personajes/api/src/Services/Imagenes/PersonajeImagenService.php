<?php

/**
 * ============================================================
 * SERVICIO DE IMÁGENES DE PERSONAJES
 * ============================================================
 *
 * Responsabilidad:
 * Gestionar la galería de imágenes de los personajes y sus
 * registros en PostgreSQL.
 *
 * No realiza directamente operaciones sobre archivos físicos.
 * Para ello utiliza AlmacenamientoImagenService.
 *
 * ============================================================
 */

class PersonajeImagenService
{
    /**
     * Conexión con PostgreSQL.
     */
    private PDO $conexion;

    /**
     * Servicio encargado del almacenamiento físico.
     */
    private AlmacenamientoImagenService $almacenamiento;


    /**
     * Constructor.
     *
     * Recibe las dependencias necesarias para gestionar
     * la galería de imágenes.
     *
     * @param PDO $conexion Conexión con PostgreSQL.
     * @param AlmacenamientoImagenService $almacenamiento
     * Servicio de almacenamiento físico.
     */
    public function __construct(
        PDO $conexion,
        AlmacenamientoImagenService $almacenamiento
    ) {
        $this->conexion = $conexion;
        $this->almacenamiento = $almacenamiento;
    }



    /**
     * Registra una imagen en la galería de un personaje.
     *
     * La imagen debe estar almacenada físicamente antes
     * de llamar a este método.
     *
     * Si se establece como principal o referencia,
     * sustituye la imagen que tenía anteriormente esa función.
     *
     * @param int $personajeId Identificador del personaje.
     * @param string $ruta Ruta relativa de la imagen.
     * @param string $origen Origen: subida o comfyui.
     * @param ?string $descripcion Descripción opcional.
     * @param ?string $prompt Prompt utilizado.
     * @param ?array $metadatos Metadatos adicionales.
     * @param bool $esPrincipal Indica si será principal.
     * @param bool $esReferencia Indica si será referencia.
     * @return int Identificador de la imagen registrada.
     */
    public function registrarImagen(
        int $personajeId,
        string $ruta,
        string $origen,
        ?string $descripcion = null,
        ?string $prompt = null,
        ?array $metadatos = null,
        bool $esPrincipal = false,
        bool $esReferencia = false
    ): int {

        // Comprueba que el identificador sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Comprueba que el origen esté permitido.
        if (!in_array($origen, ['subida', 'comfyui'], true)) {
            throw new InvalidArgumentException(
                'El origen debe ser subida o comfyui.'
            );
        }


        // Normaliza los separadores de la ruta.
        $rutaNormalizada = str_replace('\\', '/', $ruta);

        // Divide la ruta en sus diferentes segmentos.
        $partesRuta = explode('/', $rutaNormalizada);

        // Comprueba que la imagen pertenezca al personaje indicado.
        if (
            ($partesRuta[0] ?? null) !== 'personajes'
            || ($partesRuta[1] ?? null) !== (string) $personajeId
        ) {
            throw new InvalidArgumentException(
                'La imagen no pertenece al personaje indicado.'
            );
        }

        // Comprueba que la imagen exista físicamente.
        if (!$this->almacenamiento->existeImagen($ruta)) {
            throw new RuntimeException(
                'La imagen no existe en el almacenamiento.'
            );
        }

        // Convierte los metadatos a JSON.
        $metadatosJson = $metadatos === null
            ? null
            : json_encode(
                $metadatos,
                JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
            );

        // Comprobar si ya existe una transacción externa.
        $transaccionPropia = !$this->conexion->inTransaction();

        // Iniciar una transacción únicamente si no existe otra.
        if ($transaccionPropia) {
            $this->conexion->beginTransaction();
        }

        try {

            // Bloquea el personaje durante esta operación.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes
                 WHERE id = :personaje_id
                 FOR UPDATE'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que el personaje exista.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'El personaje indicado no existe.'
                );
            }

            // Si será principal, desmarca la principal anterior.
            if ($esPrincipal) {

                $consulta = $this->conexion->prepare(
                    'UPDATE app.personajes_imagenes
                     SET es_principal = FALSE
                     WHERE personaje_id = :personaje_id
                     AND activa = TRUE
                     AND es_principal = TRUE'
                );

                $consulta->execute([
                    ':personaje_id' => $personajeId
                ]);
            }

            // Si será referencia, desmarca la referencia anterior.
            if ($esReferencia) {

                $consulta = $this->conexion->prepare(
                    'UPDATE app.personajes_imagenes
                     SET es_referencia = FALSE
                     WHERE personaje_id = :personaje_id
                     AND activa = TRUE
                     AND es_referencia = TRUE'
                );

                $consulta->execute([
                    ':personaje_id' => $personajeId
                ]);
            }

            // Obtiene el siguiente número de orden de la galería.
            $consulta = $this->conexion->prepare(
                'SELECT COALESCE(MAX(orden), -1) + 1
                 FROM app.personajes_imagenes
                 WHERE personaje_id = :personaje_id'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            $orden = (int) $consulta->fetchColumn();

            // Inserta el registro de la nueva imagen.
            $consulta = $this->conexion->prepare(
                'INSERT INTO app.personajes_imagenes (
                    personaje_id,
                    ruta,
                    descripcion,
                    prompt,
                    origen,
                    metadatos,
                    orden,
                    es_principal,
                    es_referencia
                )
                VALUES (
                    :personaje_id,
                    :ruta,
                    :descripcion,
                    :prompt,
                    :origen,
                    CAST(:metadatos AS jsonb),
                    :orden,
                    :es_principal,
                    :es_referencia
                )
                RETURNING id'
            );

            // Ejecuta la inserción indicando los tipos de los parámetros.
            $consulta->bindValue(':personaje_id', $personajeId, PDO::PARAM_INT);
            $consulta->bindValue(':ruta', $rutaNormalizada, PDO::PARAM_STR);
            $consulta->bindValue(':descripcion', $descripcion, $descripcion === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $consulta->bindValue(':prompt', $prompt, $prompt === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $consulta->bindValue(':origen', $origen, PDO::PARAM_STR);
            // Reutiliza los metadatos convertidos a JSON anteriormente.
            $jsonMetadatos = $metadatosJson;

            $consulta->bindValue(
                ':metadatos',
                $jsonMetadatos,
                $jsonMetadatos === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $consulta->bindValue(':orden', $orden, PDO::PARAM_INT);
            $consulta->bindValue(':es_principal', $esPrincipal ? 'true' : 'false', PDO::PARAM_STR);
            $consulta->bindValue(':es_referencia', $esReferencia ? 'true' : 'false', PDO::PARAM_STR);

            $consulta->execute();
            // Recupera el identificador generado.
            $imagenId = (int) $consulta->fetchColumn();

            // Confirma todos los cambios.
            // Confirmar únicamente si esta operación inició la transacción.
            if ($transaccionPropia) {
                $this->conexion->commit();
            }

            return $imagenId;
        } catch (Throwable $e) {

            // Revierte los cambios si la operación falla.
            if ($this->conexion->inTransaction()) {
                // Revertir únicamente si esta operación inició la transacción.
                if (
                    $transaccionPropia
                    && $this->conexion->inTransaction()
                ) {
                    $this->conexion->rollBack();
                }
            }

            throw $e;
        }
    }

    /**
     * Obtiene todas las imágenes de la galería de un personaje.
     *
     * Devuelve tanto las imágenes activas como las inactivas.
     * Los resultados se ordenan por el orden de la galería.
     *
     * @param int $personajeId Identificador del personaje.
     * @return array Lista de imágenes de la galería.
     */
    public function obtenerGaleria(int $personajeId): array
    {
        // Comprueba que el identificador sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Prepara la consulta de todas las imágenes del personaje.
        $consulta = $this->conexion->prepare(
            'SELECT
                id,
                personaje_id,
                ruta,
                descripcion,
                prompt,
                origen,
                metadatos,
                orden,
                activa,
                es_principal,
                es_referencia,
                creado_en
             FROM app.personajes_imagenes
             WHERE personaje_id = :personaje_id
             ORDER BY orden ASC, id ASC'
        );

        // Ejecuta la consulta.
        $consulta->execute([
            ':personaje_id' => $personajeId
        ]);

        // Devuelve todas las imágenes encontradas.
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtiene la imagen principal de un personaje.
     *
     * Solo devuelve imágenes activas marcadas como principales.
     *
     * @param int $personajeId Identificador del personaje.
     * @return ?array Datos de la imagen o null si no existe.
     */
    public function obtenerImagenPrincipal(int $personajeId): ?array
    {
        // Comprueba que el identificador sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Prepara la consulta de la imagen principal.
        $consulta = $this->conexion->prepare(
            'SELECT
                id,
                personaje_id,
                ruta,
                descripcion,
                prompt,
                origen,
                metadatos,
                orden,
                activa,
                es_principal,
                es_referencia,
                creado_en
             FROM app.personajes_imagenes
             WHERE personaje_id = :personaje_id
             AND activa = TRUE
             AND es_principal = TRUE
             LIMIT 1'
        );

        // Ejecuta la consulta.
        $consulta->execute([
            ':personaje_id' => $personajeId
        ]);

        // Recupera la imagen encontrada.
        $imagen = $consulta->fetch(PDO::FETCH_ASSOC);

        // Devuelve null si no existe una imagen principal.
        if ($imagen === false) {
            return null;
        }

        return $imagen;
    }

    /**
     * Obtiene la imagen de referencia de un personaje.
     *
     * Solo devuelve imágenes activas marcadas como referencia.
     *
     * @param int $personajeId Identificador del personaje.
     * @return ?array Datos de la imagen o null si no existe.
     */
    public function obtenerImagenReferencia(int $personajeId): ?array
    {
        // Comprueba que el identificador sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Prepara la consulta de la imagen de referencia.
        $consulta = $this->conexion->prepare(
            'SELECT
                id,
                personaje_id,
                ruta,
                descripcion,
                prompt,
                origen,
                metadatos,
                orden,
                activa,
                es_principal,
                es_referencia,
                creado_en
             FROM app.personajes_imagenes
             WHERE personaje_id = :personaje_id
             AND activa = TRUE
             AND es_referencia = TRUE
             LIMIT 1'
        );

        // Ejecuta la consulta.
        $consulta->execute([
            ':personaje_id' => $personajeId
        ]);

        // Recupera la imagen encontrada.
        $imagen = $consulta->fetch(PDO::FETCH_ASSOC);

        // Devuelve null si no existe una imagen de referencia.
        if ($imagen === false) {
            return null;
        }

        return $imagen;
    }
    /**
     * Marca una imagen de la galería como principal.
     *
     * Desmarca la imagen principal anterior, si existe.
     * No modifica la condición de referencia de ninguna imagen.
     *
     * La imagen seleccionada debe pertenecer al personaje
     * indicado y estar activa.
     *
     * @param int $personajeId Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     * @return void
     */
    public function marcarComoPrincipal(
        int $personajeId,
        int $imagenId
    ): void {

        // Comprueba que el identificador del personaje sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Comprueba que el identificador de la imagen sea válido.
        if ($imagenId <= 0) {
            throw new InvalidArgumentException(
                'El ID de la imagen debe ser mayor que cero.'
            );
        }

        // Inicia la transacción.
        $this->conexion->beginTransaction();

        try {

            // Bloquea el personaje durante esta operación.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes
                 WHERE id = :personaje_id
                 FOR UPDATE'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que el personaje exista.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'El personaje indicado no existe.'
                );
            }

            // Comprueba que la imagen pertenezca al personaje
            // y que esté activa.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes_imagenes
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id
                 AND activa = TRUE
                 FOR UPDATE'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que la imagen exista y pueda seleccionarse.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'La imagen no existe, no pertenece al personaje o está inactiva.'
                );
            }

            // Desmarca la imagen principal anterior.
            $consulta = $this->conexion->prepare(
                'UPDATE app.personajes_imagenes
                 SET es_principal = FALSE
                 WHERE personaje_id = :personaje_id
                 AND activa = TRUE
                 AND es_principal = TRUE'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            // Marca la imagen seleccionada como principal.
            $consulta = $this->conexion->prepare(
                'UPDATE app.personajes_imagenes
                 SET es_principal = TRUE
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Confirma los cambios.
            $this->conexion->commit();
        } catch (Throwable $e) {

            // Revierte los cambios si ocurre algún error.
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }
    /**
     * Marca una imagen de la galería como referencia.
     *
     * Desmarca la imagen de referencia anterior, si existe.
     * No modifica la condición de imagen principal.
     *
     * La imagen seleccionada debe pertenecer al personaje
     * indicado y estar activa.
     *
     * @param int $personajeId Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     * @return void
     */
    public function marcarComoReferencia(
        int $personajeId,
        int $imagenId
    ): void {

        // Comprueba que el identificador del personaje sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Comprueba que el identificador de la imagen sea válido.
        if ($imagenId <= 0) {
            throw new InvalidArgumentException(
                'El ID de la imagen debe ser mayor que cero.'
            );
        }

        // Inicia la transacción.
        $this->conexion->beginTransaction();

        try {

            // Bloquea el personaje durante esta operación.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes
                 WHERE id = :personaje_id
                 FOR UPDATE'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que el personaje exista.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'El personaje indicado no existe.'
                );
            }

            // Comprueba que la imagen pertenezca al personaje
            // y que esté activa.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes_imagenes
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id
                 AND activa = TRUE
                 FOR UPDATE'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que la imagen exista y pueda seleccionarse.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'La imagen no existe, no pertenece al personaje o está inactiva.'
                );
            }

            // Desmarca la imagen de referencia anterior.
            $consulta = $this->conexion->prepare(
                'UPDATE app.personajes_imagenes
                 SET es_referencia = FALSE
                 WHERE personaje_id = :personaje_id
                 AND activa = TRUE
                 AND es_referencia = TRUE'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            // Marca la imagen seleccionada como referencia.
            $consulta = $this->conexion->prepare(
                'UPDATE app.personajes_imagenes
                 SET es_referencia = TRUE
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Confirma los cambios.
            $this->conexion->commit();
        } catch (Throwable $e) {

            // Revierte los cambios si ocurre algún error.
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Desactiva una imagen de la galería de un personaje.
     *
     * La imagen deja de estar activa y pierde sus marcas
     * de imagen principal y referencia.
     *
     * El registro y el archivo físico se conservan.
     *
     * La imagen debe pertenecer al personaje indicado
     * y estar activa.
     *
     * @param int $personajeId Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     * @return void
     */
    public function desactivarImagen(
        int $personajeId,
        int $imagenId
    ): void {

        // Comprueba que el identificador del personaje sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Comprueba que el identificador de la imagen sea válido.
        if ($imagenId <= 0) {
            throw new InvalidArgumentException(
                'El ID de la imagen debe ser mayor que cero.'
            );
        }

        // Inicia la transacción.
        $this->conexion->beginTransaction();

        try {

            // Bloquea el personaje durante esta operación.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes
                 WHERE id = :personaje_id
                 FOR UPDATE'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que el personaje exista.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'El personaje indicado no existe.'
                );
            }

            // Comprueba que la imagen pertenezca al personaje
            // y que esté activa.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes_imagenes
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id
                 AND activa = TRUE
                 FOR UPDATE'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que la imagen exista y pueda desactivarse.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'La imagen no existe, no pertenece al personaje o ya está inactiva.'
                );
            }

            // Desactiva la imagen y elimina sus marcas.
            $consulta = $this->conexion->prepare(
                'UPDATE app.personajes_imagenes
                 SET activa = FALSE,
                     es_principal = FALSE,
                     es_referencia = FALSE
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Confirma los cambios.
            $this->conexion->commit();
        } catch (Throwable $e) {

            // Revierte los cambios si ocurre algún error.
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Reactiva una imagen desactivada de la galería.
     *
     * La imagen vuelve a estar activa, pero no recupera
     * automáticamente las marcas de principal o referencia.
     *
     * La imagen debe pertenecer al personaje indicado
     * y estar inactiva.
     *
     * @param int $personajeId Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     * @return void
     */
    public function reactivarImagen(
        int $personajeId,
        int $imagenId
    ): void {

        // Comprueba que el identificador del personaje sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Comprueba que el identificador de la imagen sea válido.
        if ($imagenId <= 0) {
            throw new InvalidArgumentException(
                'El ID de la imagen debe ser mayor que cero.'
            );
        }

        // Inicia la transacción.
        $this->conexion->beginTransaction();

        try {

            // Bloquea el personaje durante esta operación.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes
                 WHERE id = :personaje_id
                 FOR UPDATE'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que el personaje exista.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'El personaje indicado no existe.'
                );
            }

            // Comprueba que la imagen pertenezca al personaje
            // y que esté inactiva.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes_imagenes
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id
                 AND activa = FALSE
                 FOR UPDATE'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que la imagen exista y pueda reactivarse.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'La imagen no existe, no pertenece al personaje o ya está activa.'
                );
            }

            // Reactiva la imagen sin asignarle marcas.
            $consulta = $this->conexion->prepare(
                'UPDATE app.personajes_imagenes
                 SET activa = TRUE,
                     es_principal = FALSE,
                     es_referencia = FALSE
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Confirma los cambios.
            $this->conexion->commit();
        } catch (Throwable $e) {

            // Revierte los cambios si ocurre algún error.
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Elimina definitivamente una imagen de la galería.
     *
     * Elimina tanto imágenes activas como inactivas.
     * También elimina el archivo físico correspondiente.
     *
     * Primero reserva el archivo y elimina el registro de PostgreSQL.
     * Si la transacción falla, intenta restaurar el archivo.
     * Si la transacción se confirma, elimina definitivamente la reserva.
     *
     * @param int $personajeId Identificador del personaje.
     * @param int $imagenId Identificador de la imagen.
     * @return void
     */
    public function eliminarImagen(
        int $personajeId,
        int $imagenId
    ): void {

        // Comprueba que el identificador del personaje sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Comprueba que el identificador de la imagen sea válido.
        if ($imagenId <= 0) {
            throw new InvalidArgumentException(
                'El ID de la imagen debe ser mayor que cero.'
            );
        }

        // Inicializa los datos necesarios para gestionar la reserva.
        $ruta = null;
        $token = null;

        // Inicia la transacción.
        $this->conexion->beginTransaction();

        try {

            // Bloquea el personaje durante esta operación.
            $consulta = $this->conexion->prepare(
                'SELECT id
                 FROM app.personajes
                 WHERE id = :personaje_id
                 FOR UPDATE'
            );

            $consulta->execute([
                ':personaje_id' => $personajeId
            ]);

            // Comprueba que el personaje exista.
            if ($consulta->fetchColumn() === false) {
                throw new InvalidArgumentException(
                    'El personaje indicado no existe.'
                );
            }

            // Busca y bloquea la imagen, independientemente
            // de que esté activa o inactiva.
            $consulta = $this->conexion->prepare(
                'SELECT id, ruta
                 FROM app.personajes_imagenes
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id
                 FOR UPDATE'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Recupera los datos de la imagen.
            $imagen = $consulta->fetch(PDO::FETCH_ASSOC);

            // Comprueba que la imagen exista y pertenezca
            // al personaje indicado.
            if ($imagen === false) {
                throw new InvalidArgumentException(
                    'La imagen no existe o no pertenece al personaje indicado.'
                );
            }

            // Recupera la ruta física relativa de la imagen.
            $ruta = $imagen['ruta'];

            // Reserva el archivo físico para poder restaurarlo
            // si la operación en PostgreSQL falla.
            $token = $this->almacenamiento->reservarImagenParaEliminar(
                $ruta
            );

            // Elimina el registro de la galería.
            $consulta = $this->conexion->prepare(
                'DELETE FROM app.personajes_imagenes
                 WHERE id = :imagen_id
                 AND personaje_id = :personaje_id'
            );

            $consulta->execute([
                ':imagen_id' => $imagenId,
                ':personaje_id' => $personajeId
            ]);

            // Confirma la eliminación del registro.
            $this->conexion->commit();
        } catch (Throwable $e) {

            // Revierte los cambios de PostgreSQL si la transacción
            // continúa abierta.
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            // Si se había reservado el archivo, intenta restaurarlo.
            if ($token !== null && $ruta !== null) {

                try {
                    $this->almacenamiento->restaurarImagenReservada(
                        $ruta,
                        $token
                    );
                } catch (Throwable $errorRestauracion) {

                    throw new RuntimeException(
                        'La eliminación ha fallado y tampoco se ha podido '
                            . 'restaurar el archivo físico: '
                            . $errorRestauracion->getMessage(),
                        0,
                        $e
                    );
                }
            }

            // Propaga el error original.
            throw $e;
        }

        // PostgreSQL ya ha confirmado la eliminación.
        // Ahora elimina definitivamente el archivo reservado.
        try {

            $this->almacenamiento->confirmarEliminacionReservada(
                $ruta,
                $token
            );
        } catch (Throwable $e) {

            // No se intenta restaurar el archivo porque el registro
            // de PostgreSQL ya se ha eliminado definitivamente.
            throw new RuntimeException(
                'La imagen se ha eliminado de la galería, pero no se '
                    . 'ha podido eliminar su archivo temporal: '
                    . $e->getMessage(),
                0,
                $e
            );
        }
    }
}
