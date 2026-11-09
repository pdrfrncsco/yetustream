#!/usr/bin/env bash
# ==============================================================================
# YetuStream — Script de Instalação e Configuração Automática na VPS
# Compatível com Ubuntu 22.04 LTS / 24.04 LTS e Debian 11 / 12
# ==============================================================================

set -euo pipefail

RED='\033[0;31m'
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

echo -e "${CYAN}"
echo "=================================================================="
echo "      📡 YetuStream — Instalação do Media Plane na VPS           "
echo "=================================================================="
echo -e "${NC}"

if [ "$EUID" -ne 0 ]; then
    echo -e "${RED}[ERRO] Este script tem de ser executado como root ou via sudo.${NC}"
    exit 1
fi

# 1. Perguntas de Configuração
echo -e "${YELLOW}Por favor, forneça os dados do seu ambiente de produção:${NC}"
read -rp "1. Subdomínio da VPS para Streaming (ex: live.seusite.com): " DOMAIN
read -rp "2. URL do Webhook do WordPress (ex: https://seusite.com/wp-json/yetustream/v1/auth): " WP_AUTH_URL
read -rp "3. Email para Certificado SSL Let's Encrypt (ex: admin@seusite.com): " SSL_EMAIL

if [ -z "$DOMAIN" ] || [ -z "$WP_AUTH_URL" ] || [ -z "$SSL_EMAIL" ]; then
    echo -e "${RED}[ERRO] Todos os campos são obrigatórios. Abortando.${NC}"
    exit 1
fi

echo -e "\n${BLUE}[1/7] A atualizar repositórios do sistema...${NC}"
apt-get update -y
apt-get install -y curl wget git ufw certbot python3-certbot-nginx nginx

echo -e "\n${BLUE}[2/7] A verificar / instalar Docker & Docker Compose...${NC}"
if ! command -v docker &> /dev/null; then
    echo "Docker não encontrado. A instalar Docker oficial..."
    curl -fsSL https://get.docker.com | sh
    systemctl enable --now docker
else
    echo "Docker já instalado."
fi

echo -e "\n${BLUE}[3/7] A configurar Firewall UFW...${NC}"
ufw allow 22/tcp comment 'SSH'
ufw allow 80/tcp comment 'HTTP Nginx / Certbot'
ufw allow 443/tcp comment 'HTTPS Nginx Streaming'
ufw allow 1935/tcp comment 'RTMP Ingest OBS'
ufw allow 8189/udp comment 'WebRTC ICE Signaling'
ufw --force enable || true

echo -e "\n${BLUE}[4/7] A gerar Certificado SSL Let's Encrypt para $DOMAIN...${NC}"
# Para o nginx temporariamente se estiver a correr para evitar conflito na porta 80 durante o certbot standalone, ou usa o plugin nginx
systemctl stop nginx || true
certbot certonly --standalone -d "$DOMAIN" --non-interactive --agree-tos -m "$SSL_EMAIL" --pre-hook "systemctl stop nginx || true"

echo -e "\n${BLUE}[5/7] A configurar Nginx Reverse Proxy com Auth Proxy...${NC}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
NGINX_CONF_TEMPLATE="$SCRIPT_DIR/nginx/yetustream.conf"
NGINX_TARGET="/etc/nginx/sites-available/yetustream.conf"

if [ ! -f "$NGINX_CONF_TEMPLATE" ]; then
    echo -e "${RED}[ERRO] Ficheiro $NGINX_CONF_TEMPLATE não encontrado.${NC}"
    exit 1
fi

WP_HOST=$(echo "$WP_AUTH_URL" | awk -F[/:] '{print $4}')

sed "s|DOMAIN_NAME|$DOMAIN|g; s|WP_AUTH_URL_RAW|$WP_AUTH_URL|g; s|WP_HOST_RAW|$WP_HOST|g" "$NGINX_CONF_TEMPLATE" > "$NGINX_TARGET"

# Ativa o site no Nginx
ln -sf "$NGINX_TARGET" /etc/nginx/sites-enabled/yetustream.conf
rm -f /etc/nginx/sites-enabled/default || true

# Configura IPs da Cloudflare centralmente para restaurar o IP real do visitante
mkdir -p /etc/nginx/conf.d
cat << 'CFOEF' > /etc/nginx/conf.d/cloudflare.conf
set_real_ip_from 173.245.48.0/20;
set_real_ip_from 103.21.244.0/22;
set_real_ip_from 103.22.200.0/22;
set_real_ip_from 103.31.4.0/22;
set_real_ip_from 141.101.64.0/18;
set_real_ip_from 108.162.192.0/18;
set_real_ip_from 190.93.240.0/20;
set_real_ip_from 188.114.96.0/20;
set_real_ip_from 197.234.240.0/22;
set_real_ip_from 198.41.128.0/17;
set_real_ip_from 162.158.0.0/15;
set_real_ip_from 104.16.0.0/13;
set_real_ip_from 104.24.0.0/14;
set_real_ip_from 172.64.0.0/13;
set_real_ip_from 131.0.72.0/22;
set_real_ip_from 2400:cb00::/32;
set_real_ip_from 2606:4700::/32;
set_real_ip_from 2803:f800::/32;
set_real_ip_from 2405:b500::/32;
set_real_ip_from 2405:8100::/32;
set_real_ip_from 2a06:98c0::/29;
set_real_ip_from 2c0f:f248::/32;

real_ip_header CF-Connecting-IP;
CFOEF

nginx -t
systemctl restart nginx
systemctl enable nginx

echo -e "\n${BLUE}[6/7] A configurar MediaMTX e Docker Compose...${NC}"
cd "$SCRIPT_DIR"

# Atualiza authHTTPAddress no mediamtx.yml apontando para o auth-proxy local (Bypass ModSecurity)
sed -i "s|authHTTPAddress: .*|authHTTPAddress: https://$DOMAIN/auth-proxy|g" "$SCRIPT_DIR/mediamtx.yml"

# Cria ficheiro .env para o Compose
cat <<EOF > "$SCRIPT_DIR/.env"
WP_AUTH_URL=$WP_AUTH_URL
DOMAIN=$DOMAIN
EOF

# Garante pasta de gravações
mkdir -p "$SCRIPT_DIR/recordings"
chmod 777 "$SCRIPT_DIR/recordings"

echo -e "\n${BLUE}[7/7] A iniciar o contentor do MediaMTX com Docker Compose...${NC}"
docker compose down || true
docker compose up -d

echo -e "\n${GREEN}=================================================================="
echo "          🎉 YETUSTREAM MEDIA PLANE ATIVO COM SUCESSO!            "
echo "=================================================================="
echo -e "${NC}"
echo -e "Copie e cole estas informações no painel do WordPress:"
echo -e "👉 ${CYAN}Menu YetuStream > Definições${NC}\n"
echo -e "  1. URL de Ingestão RTMP:       ${YELLOW}rtmp://$DOMAIN:1935${NC}"
echo -e "  2. URL de Saída HLS / LL-HLS:  ${YELLOW}https://$DOMAIN/hls${NC}"
echo -e "  3. URL WebRTC (WHEP / WHIP):   ${YELLOW}https://$DOMAIN/webrtc${NC}\n"
echo -e "🧪 ${BLUE}Teste cURL do Webhook do WordPress:${NC}"
echo -e "curl -i -X POST $WP_AUTH_URL -H 'Content-Type: application/json' -d '{\"action\":\"publish\",\"path\":\"teste\",\"query\":\"key=123\"}'\n"
echo -e "Para ver os logs do MediaMTX em tempo real: ${YELLOW}docker compose logs -f${NC}"
echo "=================================================================="
