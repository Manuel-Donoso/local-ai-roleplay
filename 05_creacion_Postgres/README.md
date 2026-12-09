# MINIPROYECTO 05 — PostgreSQL

## 1. Descripción

Instalación y configuración de PostgreSQL 18 mediante Docker Compose para el proyecto **Servidor Web de Roleplay**.

El objetivo es disponer de un servidor de bases de datos independiente, persistente y preparado para conectarse posteriormente desde PHP mediante PDO.

### Objetivos

- Desplegar PostgreSQL 18 en Docker.
- Crear una base de datos para Roleplay.
- Separar el usuario administrador del usuario de aplicación.
- Crear un esquema independiente para la aplicación.
- Configurar los permisos de acceso.
- Mantener los datos persistentes mediante un volumen Docker.
- Preparar el servidor para futuras conexiones desde PHP.

---

## 2. Arquitectura

### Servicio Docker

| Parámetro             | Configuración          |
| --------------------- | ---------------------- |
| Servicio              | `postgres`             |
| Contenedor            | `roleplay-05-postgres` |
| Imagen                | `postgres:18`          |
| Base de datos         | `roleplay`             |
| Usuario administrador | `postgres_admin`       |
| Usuario aplicación    | `roleplay_app`         |
| Puerto contenedor     | `5432`                 |
| Puerto anfitrión      | `5433`                 |
| Dirección anfitrión   | `127.0.0.1`            |
| Persistencia          | `postgres_data`        |

### Estructura del proyecto

```text
05_creacion_Postgres/
│
├── docker-compose.yml
│
├── .env
│
├── .gitignore
│
├── README.md
│
└── init/
    ├── 01_crear_usuario_app.sh
    ├── 02_crear_Esquema.sql
    └── 03_configurar_permisos.sql
```

Los datos de PostgreSQL se almacenan en un volumen Docker independiente del código del proyecto.

---

## 3. Configuración de Docker Compose

Archivo: `docker-compose.yml`

### Servicio PostgreSQL

- Imagen oficial `postgres:18`.
- Reinicio automático mediante `unless-stopped`.
- Puerto publicado exclusivamente en `127.0.0.1`.
- Variables de entorno cargadas desde `.env`.
- Scripts de inicialización montados en `/docker-entrypoint-initdb.d/`.
- Comprobación de disponibilidad mediante `pg_isready`.

### Volúmenes

```yaml
volumes:
  postgres_data:
```

Montajes del servicio:

```yaml
volumes:
  - postgres_data:/var/lib/postgresql
  - ./init:/docker-entrypoint-initdb.d:ro
```

**Importante:** se utiliza un volumen Docker porque el SSD de trabajo está formateado en NTFS. Los directorios de datos de PostgreSQL necesitan permisos y propietarios compatibles con Unix.

---

## 4. Variables de entorno

Archivo: `.env`

Variables utilizadas:

```env
POSTGRES_DB=roleplay
POSTGRES_USER=postgres_admin
POSTGRES_PASSWORD=CAMBIAR_POR_PASSWORD_SEGURA

POSTGRES_PORT=5433

APP_DB_USER=roleplay_app
APP_DB_PASSWORD=CAMBIAR_POR_PASSWORD_SEGURA
```

Las contraseñas reales deben mantenerse únicamente en `.env`.

No subir este archivo a Git.

### Seguridad

El usuario administrador se utiliza para tareas administrativas.

El usuario `roleplay_app` se utiliza para las conexiones normales de la aplicación.

No utilizar el administrador desde PHP.

---

## 5. Scripts de inicialización

Los scripts se encuentran en `init/` y se ejecutan siguiendo el orden alfabético.

### 01_crear_usuario_app.sh

Crea el usuario de aplicación utilizando las variables:

- `APP_DB_USER`
- `APP_DB_PASSWORD`

El usuario se crea con capacidad de conexión (`LOGIN`), sin privilegios de superusuario.

Comprueba previamente si el usuario ya existe.

### 02_crear_Esquema.sql

Crea el esquema:

```sql
CREATE SCHEMA app AUTHORIZATION roleplay_app;
```

Establece el esquema como primera opción de búsqueda:

```sql
ALTER ROLE roleplay_app
SET search_path TO app, public;
```

De esta forma, el usuario de aplicación trabaja directamente sobre `app`.

### 03_configurar_permisos.sql

Configura los permisos del usuario de aplicación:

- Conexión a la base de datos.
- Uso y creación de objetos en el esquema `app`.
- Consulta e inserción de registros.
- Actualización y eliminación de registros.
- Uso de secuencias.
- Permisos predeterminados para futuros objetos creados por `roleplay_app`.

---

## 6. Instalación y puesta en marcha

Ejecutar los comandos desde la carpeta del proyecto.

### Validar la configuración

```bash
docker compose config
```

### Arrancar PostgreSQL

```bash
docker compose up -d
```

### Comprobar el contenedor

```bash
docker ps
```

Resultado esperado:

```text
roleplay-05-postgres
Up (healthy)
127.0.0.1:5433->5432/tcp
```

### Consultar los registros

```bash
docker logs roleplay-05-postgres
```

### Comprobar disponibilidad

```bash
docker exec roleplay-05-postgres pg_isready
```

Resultado esperado:

```text
/var/run/postgresql:5432 - accepting connections
```

---

## 7. Conexión a PostgreSQL

### Conexión como administrador

```bash
docker exec -it roleplay-05-postgres \
psql -U postgres_admin -d roleplay
```

### Conexión como usuario de aplicación

```bash
docker exec -it roleplay-05-postgres \
psql -U roleplay_app -d roleplay
```

### Comandos útiles de PostgreSQL

Listar bases de datos:

```sql
\l
```

Listar usuarios:

```sql
\du
```

Listar esquemas:

```sql
\dn
```

Mostrar tablas:

```sql
\dt app.*
```

Mostrar usuario y base de datos actuales:

```sql
SELECT current_user, current_database();
```

Consultar el esquema de búsqueda:

```sql
SHOW search_path;
```

Salir:

```sql
\q
```

---

## 8. Comprobación de funcionamiento

Se realizó una prueba de conexión utilizando `roleplay_app`.

### Identificación de la conexión

```sql
SELECT current_user, current_database();
```

Resultado:

```text
current_user | current_database
-------------+-----------------
roleplay_app | roleplay
```

### Comprobación del esquema

```sql
SHOW search_path;
```

Resultado:

```text
app, public
```

### Prueba de creación de tabla

```sql
CREATE TABLE prueba_conexion (
    id SERIAL PRIMARY KEY,
    mensaje VARCHAR(100)
);
```

### Inserción de datos

```sql
INSERT INTO prueba_conexion (mensaje)
VALUES ('Conexión correcta desde roleplay_app');
```

### Consulta

```sql
SELECT * FROM prueba_conexion;
```

Resultado:

```text
id | mensaje
---+--------------------------------------
1  | Conexión correcta desde roleplay_app
```

### Eliminación de la tabla de prueba

```sql
DROP TABLE prueba_conexion;
```

**Resultado:** todas las operaciones se ejecutaron correctamente con el usuario de aplicación.

---

## 9. Persistencia de los datos

Los datos se almacenan en el volumen Docker:

```text
postgres_data
```

Esto permite conservar la información aunque se elimine y vuelva a crear el contenedor.

### Detener los servicios

```bash
docker compose down
```

### Volver a arrancar

```bash
docker compose up -d
```

### Importante

No utilizar:

```bash
docker compose down -v
```

Este comando elimina también los volúmenes declarados en el proyecto y puede provocar la pérdida de la base de datos.

Para copias de seguridad se recomienda utilizar `pg_dump` y guardar los archivos de respaldo fuera del volumen.

---

## 10. Problemas encontrados y soluciones

### Problema 1. PostgreSQL no arrancaba por los permisos del directorio

**Error:**

```text
FATAL: data directory has wrong ownership
```

**Causa:**

El directorio de datos estaba montado desde un SSD NTFS.

El sistema de archivos no permitía gestionar correctamente los propietarios Unix necesarios para PostgreSQL.

**Solución:**

Se sustituyó el montaje de directorio local por un volumen Docker:

```yaml
- postgres_data:/var/lib/postgresql
```

### Problema 2. Volumen no declarado en Docker Compose

**Error:**

```text
service "postgres" refers to undefined volume postgres_data
```

**Causa:**

Se había declarado el volumen en el servicio, pero faltaba definirlo en el nivel principal del archivo Compose.

**Solución:**

```yaml
volumes:
  postgres_data:
```

### Problema 3. Error en el script de creación del usuario

**Error:**

```text
line 1: init/01_crear_usuario_app.sh:
No such file or directory
```

**Causa:**

El contenido del archivo incluía accidentalmente las instrucciones utilizadas para crearlo desde Bash.

**Solución:**

Se reconstruyó el archivo con su contenido correcto y se le asignó permiso de ejecución.

### Problema 4. Los scripts de inicialización no se completaron

**Causa:**

El primer script falló durante la inicialización de PostgreSQL.

Además, los scripts de inicialización de la imagen oficial solo se ejecutan automáticamente cuando se inicializa un directorio de datos vacío.

**Solución:**

Se corrigió el primer script y se ejecutaron manualmente los tres archivos en el orden correspondiente.

### Problema 5. Conexión utilizando el usuario root

**Error:**

```text
FATAL: role "root" does not exist
```

**Causa:**

Las variables `$POSTGRES_USER` y `$POSTGRES_DB` no estaban definidas en la terminal anfitriona.

**Solución:**

Se utilizaron directamente los valores configurados en `.env`:

```bash
docker exec -it roleplay-05-postgres \
psql -U postgres_admin -d roleplay
```

---

## 11. Estado final del miniproyecto

| Elemento                       | Estado       |
| ------------------------------ | ------------ |
| Docker Compose                 | Funcionando  |
| PostgreSQL 18                  | Funcionando  |
| Contenedor                     | Healthy      |
| Puerto 5433                    | Publicado    |
| Base de datos `roleplay`       | Creada       |
| Administrador `postgres_admin` | Creado       |
| Usuario `roleplay_app`         | Creado       |
| Esquema `app`                  | Creado       |
| Permisos                       | Configurados |
| Persistencia Docker            | Configurada  |
| Prueba de conexión             | Superada     |
| Prueba de escritura y lectura  | Superada     |

---

## 12. Próximos pasos

El miniproyecto 05 deja preparado el servidor de bases de datos para su integración con el resto del proyecto Roleplay.

Tareas posteriores:

1. Preparar la conexión PHP mediante PDO PostgreSQL.
2. Integrar las credenciales del usuario de aplicación.
3. Crear las primeras tablas de la aplicación.
4. Diseñar la estructura de personajes, historias y memorias.
5. Preparar copias de seguridad y procedimientos de restauración.

**Estado del miniproyecto 05: PostgreSQL instalado, configurado y operativo.**
