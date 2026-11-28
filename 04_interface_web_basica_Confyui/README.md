# 04 — Interfaz Web Básica para la API de ComfyUI

Interfaz web desarrollada con **HTML, CSS, JavaScript y PHP** para enviar instrucciones de generación de imágenes a la **API de ComfyUI** y mostrar el resultado.

## Objetivo

- Enviar flujos o parámetros (prompt positivo, negativo, semilla, dimensiones, etc.) mediante peticiones HTTP a ComfyUI.
- Consultar el estado de ejecución (`queue` / `history`) y recuperar la imagen generada para mostrarla en la web.

## Alcance del módulo

- Formulario simple de generación de imágenes.
- Backend o proxy en PHP (si se requiere ocultar rutas, gestionar archivos o preparar payloads).
- Visualización de la imagen resultante en el navegador.
