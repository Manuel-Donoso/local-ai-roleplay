# Miniproyecto 07 – Dar memoria al chat

## 1. Descripción

Este miniproyecto implementa un sistema de memoria para el chat de rol, permitiendo que los personajes recuerden información de conversaciones anteriores y mantengan la continuidad de sus historias.

El sistema utiliza **Ollama** para generar respuestas y procesar recuerdos, y **PostgreSQL con pgvector** para almacenar la información.

El objetivo es que cada personaje disponga de recuerdos persistentes, sin depender exclusivamente del historial de mensajes de la conversación actual.

## 2. Tecnologías utilizadas

- PHP: lógica de negocio y API.
- JavaScript: comunicación con la API.
- PostgreSQL 18: almacenamiento de conversaciones y memorias.
- pgvector: soporte para almacenar vectores de representación.
- Ollama: generación de respuestas y procesamiento de memorias.
- Qwen 3.5 9B: modelo utilizado.
- Docker Compose: ejecución de los servicios.
- Bash y Python 3: automatización de pruebas.

### Configuración de Ollama

Se establece un contexto predeterminado de 12.288 tokens:

```yaml
- OLLAMA_CONTEXT_LENGTH=12288
```

Esta configuración permite procesar bloques de conversación más extensos durante la generación de memorias.

## 3. Arquitectura del sistema de memoria

El sistema se divide en tres niveles:

### 3.1. Memoria corta

Contiene los últimos mensajes individuales de una conversación.

Características:

- Se mantiene separada para cada conversación.
- Recupera los últimos mensajes almacenados en PostgreSQL.
- Se utiliza como contexto inmediato para generar la siguiente respuesta.
- No depende de un historial almacenado en memoria en JavaScript.

### 3.2. Memoria media

Almacena resúmenes de bloques de conversación.

Características:

- Se genera cada 20 mensajes nuevos.
- Se tienen en cuenta tanto los mensajes del usuario como los del personaje.
- Cada bloque termina siempre con una respuesta del personaje.
- Cada memoria media pertenece a una conversación concreta.
- Se conserva la relación con los identificadores de los mensajes originales.

El resumen recoge información relevante para mantener la continuidad de la conversación: acontecimientos, decisiones, relaciones, preferencias y acuerdos.

### 3.3. Memoria larga

Almacena recuerdos independientes y duraderos del personaje.

Características:

- Se comparte entre todas las conversaciones del mismo personaje.
- Nunca se comparte entre personajes diferentes.
- Se genera mediante la consolidación de tres memorias medias pendientes.
- Puede contener varios recuerdos procedentes de una misma memoria media.
- Varias memorias medias pueden contribuir a un mismo recuerdo largo.
- Los recuerdos se pueden consultar conjuntamente.

Las cinco categorías permitidas son:

| Categoría         | Contenido                                              |
| ----------------- | ------------------------------------------------------ |
| `identidad`       | Identidad y características permanentes del personaje. |
| `preferencias`    | Gustos, preferencias y aversiones.                     |
| `relaciones`      | Relaciones con otros personajes y personas.            |
| `acontecimientos` | Acontecimientos importantes vividos.                   |
| `acuerdos`        | Promesas, compromisos y decisiones compartidas.        |

### 3.4. Consolidación de memoria larga

El procesamiento distingue tres operaciones:

- **Crear:** cuando aparece un recuerdo importante que todavía no existe.
- **Actualizar:** cuando cambia información de un recuerdo existente.
- **Conservar:** cuando el recuerdo continúa siendo válido y no necesita modificaciones.

Cuando se actualiza un recuerdo, se conserva su identificador original.

No se realizan eliminaciones automáticas de recuerdos.

## 4. Relación entre memorias

La memoria corta y media pertenecen a una conversación. La memoria larga pertenece al personaje.

| Nivel | Relación     | Alcance               |
| ----- | ------------ | --------------------- |
| Corta | Conversación | Mensajes recientes    |
| Media | Conversación | Resúmenes             |
| Larga | Personaje    | Recuerdos compartidos |

La tabla auxiliar `app.memoria_media_procesada` permite registrar qué memorias medias han participado en la consolidación de recuerdos largos.

Su funcionamiento permite:

- Relacionar una memoria media con varias memorias largas.
- Relacionar varias memorias medias con una misma memoria larga.
- Registrar una memoria media sin aportaciones a memoria larga mediante una relación con `NULL`.
- Evitar procesar nuevamente una memoria media ya consolidada.
- Impedir relaciones entre memorias pertenecientes a personajes diferentes.

Se utilizan restricciones, claves foráneas y un trigger para mantener la integridad de estas relaciones.

## 5. Flujo de funcionamiento del chat

El procesamiento de un mensaje sigue este orden:

1. JavaScript envía el identificador de la conversación y el contenido del mensaje.
2. PHP comprueba que la conversación está activa y recupera sus datos.
3. El mensaje del usuario se guarda en PostgreSQL.
4. Se recupera la configuración y personalidad del personaje desde la base de datos.
5. Se recuperan los mensajes recientes para construir el contexto.
6. PHP envía el contexto a Ollama.
7. Ollama genera la respuesta del personaje.
8. La respuesta se guarda en PostgreSQL.
9. Se comprueba si corresponde generar una nueva memoria media.
10. Si hay tres memorias medias pendientes, se intenta consolidar la memoria larga.
11. PHP devuelve la respuesta del personaje al navegador.

### Gestión de errores

La generación de memorias está separada del funcionamiento principal del chat.

Si falla el procesamiento de una memoria:

- Se registra el error mediante `error_log`.
- No se pierde la respuesta generada por el personaje.
- El usuario puede continuar conversando.
- Las memorias pendientes permanecen disponibles para futuros intentos.

Si Ollama falla durante la generación normal de una respuesta, el mensaje del usuario permanece guardado en PostgreSQL.

## 6. Estructura de la base de datos

### Tabla `app.mensajes`

Almacena los mensajes individuales de las conversaciones.

Entre sus campos se encuentran:

- `id`
- `conversacion_id`
- `emisor_tipo`
- `tipo_contenido`
- `contenido`
- `metadatos`
- `creado_en`

### Tabla `app.memorias`

Almacena las memorias medias y largas.

Campos principales:

- `id`
- `personaje_id`
- `conversacion_id`
- `tipo_memoria`
- `categoria`
- `contenido`
- `importancia`
- `mensaje_desde_id`
- `mensaje_hasta_id`
- `embedding`
- `ultima_activacion`
- `creado_en`

El campo `tipo_memoria` distingue entre `medio` y `largo`.

Las memorias medias tienen asociada una conversación. Las memorias largas pertenecen al personaje y utilizan `conversacion_id = NULL`.

### Tabla `app.memoria_media_procesada`

Registra las relaciones entre memorias medias y largas.

Campos principales:

- `id`
- `memoria_media_id`
- `memoria_larga_id`
- `personaje_id`
- `creado_en`

La columna `memoria_larga_id` permite valores `NULL` cuando una memoria media no aporta ningún recuerdo duradero.

## 7. API

### Enviar un mensaje

**POST** `/api/mensajes`

Formato JSON:

```json
{
  "conversacion_id": 3,
  "contenido": "Hola, ¿cómo estás?"
}
```

La respuesta incluye:

- `success`
- `conversacion`
- `mensaje_usuario`
- `mensaje_personaje`

### Recuperar el historial

**GET** `/api/mensajes?conversacion_id=3`

Permite recuperar el historial de una conversación.

## 8. Automatización de pruebas

Se incorpora el script:

`probar_memoria.sh`

Permite enviar automáticamente mensajes a una conversación para probar el sistema de memoria.

Características:

- Utiliza una conversación fija.
- Dispone de diez mensajes diferentes.
- Repite los mensajes cíclicamente.
- Permite indicar el número de mensajes que se enviarán.
- Espera la respuesta del personaje antes de continuar.
- Muestra las respuestas en el terminal.
- Comprueba que la API devuelve `success: true`.
- Se detiene si ocurre un error.

### Requisitos

- Bash.
- curl.
- Python 3.

No necesita instalar jq.

### Ejecución

Desde la carpeta del proyecto:

```bash
chmod +x probar_memoria.sh
```

Enviar 20 mensajes:

```bash
./probar_memoria.sh
```

Enviar una cantidad concreta:

```bash
./probar_memoria.sh 40
```

El script utiliza actualmente la conversación con identificador `3`. Si se quiere probar otra conversación, debe modificarse la variable `CONVERSACION_ID` del archivo.

## 9. Pruebas realizadas

Durante el desarrollo se han comprobado los siguientes aspectos:

- Persistencia de mensajes en PostgreSQL.
- Recuperación de mensajes recientes.
- Generación de memorias medias.
- Cierre de los bloques de memoria media en respuestas del personaje.
- Recuperación de memorias medias pendientes.
- Consolidación de tres memorias medias.
- Creación de recuerdos largos independientes.
- Actualización de recuerdos conservando sus identificadores.
- Relaciones múltiples entre memorias medias y largas.
- Registro de memorias medias sin aportaciones a memoria larga.
- Integridad de las relaciones mediante claves foráneas y triggers.
- Gestión de errores de generación de memorias.
- Aumento del contexto de Ollama a 12.288 tokens.
- Envío automatizado de mensajes mediante `probar_memoria.sh`.
- Visualización de las respuestas del personaje durante las pruebas.

## 10. Decisiones de diseño

Se han establecido las siguientes reglas para mantener una arquitectura preparada para futuras ampliaciones:

1. PostgreSQL es la fuente de verdad de las conversaciones y las memorias.
2. JavaScript no envía la personalidad ni la configuración del personaje.
3. Las memorias medias se mantienen independientes por conversación.
4. Las memorias largas son compartidas por todas las conversaciones del mismo personaje.
5. No se comparten recuerdos entre personajes diferentes.
6. Las memorias largas se almacenan como recuerdos independientes, no como un único resumen general.
7. Las actualizaciones conservan los identificadores de los recuerdos.
8. No se eliminan automáticamente recuerdos largos.
9. Los errores de memoria no deben interrumpir el funcionamiento normal del chat.
10. El diseño debe permitir incorporar varios personajes y múltiples conversaciones en el futuro.

## 11. Estado del miniproyecto

**Finalizado.**

El sistema dispone de los tres niveles de memoria y de un mecanismo de consolidación de recuerdos largos.

Se ha comprobado el funcionamiento mediante conversaciones reales con Ollama, consultas directas a PostgreSQL y pruebas automatizadas.

El proyecto queda preparado para integrarse con los siguientes desarrollos de la aplicación de rol.
