
<?php

/**
 * Servicio Mensaje
 *
 * Gestiona las operaciones relacionadas con los mensajes.
 * Delega las consultas SQL en el modelo Mensaje.
 */
class MensajeService
{
    private Mensaje $mensaje;

    /**
     * Inicializa el modelo.
     */
    public function __construct()
    {
        $this->mensaje = new Mensaje();
    }

    /**
     * Busca mensajes por emoción.
     */
    public function buscarPorEmocion(string $emocion): array
    {
        return $this->mensaje->buscarPorEmocion($emocion);
    }

    /**
     * Obtiene las emociones sin repetir.
     */
    public function obtenerEmociones(): array
    {
        return $this->mensaje->obtenerEmociones();
    }

    /**
     * Obtiene el número de mensajes por emoción.
     */
    public function obtenerEstadisticasEmociones(): array
    {
        return $this->mensaje->obtenerEstadisticasEmociones();
    }
}
