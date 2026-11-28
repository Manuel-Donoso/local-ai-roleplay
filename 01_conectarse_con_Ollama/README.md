# 01 — Conectarse con Ollama

Configuración inicial de **Ollama** mediante Docker Compose, montando los modelos ya descargados desde el sistema anfitrión y verificando su funcionamiento por consola y API HTTP.

## Objetivo

- Levantar el contenedor de Ollama conectado a la carpeta externa de modelos.
- Verificar que el motor responde y lista o ejecuta modelos desde terminal.

## Notas de configuración

- Montar el directorio externo de modelos en el volumen de datos de Ollama dentro del `docker-compose.yml`.
- Exponer el puerto de la API (por defecto `11434`) para pruebas locales y para los siguientes módulos.

## Pruebas básicas

- Comprobar estado del servicio y modelos disponibles vía API (`/api/tags`) o mediante `ollama list` dentro del contenedor.
- Enviar una petición de prueba (`/api/generate` o `/api/chat`) para confirmar tiempos de respuesta y uso de hardware.
