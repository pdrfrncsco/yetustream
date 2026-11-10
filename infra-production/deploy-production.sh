#!/usr/bin/env bash
# ==============================================================================
# YetuStream — Script de Deploy em Produção (Modo B: Nginx Nativo na VPS)
# Implanta:
#   1. Documentação Oficial -> /var/www/docs.bolayetu.com (https://docs.bolayetu.com)
#   2. Landing Page + install.sh -> /var/www/yetustream.bolayetu.com (https://yetustream.bolayetu.com)
# ==============================================================================

set -euo pipefail

if [ "$EUID" -ne 0 ]; then
    echo "❌ Execute como root ou com sudo: sudo bash $0"
    exit 1
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"

DOCS_DIR="/var/www/docs.bolayetu.com"
LANDING_DIR="/var/www/yetustream.bolayetu.com"
INSTALLER_SRC="$REPO_ROOT/sport-stream-live/media-engine-vps/install.sh"

echo "=================================================================="
echo "🚀 YetuStream — Deploy Produção (docs.bolayetu.com & yetustream.bolayetu.com)"
echo "=================================================================="

# 1. Validar presença dos ficheiros de origem no repositório
if [ ! -d "$REPO_ROOT/Documentation" ] || [ ! -d "$REPO_ROOT/landing-page" ] || [ ! -f "$INSTALLER_SRC" ]; then
    echo "❌ Ficheiros de origem em falta no repositório ($REPO_ROOT)."
    exit 1
fi

# 2. Preparar diretórios web
echo "▶ [1/4] A sincronizar ficheiros estáticos e instalador..."
mkdir -p "$DOCS_DIR" "$LANDING_DIR" /var/www/html

cp -r "$REPO_ROOT/Documentation/"* "$DOCS_DIR/"
cp -r "$REPO_ROOT/landing-page/"* "$LANDING_DIR/"
cp "$INSTALLER_SRC" "$LANDING_DIR/install.sh"

# Garantir que install.sh tem quebras de linha Unix (LF) para execução segura via curl | bash
sed -i 's/\r$//' "$LANDING_DIR/install.sh"

# Permissões web seguras
chown -R www-data:www-data "$DOCS_DIR" "$LANDING_DIR"
find "$DOCS_DIR" "$LANDING_DIR" -type d -exec chmod 755 {} \;
find "$DOCS_DIR" "$LANDING_DIR" -type f -exec chmod 644 {} \;

# 3. Verificar Certificados SSL Let's Encrypt
echo "▶ [2/4] A verificar certificados SSL..."
issue_ssl_if_missing() {
    local domain="$1"
    if [ ! -f "/etc/letsencrypt/live/$domain/fullchain.pem" ]; then
        echo "🔐 Certificado para $domain ainda não existe. A emitir via Certbot..."
        systemctl stop nginx || true
        certbot certonly --standalone -d "$domain" --non-interactive --agree-tos --register-unsafely-without-email || {
            echo "⚠️ Falha ao emitir certificado automático para $domain."
            echo "   Verifique se o DNS de $domain aponta para o IP desta VPS e tente novamente com:"
            echo "   certbot --nginx -d $domain"
            systemctl start nginx || true
            exit 1
        }
        systemctl start nginx || true
    else
        echo "✅ Certificado SSL já existente para $domain."
    fi
}

issue_ssl_if_missing "docs.bolayetu.com"
issue_ssl_if_missing "yetustream.bolayetu.com"

# 4. Instalar VirtualHosts do Nginx
echo "▶ [3/4] A instalar configurações do Nginx..."
cp "$SCRIPT_DIR/nginx/docs.bolayetu.com.conf" /etc/nginx/sites-available/docs.bolayetu.com.conf
cp "$SCRIPT_DIR/nginx/yetustream.bolayetu.com.conf" /etc/nginx/sites-available/yetustream.bolayetu.com.conf

ln -sf /etc/nginx/sites-available/docs.bolayetu.com.conf /etc/nginx/sites-enabled/docs.bolayetu.com.conf
ln -sf /etc/nginx/sites-available/yetustream.bolayetu.com.conf /etc/nginx/sites-enabled/yetustream.bolayetu.com.conf

# 5. Validar e recarregar Nginx
echo "▶ [4/4] A validar e recarregar Nginx..."
nginx -t
systemctl reload nginx

echo "=================================================================="
echo "✅ DEPLOY CONCLUÍDO COM SUCESSO!"
echo "   📖 Documentação: https://docs.bolayetu.com"
echo "   🌐 Landing Page: https://yetustream.bolayetu.com"
echo "   ⚡ Instalador:   curl -fsSL https://yetustream.bolayetu.com/install.sh | bash"
echo "=================================================================="
