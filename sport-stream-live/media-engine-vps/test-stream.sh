#!/usr/bin/env bash
# ==============================================================================
# YetuStream — Script de Teste de Transmissão com FFmpeg (Sem OBS)
# Simula uma câmara ao vivo transmitindo para o MediaMTX na VPS
# ==============================================================================

set -euo pipefail

if [ "$#" -lt 2 ]; then
    echo "Uso: ./test-stream.sh <SLUG_DO_CANAL> <STREAM_KEY>"
    echo "Exemplo: ./test-stream.sh jogo_demo abcdef123456"
    exit 1
fi

SLUG="$1"
KEY="$2"
RTMP_DEST="rtmp://127.0.0.1:1935/${SLUG}?key=${KEY}"

echo "=================================================================="
echo "  ⚽ Iniciando Teste de Transmissão Sintética YetuStream..."
echo "  Canal: ${SLUG}"
echo "  Destino RTMP: ${RTMP_DEST}"
echo "=================================================================="
echo "Pressione Ctrl+C para parar a transmissão a qualquer momento."

docker run --rm -it jrottenberg/ffmpeg \
  -re \
  -f lavfi -i "testsrc=size=1280x720:rate=30" \
  -f lavfi -i "sine=frequency=1000:sample_rate=44100" \
  -c:v libx264 -preset veryfast -b:v 2500k -pix_fmt yuv420p \
  -c:a aac -b:a 128k \
  -f flv "${RTMP_DEST}"
