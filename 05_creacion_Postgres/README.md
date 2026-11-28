# 05 — Creación de PostgreSQL

Configuración de un servidor **PostgreSQL** en Docker para almacenar los datos del sistema de roleplay.

## Objetivo

- Levantar PostgreSQL con volumen persistente para los datos de la base de datos.
- Definir el esquema inicial para personalidades, conversaciones, mensajes y recursos asociados.

## Datos previstos a almacenar

- **Personalidades:** nombre, descripción, `system_prompt`, parámetros del modelo, avatar o estilo visual.
- **Conversaciones / Sesiones:** relación con la personalidad activa y metadata del rol.
- **Mensajes:** rol (`user`, `assistant`, `system`), contenido, marca de tiempo y referencias a imágenes generadas.
