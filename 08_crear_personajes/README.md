# Miniproyecto 08 - Creación de personajes

## 1. Descripción

Aplicación web para crear y gestionar personajes ficticios destinados a un sistema de conversación de rol.

Permite introducir los datos de personalidad e identidad del personaje, generar imágenes mediante ComfyUI, retocar imágenes existentes y organizar una galería de imágenes asociada a cada personaje.

Los personajes y sus imágenes se almacenan en PostgreSQL y en el sistema de archivos, respectivamente.

## 2. Tecnologías utilizadas

- **PHP 8.4:** backend y API REST.
- **JavaScript:** lógica de la interfaz y comunicación con la API.
- **HTML5 y CSS3:** estructura y presentación de la aplicación.
- **PostgreSQL 18:** almacenamiento de personajes y metadatos de imágenes.
- **Docker y Docker Compose:** ejecución y organización de los servicios.
- **ComfyUI:** generación y modificación de imágenes.
- **Ollama:** servicio local de modelos de lenguaje.
- **Nginx:** servidor web y proxy de acceso a la aplicación.
- **GD:** validación y procesamiento de imágenes en PHP.

## 3. Arquitectura del proyecto

El proyecto está organizado en varios servicios Docker independientes:

| Servicio   | Función                                 |
| ---------- | --------------------------------------- |
| `web`      | Servidor Nginx y aplicación frontend.   |
| `api_php`  | Backend PHP y API REST.                 |
| `postgres` | Base de datos PostgreSQL.               |
| `comfyui`  | Generación y modificación de imágenes.  |
| `ollama`   | Ejecución local de modelos de lenguaje. |

### Organización del código

- `api/public/`: punto de entrada de la API.
- `api/routes/`: definición de rutas.
- `api/src/Controllers/`: controladores HTTP.
- `api/src/Models/`: modelos de acceso a datos.
- `api/src/Services/`: lógica de negocio.
- `api/src/Database/`: conexión con PostgreSQL.
- `web/public/`: interfaz web y recursos públicos.
- `web/public/assets/js/`: código JavaScript.
- `web/public/assets/css/`: hojas de estilo.
- `web/pages/`: páginas de la aplicación.
- `workflows/`: flujos de trabajo de ComfyUI.
- `storage/`: almacenamiento persistente de imágenes y archivos temporales.

## 4. Funcionalidades

### 4.1. Creación de personajes

El formulario permite definir:

- Nombre.
- Descripción.
- Personalidad.
- Apariencia.
- Historia personal.
- Forma de hablar.
- Comportamiento.
- System prompt.

Los campos opcionales pueden permanecer vacíos.

El backend valida y normaliza los datos antes de almacenarlos en PostgreSQL.

### 4.2. Generación de imágenes

La aplicación permite generar imágenes de personajes mediante ComfyUI.

El proceso utiliza una petición a la API para iniciar la generación y posteriormente consulta su estado hasta obtener el resultado.

Las imágenes generadas se guardan inicialmente en un directorio temporal.

### 4.3. Modificación de imágenes

También permite modificar imágenes existentes mediante un flujo de trabajo de edición de ComfyUI basado en Qwen Image Edit.

La imagen modificada se incorpora a la galería como una nueva imagen, sin sustituir automáticamente las anteriores.

### 4.4. Galería de imágenes

Cada personaje puede tener varias imágenes.

La galería permite:

- Subir imágenes desde el equipo.
- Generar imágenes mediante ComfyUI.
- Incorporar imágenes retocadas.
- Seleccionar una imagen principal.
- Seleccionar una imagen de referencia o de ficha.
- Mantener varias imágenes independientes.

La imagen principal y la imagen de referencia son selecciones independientes y opcionales.

### 4.5. Almacenamiento

Las imágenes se guardan en una carpeta individual para cada personaje:

`storage/personajes/{id_personaje}/`

Cada archivo recibe un nombre aleatorio para evitar colisiones y conservar una organización uniforme.

En PostgreSQL se almacena la ruta relativa del archivo y sus metadatos.

Se admiten imágenes JPEG, PNG y WebP, con validaciones de tamaño y dimensiones.

## 5. Base de datos

La aplicación utiliza PostgreSQL con el esquema `app`.

### Tabla `app.personajes`

Almacena los datos de cada personaje, incluyendo su información descriptiva, personalidad, comportamiento y system prompt.

### Tabla `app.personajes_imagenes`

Almacena la información de las imágenes asociadas a cada personaje.

Entre sus campos se encuentran:

- `id`: identificador de la imagen.
- `personaje_id`: personaje al que pertenece.
- `ruta`: ruta relativa del archivo.
- `descripcion`: descripción de la imagen.
- `prompt`: prompt utilizado, cuando corresponde.
- `origen`: procedencia de la imagen.
- `metadatos`: información adicional en JSONB.
- `orden`: posición dentro de la galería.
- `es_principal`: indica si es la imagen principal.
- `es_referencia`: indica si es la imagen de ficha.
- `activa`: indica si la imagen está activa.
- `creado_en`: fecha de creación.

Los posibles valores de origen son:

- `subida`: imagen incorporada desde el equipo.
- `comfyui`: imagen generada o modificada mediante ComfyUI.

Los metadatos conservan también el origen concreto del frontend (`upload`, `generated` o `retouched`) y el nombre original del archivo cuando existe.

## 6. Arquitectura del backend

El backend separa las responsabilidades entre controladores, modelos y servicios.

### Servicios principales

**CrearPersonajeService**

Coordina la creación del personaje y el almacenamiento inicial de toda su galería.

Se encarga de:

1. Validar los índices de las imágenes seleccionadas.
2. Iniciar una transacción de PostgreSQL.
3. Crear el registro del personaje.
4. Guardar las imágenes en su carpeta.
5. Registrar cada imagen en PostgreSQL.
6. Confirmar la transacción si todo ha terminado correctamente.

Si se produce un error, revierte la transacción y elimina los archivos y el directorio creados durante la operación.

**AlmacenamientoImagenService**

Gestiona el almacenamiento físico de las imágenes, la creación de directorios, la validación de archivos y su eliminación.

**PersonajeImagenService**

Gestiona los registros de imágenes en PostgreSQL, incluyendo el orden de la galería y las selecciones de imagen principal y de referencia.

También permite trabajar dentro de una transacción externa sin confirmar por su cuenta una transacción que no haya iniciado.

**SubidaImagenService**

Gestiona la incorporación de imágenes a personajes ya existentes.

**PersonajeService**

Centraliza las operaciones habituales de gestión de personajes.

## 7. API REST

Entre las rutas implementadas se encuentran:

| Método | Endpoint                           | Función                                         |
| ------ | ---------------------------------- | ----------------------------------------------- |
| GET    | `/api/personajes/{id}`             | Obtener un personaje y su galería.              |
| POST   | `/api/personajes`                  | Crear un personaje con sus imágenes opcionales. |
| GET    | `/api/comfyui/modelos`             | Obtener los checkpoints disponibles.            |
| POST   | `/api/imagenes/generar`            | Iniciar una generación de imagen.               |
| GET    | `/api/imagenes/generar/{promptId}` | Consultar el estado de una generación.          |
| POST   | `/api/imagenes/modificar`          | Modificar una imagen mediante ComfyUI.          |
| GET    | `/api/imagenes/temporal/{nombre}`  | Recuperar una imagen temporal.                  |

### Creación de personajes

La petición `POST /api/personajes` utiliza `multipart/form-data`.

Incluye:

- `datos`: información del personaje en formato JSON.
- `imagenes[]`: archivos de la galería.
- `principal`: índice de la imagen principal.
- `referencia`: índice de la imagen de referencia.
- `metadatos_imagenes`: metadatos de las imágenes en formato JSON.

Las imágenes son opcionales. Si no se adjuntan, se crea únicamente el registro del personaje.

## 8. Configuración y ejecución

El proyecto se ejecuta mediante Docker Compose.

Desde el directorio del proyecto:

```bash
docker compose up -d
```

Para consultar el estado de los servicios:

```bash
docker compose ps
```

Para consultar los registros:

```bash
docker compose logs -f
```

Para detener los servicios:

```bash
docker compose down
```

### Acceso

La aplicación web está disponible en:

`http://localhost:8082`

La API se encuentra disponible a través del mismo servidor Nginx.

### Almacenamiento persistente

Los datos de PostgreSQL y los archivos de imágenes se mantienen mediante los volúmenes y directorios configurados en Docker Compose.

Las imágenes de los personajes se almacenan fuera del código de la aplicación, dentro del directorio persistente `storage`.

## 9. Validaciones y gestión de errores

El sistema incorpora controles para evitar problemas durante la subida y almacenamiento de imágenes:

- Validación del formato real del archivo.
- Validación del tamaño y dimensiones.
- Comprobación de los archivos temporales.
- Validación de los índices de imagen principal y referencia.
- Comprobación de la correspondencia entre imágenes y metadatos.
- Nombres aleatorios para los archivos almacenados.
- Validación de rutas para evitar accesos fuera del directorio permitido.
- Limpieza de archivos y directorios cuando falla la creación.

La creación del personaje y el registro de su galería se realizan dentro de una transacción de PostgreSQL. Si el almacenamiento de alguna imagen falla, se revierte la operación en la base de datos y se eliminan los archivos creados.

## 10. Pruebas realizadas

Se han realizado pruebas de funcionamiento del proceso de creación y almacenamiento.

| Prueba                                                                | Resultado |
| --------------------------------------------------------------------- | --------- |
| Crear un personaje sin imágenes.                                      | Correcto. |
| Crear un personaje con una imagen subida.                             | Correcto. |
| Crear un personaje con varias imágenes.                               | Correcto. |
| Incorporar imágenes generadas mediante ComfyUI.                       | Correcto. |
| Incorporar imágenes retocadas mediante ComfyUI.                       | Correcto. |
| Seleccionar imagen principal.                                         | Correcto. |
| Seleccionar imagen de referencia.                                     | Correcto. |
| Conservar el orden de la galería.                                     | Correcto. |
| Registrar origen y metadatos en PostgreSQL.                           | Correcto. |
| Comprobar la existencia física de los archivos.                       | Correcto. |
| Recuperar un personaje junto con su galería.                          | Correcto. |
| Simular un error durante el almacenamiento.                           | Correcto. |
| Revertir la transacción y limpiar los archivos creados tras un error. | Correcto. |

## 11. Estado del miniproyecto

El miniproyecto 08 tiene implementado el proceso de creación de personajes y la gestión inicial de sus imágenes.

Se ha comprobado el funcionamiento de la creación con y sin imágenes, la incorporación de imágenes subidas, generadas y retocadas, la persistencia en PostgreSQL y el almacenamiento físico.

También se ha probado la gestión de errores, incluyendo la reversión de la transacción y la limpieza de los archivos creados.

**Estado: finalizado.**
