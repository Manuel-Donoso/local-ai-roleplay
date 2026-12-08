# 03 — Configurar ComfyUI

Despliegue de **ComfyUI mediante Docker Compose**, utilizando una GPU AMD Radeon RX 7800 XT con ROCm y almacenamiento persistente externo para modelos, nodos personalizados, imágenes de entrada y resultados.

---

## 1. Objetivos

- Instalar ComfyUI mediante Docker.
- Configurar el acceso a la GPU AMD mediante ROCm.
- Mantener los modelos fuera del repositorio.
- Persistir los nodos personalizados y las imágenes generadas.
- Acceder a ComfyUI desde el navegador.
- Realizar una primera generación de imagen.
- Comprobar el rendimiento de la GPU.
- Verificar que la configuración y los resultados sobreviven al reinicio del contenedor.

## 2. Entorno utilizado

### Hardware

| Componente        | Configuración         |
| ----------------- | --------------------- |
| CPU               | AMD Ryzen 5 7600X     |
| GPU               | AMD Radeon RX 7800 XT |
| VRAM              | 16 GB                 |
| RAM               | 32 GB DDR5            |
| Sistema operativo | Pop!\_OS              |

### Software

| Componente     | Versión / configuración   |
| -------------- | ------------------------- |
| Docker         | Docker Engine             |
| Docker Compose | Plugin de Docker Compose  |
| Imagen         | `yanwk/comfyui-boot:rocm` |
| ComfyUI        | 0.46.0                    |
| PyTorch        | 2.13.0+rocm7.2            |
| ROCm           | 7.2.53211                 |
| Python         | 3.13.13                   |

## 3. Estructura del proyecto

El proyecto mantiene únicamente la configuración y la documentación dentro del repositorio.

```text
03_configurar_ConfyUI/
├── docker-compose.yml
└── README.md
```

### Almacenamiento externo

Los modelos y recursos se encuentran fuera del repositorio:

```text
/mnt/DATOS_SSD/ModelosIA/ConfyUI/
├── audio_encoders/
├── background_removal/
├── checkpoints/
├── clip/
├── clip_vision/
├── controlnet/
├── custom_nodes/
├── detection/
├── diffusers/
├── diffusion_models/
├── embeddings/
├── frame_interpolation/
├── geometry_estimation/
├── gligen/
├── hypernetworks/
├── input/
├── latent_upscale_models/
├── loras/
├── model_patches/
├── optical_flow/
├── output/
├── photomaker/
├── style_models/
├── temp/
├── text_encoders/
├── unet/
├── upscale_models/
├── vae/
└── vae_approx/
```

Esta separación permite conservar los modelos y las imágenes aunque se elimine o reconstruya el contenedor.

## 4. Configuración de la GPU AMD

ComfyUI utiliza ROCm para acceder a la RX 7800 XT.

Los dispositivos necesarios son:

- `/dev/kfd`
- `/dev/dri`

También se añaden los grupos del sistema:

| Grupo  | GID | Función                              |
| ------ | --: | ------------------------------------ |
| video  |  44 | Acceso a dispositivos gráficos       |
| render | 992 | Acceso a dispositivos de renderizado |

Variables de entorno:

```yaml
environment:
  HSA_OVERRIDE_GFX_VERSION: "11.0.0"
  PYTORCH_ROCM_ARCH: "gfx1101"
```

Otras opciones:

```yaml
security_opt:
  - seccomp:unconfined

shm_size: "8gb"
```

**Importante:** PyTorch puede mostrar el dispositivo AMD con el nombre `cuda:0`. Esto es una denominación de su interfaz de dispositivos y no significa que se esté utilizando una GPU NVIDIA.

En las pruebas realizadas, ComfyUI identificó correctamente:

```text
AMD Radeon RX 7800 XT
```

## 5. Docker Compose

El servicio utiliza la imagen:

```text
yanwk/comfyui-boot:rocm
```

Nombre del contenedor:

```text
roleplay-03-comfyui
```

Puerto de acceso:

```text
127.0.0.1:8188
```

Los volúmenes externos conectan las carpetas de almacenamiento con las ubicaciones correspondientes dentro de ComfyUI.

### Comprobar la configuración

```bash
docker compose config
```

Para validar únicamente la configuración:

```bash
docker compose config -q && echo "Compose válido"
```

## 6. Instalación y puesta en marcha

Situarse en el directorio del proyecto:

```bash
cd /mnt/DATOS_SSD/03_Proyectos/01_Docker/Desarrollando/chat_IA/03_configurar_ConfyUI
```

Descargar la imagen:

```bash
docker pull yanwk/comfyui-boot:rocm
```

Iniciar ComfyUI:

```bash
docker compose up -d
```

Comprobar el contenedor:

```bash
docker compose ps
```

Consultar los registros:

```bash
docker compose logs -f comfyui
```

Para salir de los registros:

```text
Ctrl + C
```

Esto no detiene el contenedor.

## 7. Acceso a la interfaz

Abrir en el navegador:

```text
http://localhost:8188
```

Comprobar que el servidor responde:

```bash
curl -I http://127.0.0.1:8188
```

Respuesta esperada:

```text
HTTP/1.1 200 OK
```

## 8. Modelos disponibles

Los checkpoints se almacenan en:

```text
/mnt/DATOS_SSD/ModelosIA/ConfyUI/checkpoints/
```

Modelos instalados:

| Modelo                      | Archivo                                             |
| --------------------------- | --------------------------------------------------- |
| Juggernaut XL v9            | `Juggernaut-XL_v9_RunDiffusionPhoto_v2.safetensors` |
| Realism from HaDeS XL v9    | `Realism from HaDeS XL_v9.0.safetensors`            |
| DreamShaper XL Lightning    | `dreamshaperXL_lightningDPMSDE.safetensors`         |
| DreamShaper XL v2.1 Turbo   | `dreamshaperXL_v21TurboDPMSDE.safetensors`          |
| EpicRealism Natural Sin RC1 | `epicrealism_naturalSinRC1VAE.safetensors`          |
| Juggernaut XL Ragnarok      | `juggernautXL_ragnarokBy.safetensors`               |
| Juggernaut XL v8            | `juggernautXL_v8Rundiffusion.safetensors`           |
| SDXL Base 1.0               | `sd_xl_base_1.0.safetensors`                        |
| SDXL Refiner 1.0            | `sd_xl_refiner_1.0.safetensors`                     |
| Stable Diffusion 1.5        | `v1-5-pruned-emaonly.safetensors`                   |

Espacio ocupado aproximado por los checkpoints: **58 GB**.

Para comprobarlos desde el contenedor:

```bash
docker exec roleplay-03-comfyui ls -lh /root/ComfyUI/models/checkpoints/
```

## 9. Nodos personalizados

Los nodos personalizados se encuentran en:

```text
/mnt/DATOS_SSD/ModelosIA/ConfyUI/custom_nodes/
```

Se copiaron desde la imagen inicial de ComfyUI para mantenerlos fuera del contenedor.

Entre los nodos disponibles:

- ComfyUI-Manager
- ComfyUI-Impact-Pack
- ComfyUI-Impact-Subpack
- ComfyUI-Inspire-Pack
- ComfyUI-AnimateDiff-Evolved
- ComfyUI-GGUF
- ComfyUI_IPAdapter_plus
- ComfyUI_InstantID
- PuLID_ComfyUI
- ComfyUI-Advanced-ControlNet
- ComfyUI-Custom-Scripts
- comfyui_controlnet_aux
- ComfyUI_essentials
- ComfyUI-VideoHelperSuite
- WAS Node Suite
- FaceAnalysis

En el primer arranque se confirmó la carga de los nodos y la importación de PuLID.

Algunos nodos necesitan modelos adicionales para funcionar. Tener instalada su extensión no significa que todos sus modelos auxiliares estén descargados.

## 10. Primera generación de imagen

Se realizó una prueba con:

```text
Checkpoint: Juggernaut-XL_v9_RunDiffusionPhoto_v2.safetensors
```

### Flujo de trabajo

```text
Cargar punto de control
        |
        +---- CLIP ---- Prompt positivo
        |
        +---- CLIP ---- Prompt negativo
        |
        +---- MODEL --- KSampler
        |
Imagen latente vacía - KSampler
                         |
                      VAE Decode
                         |
                      Save Image
```

### Configuración de generación

| Parámetro  |      Valor |
| ---------- | ---------: |
| Width      |       1024 |
| Height     |       1024 |
| Batch size |          1 |
| Seed       |  123456789 |
| Steps      |         30 |
| CFG        |        5.5 |
| Sampler    | `dpmpp_2m` |
| Scheduler  |   `karras` |
| Denoise    |       1.00 |

### Archivo generado

```text
prueba_juggernaut_v9_00001_.png
```

Ubicación:

```text
/mnt/DATOS_SSD/ModelosIA/ConfyUI/output/
```

Tamaño aproximado:

```text
1,5 MB
```

### Comprobar las imágenes generadas

```bash
ls -lht /mnt/DATOS_SSD/ModelosIA/ConfyUI/output/
```

## 11. Monitorización de la GPU

La herramienta `rocm-smi` no está instalada en el sistema anfitrión ni disponible en el PATH del contenedor.

Se utiliza la telemetría que proporciona el controlador AMD a través de `/sys/class/drm/`.

En esta instalación:

- `card0`: GPU integrada.
- `card1`: AMD Radeon RX 7800 XT.

### Consulta puntual

```bash
for f in /sys/class/drm/card*/device/gpu_busy_percent \
         /sys/class/drm/card*/device/mem_info_vram_used \
         /sys/class/drm/card*/device/mem_info_vram_total; do
    echo "$f: $(cat "$f" 2>/dev/null)"
done
```

### Monitorización continua

```bash
watch -n 1 'echo "=== GPU integrada (card0) ==="; cat /sys/class/drm/card0/device/gpu_busy_percent; echo "=== RX 7800 XT (card1) ==="; echo -n "Actividad: "; cat /sys/class/drm/card1/device/gpu_busy_percent; echo -n "VRAM usada (GB): "; awk "{printf \"%.2f\\n\", \$1/1024/1024/1024}" /sys/class/drm/card1/device/mem_info_vram_used; echo -n "VRAM total (GB): "; awk "{printf \"%.2f\\n\", \$1/1024/1024/1024}" /sys/class/drm/card1/device/mem_info_vram_total'
```

Detener con:

```text
Ctrl + C
```

### Resultados observados durante la generación

| Métrica                   | Resultado |
| ------------------------- | --------: |
| Actividad GPU             |     100 % |
| VRAM utilizada            |   7,32 GB |
| VRAM total                |  15,98 GB |
| Porcentaje VRAM utilizado |    45,8 % |

La lectura corresponde a una generación de prueba y no representa necesariamente el consumo máximo de todos los modelos o flujos de trabajo.

## 12. Mantenimiento

### Consultar estado

```bash
docker compose ps
```

### Consultar registros

```bash
docker compose logs --tail=100 comfyui
```

### Seguir registros en tiempo real

```bash
docker compose logs -f comfyui
```

### Reiniciar ComfyUI

```bash
docker compose restart comfyui
```

### Detener el servicio

```bash
docker compose down
```

### Volver a iniciarlo

```bash
docker compose up -d
```

**Importante:** `docker compose down` elimina el contenedor, pero no las carpetas externas montadas como volúmenes. Los modelos y las imágenes generadas permanecen en el SSD.

No utilizar `docker compose down -v` sin comprobar antes qué volúmenes se pretenden eliminar.

## 13. Comprobación de persistencia

Se realizó un reinicio del contenedor:

```bash
docker compose restart comfyui
```

Después se comprobó el estado:

```bash
docker compose ps
```

Y se verificó la interfaz:

```bash
curl -I http://127.0.0.1:8188
```

También se comprobó que la imagen anterior seguía existiendo:

```bash
ls -lh /mnt/DATOS_SSD/ModelosIA/ConfyUI/output/prueba_juggernaut_v9_00001_.png
```

Resultados:

- Contenedor iniciado correctamente.
- Interfaz web respondiendo con HTTP 200.
- Imagen de prueba conservada.
- Checkpoints accesibles después del reinicio.

## 14. Incidencias y advertencias

Durante el primer arranque aparecieron algunos mensajes que conviene conocer:

### AnimateDiff: no motion models found

No se encontraron modelos de movimiento para AnimateDiff.

No afecta a la generación convencional de imágenes. Será necesario descargar los modelos correspondientes si se utiliza generación de vídeo o animación.

### xformers no instalado

Apareció el mensaje:

```text
Please 'pip install xformers'
```

No impidió el funcionamiento de ComfyUI. Se utilizó PyTorch attention.

### NVIDIA APEX no instalado

Apareció una advertencia indicando que se utilizaría PyTorch LayerNorm.

No impidió la generación de imágenes en AMD.

### ComfyUI Manager: Cannot connect to comfyregistry

El Manager mostró un error de conexión con comfyregistry durante el arranque.

Los nodos personalizados ya instalados se cargaron correctamente. El funcionamiento de la interfaz y la generación de imágenes no se vieron afectados.

### Directorio temporal ocupado

Se mostró una advertencia al intentar eliminar `/root/ComfyUI/temp`, porque está montado como volumen externo.

No impidió el inicio del servidor.

## 15. Estado del miniproyecto

**Pruebas realizadas correctamente:**

- [x] Imagen Docker descargada.
- [x] Configuración Docker Compose validada.
- [x] Acceso a dispositivos AMD.
- [x] ROCm detecta la RX 7800 XT.
- [x] ComfyUI iniciado correctamente.
- [x] Interfaz web accesible.
- [x] Checkpoints externos visibles.
- [x] Nodos personalizados copiados al almacenamiento externo.
- [x] Primera generación con Juggernaut XL v9.
- [x] Imagen guardada en el volumen externo.
- [x] GPU utilizada durante la generación.
- [x] Consumo de VRAM comprobado.
- [x] Reinicio del contenedor comprobado.
- [x] Persistencia de la imagen verificada.

**Resultado:** miniproyecto 03 completado en cuanto a instalación, configuración, generación básica y persistencia.

---

## 16. Próximas mejoras

Estas tareas quedan fuera del alcance de este miniproyecto:

- Configurar y probar PuLID.
- Configurar InstantID e IPAdapter.
- Incorporar modelos auxiliares de ControlNet.
- Probar generación de personajes con rasgos no humanos.
- Integrar ComfyUI con una API PHP.
- Automatizar la generación de imágenes desde la aplicación de roleplay.
- Estudiar la persistencia y exportación de workflows.

**Nota:** los workflows no tienen actualmente un volumen específico configurado en Docker Compose. Conviene exportarlos como archivos JSON y conservarlos en el proyecto cuando empecemos a crear flujos reutilizables.
