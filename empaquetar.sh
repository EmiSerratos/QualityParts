#!/usr/bin/env bash
# Genera un ZIP listo para subir a GoDaddy (public_html)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$ROOT"

OUT="quality-parts-godaddy.zip"

echo "Empaquetando sitio para GoDaddy…"

rm -f "$OUT"

zip -r "$OUT" . \
  -x "*.git*" \
  -x "*/.git/*" \
  -x ".vscode/*" \
  -x "*/.vscode/*" \
  -x "api/config.local.php" \
  -x "*.DS_Store" \
  -x "$OUT" \
  -x "*.pdf" \
  -x "*.pptx" \
  -x "partials/*" \
  -x "empaquetar.sh"

echo ""
echo "Listo: $ROOT/$OUT"
echo ""
echo "Pasos en GoDaddy:"
echo "  1. cPanel → Administrador de archivos → public_html"
echo "  2. Subir $OUT y extraer (Descomprimir)"
echo "  3. Abrir https://tudominio.com/api/verificar.php"
echo "  4. Ver DEPLOY-GODADDY.md para correo y banners"
