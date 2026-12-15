#!/usr/bin/env bash
set -euo pipefail

script_real="$(realpath -- "${BASH_SOURCE[0]}")"

# Recorre hasta 5 niveles de profundidad desde el directorio actual,
# excluyendo .env, extensiones comunes de imagen y el propio script
mapfile -t files < <(
  find . -maxdepth 5 -type f \
    ! -name ".env" \
    ! -iname "*.png" \
    ! -iname "*.jpg" \
    ! -iname "*.jpeg" \
    ! -iname "*.gif" \
    ! -iname "*.webp" \
    ! -iname "*.svg" \
    ! -iname "*.bmp" \
    ! -iname "*.ico" \
    ! -iname "*.tif" \
    ! -iname "*.tiff" | sort
)

filtered_files=()
for file in "${files[@]}"; do
  if [ "$(realpath -- "$file")" = "$script_real" ]; then
    continue
  fi
  filtered_files+=("$file")
done

echo "=== Archivos encontrados (hasta 5 niveles, excluyendo .env, imágenes y este script) ==="
if [ "${#filtered_files[@]}" -eq 0 ]; then
  echo "No se encontraron archivos."
  exit 0
fi

for file in "${filtered_files[@]}"; do
  echo "$file"
done

echo ""
echo "=== Contenido de los archivos (sin imágenes ni este script) ==="
for file in "${filtered_files[@]}"; do
  mime_type="$(file --brief --mime-type -- "$file" 2>/dev/null || true)"
  if [[ "$mime_type" == image/* ]]; then
    echo ""
    echo "----- OMITIDO (imagen detectada: $mime_type): $file -----"
    continue
  fi

  echo ""
  echo "----- INICIO: $file -----"
  cat -- "$file"
  echo ""
  echo "----- FIN: $file -----"
done