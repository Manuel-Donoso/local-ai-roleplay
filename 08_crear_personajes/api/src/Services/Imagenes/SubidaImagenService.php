<?php

/**
 * ============================================================
 * SERVICIO DE SUBIDA DE IMÁGENES
 * ============================================================
 *
 * Responsabilidad:
 * Coordinar el almacenamiento físico de una imagen y su
 * registro posterior en la galería del personaje.
 *
 * Si falla el registro en PostgreSQL, elimina el archivo
 * físico que se acaba de guardar para evitar imágenes huérfanas.
 *
 * ============================================================
 */

class SubidaImagenService
{
    /**
     * Servicio encargado de guardar y eliminar archivos físicos.
     */
    private AlmacenamientoImagenService $almacenamiento;

    /**
     * Servicio encargado de registrar imágenes en la galería.
     */
    private PersonajeImagenService $personajeImagenService;


    /**
     * Constructor.
     *
     * @param AlmacenamientoImagenService $almacenamiento
     * @param PersonajeImagenService $personajeImagenService
     */
    public function __construct(
        AlmacenamientoImagenService $almacenamiento,
        PersonajeImagenService $personajeImagenService
    ) {
        $this->almacenamiento = $almacenamiento;
        $this->personajeImagenService = $personajeImagenService;
    }

    /**
     * Sube una imagen y la registra en la galería.
     *
     * Si falla el registro en PostgreSQL, elimina el archivo
     * físico para evitar que quede una imagen huérfana.
     *
     * @param int $personajeId Identificador del personaje.
     * @param string $rutaTemporal Ruta del archivo temporal.
     * @param ?string $descripcion Descripción opcional.
     * @param ?string $prompt Prompt opcional.
     * @param ?array $metadatos Metadatos adicionales.
     * @param bool $esPrincipal Indica si será la imagen principal.
     * @param bool $esReferencia Indica si será imagen de referencia.
     * @return int Identificador de la imagen registrada.
     */
    public function subirImagen(
        int $personajeId,
        string $rutaTemporal,
        ?string $descripcion = null,
        ?string $prompt = null,
        ?array $metadatos = null,
        bool $esPrincipal = false,
        bool $esReferencia = false
    ): int {

        // Guarda físicamente la imagen y obtiene su ruta relativa.
        $ruta = $this->almacenamiento->guardarImagen(
            $personajeId,
            $rutaTemporal
        );

        try {

            // Registra la imagen en la galería de PostgreSQL.
            return $this->personajeImagenService->registrarImagen(
                $personajeId,
                $ruta,
                'subida',
                $descripcion,
                $prompt,
                $metadatos,
                $esPrincipal,
                $esReferencia
            );
        } catch (Throwable $e) {

            // Si falla el registro, elimina el archivo recién guardado.
            try {
                $this->almacenamiento->eliminarImagen($ruta);
            } catch (Throwable $errorLimpieza) {

                // Conserva ambas excepciones para facilitar el diagnóstico.
                throw new RuntimeException(
                    'Falló el registro de la imagen y también su limpieza física: '
                        . $errorLimpieza->getMessage(),
                    0,
                    $e
                );
            }

            // Propaga el error original.
            throw $e;
        }
    }
}
