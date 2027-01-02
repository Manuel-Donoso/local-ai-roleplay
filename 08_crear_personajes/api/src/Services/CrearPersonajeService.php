<?php

declare(strict_types=1);

require_once __DIR__ . '/../Models/Personaje.php';
require_once __DIR__ . '/Imagenes/AlmacenamientoImagenService.php';
require_once __DIR__ . '/Imagenes/PersonajeImagenService.php';
require_once __DIR__ . '/../Models/Memoria.php';



/**
 * Servicio encargado de coordinar la creación de un personaje
 * y el almacenamiento inicial de todas sus imágenes.
 */
class CrearPersonajeService
{
    private PDO $conexion;
    private Personaje $personaje;
    private AlmacenamientoImagenService $almacenamientoImagenService;
    private PersonajeImagenService $personajeImagenService;
    private Memoria $memoria;

    public function __construct(
        PDO $conexion,
        Personaje $personaje,
        AlmacenamientoImagenService $almacenamientoImagenService,
        PersonajeImagenService $personajeImagenService,
        Memoria $memoria
    ) {
        $this->conexion = $conexion;
        $this->personaje = $personaje;
        $this->almacenamientoImagenService = $almacenamientoImagenService;
        $this->personajeImagenService = $personajeImagenService;
        $this->memoria = $memoria;
    }
    /**
     * Crea un personaje y registra todas las imágenes de su galería.
     *
     * Cada imagen debe contener:
     * - ruta_temporal: ruta física del archivo temporal.
     * - origen: subida o comfyui.
     * - metadatos: información adicional de la imagen.
     *
     * Los índices de la imagen principal y de referencia
     * corresponden a las posiciones del array de imágenes.
     */
    public function crear(
        array $datos,
        array $imagenes = [],
        ?int $indicePrincipal = null,
        ?int $indiceReferencia = null,
        array $memorias = []
    ): array {

        // Comprobar que los índices pertenecen a la galería.
        $totalImagenes = count($imagenes);

        foreach ([$indicePrincipal, $indiceReferencia] as $indice) {
            if (
                $indice !== null
                && ($indice < 0 || $indice >= $totalImagenes)
            ) {
                throw new RuntimeException(
                    'El índice de una imagen seleccionada no es válido.'
                );
            }
        }

        // Validar los datos básicos de cada imagen.
        foreach ($imagenes as $imagen) {
            if (
                !is_array($imagen)
                || empty($imagen['ruta_temporal'])
                || empty($imagen['origen'])
                || !in_array($imagen['origen'], ['subida', 'comfyui'], true)
            ) {
                throw new RuntimeException(
                    'Los datos de una de las imágenes no son válidos.'
                );
            }
        }
        // Validar los datos de las memorias iniciales.
        foreach ($memorias as $memoria) {

            // Cada memoria debe ser un array.
            if (!is_array($memoria)) {
                throw new InvalidArgumentException(
                    'Los datos de una memoria no son válidos.'
                );
            }

            // Comprobar que el contenido sea texto y no esté vacío.
            if (
                !isset($memoria['contenido'])
                || !is_string($memoria['contenido'])
                || trim($memoria['contenido']) === ''
            ) {
                throw new InvalidArgumentException(
                    'El contenido de una memoria no es válido.'
                );
            }

            // Comprobar que la categoría esté permitida.
            if (
                !isset($memoria['categoria'])
                || !is_string($memoria['categoria'])
                || !in_array(
                    strtolower(trim($memoria['categoria'])),
                    Memoria::CATEGORIAS_MEMORIA_LARGA,
                    true
                )
            ) {
                throw new InvalidArgumentException(
                    'La categoría de una memoria no es válida.'
                );
            }

            // Comprobar que la importancia sea un entero entre 1 y 10.
            if (
                !isset($memoria['importancia'])
                || !is_int($memoria['importancia'])
                || $memoria['importancia'] < 1
                || $memoria['importancia'] > 10
            ) {
                throw new InvalidArgumentException(
                    'La importancia de una memoria debe estar entre 1 y 10.'
                );
            }
        }
        // Inicializar el identificador del personaje.
        $personajeId = null;

        // Indicar si se ha intentado crear la carpeta de imágenes.
        $hayImagenes = !empty($imagenes);

        try {

            // Iniciar la transacción principal.
            $this->conexion->beginTransaction();

            // Crear el personaje en PostgreSQL.
            $resultado = $this->personaje->crear($datos);

            $personajeId = (int) $resultado['id'];

            // Guardar las imágenes únicamente si existen.
            if ($hayImagenes) {

                // Crear la carpeta específica del personaje.
                $this->almacenamientoImagenService
                    ->crearDirectorioPersonaje($personajeId);

                foreach ($imagenes as $indice => $imagen) {

                    // Guardar físicamente la imagen en la carpeta.
                    $ruta = $this->almacenamientoImagenService
                        ->guardarImagen(
                            $personajeId,
                            $imagen['ruta_temporal']
                        );

                    // Registrar la imagen y sus metadatos en PostgreSQL.
                    $this->personajeImagenService->registrarImagen(
                        $personajeId,
                        $ruta,
                        $imagen['origen'],
                        null,
                        null,
                        $imagen['metadatos'] ?? null,
                        $indice === $indicePrincipal,
                        $indice === $indiceReferencia
                    );
                }
            }
            // Guardar las memorias largas iniciales del personaje.
            foreach ($memorias as $memoria) {

                $this->memoria->guardarMemoriaLarga(
                    $personajeId,
                    trim($memoria['contenido']),
                    strtolower(trim($memoria['categoria'])),
                    $memoria['importancia']
                );
            }
            // Confirmar todos los cambios de PostgreSQL.
            $this->conexion->commit();

            return [
                'id' => $personajeId
            ];
        } catch (Throwable $e) {

            // Revertir los cambios de PostgreSQL si siguen pendientes.
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            // Eliminar la carpeta y las imágenes si se había iniciado
            // el almacenamiento de una galería.
            if ($hayImagenes && $personajeId !== null) {
                try {
                    $this->almacenamientoImagenService
                        ->eliminarDirectorioPersonaje($personajeId);
                } catch (Throwable $errorLimpieza) {
                    // Conservar la excepción original del proceso.
                }
            }

            throw $e;
        }
    }
}
