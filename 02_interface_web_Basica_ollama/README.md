# Miniproyecto 02 - Interfaz Web Básica con Ollama

## 1. Descripción

Este miniproyecto desarrolla una interfaz web básica para interactuar con modelos de inteligencia artificial mediante Ollama.

La aplicación permite:

- Consultar los modelos instalados en Ollama.
- Seleccionar el modelo que queremos utilizar.
- Enviar mensajes desde una interfaz web.
- Recibir las respuestas generadas por el modelo.
- Mantener un historial de conversación durante la sesión.
- Limpiar la conversación y comenzar otra.

El objetivo principal es establecer una arquitectura web modular que sirva como base para los siguientes miniproyectos del servidor de roleplay.

## 2. Tecnologías utilizadas

| Tecnología | Función |
|---|---|
| Docker Compose | Orquestación de servicios |
| Ollama ROCm | Motor de inteligencia artificial |
| PHP 8.4 + Apache | API intermediaria |
| Nginx | Servidor web |
| HTML5 | Estructura de la interfaz |
| CSS3 | Diseño visual |
| JavaScript | Interactividad y comunicación con la API |
| Bruno | Pruebas de API |

### Hardware

- GPU: AMD Radeon RX 7800 XT de 16 GB.
- Aceleración mediante ROCm.
- Los modelos se almacenan fuera del repositorio.

## 3. Arquitectura

La aplicación está dividida en tres servicios independientes:

1. **Ollama:** ejecuta los modelos de inteligencia artificial.
2. **API PHP:** recibe las peticiones del navegador y se comunica con Ollama.
3. **Nginx:** sirve la interfaz web y redirige las peticiones de la API.

### Flujo de comunicación

```text
                    NAVEGADOR
                        |
                        |
                  HTML / CSS / JS
                        |
                        v
                    NGINX
                  Puerto 8082
                        |
             +----------+----------+
             |                     |
          Archivos              /api/*
          estáticos                |
                                   v
                               API PHP
                              Apache :80
                                   |
                                   |
                              Ollama.php
                                   |
                                   v
                                OLLAMA
                              Puerto 11434
                                   |
                                   v
                           MODELO DE IA
```

Los tres servicios comparten una red Docker privada denominada `roleplay_02_red`.

## 4. Estructura del proyecto

```text
02_interface_web_Basica_ollama/
│
├── api/
│   ├── apache/
│   ├── Dockerfile
│   │
│   ├── public/
│   │   ├── .htaccess
│   │   └── index.php
│   │
│   └── src/
│       └── Ollama.php
│
├── web/
│   ├── nginx/
│   │   └── default.conf
│   │
│   └── public/
│       ├── index.html
│       ├── css/
│       │   └── styles.css
│       └── js/
│           └── app.js
│
├── Pruebas_Bruno/
│
├── .env
├── docker-compose.yml
└── README.md
```

## 5. Configuración de entorno

El archivo `.env` contiene la configuración principal:

```dotenv
# CONFIGURACIÓN DE OLLAMA
OLLAMA_PORT=11434
OLLAMA_DATA_PATH=/ruta absoluta/
OLLAMA_MODEL=qwen3.5:9b

# CONFIGURACIÓN DE API PHP
API_PHP_PORT=80
PHP_VERSION=8.4

# CONFIGURACIÓN DEL SERVIDOR WEB
WEB_PORT=8082
```

### Almacenamiento de modelos

Los modelos de Ollama se almacenan fuera del repositorio:

```text
/ruta absoluta/ModelosIA/Ollama
```

Docker monta esta ubicación dentro del contenedor:

```text
/root/.ollama
```

De esta forma, los modelos pueden compartirse entre miniproyectos sin descargarlos nuevamente.

## 6. Servicios Docker

### Ollama

- Imagen: `ollama/ollama:rocm`
- Contenedor: `roleplay-02-ollama`
- Puerto: `127.0.0.1:11434`
- GPU: dispositivos `/dev/kfd` y `/dev/dri`.
- Grupos adicionales: `44` (video) y `992` (render).
- Volumen externo para los modelos.

### API PHP

- Imagen construida mediante `api/Dockerfile`.
- Base: `php:8.4-apache`.
- Contenedor: `roleplay-02-api-php`.
- Extensiones: cURL y mbstring.
- Comunicación con Ollama mediante:

```text
http://ollama:11434
```

La API no publica un puerto en el host. Solo es accesible desde la red Docker a través de Nginx.

### Nginx

- Imagen: `nginx:alpine`.
- Contenedor: `roleplay-02-web`.
- Puerto externo: `8082`.
- Sirve los archivos estáticos de `web/public`.
- Redirige las peticiones `/api/` hacia PHP.

## 7. API PHP

La API actúa como intermediaria entre JavaScript y Ollama.

La clase `Ollama.php` centraliza las peticiones HTTP mediante cURL.

### Endpoints disponibles

| Método | Endpoint | Función |
|---|---|---|
| GET | `/api/health` | Comprueba el funcionamiento de PHP |
| GET | `/api/models` | Obtiene los modelos instalados |
| POST | `/api/chat` | Envía una conversación al modelo |

### GET /api/health

Comprueba que la API está funcionando.

Respuesta:

```json
{
    "status": "ok",
    "service": "api_php",
    "message": "La API PHP está funcionando correctamente."
}
```

### GET /api/models

Consulta los modelos disponibles mediante el endpoint `/api/tags` de Ollama.

Devuelve una lista de modelos con sus datos.

### POST /api/chat

Envía una conversación al modelo seleccionado.

Ejemplo de petición:

```json
{
    "model": "qwen3.5:9b",
    "messages": [
        {
            "role": "user",
            "content": "Hola, ¿quién eres?"
        }
    ]
}
```

Respuesta simplificada:

```json
{
    "status": "ok",
    "response": "¡Hola! Soy...",
    "model": "qwen3.5:9b"
}
```

El endpoint admite mensajes con los roles:

- `system`
- `user`
- `assistant`

También valida el formato de los mensajes y devuelve errores HTTP cuando la petición no es válida o falla la comunicación con Ollama.

### Funcionamiento del historial

El historial se envía desde JavaScript en cada petición.

PHP no almacena las conversaciones ni mantiene memoria propia.

## 8. Interfaz web

La interfaz está desarrollada con HTML, CSS y JavaScript sin frameworks adicionales.

### Funcionalidades implementadas

- Diseño oscuro con tonos morados y azules.
- Indicador del estado de conexión.
- Selector automático de modelos.
- Área de conversación.
- Burbujas diferenciadas para usuario y asistente.
- Envío de mensajes mediante el formulario.
- Conservación del historial durante la sesión.
- Limpieza de la conversación.
- Ajuste automático de la altura del campo de texto.
- Desplazamiento automático hacia el último mensaje.
- Control del botón de envío durante la generación.
- Gestión básica de errores.

### Funcionamiento de JavaScript

El archivo `app.js` se encarga de:

1. Comprobar la conexión con PHP.
2. Cargar los modelos disponibles.
3. Actualizar el modelo seleccionado.
4. Capturar el envío del formulario.
5. Enviar el historial mediante `fetch()`.
6. Mostrar las respuestas recibidas.
7. Actualizar el historial local.
8. Limpiar la conversación.

Las peticiones de chat utilizan actualmente `stream: false`. Por tanto, la interfaz espera a que el modelo termine de generar la respuesta.

## 9. Pruebas realizadas

### Infraestructura

| Prueba | Resultado |
|---|---|
| Validación de Docker Compose | Correcta |
| Construcción de la imagen PHP | Correcta |
| Arranque de los tres contenedores | Correcto |
| Comunicación entre servicios | Correcta |
| Acceso a Nginx por el puerto 8082 | Correcto |
| Conexión PHP con Ollama | Correcta |

### API con Bruno

| Prueba | Resultado |
|---|---|
| GET `/api/health` | Correcta |
| GET `/api/models` | Correcta |
| POST `/api/chat` | Correcta |
| Envío de historial de conversación | Correcta |
| Selección de distintos modelos | Correcta |

Se comprobó la selección de:

- `qwen3.5:9b`
- `gemma3:12b`

La respuesta de la API identificó correctamente el modelo utilizado.

### Interfaz web

Se verificó:

- Carga de la página.
- Carga automática de modelos.
- Selección de modelos.
- Envío de mensajes.
- Recepción de respuestas.
- Conversación con historial.
- Limpieza de la conversación.

Durante las primeras pruebas se detectó un problema de carga del JavaScript que provocaba que el formulario recargase la página. Se corrigió y se confirmó el funcionamiento del envío.

**Resultado general: pruebas funcionales superadas.**

## 10. Comandos de administración

Todos los comandos deben ejecutarse desde la carpeta del miniproyecto 02.

### Arrancar los servicios

```bash
docker compose up -d
```

### Detener los servicios

```bash
docker compose down
```

### Consultar el estado

```bash
docker compose ps
```

### Consultar los registros

```bash
docker compose logs -f
```

### Consultar los registros de Ollama

```bash
docker compose logs -f ollama
```

### Consultar los registros de PHP

```bash
docker compose logs -f api_php
```

### Consultar los registros de Nginx

```bash
docker compose logs -f web
```

### Reconstruir la imagen PHP

```bash
docker compose build api_php
```

### Reconstruir y arrancar

```bash
docker compose up -d --build
```

### Comprobar los modelos de Ollama

```bash
docker exec roleplay-02-ollama ollama list
```

### Comprobar los modelos cargados en memoria

```bash
docker exec roleplay-02-ollama ollama ps
```

### Validar la configuración

```bash
docker compose config
```

## 11. Acceso a la aplicación

Con los servicios arrancados:

| Recurso | Dirección |
|---|---|
| Interfaz web | http://localhost:8082 |
| Estado de la API | http://localhost:8082/api/health |
| Modelos disponibles | http://localhost:8082/api/models |
| Chat | POST http://localhost:8082/api/chat |

## 12. Decisiones y limitaciones actuales

- La aplicación no utiliza una base de datos.
- Las conversaciones no se guardan permanentemente.
- El historial existe únicamente en el estado JavaScript de la página.
- Al recargar la página se pierde la conversación.
- No hay usuarios ni autenticación.
- No hay sistema de personalidades.
- No se utiliza streaming de respuestas.
- No existe todavía un sistema de memoria a largo plazo.
- La API no ejecuta herramientas automáticamente.
- Ollama utiliza el mismo almacenamiento externo de modelos que el miniproyecto 01.

Estas limitaciones son intencionadas: este miniproyecto tiene como objetivo construir una primera interfaz funcional y establecer la comunicación entre los componentes.

## 13. Estado del miniproyecto

**Finalizado: interfaz web básica conectada con Ollama.**

Se ha conseguido:

- Ejecutar Ollama mediante Docker con ROCm.
- Crear una API PHP independiente.
- Servir la interfaz mediante Nginx.
- Consultar modelos automáticamente.
- Seleccionar distintos modelos.
- Enviar conversaciones con historial.
- Recibir y mostrar respuestas en el navegador.

La arquitectura queda preparada para continuar ampliando el servidor de roleplay en los siguientes miniproyectos.