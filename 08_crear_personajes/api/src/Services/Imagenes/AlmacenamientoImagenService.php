<?php

/**
 * ============================================================
 * SERVICIO DE ALMACENAMIENTO DE IMÁGENES
 * ============================================================
 *
 * Responsabilidad:
 * Gestionar exclusivamente los archivos y directorios físicos
 * donde se almacenan las imágenes de los personajes.
 *
 * No realiza consultas a PostgreSQL ni gestiona la galería.
 * ============================================================
 */

class AlmacenamientoImagenService
{
    /**
     * Directorio raíz donde se almacenan las imágenes.
     *
     * Ejemplo:
     * /var/www/storage/personajes
     */
    private string $directorioBase;



    /**
     * Constructor.
     *
     * Recibe el directorio raíz de almacenamiento.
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
                'El directorio base de almacenamiento no puede estar vacío.'
            );
        }

        // Comprueba que el directorio exista.
        if (!is_dir($directorioBase)) {
            throw new RuntimeException(
                'El directorio base de almacenamiento no existe.'
            );
        }

        // Comprueba que PHP tenga permisos de escritura.
        if (!is_writable($directorioBase)) {
            throw new RuntimeException(
                'El directorio base de almacenamiento no permite escritura.'
            );
        }

        // Obtiene la ruta física absoluta.
        $rutaReal = realpath($directorioBase);

        if ($rutaReal === false) {
            throw new RuntimeException(
                'No se pudo resolver la ruta del almacenamiento.'
            );
        }

        // Guarda la ruta absoluta normalizada.
        $this->directorioBase = $rutaReal;
    }

    /**
     * Crea el directorio de almacenamiento de un personaje.
     *
     * Ejemplo:
     * storage/personajes/2/
     *
     * @param int $personajeId Identificador del personaje.
     * @return string Ruta física del directorio creado.
     */
    public function crearDirectorioPersonaje(int $personajeId): string
    {
        // Comprueba que el identificador sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Construye la ruta del directorio del personaje.
        $directorio = $this->directorioBase
            . DIRECTORY_SEPARATOR
            . $personajeId;

        // Impide que el directorio del personaje sea un enlace simbólico.
        if (is_link($directorio)) {
            throw new RuntimeException(
                'El directorio del personaje no puede ser un enlace simbólico.'
            );
        }

        // Crea el directorio si todavía no existe.
        if (!is_dir($directorio)) {

            if (!mkdir($directorio, 0775, true)) {
                throw new RuntimeException(
                    'No se pudo crear el directorio del personaje.'
                );
            }
        }

        // Comprueba que el directorio exista.
        if (!is_dir($directorio)) {
            throw new RuntimeException(
                'El directorio del personaje no está disponible.'
            );
        }

        return $directorio;
    }

    /**
     * Guarda una imagen en el directorio de un personaje.
     *
     * Solamente admite JPEG, PNG y WebP.
     *
     * Si el almacenamiento finaliza correctamente, elimina el archivo
     * temporal original. Si ocurre un error, conserva el archivo temporal
     * para que la capa que lo utiliza pueda gestionar su eliminación.
     * @param int $personajeId Identificador del personaje.
     * @param string $rutaTemporal Ruta del archivo temporal.
     * @return string Ruta relativa de la imagen almacenada.
     */
    public function guardarImagen(
        int $personajeId,
        string $rutaTemporal
    ): string {

        // Comprueba que el identificador del personaje sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }
        // Comprueba que el archivo temporal exista.
        if (!is_file($rutaTemporal) || !is_readable($rutaTemporal)) {
            throw new InvalidArgumentException(
                'El archivo de imagen no existe o no se puede leer.'
            );
        }


        // Tamaño máximo permitido por imagen: 8 MB.
        $tamanoMaximo = 8 * 1024 * 1024;

        // Obtiene el tamaño del archivo en bytes.
        $tamanoImagen = filesize($rutaTemporal);

        // Comprueba que se haya podido obtener el tamaño.
        if ($tamanoImagen === false) {
            throw new RuntimeException(
                'No se pudo determinar el tamaño de la imagen.'
            );
        }

        // Rechaza imágenes que superen el límite establecido.
        if ($tamanoImagen > $tamanoMaximo) {
            throw new InvalidArgumentException(
                'La imagen supera el tamaño máximo permitido de 8 MB.'
            );
        }

        // Detecta el tipo MIME real del archivo.
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $tipoMime = $finfo->file($rutaTemporal);

        // Relaciona los tipos MIME admitidos con sus extensiones.
        $formatosPermitidos = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        // Comprueba que el formato esté permitido.
        if (!isset($formatosPermitidos[$tipoMime])) {
            throw new InvalidArgumentException(
                'Formato de imagen no permitido. Usa JPEG, PNG o WebP.'
            );
        }

        // Obtiene las dimensiones de la imagen sin decodificarla completamente.
        $informacionImagen = getimagesize($rutaTemporal);

        // Comprueba que se hayan podido obtener las dimensiones.
        if ($informacionImagen === false) {
            throw new InvalidArgumentException(
                'No se pudieron determinar las dimensiones de la imagen.'
            );
        }

        // Obtiene la anchura y altura de la imagen.
        $ancho = $informacionImagen[0];
        $alto = $informacionImagen[1];

        // Número máximo de píxeles permitido: 20 megapíxeles.
        $pixelesMaximos = 20 * 1000 * 1000;

        // Comprueba que la imagen no supere el límite de dimensiones.
        if ($ancho * $alto > $pixelesMaximos) {
            throw new InvalidArgumentException(
                'La imagen supera las dimensiones máximas permitidas de 20 megapíxeles.'
            );
        }

        // Lee el contenido binario del archivo.
        $contenidoImagen = file_get_contents($rutaTemporal);

        if ($contenidoImagen === false) {
            throw new RuntimeException(
                'No se pudo leer el contenido de la imagen.'
            );
        }

        // Intenta decodificar completamente la imagen con GD.
        $imagen = @imagecreatefromstring($contenidoImagen);

        if ($imagen === false) {
            throw new InvalidArgumentException(
                'El archivo está dañado o no contiene una imagen válida.'
            );
        }

        // Libera la memoria utilizada por GD.
        imagedestroy($imagen);

        // Relaciona el formato MIME con el formato interno esperado.
        $formatosInternos = [
            'image/jpeg' => IMAGETYPE_JPEG,
            'image/png'  => IMAGETYPE_PNG,
            'image/webp' => IMAGETYPE_WEBP
        ];

        // Detecta el formato real de la imagen.
        $informacionImagen = getimagesizefromstring($contenidoImagen);

        // Comprueba que el formato interno coincida con el MIME detectado.
        if (
            $informacionImagen === false
            || $informacionImagen[2] !== $formatosInternos[$tipoMime]
        ) {
            throw new InvalidArgumentException(
                'El contenido de la imagen no coincide con su tipo MIME.'
            );
        }

        // Crea el directorio del personaje si es necesario.
        $directorio = $this->crearDirectorioPersonaje($personajeId);

        // Obtiene la extensión correspondiente al formato.
        $extension = $formatosPermitidos[$tipoMime];

        // Genera un nombre aleatorio para evitar colisiones.
        $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $extension;

        // Construye la ruta física de destino.
        $rutaDestino = $directorio
            . DIRECTORY_SEPARATOR
            . $nombreArchivo;

        // Abre el destino exclusivamente para evitar sobrescrituras.
        $archivoDestino = fopen($rutaDestino, 'xb');

        if ($archivoDestino === false) {
            throw new RuntimeException(
                'No se pudo crear el archivo de destino.'
            );
        }

        try {
            // Abre el archivo temporal para lectura binaria.
            $archivoOrigen = fopen($rutaTemporal, 'rb');

            if ($archivoOrigen === false) {
                throw new RuntimeException(
                    'No se pudo abrir el archivo de imagen.'
                );
            }

            try {
                // Copia el contenido al archivo definitivo.
                $bytesCopiados = stream_copy_to_stream(
                    $archivoOrigen,
                    $archivoDestino
                );

                // Comprueba que la copia se haya realizado.
                if ($bytesCopiados === false) {
                    throw new RuntimeException(
                        'No se pudo copiar la imagen al almacenamiento.'
                    );
                }

                // Comprueba que se hayan copiado todos los bytes.
                if ($bytesCopiados !== $tamanoImagen) {
                    throw new RuntimeException(
                        'La imagen no se ha copiado completamente al almacenamiento.'
                    );
                }
            } finally {
                fclose($archivoOrigen);
            }
        } catch (Throwable $e) {

            // Cierra y elimina el archivo incompleto.
            fclose($archivoDestino);
            unlink($rutaDestino);

            throw $e;
        }
        // Cierra el archivo definitivo y comprueba el resultado.
        if (!fclose($archivoDestino)) {

            // Elimina el archivo de destino si el cierre ha fallado.
            unlink($rutaDestino);

            throw new RuntimeException(
                'No se pudo finalizar la escritura de la imagen.'
            );
        }

        // Elimina el archivo temporal original.
        if (!unlink($rutaTemporal)) {
            unlink($rutaDestino);

            throw new RuntimeException(
                'No se pudo eliminar el archivo temporal.'
            );
        }

        // Devuelve una ruta relativa para guardar en PostgreSQL.
        return 'personajes/'
            . $personajeId
            . '/'
            . $nombreArchivo;
    }

    /**
     * Obtiene la ruta física de una imagen almacenada.
     *
     * Formato esperado:
     * personajes/{id}/{nombre_archivo}
     *
     * @param string $rutaRelativa Ruta guardada en PostgreSQL.
     * @return string Ruta física completa.
     */
    public function obtenerRutaFisica(string $rutaRelativa): string
    {
        // Normaliza los separadores de directorio.
        $rutaRelativa = str_replace('\\', '/', $rutaRelativa);

        // Evita rutas vacías o rutas absolutas.
        if (
            $rutaRelativa === ''
            || str_starts_with($rutaRelativa, '/')
            || preg_match('/^[a-zA-Z]:/', $rutaRelativa)
        ) {
            throw new InvalidArgumentException(
                'La ruta relativa de la imagen no es válida.'
            );
        }

        // Divide la ruta en sus componentes.
        $partes = explode('/', $rutaRelativa);

        // Comprueba la estructura esperada.
        if (
            count($partes) !== 3
            || $partes[0] !== 'personajes'
            || !ctype_digit($partes[1])
            || (int) $partes[1] <= 0
            || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $partes[2])
        ) {
            throw new InvalidArgumentException(
                'La ruta de la imagen no tiene un formato válido.'
            );
        }

        // Construye la ruta física del directorio del personaje.
        $directorioPersonaje = $this->directorioBase
            . DIRECTORY_SEPARATOR
            . $partes[1];

        // Comprueba que el directorio exista y no sea un enlace simbólico.
        if (
            is_link($directorioPersonaje)
            || !is_dir($directorioPersonaje)
        ) {
            throw new RuntimeException(
                'El directorio del personaje no es válido.'
            );
        }

        // Obtiene la ruta física real del directorio.
        $directorioReal = realpath($directorioPersonaje);

        // Comprueba que permanezca dentro del almacenamiento.
        if (
            $directorioReal === false
            || dirname($directorioReal) !== $this->directorioBase
        ) {
            throw new RuntimeException(
                'El directorio del personaje está fuera del almacenamiento permitido.'
            );
        }

        // Construye la ruta física completa.
        $rutaFisica = $directorioReal
            . DIRECTORY_SEPARATOR
            . $partes[2];

        // Impide que el archivo sea un enlace simbólico.
        if (is_link($rutaFisica)) {
            throw new RuntimeException(
                'La imagen no puede ser un enlace simbólico.'
            );
        }

        return $rutaFisica;
    }

    /**
     * Comprueba si una imagen existe físicamente.
     *
     * @param string $rutaRelativa Ruta relativa de la imagen.
     * @return bool True si existe y es un archivo.
     */
    public function existeImagen(string $rutaRelativa): bool
    {
        // Obtiene la ruta física validando previamente la ruta relativa.
        $rutaFisica = $this->obtenerRutaFisica($rutaRelativa);

        // Comprueba que exista y sea un archivo.
        return is_file($rutaFisica);
    }

    /**
     * Elimina una imagen individual del almacenamiento.
     *
     * @param string $rutaRelativa Ruta relativa de la imagen.
     * @return bool True si se elimina, false si no existe.
     */
    public function eliminarImagen(string $rutaRelativa): bool
    {
        // Obtiene la ruta física validando previamente la ruta relativa.
        $rutaFisica = $this->obtenerRutaFisica($rutaRelativa);

        // Si el archivo no existe, no hay nada que eliminar.
        if (!is_file($rutaFisica)) {
            return false;
        }

        // Elimina el archivo.
        if (!unlink($rutaFisica)) {
            throw new RuntimeException(
                'No se pudo eliminar la imagen del almacenamiento.'
            );
        }

        return true;
    }

    /**
     * Elimina el directorio de un personaje y todo su contenido.
     *
     * @param int $personajeId Identificador del personaje.
     * @return bool True si se elimina, false si no existe.
     */
    public function eliminarDirectorioPersonaje(int $personajeId): bool
    {
        // Comprueba que el identificador sea válido.
        if ($personajeId <= 0) {
            throw new InvalidArgumentException(
                'El ID del personaje debe ser mayor que cero.'
            );
        }

        // Construye la ruta del directorio del personaje.
        $directorio = $this->directorioBase
            . DIRECTORY_SEPARATOR
            . $personajeId;

        // Comprueba si existe el directorio o si es un enlace simbólico.
        if (is_link($directorio)) {
            throw new RuntimeException(
                'El directorio del personaje no puede ser un enlace simbólico.'
            );
        }

        // Si el directorio no existe, no hay nada que eliminar.
        if (!is_dir($directorio)) {
            return false;
        }

        // Recorre el contenido del directorio.
        $elementos = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directorio,
                FilesystemIterator::SKIP_DOTS
            ),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($elementos as $elemento) {

            // Obtiene la ruta física del elemento.
            $rutaElemento = $elemento->getPathname();

            // Los enlaces simbólicos se eliminan sin seguir su destino.
            if ($elemento->isLink()) {

                if (!unlink($rutaElemento)) {
                    throw new RuntimeException(
                        'No se pudo eliminar un enlace simbólico.'
                    );
                }

                // Si es un directorio normal, lo elimina.
            } elseif ($elemento->isDir()) {

                if (!rmdir($rutaElemento)) {
                    throw new RuntimeException(
                        'No se pudo eliminar un subdirectorio del personaje.'
                    );
                }

                // Si es un archivo normal, lo elimina.
            } else {

                if (!unlink($rutaElemento)) {
                    throw new RuntimeException(
                        'No se pudo eliminar un archivo del personaje.'
                    );
                }
            }
        }

        // Elimina el directorio principal del personaje.
        if (!rmdir($directorio)) {
            throw new RuntimeException(
                'No se pudo eliminar el directorio del personaje.'
            );
        }

        return true;
    }


    /**
     * Reserva temporalmente una imagen antes de eliminarla.
     *
     * Mueve el archivo original a una ubicación temporal
     * dentro del mismo directorio del personaje.
     *
     * Esto permite restaurarlo si falla la eliminación
     * del registro correspondiente en PostgreSQL.
     *
     * @param string $rutaRelativa Ruta relativa de la imagen.
     * @return string Ruta relativa del archivo reservado.
     */
    public function reservarImagenParaEliminar(string $rutaRelativa): string
    {
        // Obtiene la ruta física validando previamente la ruta relativa.
        $rutaFisica = $this->obtenerRutaFisica($rutaRelativa);

        // Comprueba que el archivo exista.
        if (!is_file($rutaFisica)) {
            throw new RuntimeException(
                'No se puede reservar una imagen que no existe.'
            );
        }

        // Obtiene el directorio y el nombre del archivo original.
        $directorio = dirname($rutaFisica);
        $nombreArchivo = basename($rutaFisica);

        // Genera un nombre aleatorio para la reserva temporal.
        $nombreReservaToken = bin2hex(random_bytes(16));

        $nombreReserva = $nombreReservaToken . '.eliminando';

        // Construye la ruta física de la reserva.
        $rutaReserva = $directorio
            . DIRECTORY_SEPARATOR
            . $nombreReserva;

        // Mueve la imagen original a la ubicación temporal.
        if (!rename($rutaFisica, $rutaReserva)) {
            throw new RuntimeException(
                'No se pudo reservar temporalmente la imagen.'
            );
        }


        // Devuelve el token necesario para restaurar o confirmar la eliminación.
        return $nombreReservaToken;
    }

    /**
     * Restaura una imagen que había sido reservada para eliminar.
     *
     * Devuelve el archivo temporal a su ubicación original.
     * No sobrescribe archivos que ya existan en el destino.
     *
     * @param string $rutaRelativa Ruta relativa original de la imagen.
     * @param string $token Token de la reserva.
     * @return void
     */
    public function restaurarImagenReservada(
        string $rutaRelativa,
        string $token
    ): void {
        // Valida el formato del token.
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            throw new InvalidArgumentException(
                'El token de reserva no es válido.'
            );
        }

        // Obtiene la ruta física original mediante su validación habitual.
        $rutaFisica = $this->obtenerRutaFisica($rutaRelativa);

        // Construye la ruta del archivo reservado.
        $rutaReserva = dirname($rutaFisica)
            . DIRECTORY_SEPARATOR
            . $token
            . '.eliminando';

        // Comprueba que la reserva exista y sea un archivo normal.
        if (is_link($rutaReserva) || !is_file($rutaReserva)) {
            throw new RuntimeException(
                'No se encuentra el archivo reservado.'
            );
        }

        // Evita sobrescribir un archivo que haya aparecido en el destino.
        if (file_exists($rutaFisica) || is_link($rutaFisica)) {
            throw new RuntimeException(
                'No se puede restaurar: ya existe un archivo en la ruta original.'
            );
        }

        // Devuelve el archivo a su ubicación original.
        if (!rename($rutaReserva, $rutaFisica)) {
            throw new RuntimeException(
                'No se pudo restaurar la imagen reservada.'
            );
        }
    }

    /**
     * Confirma la eliminación definitiva de una imagen reservada.
     *
     * Elimina el archivo temporal después de que la operación
     * correspondiente en PostgreSQL se haya confirmado.
     *
     * @param string $rutaRelativa Ruta relativa original de la imagen.
     * @param string $token Token de la reserva.
     * @return void
     */
    public function confirmarEliminacionReservada(
        string $rutaRelativa,
        string $token
    ): void {
        // Validar el formato del token.
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            throw new InvalidArgumentException(
                'El token de reserva no tiene un formato válido.'
            );
        }

        // Obtener la ruta física de la imagen original.
        $rutaFisica = $this->obtenerRutaFisica($rutaRelativa);

        // Construir la ruta del archivo reservado.
        $rutaReserva = dirname($rutaFisica)
            . DIRECTORY_SEPARATOR
            . $token
            . '.eliminando';

        // Comprobar que la reserva existe y no es un enlace simbólico.
        if (is_link($rutaReserva) || !is_file($rutaReserva)) {
            throw new RuntimeException(
                'No se encuentra el archivo reservado.'
            );
        }

        // Eliminar definitivamente el archivo reservado.
        if (!unlink($rutaReserva)) {
            throw new RuntimeException(
                'No se pudo eliminar el archivo reservado.'
            );
        }
    }
}
