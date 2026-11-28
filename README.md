# chat_IA — Servidor Web de Roleplay con IA en Docker

Proyecto modular dividido en 8 miniproyectos para construir un servidor web de roleplay utilizando **HTML, CSS, JavaScript y PHP**, orquestado con **Docker Compose**.

Los modelos de lenguaje (LLM) y de generación de imágenes están descargados fuera del repositorio y se montan como volúmenes en los contenedores mediante `docker-compose.yml`.

## Estructura del proyecto

| Módulo | Carpeta                           | Objetivo                                                                 |
| :----- | :-------------------------------- | :----------------------------------------------------------------------- |
| **01** | `01_conectarse_con_Ollama`        | Configurar Ollama en Docker y probarlo por consola / API.                |
| **02** | `02_interface_web_Basica_ollama`  | Interfaz web básica (HTML/CSS/JS/PHP) conectada a Ollama.                |
| **03** | `03_configurar_ConfyUI`           | Desplegar ComfyUI en Docker montando modelos externos.                   |
| **04** | `04_interface_web_basica_Confyui` | Interfaz web para enviar prompts e instrucciones a la API de ComfyUI.    |
| **05** | `05_creacion_Postgres`            | Configurar PostgreSQL para persistir personalidades, chats y estados.    |
| **06** | `06_Dar_personalidad_ollama`      | Inyectar system prompts / personalidades en Ollama e interfaz de prueba. |
| **07** | `07_Diseñar_Dashboard`            | Dashboard para gestionar y seleccionar distintas personalidades.         |
| **08** | `08_diseñar_interface_Chat`       | Interfaz web tipo mensajería integrando chat, personalidades e imágenes. |

## Requisitos previos

- **Docker** y **Docker Compose** instalados.
- GPU compatible (recomendado para Ollama y ComfyUI) con el runtime de Docker configurado si aplica.
- Modelos de IA descargados previamente en una carpeta externa (fuera del repositorio).

## Flujo de trabajo recomendado

Avanza de forma incremental desde el `01` hasta el `08`, validando cada servicio de forma aislada antes de integrarlo en la interfaz final de mensajería.
