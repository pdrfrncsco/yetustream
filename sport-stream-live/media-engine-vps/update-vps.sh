#!/usr/bin/env bash
# ==============================================================================
# YetuStream — Script de Atualização do Media Plane na VPS (VoD & Gravações)
# Aplica as configurações do MediaMTX (record, playback:9996, webhooks) e Nginx
# ==============================================================================

set -euo pipefail

RED='\033[0;31m'
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
BOLD='\033[1m'
NC='\033[0m'

echo -e "${CYAN}${BOLD}"
echo "=================================================================="
echo "      📡 YetuStream — Atualização do Media Plane para VoD        "
echo "=================================================================="
echo -e "${NC}"

if [ "$EUID" -ne 0 ]; then
    echo -e "${RED}[ERRO] Este script tem de ser executado como root ou via sudo.${NC}"
    exit 1
fi

# Deteção do Diretório de Instalação
INSTALL_DIR=""
for dir in "/opt/yetustream-media" "/opt/yetustream" "$(pwd)"; do
    if [ -f "$dir/docker-compose.yml" ] && [ -f "$dir/mediamtx.yml" ]; then
        INSTALL_DIR="$dir"
        break
    fi
done

if [ -z "$INSTALL_DIR" ]; then
    echo -e "${YELLOW}Não foi possível detetar o diretório do YetuStream automaticamente.${NC}"
    read -rp "Insira o caminho da pasta de instalação (ex: /opt/yetustream-media): " INSTALL_DIR
fi

if [ ! -d "$INSTALL_DIR" ]; then
    echo -e "${RED}[ERRO] Diretório $INSTALL_DIR não existe.${NC}"
    exit 1
fi

echo -e "${BLUE}▶ Diretório de Instalação detetado:${NC} ${BOLD}$INSTALL_DIR${NC}"

# 1. Garantir pasta de gravações e permissões
echo -e "\n${BLUE}[1/5] A verificar diretório de gravações...${NC}"
mkdir -p "$INSTALL_DIR/recordings"
chmod -R 777 "$INSTALL_DIR/recordings"

# 2. Fazer backup da configuração atual
echo -e "\n${BLUE}[2/5] A criar cópias de segurança (backup)...${NC}"
BACKUP_DATE=$(date +%Y%m%d_%H%M%S)
cp "$INSTALL_DIR/mediamtx.yml" "$INSTALL_DIR/mediamtx.yml.bak_$BACKUP_DATE" || true
if [ -f /etc/nginx/sites-available/yetustream.conf ]; then
    cp /etc/nginx/sites-available/yetustream.conf "/etc/nginx/sites-available/yetustream.conf.bak_$BACKUP_DATE" || true
fi

# 3. Atualizar mediamtx.yml se não tiver playback/record ativo
echo -e "\n${BLUE}[3/5] A atualizar mediamtx.yml...${NC}"
if ! grep -q "playback: yes" "$INSTALL_DIR/mediamtx.yml"; then
    echo "A injetar configuração do Servidor de Playback (:9996)..."
    sed -i '/^api: yes/i \
# Servidor de Playback de Gravações VoD (:9996)\
playback: yes\
playbackAddress: :9996\
playbackAllowOrigins: ["*"]\
' "$INSTALL_DIR/mediamtx.yml" || true
fi

# Garante authHTTPExclude para API interna
if ! grep -q "action: api" "$INSTALL_DIR/mediamtx.yml"; then
    echo "A autorizar chamadas de API interna no authHTTPExclude..."
    sed -i '/^authHTTPAddress:/a \
authHTTPExclude:\
  - action: api\
    path: ""\
  - action: playback\
    path: ""' "$INSTALL_DIR/mediamtx.yml" || true
fi

# Garante record: yes e webhooks de encerramento em paths.all_others
if ! grep -q "runOnRecordSegmentComplete" "$INSTALL_DIR/mediamtx.yml"; then
    echo "A injetar bloco de gravação fMP4 e webhooks em mediamtx.yml..."
    WP_AUTH_URL_DETECTED=$(grep "^authHTTPAddress:" "$INSTALL_DIR/mediamtx.yml" | awk '{print $2}' | tr -d '\r"')
    WP_REC_COMPLETE_DETECTED="${WP_AUTH_URL_DETECTED%/auth}/recording-complete"
    cat << MTX_CONF >> "$INSTALL_DIR/mediamtx.yml"

# Caminhos e Gravação Automática VoD
paths:
  all_others:
    record: yes
    recordPath: /recordings/%path/%Y-%m-%d_%H-%M-%S-%f_%z
    recordFormat: fmp4
    recordPartDuration: 1s
    recordSegmentDuration: 4h
    recordDeleteAfter: 30d
    runOnRecordSegmentComplete: >-
      sh -c 'wget -qO- --timeout=10 --post-data="{\"path\":\"\$MTX_PATH\",\"segment_path\":\"\$MTX_SEGMENT_PATH\",\"duration\":\"\$MTX_SEGMENT_DURATION\"}" --header="Content-Type: application/json" "$WP_REC_COMPLETE_DETECTED" || true'
    runOnUnavailable: >-
      sh -c 'wget -qO- --timeout=5 --post-data="{\"action\":\"unpublish\",\"path\":\"\$MTX_PATH\"}" --header="Content-Type: application/json" "$WP_AUTH_URL_DETECTED" || true'
MTX_CONF
fi

# 4. Atualizar Nginx
echo -e "\n${BLUE}[4/5] A atualizar Nginx Reverse Proxy para VoD...${NC}"
NGINX_CONF="/etc/nginx/sites-available/yetustream.conf"
if [ -f "$NGINX_CONF" ]; then
    # Remover .mp4 do fallback rewrite se presente
    sed -i 's/\(m3u8|m4s|ts\)|mp4/\1/g' "$NGINX_CONF" || true
    sed -i 's/m3u8|m4s|ts|mp4/m3u8|m4s|ts/g' "$NGINX_CONF" || true

    # Injetar location /recordings/ e /playback/ se não existirem
    if ! grep -q "location /recordings/" "$NGINX_CONF"; then
        echo "A adicionar rotas /recordings/ e /playback/ ao Nginx..."
        NGINX_SNIPPET="    # 3. Distribuição de Ficheiros Gravados / VoD Replays\n    location /recordings/ {\n        alias $INSTALL_DIR/recordings/;\n        autoindex off;\n        add_header Accept-Ranges bytes;\n        add_header Access-Control-Allow-Origin * always;\n        add_header Access-Control-Allow-Methods \"GET, HEAD, OPTIONS\" always;\n        add_header Access-Control-Allow-Headers \"*\" always;\n        add_header Access-Control-Expose-Headers \"Content-Length, Content-Range\" always;\n        add_header Cache-Control \"public, max-age=86400\" always;\n        if (\$request_method = 'OPTIONS') {\n            return 204;\n        }\n    }\n\n    # 4. Proxy para MediaMTX Playback Server API (:9996)\n    location ~ ^/playback(/?)(.*)$ {\n        proxy_pass http://127.0.0.1:9996/\$2\$is_args\$args;\n        proxy_http_version 1.1;\n        proxy_set_header Host \$host;\n        proxy_set_header X-Real-IP \$remote_addr;\n        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;\n        proxy_set_header X-Forwarded-Proto \$scheme;\n        add_header Access-Control-Allow-Origin * always;\n    }\n"
        sed -i "/location ~\* \\\.(m3u8/i $NGINX_SNIPPET" "$NGINX_CONF" || true
    fi

    # Injetar rota /api/metrics/ se não existir
    if ! grep -q "location ~ \^/api/metrics/" "$NGINX_CONF"; then
        echo "A adicionar rota /api/metrics/ (Contador de Audiência Real) ao Nginx..."
        METRICS_SNIPPET="    # 5. Endpoint de Métricas de Audiência em Tempo Real (MediaMTX Metrics API)\n    location ~ ^/api/metrics/(.*)$ {\n        limit_except GET HEAD { deny all; }\n        proxy_pass http://127.0.0.1:9997/v3/\$1\$is_args\$args;\n        proxy_http_version 1.1;\n        proxy_set_header Host \$host;\n        proxy_set_header X-Real-IP \$remote_addr;\n        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;\n        proxy_set_header X-Forwarded-Proto \$scheme;\n        add_header Access-Control-Allow-Origin * always;\n        add_header Cache-Control \"no-cache, no-store, must-revalidate\" always;\n    }\n"
        sed -i "/location ~\* \\\.(m3u8/i $METRICS_SNIPPET" "$NGINX_CONF" || true
    fi

    nginx -t
    systemctl reload nginx
    echo -e "${GREEN}✓ Nginx validado e recarregado.${NC}"
else
    echo -e "${YELLOW}[AVISO] $NGINX_CONF não encontrado. Verifique o seu Nginx manualmente.${NC}"
fi

# 5. Reiniciar Contentores
echo -e "\n${BLUE}[5/5] A reiniciar serviços Docker...${NC}"
cd "$INSTALL_DIR"
docker compose down || true
docker compose up -d

echo -e "\n${GREEN}${BOLD}=================================================================="
echo "        🎉 ATUALIZAÇÃO DO YETUSTREAM MEDIA PLANE CONCLUÍDA!      "
echo "==================================================================${NC}"
echo -e "✓ Gravações automáticas em fMP4 ativas"
echo -e "✓ Servidor de Playback (:9996) ativo"
echo -e "✓ Rota HTTPS /recordings/ configurada com Range Requests (Seek)"
echo -e "✓ Webhook de encerramento e notificação de VoD ativo"
echo -e "\nPara inspecionar os logs: ${CYAN}cd $INSTALL_DIR && docker compose logs -f${NC}\n"
