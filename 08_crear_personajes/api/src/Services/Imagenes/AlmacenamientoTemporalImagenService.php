<?php

/**
 * ============================================================
 * SERVICIO DE ALMACENAMIENTO TEMPORAL DE IMÁGENES
 * ============================================================
 *
 * Responsabilidad:
 * Gestionar exclusivamente los archivos de imágenes temporales
 * generadas por ComfyUI antes de crear un personaje.
 *
 * No realiza consultas a PostgreSQL ni gestiona la galería.
 *
 * Las imágenes temporales tienen una caducidad de 24 horas.
 * ============================================================
 */

class AlmacenamientoTemporalImagenService
{
    /**
     * Directorio raíz donde se guardan las imágenes temporales.
     *
     * Ejemplo:
     * /var/www/storage/temporal/imagenes
     */
    private string $directorioBase;

    /**
     * Tiempo máximo de conservación de una imagen temporal.
     *
     * 24 horas expresadas en segundos.
     */
    private int $tiempoCaducidad = 86400;

    /**
     * Tamaño máximo permitido por imagen: 8 MB.
     */
    private int $tamanoMaximo = 8 * 1024 * 1024;

    /**
     * Número máximo de píxeles permitido: 20 megapíxeles.
     */
    private int $pixelesMaximos = 20 * 1000 * 1000;

    /**
     * Constructor.
     *
     * Recibe el directorio raíz de almacenamiento temporal.
     */
    public function __construct(string $directorioBase)
    {
        // Elimina los separadores finales de la ruta.
        $directorioBase = rtrim(
            $directorioBase,
            DIRECTORY_SEPARATOR
        );

        // Comprueba que se haya indicado una ruta.
        if ($directorioBase === '') {
            throw new InvalidArgumentException(
                'El directorio temporal no puede estar vacío.'
            );
        }

        // Comprueba que el directorio exista.
        if (!is_dir($directorioBase)) {
            throw new RuntimeException(
                'El directorio temporal no existe.'
            );
        }

        // Comprueba que PHP tenga permisos de escritura.
        if (!is_writable($directorioBase)) {
            throw new RuntimeException(
                'El directorio temporal no permite escritura.'
            );
        }

        // Impide utilizar un enlace simbólico como directorio base.
        if (is_link($directorioBase)) {
            throw new RuntimeException(
                'El directorio temporal no puede ser un enlace simbólico.'
            );
        }

        // Obtiene la ruta física absoluta.
        $rutaReal = realpath($directorioBase);

        if ($rutaReal === false) {
            throw new RuntimeException(
                'No se pudo resolver la ruta del almacenamiento temporal.'
            );
        }

        // Guarda la ruta absoluta normalizada.
        $this->directorioBase = $rutaReal;
    }

    /**
     * Guarda una imagen recibida desde ComfyUI en el almacenamiento temporal.
     *
     * Recibe directamente el contenido binario de la imagen.
     *
     * Solamente admite JPEG, PNG y WebP.
     *
     * @param string $contenidoImagen Bytes de la imagen.
     * @return array Información de la imagen temporal.
     */
    public function guardarImagen(string $contenidoImagen): array
    {
        // Comprueba que se haya recibido contenido.
        if ($contenidoImagen === '') {
            throw new InvalidArgumentException(
                'El contenido de la imagen está vacío.'
            );
        }

        // Obtiene el tamaño del contenido en bytes.
        $tamanoImagen = strlen($contenidoImagen);

        // Comprueba que no supere el tamaño máximo.
        if ($tamanoImagen > $this->tamanoMaximo) {
            throw new InvalidArgumentException(
                'La imagen supera el tamaño máximo permitido de 8 MB.'
            );
        }

        // Detecta el formato real del contenido.
        $informacionImagen = getimagesizefromstring($contenidoImagen);

        if ($informacionImagen === false) {
            throw new InvalidArgumentException(
                'El contenido recibido no es una imagen válida.'
            );
        }

        // Obtiene las dimensiones de la imagen.
        $ancho = $informacionImagen[0];
        $alto = $informacionImagen[1];

        // Comprueba que las dimensiones sean válidas.
        if ($ancho <= 0 || $alto <= 0) {
            throw new InvalidArgumentException(
                'Las dimensiones de la imagen no son válidas.'
            );
        }

        // Comprueba el límite máximo de píxeles.
        if ($ancho * $alto > $this->pixelesMaximos) {
            throw new InvalidArgumentException(
                'La imagen supera las dimensiones máximas de 20 megapíxeles.'
            );
        }

        // Relaciona los formatos internos permitidos con sus extensiones.
        $formatosPermitidos = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp'
        ];

        // Comprueba que el formato esté permitido.
        if (!isset($formatosPermitidos[$informacionImagen[2]])) {
            throw new InvalidArgumentException(
                'Formato no permitido. Usa JPEG, PNG o WebP.'
            );
        }

        // Comprueba que GD pueda decodificar completamente la imagen.
        $imagen = @imagecreatefromstring($contenidoImagen);

        if ($imagen === false) {
            throw new InvalidArgumentException(
                'La imagen está dañada o no se puede decodificar.'
            );
        }

        // Libera la memoria utilizada por GD.
        imagedestroy($imagen);

        // Obtiene la extensión correspondiente al formato detectado.
        $extension = $formatosPermitidos[$informacionImagen[2]];

        // Genera un nombre aleatorio para evitar colisiones.
        $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $extension;

        // Construye la ruta física de destino.
        $rutaDestino = $this->directorioBase
            . DIRECTORY_SEPARATOR
            . $nombreArchivo;

        // Crea el archivo exclusivamente para evitar sobrescrituras.
        $archivoDestino = fopen($rutaDestino, 'xb');

        if ($archivoDestino === false) {
            throw new RuntimeException(
                'No se pudo crear el archivo temporal de imagen.'
            );
        }

        try {
            // Escribe los bytes recibidos en el archivo.
            $bytesEscritos = fwrite(
                $archivoDestino,
                $contenidoImagen
            );

            // Comprueba que se hayan escrito todos los bytes.
            if ($bytesEscritos !== $tamanoImagen) {
                throw new RuntimeException(
                    'No se pudo guardar completamente la imagen temporal.'
                );
            }
        } catch (Throwable $e) {

            // Cierra el archivo y elimina el contenido incompleto.
            fclose($archivoDestino);
            unlink($rutaDestino);

            throw $e;
        }

        // Cierra el archivo y comprueba el resultado.
        if (!fclose($archivoDestino)) {

            // Elimina el archivo si el cierre ha fallado.
            unlink($rutaDestino);

            throw new RuntimeException(
                'No se pudo finalizar la escritura de la imagen temporal.'
            );
        }

        // Devuelve los datos necesarios para identificar la imagen.
        return [
            'nombre' => $nombreArchivo,
            'ruta' => 'temporal/imagenes/' . $nombreArchivo,
            'tipo_mime' => $informacionImagen['mime'],
            'ancho' => $ancho,
            'alto' => $alto,
            'tamano' => $tamanoImagen,
            'fecha_creacion' => time()
        ];
    }

    /**
     * Obtiene una imagen temporal para mostrarla en la interfaz.
     *
     * @param string $nombreArchivo Nombre de la imagen temporal.
     * @return array Contenido binario y tipo MIME.
     */
    public function obtenerImagen(string $nombreArchivo): array
    {
        // Valida el formato del nombre del archivo.
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nombreArchivo)) {
            throw new InvalidArgumentException(
                'El nombre de la imagen temporal no es válido.'
            );
        }

        // Construye la ruta física del archivo.
        $rutaImagen = $this->directorioBase
            . DIRECTORY_SEPARATOR
            . $nombreArchivo;

        // Comprueba que no sea un enlace simbólico.
        if (is_link($rutaImagen)) {
            throw new RuntimeException(
                'La imagen temporal no puede ser un enlace simbólico.'
            );
        }

        // Comprueba que el archivo exista y sea legible.
        if (!is_file($rutaImagen) || !is_readable($rutaImagen)) {
            throw new RuntimeException(
                'La imagen temporal no existe o no se puede leer.'
            );
        }

        // Comprueba si la imagen ha superado las 24 horas.
        if (filemtime($rutaImagen) + $this->tiempoCaducidad <= time()) {
            throw new RuntimeException(
                'La imagen temporal ha caducado.'
            );
        }

        // Lee el contenido binario de la imagen.
        $contenidoImagen = file_get_contents($rutaImagen);

        if ($contenidoImagen === false) {
            throw new RuntimeException(
                'No se pudo leer la imagen temporal.'
            );
        }

        // Detecta el tipo MIME real del contenido.
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $tipoMime = $finfo->buffer($contenidoImagen);

        // Comprueba que el formato esté permitido.
        if (!in_array($tipoMime, [
            'image/jpeg',
            'image/png',
            'image/webp'
        ], true)) {
            throw new RuntimeException(
                'El formato de la imagen temporal no es válido.'
            );
        }

        // Devuelve el contenido y su tipo MIME.
        return [
            'data' => $contenidoImagen,
            'content_type' => $tipoMime
        ];
    }

    /**
     * Comprueba si una imagen temporal existe y sigue vigente.
     *
     * @param string $nombreArchivo Nombre de la imagen temporal.
     * @return bool True si existe y no ha caducado.
     */
    public function existeImagen(string $nombreArchivo): bool
    {
        // Valida el formato del nombre.
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nombreArchivo)) {
            throw new InvalidArgumentException(
                'El nombre de la imagen temporal no es válido.'
            );
        }

        // Construye la ruta física.
        $rutaImagen = $this->directorioBase
            . DIRECTORY_SEPARATOR
            . $nombreArchivo;

        // Rechaza enlaces simbólicos.
        if (is_link($rutaImagen)) {
            throw new RuntimeException(
                'La imagen temporal no puede ser un enlace simbólico.'
            );
        }

        // Comprueba que sea un archivo normal.
        if (!is_file($rutaImagen)) {
            return false;
        }

        // Comprueba su fecha de modificación.
        $fechaModificacion = filemtime($rutaImagen);

        if ($fechaModificacion === false) {
            throw new RuntimeException(
                'No se pudo determinar la antigüedad de la imagen.'
            );
        }

        // Comprueba si ha superado las 24 horas.
        return ($fechaModificacion + $this->tiempoCaducidad) > time();
    }

    /**
     * Elimina una imagen del almacenamiento temporal.
     *
     * Puede eliminar imágenes vigentes o caducadas.
     *
     * @param string $nombreArchivo Nombre de la imagen temporal.
     * @return bool True si se elimina, false si no existe.
     */
    public function eliminarImagen(string $nombreArchivo): bool
    {
        // Valida el formato del nombre del archivo.
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nombreArchivo)) {
            throw new InvalidArgumentException(
                'El nombre de la imagen temporal no es válido.'
            );
        }

        // Construye la ruta física del archivo.
        $rutaImagen = $this->directorioBase
            . DIRECTORY_SEPARATOR
            . $nombreArchivo;

        // Impide eliminar archivos mediante enlaces simbólicos.
        if (is_link($rutaImagen)) {
            throw new RuntimeException(
                'La imagen temporal no puede ser un enlace simbólico.'
            );
        }

        // Si el archivo no existe, no hay nada que eliminar.
        if (!file_exists($rutaImagen)) {
            return false;
        }

        // Comprueba que sea un archivo normal.
        if (!is_file($rutaImagen)) {
            throw new RuntimeException(
                'La ruta indicada no corresponde a un archivo.'
            );
        }

        // Elimina el archivo temporal.
        if (!unlink($rutaImagen)) {
            throw new RuntimeException(
                'No se pudo eliminar la imagen temporal.'
            );
        }

        return true;
    }

    /**
     * Elimina las imágenes temporales que hayan caducado.
     *
     * Considera caducada una imagen cuando han transcurrido
     * 24 horas desde su última modificación.
     *
     * Solo examina archivos creados con el formato de nombres
     * utilizado por este servicio.
     *
     * @return int Número de imágenes eliminadas.
     */
    public function limpiarImagenesCaducadas(): int
    {
        // Obtiene el contenido del directorio temporal.
        $archivos = scandir($this->directorioBase);

        if ($archivos === false) {
            throw new RuntimeException(
                'No se pudo examinar el directorio temporal.'
            );
        }

        // Guarda el momento actual.
        $ahora = time();

        // Contador de imágenes eliminadas.
        $eliminadas = 0;

        foreach ($archivos as $nombreArchivo) {

            // Ignora las entradas especiales del directorio.
            if ($nombreArchivo === '.' || $nombreArchivo === '..') {
                continue;
            }

            // Solo admite nombres generados por este servicio.
            if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $nombreArchivo)) {
                continue;
            }

            // Construye la ruta física del archivo.
            $rutaImagen = $this->directorioBase
                . DIRECTORY_SEPARATOR
                . $nombreArchivo;

            // No sigue ni elimina enlaces simbólicos.
            if (is_link($rutaImagen)) {
                continue;
            }

            // Ignora cualquier elemento que no sea un archivo normal.
            if (!is_file($rutaImagen)) {
                continue;
            }

            // Obtiene la fecha de modificación.
            $fechaModificacion = filemtime($rutaImagen);

            if ($fechaModificacion === false) {
                throw new RuntimeException(
                    'No se pudo determinar la antigüedad de una imagen temporal.'
                );
            }

            // Comprueba si han transcurrido las 24 horas.
            if (($fechaModificacion + $this->tiempoCaducidad) <= $ahora) {

                // Elimina la imagen caducada.
                if (!unlink($rutaImagen)) {
                    throw new RuntimeException(
                        'No se pudo eliminar una imagen temporal caducada.'
                    );
                }

                $eliminadas++;
            }
        }

        // Devuelve el número de imágenes eliminadas.
        return $eliminadas;
    }
}
