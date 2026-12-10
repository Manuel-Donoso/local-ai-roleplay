# 05_2_Posgres_API_Web

Miniproyecto para practicar la integración de **PostgreSQL, PHP y Docker**, utilizando una API REST para consultar y gestionar datos desde una aplicación web.

El proyecto permite trabajar con operaciones CRUD, conexiones mediante PDO, consultas SQL, almacenamiento JSONB y comunicación entre contenedores Docker.

## 1. Objetivos

- Crear un entorno PostgreSQL independiente mediante Docker.
- Conectar PHP con PostgreSQL utilizando PDO.
- Desarrollar una API REST en PHP.
- Implementar operaciones CRUD sobre personajes.
- Almacenar y consultar información JSONB.
- Crear consultas para buscar y agrupar datos JSONB.
- Utilizar Nginx como servidor web y proxy inverso.
- Consumir los endpoints desde Bruno y desde una página HTML.

## 2. Tecnologías utilizadas

| Tecnología     | Función                          |
| -------------- | -------------------------------- |
| Docker Engine  | Ejecución de los servicios       |
| Docker Compose | Orquestación de contenedores     |
| PostgreSQL     | Sistema gestor de bases de datos |
| PHP 8.4        | Desarrollo de la API             |
| PDO            | Conexión PHP con PostgreSQL      |
| Apache         | Servidor de la API PHP           |
| Nginx          | Servidor web y proxy inverso     |
| HTML5          | Interfaz web                     |
| CSS3           | Estilos de la interfaz           |
| JavaScript     | Peticiones HTTP a la API         |
| Bruno          | Pruebas de los endpoints         |

## 3. Arquitectura

El proyecto está dividido en tres servicios Docker:

1. **PostgreSQL:** almacena los personajes y sus mensajes.
2. **API PHP:** procesa las peticiones HTTP y consulta PostgreSQL.
3. **Nginx:** sirve la página web y redirige las peticiones `/api/` hacia PHP.

```text
                    NAVEGADOR
                        |
                        |
                 localhost:8082
                        |
                        v
                 +-------------+
                 |    NGINX    |
                 |    :80      |
                 +-------------+
                    |       |
          Página web|       | /api/
                    |       |
                    v       v
              HTML/CSS/JS  +-------------+
                           |  API PHP    |
                           |   Apache    |
                           +-------------+
                                  |
                                  | PDO
                                  |
                                  v
                           +-------------+
                           | PostgreSQL  |
                           |    :5432    |
                           +-------------+
```

Los tres servicios están conectados a una red Docker propia:

`roleplay_05_2_red`

### Puertos utilizados

| Servicio   | Puerto interno | Puerto del host |
| ---------- | -------------: | --------------: |
| Nginx      |             80 |            8082 |
| API PHP    |             80 |         Interno |
| PostgreSQL |           5432 |            5433 |

La API se consume a través de Nginx. No es necesario acceder directamente al contenedor PHP.

## 4. Estructura del proyecto

```text
05_2_Posgres_API_Web/
│
├── docker-compose.yml
├── .env
├── .env.example
│
├── init/
│   ├── 01_crear_usuario_app.sh
│   ├── 02_crear_Esquema.sql
│   ├── 03_configurar_permisos.sql
│   └── 04_datos_prueba.sql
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
│       │   ├── PersonajeController.php
│       │   └── MensajeController.php
│       │
│       ├── Core/
│       │   ├── Respuesta.php
│       │   └── Router.php
│       │
│       ├── Database/
│       │   └── Conexion.php
│       │
│       ├── Models/
│       │   ├── Personaje.php
│       │   └── Mensaje.php
│       │
│       └── Services/
│           ├── PersonajeService.php
│           └── MensajeService.php
│
└── web/
    ├── nginx/
    │   └── default.conf
    │
    └── public/
        ├── index.html
        │
        └── assets/
            ├── css/
            │   └── styles.css
            │
            └── js/
                └── index.js
```

### Responsabilidades de las carpetas PHP

- `Controllers`: reciben las peticiones, validan los datos y construyen las respuestas.
- `Services`: contienen la capa de servicio y delegan las operaciones a los modelos.
- `Models`: ejecutan las consultas SQL contra PostgreSQL.
- `Database`: centraliza la conexión PDO.
- `Core`: contiene el router y el sistema de respuestas JSON.
- `routes`: registra las rutas disponibles.
- `public`: punto de entrada de la API.

## 5. Base de datos

### Configuración

- Base de datos: `roleplay`
- Usuario de aplicación: `roleplay_app`
- Puerto PostgreSQL interno: `5432`
- Puerto PostgreSQL del host: `5433`

La API utiliza las siguientes variables de entorno:

| Variable      | Valor                         |
| ------------- | ----------------------------- |
| `DB_HOST`     | `postgres`                    |
| `DB_PORT`     | `5432`                        |
| `DB_DATABASE` | `roleplay`                    |
| `DB_USERNAME` | `roleplay_app`                |
| `DB_PASSWORD` | Contraseña definida en `.env` |

La conexión se realiza mediante PDO y utiliza consultas preparadas cuando corresponde.

### Tablas

El proyecto contiene dos tablas principales:

**personajes**

Almacena los datos de cada personaje:

- `id`
- `nombre`
- `edad`
- `ocupacion`
- `ciudad`
- `descripcion`
- `datos_extra` (JSONB)
- `activo`
- `creado_en`

**mensajes**

Almacena los mensajes asociados a cada personaje:

- `id`
- `personaje_id`
- `contenido`
- `enviado_por`
- `metadatos` (JSONB)
- `enviado_en`

La tabla `mensajes` tiene una clave foránea hacia `personajes`. Al eliminar un personaje, sus mensajes asociados también se eliminan mediante `ON DELETE CASCADE`.

### Ejemplo de datos JSONB

En `personajes`, el campo `datos_extra` permite almacenar información adicional:

```json
{
  "personalidad": "amable",
  "aficiones": ["lectura", "senderismo"]
}
```

En `mensajes`, el campo `metadatos` permite almacenar información contextual:

```json
{
  "canal": "chat",
  "emocion": "alegría"
}
```

JSONB permite guardar estructuras flexibles sin tener que crear una columna SQL para cada atributo.

## 6. Endpoints de la API

La dirección base es:

```text
http://localhost:8082/api
```

### 6.1. Comprobar el estado del sistema

| Método | Endpoint  | Descripción                                   |
| ------ | --------- | --------------------------------------------- |
| GET    | `/health` | Comprueba la API y la conexión con PostgreSQL |

Ejemplo:

```http
GET http://localhost:8082/api/health
```

### 6.2. CRUD de personajes

| Método | Endpoint           | Descripción                  |
| ------ | ------------------ | ---------------------------- |
| GET    | `/personajes`      | Obtener todos los personajes |
| GET    | `/personajes/{id}` | Obtener un personaje por ID  |
| POST   | `/personajes`      | Crear un personaje           |
| PUT    | `/personajes/{id}` | Actualizar un personaje      |
| DELETE | `/personajes/{id}` | Eliminar un personaje        |

#### Crear un personaje

```http
POST http://localhost:8082/api/personajes
Content-Type: application/json
```

Ejemplo de cuerpo:

```json
{
  "nombre": "Elena",
  "edad": 28,
  "ocupacion": "Diseñadora",
  "ciudad": "Madrid",
  "descripcion": "Personaje de prueba",
  "datos_extra": {
    "personalidad": "creativa",
    "aficiones": ["lectura", "música"]
  },
  "activo": true
}
```

#### Actualizar un personaje

```http
PUT http://localhost:8082/api/personajes/1
Content-Type: application/json
```

Se envían los datos del personaje que se quieren actualizar.

#### Eliminar un personaje

```http
DELETE http://localhost:8082/api/personajes/1
```

Las operaciones CRUD incorporan validaciones y respuestas HTTP para situaciones como datos incorrectos, registros inexistentes o conflictos.

### 6.3. Consultas JSONB de mensajes

Estos endpoints permiten practicar búsquedas y agrupaciones sobre el contenido JSONB de la tabla `mensajes`.

| Método | Endpoint                           | Descripción                     |
| ------ | ---------------------------------- | ------------------------------- |
| GET    | `/mensajes/buscar?emocion=alegría` | Buscar mensajes por emoción     |
| GET    | `/mensajes/emociones`              | Obtener las emociones distintas |
| GET    | `/mensajes/emociones/estadisticas` | Contar mensajes por emoción     |

#### Buscar mensajes por emoción

```http
GET http://localhost:8082/api/mensajes/buscar?emocion=alegría
```

La consulta utiliza:

```sql
WHERE metadatos ->> 'emocion' = :emocion
```

El operador `->>` extrae el contenido de una clave JSONB como texto.

#### Obtener emociones distintas

```http
GET http://localhost:8082/api/mensajes/emociones
```

La consulta utiliza:

```sql
SELECT DISTINCT
    metadatos ->> 'emocion' AS emocion
FROM mensajes
WHERE jsonb_exists(metadatos, 'emocion')
ORDER BY emocion ASC;
```

Se utiliza `jsonb_exists()` para comprobar la existencia de una clave JSONB.

#### Obtener estadísticas

```http
GET http://localhost:8082/api/mensajes/emociones/estadisticas
```

La consulta utiliza:

```sql
SELECT
    metadatos ->> 'emocion' AS emocion,
    COUNT(*) AS total
FROM mensajes
WHERE jsonb_exists(metadatos, 'emocion')
GROUP BY metadatos ->> 'emocion'
ORDER BY total DESC, emocion ASC;
```

Esta consulta agrupa los mensajes por emoción y cuenta cuántos existen en cada grupo.

## 7. Página web de pruebas

El proyecto incluye una página HTML sencilla para consumir los endpoints sin necesidad de utilizar Bruno.

Dirección:

```text
http://localhost:8082
```

La interfaz permite:

- Comprobar el estado de la API.
- Listar personajes.
- Consultar personajes por ID.
- Crear personajes.
- Actualizar personajes.
- Eliminar personajes.
- Buscar mensajes por emoción.
- Obtener las emociones distintas.
- Consultar las estadísticas de emociones.
- Visualizar las respuestas JSON y los códigos HTTP.

La comunicación se realiza mediante `fetch()` desde JavaScript.

## 8. Puesta en marcha

### Requisitos previos

- Docker Engine.
- Docker Compose.
- Bruno (opcional, para probar los endpoints).
- pgAdmin 4 (opcional, para administrar PostgreSQL).

### Configuración del entorno

1. Acceder a la carpeta del proyecto.
2. Crear el archivo `.env` tomando como referencia `.env.example`.
3. Configurar las contraseñas y variables necesarias.
4. Comprobar que los puertos del host están disponibles.

No se deben compartir las contraseñas del archivo `.env`.

### Iniciar los servicios

Desde la carpeta raíz del proyecto:

```bash
docker compose up -d
```

Comprobar el estado:

```bash
docker compose ps
```

Consultar los registros:

```bash
docker compose logs -f
```

### Comprobar los contenedores

Los nombres actuales son:

```text
roleplay-05-2-postgres
roleplay-05-2-api-php
roleplay-05-2-web
```

### Acceder a los servicios

| Servicio   | Dirección                        |
| ---------- | -------------------------------- |
| Página web | http://localhost:8082            |
| API Health | http://localhost:8082/api/health |
| PostgreSQL | localhost:5433                   |

## 9. Acceso a PostgreSQL desde terminal

Conectar a la base de datos:

```bash
docker exec -it roleplay-05-2-postgres \
psql -U roleplay_app -d roleplay
```

Comprobar la conexión:

```sql
SELECT current_user, current_database();
```

Consultar las tablas:

```sql
\dt
```

Consultar la estructura de personajes:

```sql
\d+ public.personajes
```

Consultar la estructura de mensajes:

```sql
\d+ public.mensajes
```

Consultar mensajes:

```sql
SELECT *
FROM public.mensajes;
```

Salir de PostgreSQL:

```sql
\q
```

## 10. Comprobación de sintaxis PHP

Para comprobar un archivo PHP dentro del contenedor:

```bash
docker exec -it roleplay-05-2-api-php \
php -l /var/www/html/src/Models/Mensaje.php
```

Se puede sustituir la ruta por cualquier otro archivo PHP del proyecto.

## 11. Inicialización de PostgreSQL

Los scripts de la carpeta `init/` preparan el entorno:

| Archivo                      | Función                        |
| ---------------------------- | ------------------------------ |
| `01_crear_usuario_app.sh`    | Crear el usuario de aplicación |
| `02_crear_Esquema.sql`       | Crear las tablas y estructuras |
| `03_configurar_permisos.sql` | Configurar permisos            |
| `04_datos_prueba.sql`        | Insertar datos de ejemplo      |

**Importante:** los scripts de inicialización de PostgreSQL se ejecutan al crear un directorio de datos vacío. Si se modifica un script después de haber inicializado el volumen, PostgreSQL no lo ejecutará automáticamente otra vez.

No es necesario eliminar los volúmenes para realizar cambios en PHP, HTML, CSS o JavaScript.

## 12. Comandos Docker habituales

Iniciar los servicios:

```bash
docker compose up -d
```

Detener los servicios:

```bash
docker compose stop
```

Volver a iniciar los servicios:

```bash
docker compose start
```

Consultar los contenedores:

```bash
docker compose ps
```

Consultar registros:

```bash
docker compose logs -f
```

Consultar registros de un servicio:

```bash
docker compose logs -f api_php
```

Detener y eliminar los contenedores y la red del proyecto:

```bash
docker compose down
```

Este último comando conserva los volúmenes, por lo que los datos de PostgreSQL permanecen almacenados.

## 13. Conceptos aprendidos

Durante este miniproyecto se han practicado los siguientes conceptos:

- Arquitectura de aplicaciones con Docker Compose.
- Comunicación entre contenedores mediante redes Docker.
- Configuración de PostgreSQL.
- Conexión PHP mediante PDO.
- Separación de responsabilidades en una API.
- Enrutamiento de peticiones HTTP.
- Métodos GET, POST, PUT y DELETE.
- Códigos de respuesta HTTP.
- Validación de datos recibidos en JSON.
- Consultas SQL preparadas.
- Almacenamiento y lectura de datos JSONB.
- Operadores y funciones JSONB de PostgreSQL.
- Consultas `DISTINCT`, `GROUP BY` y `COUNT()`.
- Consumo de APIs mediante JavaScript y `fetch()`.
- Pruebas de endpoints con Bruno.

---

**Estado del proyecto:** funcionalidad principal implementada y endpoints comprobados mediante Bruno. Incluye una interfaz web para realizar pruebas manuales.

**Proyecto:** `05_2_Posgres_API_Web`  
**Tipo:** Miniproyecto de aprendizaje  
**Arquitectura:** Docker + PostgreSQL + PHP + Nginx
