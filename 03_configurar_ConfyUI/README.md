# 03 — Configurar ComfyUI

Despliegue de **ComfyUI** en Docker montando los checkpoints, LoRAs, VAEs y demás recursos desde la carpeta externa de modelos.

## Objetivo

- Ejecutar ComfyUI en contenedor con acceso a los modelos externos mediante volúmenes en `docker-compose.yml`.
- Acceder a la interfaz de ComfyUI y verificar la generación de una imagen de prueba.

## Notas de configuración

- Mapear los subdirectorios de modelos externos (`checkpoints`, `loras`, `vae`, etc.) hacia las rutas correspondientes dentro de ComfyUI.
- Definir persistencia para las imágenes generadas (`output`) y flujos de trabajo (`workflows`).
