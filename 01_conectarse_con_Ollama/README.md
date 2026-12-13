# 01 - Conectarse con Ollama

**Proyecto:** Servidor Web de Roleplay con IA  
**Miniproyecto:** 01 - Conectarse con Ollama  
**Estado:** Completado  
**Sistema operativo:** Pop!\_OS Linux  
**Infraestructura:** Docker Compose  
**Motor de IA:** Ollama con soporte AMD ROCm

---

## 1. Objetivo

Preparar un servicio Ollama independiente mediante Docker, con aceleración por GPU AMD, que permita gestionar modelos de lenguaje y proporcionar una API HTTP para futuras aplicaciones.

Este miniproyecto constituye la base de los siguientes módulos del proyecto de servidor de roleplay.

### Objetivos cumplidos

- Desplegar Ollama mediante Docker Compose.
- Configurar el acceso a la GPU AMD mediante ROCm.
- Almacenar los modelos fuera del repositorio.
- Descargar y gestionar diferentes modelos de IA.
- Conectarse a Ollama mediante su API REST.
- Probar generación de texto, conversaciones y parámetros.
- Comprobar el modo pensamiento, streaming y visión.
- Comprobar las llamadas a herramientas.
- Verificar la gestión de memoria de los modelos.

---

## 2. Hardware y entorno

### Hardware

| Componente             | Características         |
| ---------------------- | ----------------------- |
| Procesador             | AMD Ryzen 5 7600X       |
| Tarjeta gráfica        | AMD Radeon RX 7800 XT   |
| Memoria gráfica        | 16 GB GDDR6             |
| Memoria RAM            | 32 GB DDR5 6000 MHz     |
| Almacenamiento         | SSD WD Black SN770 1 TB |
| Fuente de alimentación | 750 W Gold              |

### Software

| Componente        | Configuración                |
| ----------------- | ---------------------------- |
| Sistema operativo | Pop!\_OS 24.04 LTS           |
| Contenedores      | Docker Engine                |
| Orquestación      | Docker Compose               |
| Ollama            | Imagen `ollama/ollama:rocm`  |
| Aceleración       | AMD ROCm                     |
| GPU               | Arquitectura RDNA 3, gfx1101 |

### Dispositivos GPU

El contenedor utiliza los dispositivos del sistema:

- `/dev/kfd`
- `/dev/dri`

Se han configurado los grupos de acceso mediante sus identificadores numéricos:

- `44`: video
- `992`: render

La aceleración se ha comprobado mediante `ollama ps`, obteniendo `100% GPU` con `qwen3.5:9b`.

---

## 3. Estructura del proyecto

```text
01_conectarse_con_Ollama/
│
├── docker-compose.yml
├── .env
├── .gitignore
├── README.md
│
└── Pruebas_Bruno/
    └── 01_conectarse_con_Ollama/
        └── ...
```

La colección de Bruno debe mantenerse dentro del repositorio y versionarse con Git.

Los modelos de IA no se almacenan dentro del proyecto.

### Almacenamiento externo

```text
/mnt/DATOS_SSD/
│
└── ModelosIA/
    └── Ollama/
```

Esta carpeta se monta dentro del contenedor como `/root/.ollama`.

---

## 4. Configuración de variables de entorno

Archivo `.env`:

```dotenv
# ============================================================
# CONFIGURACIÓN DEL MINIPROYECTO 01 - OLLAMA
# ============================================================

# Puerto HTTP de Ollama en el equipo anfitrión.
OLLAMA_PORT=11434

# Directorio externo para almacenar los modelos LLM.
OLLAMA_DATA_PATH=/mnt/DATOS_SSD/ModelosIA/Ollama
```

**Importante:** el archivo `.env` contiene configuración local y no debe versionarse si incluye datos privados o específicos del equipo.

---

## 5. Docker Compose

Archivo `docker-compose.yml`:

```yaml
# ============================================================
# PROYECTO: Servidor Web de Roleplay
# MINIPROYECTO: 01 - Conectarse con Ollama
# DESCRIPCIÓN: Despliegue de Ollama con soporte ROCm
# ============================================================

services:
  ollama:
    # Imagen oficial de Ollama preparada para AMD ROCm.
    image: ollama/ollama:rocm

    # Nombre fijo del contenedor.
    container_name: roleplay-ollama

    # Reiniciar automáticamente salvo que se detenga manualmente.
    restart: unless-stopped

    # Publicar el puerto únicamente en localhost.
    ports:
      - "127.0.0.1:${OLLAMA_PORT:-11434}:11434"

    # Permitir que Ollama escuche dentro del contenedor.
    environment:
      - OLLAMA_HOST=0.0.0.0:11434

    # Almacenamiento persistente de los modelos.
    volumes:
      - ${OLLAMA_DATA_PATH}:/root/.ollama

    # Acceso a los dispositivos AMD necesarios para ROCm.
    devices:
      - /dev/kfd:/dev/kfd
      - /dev/dri:/dev/dri

    # Grupos de acceso a los dispositivos gráficos.
    group_add:
      - "44" # video
      - "992" # render

    # Configuración de seguridad utilizada para compatibilidad ROCm.
    security_opt:
      - seccomp=unconfined
```

### Decisiones de configuración

- Se utiliza la imagen `ollama/ollama:rocm`, no la variante CUDA.
- El puerto se publica exclusivamente en `127.0.0.1`.
- Los modelos permanecen fuera del repositorio.
- Se utiliza un nombre fijo para el contenedor: `roleplay-ollama`.
- Se utiliza `group_add` con identificadores numéricos para evitar problemas de resolución de grupos dentro del contenedor.
- Se mantiene `seccomp=unconfined` en la configuración actual. Su necesidad deberá revisarse en una futura optimización de seguridad.

---

## 6. Modelos instalados

Los siguientes modelos están instalados en el almacenamiento externo de Ollama.

| Modelo                 | Tamaño aproximado | Uso previsto               |
| ---------------------- | ----------------: | -------------------------- |
| `gpt-oss:20b`          |         12,85 GiB | Herramientas y agentes     |
| `mistral-small3.2:24b` |         14,13 GiB | Modelo general alternativo |
| `qwen2.5-coder:14b`    |          8,37 GiB | Programación               |
| `deepseek-r1:14b`      |          8,37 GiB | Razonamiento               |
| `gemma3:12b`           |          7,60 GiB | Uso general                |
| `qwen3.5:9b`           |          6,10 GiB | Roleplay y visión          |

Los tamaños son aproximados y corresponden a los datos obtenidos de Ollama.

### Modelo utilizado en las pruebas

`qwen3.5:9b`

Características verificadas:

- Parámetros: 9.0B.
- Cuantización: Q4_K_M.
- Runner: llamacpp.
- Contexto anunciado: 262144 tokens.
- Capacidades: completion, vision, tools y thinking.
- Licencia indicada: Apache 2.0.

En las pruebas de ejecución se ha utilizado un contexto de 4096 tokens por defecto y también se ha comprobado una configuración de 8192 mediante `options.num_ctx`.

La capacidad máxima anunciada por el modelo no implica que debamos utilizarla siempre: el contexto disponible y el consumo de memoria deben ajustarse a cada aplicación.

---

## 7. Puesta en marcha

Todos los comandos se ejecutan desde la carpeta del miniproyecto:

```bash
cd chat_IA/01_conectarse_con_Ollama
```

### Comprobar la configuración

```bash
docker compose config
```

### Iniciar Ollama

```bash
docker compose up -d
```

### Comprobar contenedores

```bash
docker compose ps
```

### Consultar registros

```bash
docker compose logs -f ollama
```

### Detener Ollama

```bash
docker compose down
```

Este comando detiene y elimina el contenedor, pero mantiene los modelos almacenados en el volumen externo.

---

## 8. Comandos habituales de Ollama

Los comandos se ejecutan dentro del contenedor.

### Consultar versión

```bash
docker exec -it roleplay-ollama ollama --version
```

### Listar modelos instalados

```bash
docker exec -it roleplay-ollama ollama list
```

### Consultar modelos cargados en memoria

```bash
docker exec -it roleplay-ollama ollama ps
```

### Consultar información de un modelo

```bash
docker exec -it roleplay-ollama ollama show qwen3.5:9b
```

### Descargar un modelo

```bash
docker exec -it roleplay-ollama ollama pull qwen3.5:9b
```

### Ejecutar un modelo desde terminal

```bash
docker exec -it roleplay-ollama ollama run qwen3.5:9b
```

### Descargar un modelo de memoria

```bash
docker exec -it roleplay-ollama ollama stop qwen3.5:9b
```

### Eliminar un modelo

```bash
docker exec -it roleplay-ollama ollama rm nombre_modelo
```

**Precaución:** `ollama rm` elimina el modelo del almacenamiento. No es lo mismo que descargarlo de la memoria con `ollama stop`.

---

## 9. API REST de Ollama

Dirección base:

```text
http://localhost:11434
```

La API permite conectar futuras aplicaciones PHP, JavaScript u otros servicios.

### Endpoints comprobados

| Método | Endpoint        | Función                            |
| ------ | --------------- | ---------------------------------- |
| GET    | `/api/version`  | Consultar versión                  |
| GET    | `/api/tags`     | Listar modelos instalados          |
| POST   | `/api/show`     | Consultar información de un modelo |
| POST   | `/api/generate` | Generar texto                      |
| POST   | `/api/chat`     | Mantener conversaciones            |

### Ejemplo de generación

```json
{
  "model": "qwen3.5:9b",
  "prompt": "Describe un castillo medieval.",
  "stream": false
}
```

### Ejemplo de conversación

```json
{
  "model": "qwen3.5:9b",
  "messages": [
    {
      "role": "system",
      "content": "Eres un narrador de fantasía medieval."
    },
    {
      "role": "user",
      "content": "Describe la llegada de un caballero."
    }
  ],
  "stream": false
}
```

---

## 10. Parámetros de generación

Los parámetros se pueden configurar mediante `options`.

| Parámetro        | Función                                        |
| ---------------- | ---------------------------------------------- |
| `temperature`    | Controla la variabilidad de las respuestas     |
| `top_p`          | Controla la selección probabilística de tokens |
| `top_k`          | Limita los candidatos considerados             |
| `num_ctx`        | Establece el contexto de la petición           |
| `num_predict`    | Limita los tokens generados                    |
| `repeat_penalty` | Penaliza las repeticiones                      |
| `seed`           | Permite fijar una semilla                      |

Ejemplo:

```json
{
  "model": "qwen3.5:9b",
  "messages": [
    {
      "role": "user",
      "content": "Escribe una escena de fantasía."
    }
  ],
  "think": false,
  "stream": false,
  "options": {
    "temperature": 0.8,
    "top_p": 0.9,
    "top_k": 40,
    "num_ctx": 8192,
    "num_predict": 300,
    "repeat_penalty": 1.1
  }
}
```

Los valores deben ajustarse según el modelo y el tipo de aplicación.

---

## 11. Funciones adicionales comprobadas

### Modo pensamiento

El campo `think` permite activar o desactivar el razonamiento en los modelos compatibles.

```json
"think": true
```

o:

```json
"think": false
```

En `qwen3.5:9b` se comprobaron ambos valores.

### Streaming

Permite recibir la respuesta en fragmentos sucesivos.

```json
"stream": true
```

Ollama devuelve objetos JSON consecutivos en formato NDJSON. El último fragmento indica:

```json
{
  "done": true
}
```

La aplicación deberá concatenar los fragmentos de contenido para reconstruir la respuesta completa.

### Permanencia en memoria

El campo `keep_alive` controla cuánto tiempo permanece cargado el modelo.

Mantenerlo durante diez minutos:

```json
"keep_alive": "10m"
```

Descargarlo después de responder:

```json
"keep_alive": 0
```

Se han comprobado ambos comportamientos mediante `ollama ps`.

### Historial de conversación

El endpoint `/api/chat` recibe un array `messages` con los mensajes anteriores.

Ollama no almacena automáticamente el historial de nuestras conversaciones.

La aplicación deberá conservar los mensajes y volver a enviarlos en cada petición.

**Observación de la prueba:** el modelo recibió correctamente los mensajes anteriores, pero no mantuvo toda la coherencia narrativa solicitada. Será necesario trabajar posteriormente las instrucciones, la memoria y la gestión del contexto.

### Llamadas a herramientas

Los modelos compatibles pueden devolver solicitudes de ejecución de herramientas mediante `message.tool_calls`.

Se comprobó con una herramienta ficticia llamada `consultar_tiempo`.

Ollama devuelve el nombre de la función y sus argumentos, pero no ejecuta la función.

La futura API deberá:

1. Recibir la llamada de herramienta.
2. Identificar la función solicitada.
3. Ejecutar el código correspondiente.
4. Devolver el resultado al modelo.
5. Obtener la respuesta final.

### Visión

Se comprobó que `qwen3.5:9b` puede recibir imágenes mediante el campo `images` de los mensajes.

Para la prueba se utilizó una imagen codificada en Base64.

El modelo consiguió describir los elementos visuales, el personaje, el entorno y la composición de la imagen.

---

## 12. Pruebas realizadas con Bruno

Todas las pruebas se realizaron mediante Bruno utilizando la dirección:

```text
http://localhost:11434
```

### Resultados

|  Nº | Prueba                                  | Resultado                                             |
| --: | --------------------------------------- | ----------------------------------------------------- |
|  01 | Consultar versión (`/api/version`)      | Correcto                                              |
|  02 | Listar modelos (`/api/tags`)            | Correcto                                              |
|  03 | Generar texto (`/api/generate`)         | Correcto                                              |
|  04 | Conversación (`/api/chat`)              | Correcto                                              |
|  05 | Consultar información (`/api/show`)     | Correcto                                              |
|  06 | Modo pensamiento activado y desactivado | Correcto                                              |
|  07 | Parámetros de generación                | Correcto                                              |
|  08 | Historial de conversación               | Correcto técnicamente; coherencia narrativa mejorable |
|  09 | Respuestas en streaming                 | Correcto                                              |
|  10 | Mantener modelo cargado (`keep_alive`)  | Correcto                                              |
|  11 | Descargar modelo de memoria             | Correcto                                              |
|  12 | Llamadas a herramientas                 | Correcto                                              |
|  13 | Análisis de imágenes                    | Correcto                                              |

### Organización de Bruno

Las peticiones deben guardarse en una colección independiente:

```text
Pruebas_Bruno/
└── 01_conectarse_con_Ollama/
```

La colección debe incluir las peticiones y sus cuerpos JSON para permitir repetir las pruebas en el futuro.

---

## 13. Problemas encontrados y soluciones

### Puerto 11434 ocupado

**Problema:** Docker no podía publicar el puerto porque el servicio Ollama instalado en el anfitrión ya lo estaba utilizando.

**Solución aplicada:**

```bash
sudo systemctl stop ollama
sudo systemctl disable ollama
```

Se decidió utilizar exclusivamente Ollama mediante Docker.

El servicio nativo no se desinstaló, pero quedó desactivado.

### Problemas de acceso a grupos ROCm

**Problema:** Docker no encontraba los grupos `video` y `render` por nombre.

**Solución:** utilizar sus identificadores numéricos:

```yaml
group_add:
  - "44"
  - "992"
```

### Problemas iniciales de descarga de modelos

Se encontraron errores de conexión durante la descarga de archivos desde Cloudflare R2.

Se realizaron comprobaciones de DNS, conectividad, TCP y TLS. Posteriormente las descargas funcionaron correctamente.

No se identificó una modificación permanente de la configuración Docker como solución.

---

## 14. Decisiones técnicas para los siguientes módulos

- Mantener Ollama como servicio independiente.
- No instalar Ollama directamente en el anfitrión.
- Mantener los modelos fuera del repositorio.
- Utilizar la API HTTP para conectar las aplicaciones.
- Utilizar Bruno para probar las API.
- Mantener una colección de Bruno por miniproyecto.
- Controlar la memoria de los modelos mediante `keep_alive`.
- Gestionar el historial de conversaciones desde nuestra aplicación.
- Implementar las llamadas a herramientas desde la API cuando sean necesarias.

---

## 15. Estado final

**Miniproyecto 01 - Conectarse con Ollama: COMPLETADO**

Se ha conseguido desplegar Ollama mediante Docker con soporte ROCm, almacenar los modelos externamente y verificar las principales funciones de su API.

La comunicación con Ollama está preparada para ser utilizada desde futuras aplicaciones.

### Próximo miniproyecto

**02 - Interface Web Básica Ollama**

Objetivo: construir una interfaz web sencilla utilizando HTML, CSS, JavaScript y PHP que permita enviar mensajes a Ollama y mostrar sus respuestas.

La interfaz utilizará el servicio Ollama desarrollado en este primer miniproyecto.
