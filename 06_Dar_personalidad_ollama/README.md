# Miniproyecto 06 — Dar personalidad a Ollama

## 1. Descripción

Miniproyecto destinado a conectar Ollama con una interfaz web de chat y dar personalidad a los modelos mediante instrucciones de sistema (`system prompt`).

Se implementan dos formas de configurar un personaje:

- **JavaScript:** los datos del personaje se definen directamente en el archivo JS.
- **PostgreSQL:** los datos del personaje se recuperan desde la base de datos mediante una API desarrollada en PHP.

El modelo de lenguaje utilizado en las pruebas es `qwen3.5:9b`.

El objetivo es separar el modelo de lenguaje de la personalidad del personaje, permitiendo utilizar distintos personajes sin tener que modificar Ollama.

---

## 2. Tecnologías utilizadas

| Tecnología     | Utilización                          |
| -------------- | ------------------------------------ |
| Docker Compose | Gestión de contenedores              |
| PHP 8.4        | API y lógica del servidor            |
| PostgreSQL 18  | Almacenamiento de personajes y datos |
| pgvector       | Extensión para futuros embeddings    |
| Ollama         | Ejecución local de modelos LLM       |
| JavaScript     | Interfaz y comunicación con la API   |
| HTML5          | Estructura de las interfaces         |
| CSS3           | Diseño de la interfaz                |
| Nginx          | Servidor web y proxy inverso         |
| PDO            | Conexión PHP con PostgreSQL          |
| cURL           | Comunicación PHP con Ollama          |

---

## 3. Arquitectura

La aplicación está organizada en varios servicios Docker:

- **Nginx:** sirve la interfaz web y redirige las peticiones `/api/` hacia PHP.
- **PHP Apache:** procesa las peticiones de la API.
- **PostgreSQL:** almacena los personajes, configuraciones, imágenes, conversaciones y estructura de memorias.
- **Ollama:** ejecuta los modelos de lenguaje.

### Flujo de comunicación

```text
                    NAVEGADOR
                        |
                        |
                     NGINX
                        |
              +---------+---------+
              |                   |
           WEB HTML             API PHP
                                  |
                         +--------+--------+
                         |                 |
                     PostgreSQL         Ollama
                         |                 |
                    Personajes          Modelo LLM
                    Imágenes           qwen3.5:9b
                    Conversaciones
                    Memorias
```

---

## 4. Estructura del proyecto

```text
06_Dar_personalidad_ollama/
│
├── api/
│   ├── Dockerfile
│   │
│   ├── public/
│   │   ├── .htaccess
│   │   └── index.php
│   │
│   ├── routes/
│   │   └── api.php
│   │
│   └── src/
│       ├── Controllers/
│       │   ├── HealthController.php
│       │   ├── MensajeController.php
│       │   ├── OllamaController.php
│       │   └── PersonajeController.php
│       │
│       ├── Core/
│       │   ├── Respuesta.php
│       │   └── Router.php
│       │
│       ├── Database/
│       │   └── Conexion.php
│       │
│       ├── Models/
│       │   └── Personaje.php
│       │
│       └── Services/
│           ├── MensajeService.php
│           ├── OllamaService.php
│           └── PersonajeService.php
│
├── init/
│
├── Pruebas_Bruno/
│
├── web/
│   ├── nginx/
│   │   └── default.conf
│   │
│   └── public/
│       ├── assets/
│       │   ├── css/
│       │   │   └── styles.css
│       │   │
│       │   ├── img/
│       │   │   ├── pru1.jpg
│       │   │   └── pru2.jpg
│       │   │
│       │   └── js/
│       │       ├── app.js
│       │       ├── chat_js.js
│       │       └── chat_postgres.js
│       │
│       ├── pages/
│       │   ├── chat.html
│       │   ├── chat_js.html
│       │   └── chat_postgres.html
│       │
│       └── index.html
│
├── .env
├── docker-compose.yml
├── listar_y_leer.sh
└── README.md
```

---

## 5. Configuración de Ollama

Ollama se ejecuta en un contenedor Docker utilizando la imagen ROCm:

```text
ollama/ollama:rocm
```

La comunicación entre PHP y Ollama se realiza mediante la red interna de Docker.

Variable de entorno utilizada por PHP:

```env
OLLAMA_BASE_URL=http://ollama:11434
OLLAMA_MODEL=qwen3.5:9b
```

El servicio Ollama utiliza el puerto interno `11434`, publicado localmente en `127.0.0.1:11434`.

Los modelos se almacenan en un directorio externo al repositorio, configurado mediante `OLLAMA_DATA_PATH`.

### Modelo utilizado

```text
qwen3.5:9b
```

---

## 6. API de Ollama

La comunicación con Ollama está centralizada en:

```text
api/src/Services/OllamaService.php
```

Este servicio se encarga de realizar las peticiones HTTP mediante cURL.

### Endpoints implementados

| Método | Endpoint                      | Función                          |
| ------ | ----------------------------- | -------------------------------- |
| GET    | `/api/ollama/health`          | Comprobar conexión con Ollama    |
| GET    | `/api/ollama/modelos`         | Listar modelos instalados        |
| GET    | `/api/ollama/modelo/{nombre}` | Obtener información de un modelo |
| POST   | `/api/ollama/generar`         | Generación mediante prompt       |
| POST   | `/api/ollama/chat`            | Conversación mediante historial  |

### Diferencia entre generar y chat

**Generar**

Utiliza un prompt independiente:

```json
{
  "modelo": "qwen3.5:9b",
  "prompt": "Hola, ¿quién eres?"
}
```

Cada petición es independiente. El historial debe gestionarse externamente si se necesita continuidad.

**Chat**

Utiliza una lista de mensajes:

```json
{
  "modelo": "qwen3.5:9b",
  "mensajes": [
    {
      "role": "system",
      "content": "Eres Bruno. Respondes de forma seria y directa."
    },
    {
      "role": "user",
      "content": "Hola, ¿quién eres?"
    },
    {
      "role": "assistant",
      "content": "Soy Bruno."
    },
    {
      "role": "user",
      "content": "¿Cómo me llamo?"
    }
  ]
}
```

El historial permite que el modelo tenga en cuenta los mensajes anteriores.

### Optimización de generación

En `OllamaService.php`, el método `chat()` utiliza:

```php
'think' => false
```

Esta opción desactiva el razonamiento interno de Qwen en las pruebas realizadas.

Con `qwen3.5:9b` se consiguió reducir el tiempo de respuesta de aproximadamente 24 segundos a menos de un segundo en una prueba concreta.

La velocidad depende del prompt, el hardware y la longitud de la respuesta.

---

## 7. Personalidad mediante JavaScript

Archivo:

```text
web/public/assets/js/chat_js.js
```

En esta implementación, la configuración del personaje se define directamente en JavaScript.

Ejemplo:

```javascript
const characterConfig = {
  id: "LUCIAN-01",
  name: "Lucian Beaumont",
  subtitle: "Personaje de prueba",
  avatar: "../assets/img/pru1.jpg",
  modelo: "qwen3.5:9b",

  personalidad: `
        Eres Lucian Beaumont, un personaje de una historia interactiva.
        Mantente siempre en el papel del personaje.
        Responde exclusivamente en español de España.
        Mantén la coherencia con los acontecimientos anteriores.
        Nunca hables como un asistente de inteligencia artificial.
        Participa activamente en la conversación y en la narración.
        Responde de forma natural, directa y concisa.
    `,
};
```

El historial se mantiene temporalmente en JavaScript:

```javascript
const conversationHistory = [
  {
    role: "system",
    content: characterConfig.personalidad,
  },
];
```

Cada mensaje se añade al historial y se envía al endpoint:

```text
POST /api/ollama/chat
```

### Características

- Personalidad definida desde JavaScript.
- Selección del modelo desde la configuración.
- Historial temporal de mensajes.
- Comunicación con Ollama mediante PHP.
- Respuestas mostradas en la interfaz.

---

## 8. Personalidad mediante PostgreSQL

Archivo:

```text
web/public/assets/js/chat_postgres.js
```

En esta implementación, el personaje se recupera desde PostgreSQL mediante la API PHP.

El identificador utilizado durante las pruebas es:

```javascript
const personajeId = 2;
```

La petición se realiza mediante:

```javascript
const respuesta = await fetch(`/api/personajes/${personajeId}`);
```

La API devuelve los datos del personaje, incluyendo:

- Identificador.
- Nombre.
- Descripción.
- Apariencia.
- Personalidad.
- Forma de hablar.
- Gustos.
- Aficiones.
- Historia personal.
- System prompt.
- Configuración.
- Imágenes activas.

### Configuración del personaje

El modelo y otros parámetros se recuperan del campo JSONB `configuracion`.

```javascript
const configuracion =
  typeof personaje.configuracion === "string"
    ? JSON.parse(personaje.configuracion)
    : personaje.configuracion || {};
```

La personalidad se obtiene directamente de:

```javascript
personaje.system_prompt;
```

### Imágenes desde PostgreSQL

Las imágenes se recuperan de la tabla:

```text
app.personajes_imagenes
```

Se diferencian tres tipos:

| Tipo       | Función                                             |
| ---------- | --------------------------------------------------- |
| referencia | Imagen base para mantener la identidad visual       |
| principal  | Avatar del personaje                                |
| variante   | Otras poses, expresiones, vestimentas o situaciones |

El JavaScript busca la imagen principal:

```javascript
const imagenPrincipal = imagenes.find((imagen) => imagen.tipo === "principal");
```

Y la imagen de referencia:

```javascript
const imagenReferencia = imagenes.find(
  (imagen) => imagen.tipo === "referencia",
);
```

Las rutas se convierten en URL absolutas para utilizarlas en la interfaz.

El avatar y el fondo se actualizan automáticamente utilizando la imagen principal.

---

## 9. Base de datos

La aplicación utiliza PostgreSQL 18 y la extensión pgvector.

Las tablas principales del diseño son:

| Tabla                 | Responsabilidad                        |
| --------------------- | -------------------------------------- |
| `personajes`          | Datos y personalidad de los personajes |
| `personajes_imagenes` | Imágenes asociadas a cada personaje    |
| `conversaciones`      | Conversaciones de cada personaje       |
| `mensajes`            | Mensajes de usuario y personaje        |
| `memorias`            | Recuerdos de medio y largo plazo       |

### Personajes de prueba

Se han creado dos personajes:

|  ID | Nombre          |
| --: | --------------- |
|   1 | Lira            |
|   2 | Lucian Beaumont |

Lucian dispone de dos imágenes:

| Tipo       | Ruta                  |
| ---------- | --------------------- |
| referencia | `assets/img/pru1.jpg` |
| principal  | `assets/img/pru2.jpg` |

Las imágenes se almacenan como archivos en el directorio público. PostgreSQL únicamente guarda sus rutas y metadatos.

### Memoria

El diseño contempla tres niveles:

- **Corta:** últimos N mensajes de la conversación.
- **Media:** resúmenes de bloques de mensajes.
- **Larga:** hechos y recuerdos duraderos del personaje.

La estructura de base de datos está preparada para desarrollar estos niveles posteriormente. No forman parte de la funcionalidad terminada en este miniproyecto.

---

## 10. Arranque del proyecto

Desde la carpeta del proyecto:

```bash
cd /mnt/DATOS_SSD/03_Proyectos/01_Docker/Desarrollando/chat_IA/06_Dar_personalidad_ollama
```

Comprobar la configuración:

```bash
docker compose config
```

Consultar los servicios:

```bash
docker compose config --services
```

Arrancar los contenedores:

```bash
docker compose up -d
```

Comprobar su estado:

```bash
docker compose ps
```

Consultar los registros:

```bash
docker compose logs -f
```

Detener los contenedores:

```bash
docker compose down
```

No utilizar `docker compose down -v` salvo que se quiera eliminar también el almacenamiento persistente asociado a los volúmenes del proyecto.

---

## 11. Acceso a la aplicación

Interfaz web:

```text
http://localhost:8082/
```

Chat original:

```text
http://localhost:8082/pages/chat.html
```

Chat con personalidad desde JavaScript:

```text
http://localhost:8082/pages/chat_js.html
```

Chat con personalidad desde PostgreSQL:

```text
http://localhost:8082/pages/chat_postgres.html
```

Comprobación de Ollama:

```text
http://localhost:8082/api/ollama/health
```

Comprobación del personaje Lucian:

```text
http://localhost:8082/api/personajes/2
```

---

## 12. Pruebas realizadas

Las siguientes funcionalidades se han probado durante el desarrollo:

- [x] Arranque de los servicios Docker.
- [x] Comunicación entre PHP y Ollama.
- [x] Comunicación entre PHP y PostgreSQL.
- [x] Comprobación de la versión de Ollama.
- [x] Listado de modelos instalados.
- [x] Consulta de información de un modelo.
- [x] Generación mediante `/api/ollama/generar`.
- [x] Conversación mediante `/api/ollama/chat`.
- [x] Envío de instrucciones de sistema (`system prompt`).
- [x] Aplicación de personalidad a Lucian.
- [x] Conversación manteniendo el historial en JavaScript.
- [x] Recuperación de personajes desde PostgreSQL.
- [x] Recuperación de la configuración del modelo.
- [x] Recuperación de la personalidad desde PostgreSQL.
- [x] Recuperación de imágenes desde PostgreSQL.
- [x] Actualización automática del avatar y del fondo.
- [x] Pruebas de conversación desde ambas interfaces.

---

## 13. Limitaciones actuales

Este miniproyecto se centra en la personalidad del personaje y la conexión con Ollama.

Quedan fuera de su alcance:

- Persistencia de mensajes en PostgreSQL desde el chat.
- Recuperación del historial de conversaciones después de recargar la página.
- Gestión de varias conversaciones desde la interfaz.
- Memoria corta, media y larga funcional.
- Generación automática de recuerdos.
- Búsqueda semántica mediante embeddings.
- Gestión de personajes desde una interfaz administrativa.
- Gestión de imágenes desde ComfyUI o mediante subida desde el chat.

**Importante:** en la versión `chat_postgres.js`, PostgreSQL proporciona los datos del personaje y sus imágenes, pero el historial de conversación sigue almacenándose temporalmente en JavaScript. Por tanto, al recargar la página se pierde.

---

## 14. Resultado final

Miniproyecto completado.

Se ha conseguido conectar una interfaz web con Ollama y aplicar personalidad a un modelo de lenguaje mediante instrucciones de sistema.

Se han implementado dos alternativas:

1. Configuración del personaje directamente desde JavaScript.
2. Recuperación del personaje desde PostgreSQL mediante una API PHP.

También se ha preparado la estructura para almacenar personajes, imágenes, conversaciones, mensajes y memorias.

La separación entre personaje, modelo de lenguaje e interfaz permite continuar ampliando el proyecto sin depender de una personalidad fija dentro del modelo.

**Estado: FINALIZADO.**
