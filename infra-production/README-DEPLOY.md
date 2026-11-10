# Guia de Deploy em Produção (`bolayetu.com`)

Este guia descreve os passos exatos para colocar em produção no servidor VPS (Nginx Nativo) os domínios:
- **Documentação:** `https://docs.bolayetu.com`
- **Landing Page & Instalador:** `https://yetustream.bolayetu.com` (`https://yetustream.bolayetu.com/install.sh`)

---

## 1. Registos DNS (Cloudflare)

No painel de DNS do domínio **`bolayetu.com`**:

| Tipo | Nome | Conteúdo (IP VPS) | Proxy Cloudflare | Observações |
| :--- | :--- | :--- | :--- | :--- |
| `A` | `docs` | `<IP_DA_VPS>` | ☁️ **Proxied (Laranja)** ou Cinza | Documentação estática |
| `A` | `yetustream` | `<IP_DA_VPS>` | ☁️ **Proxied (Laranja)** | Landing Page + `/install.sh` |
| `A` | `live` | `<IP_VPS_MEDIA>` | ⚫ **DNS Only (Cinzento)** | Obrigatório para LL-HLS / WebRTC |
| `A` | `stream` | `<IP_VPS_MEDIA>` | ⚫ **DNS Only (Cinzento)** | Obrigatório para RTMP porta 1935 |

> [!IMPORTANT]
> **Regra WAF Cloudflare Obrigatória para `/install.sh`:**  
> Se `yetustream.bolayetu.com` estiver atrás da Nuvem Laranja da Cloudflare, o **Bot Fight Mode** ou desafios de segurança podem bloquear o cliente `curl` (devolvendo HTML em vez do script).
> 1. No painel Cloudflare de `bolayetu.com`, aceda a **Security > WAF > Custom Rules > Create rule**.
> 2. Regra: `Hostname equals yetustream.bolayetu.com` **AND** `URI Path equals /install.sh` (ou `URI Full contains /install.sh`).
> 3. Ação: **Skip** (marcar: *All remaining custom rules*, *Security Level*, *Browser Integrity Check*, *Super Bot Fight Mode* se aplicável).
> 4. Em **Caching > Cache Rules**, crie uma regra para `URI Path equals /install.sh` com **Bypass cache**, garantindo que alterações no instalador entram imediatamente em vigor.

---

## 2. Deploy Automático na VPS

No servidor Ubuntu/Debian onde corre o Nginx nativo (com este repositório clonado ou copiado para a VPS):

```bash
cd /caminho/para/yetustream/infra-production
chmod +x deploy-production.sh
sudo bash deploy-production.sh
```

---

## 3. Comandos Manuais (Alternativa Passo-a-Passo)

Se preferir configurar manualmente na VPS:

### A. Copiar ficheiros para `/var/www`
```bash
sudo mkdir -p /var/www/docs.bolayetu.com /var/www/yetustream.bolayetu.com
sudo cp -r Documentation/* /var/www/docs.bolayetu.com/
sudo cp -r landing-page/* /var/www/yetustream.bolayetu.com/
sudo cp sport-stream-live/media-engine-vps/install.sh /var/www/yetustream.bolayetu.com/install.sh
sudo sed -i 's/\r$//' /var/www/yetustream.bolayetu.com/install.sh
sudo chown -R www-data:www-data /var/www/docs.bolayetu.com /var/www/yetustream.bolayetu.com
```

### B. Emitir Certificados SSL (Antes de ativar blocos 443)
```bash
sudo systemctl stop nginx
sudo certbot certonly --standalone -d docs.bolayetu.com -d yetustream.bolayetu.com
sudo systemctl start nginx
```
*(Ou caso já tenha um bloco HTTP na porta 80 ativo, utilize `sudo certbot --nginx -d docs.bolayetu.com -d yetustream.bolayetu.com`).*

### C. Ativar VirtualHosts do Nginx
```bash
sudo cp infra-production/nginx/docs.bolayetu.com.conf /etc/nginx/sites-available/
sudo cp infra-production/nginx/yetustream.bolayetu.com.conf /etc/nginx/sites-available/

sudo ln -sf /etc/nginx/sites-available/docs.bolayetu.com.conf /etc/nginx/sites-enabled/
sudo ln -sf /etc/nginx/sites-available/yetustream.bolayetu.com.conf /etc/nginx/sites-enabled/

sudo nginx -t && sudo systemctl reload nginx
```

### D. Opcional: Alias no domínio raiz `bolayetu.com/install.sh`
Se desejar que `curl -fsSL https://bolayetu.com/install.sh | bash` também funcione, adicione dentro do bloco `server { ... }` do domínio principal `bolayetu.com` o snippet de [`nginx/bolayetu-root-install-snippet.conf`](nginx/bolayetu-root-install-snippet.conf):
```nginx
location = /install.sh {
    return 301 https://yetustream.bolayetu.com/install.sh;
}
```
E execute `sudo nginx -t && sudo systemctl reload nginx`.

---

## 4. Verificação Pós-Deploy

Execute a partir de qualquer terminal externo para validar a entrega:

```bash
# 1. Confirmar HTTP 200 e Content-Type: text/plain no instalador
curl -sI https://yetustream.bolayetu.com/install.sh

# 2. Confirmar que o script bash é recebido limpo (sem desafios HTML)
curl -fsSL https://yetustream.bolayetu.com/install.sh | head -n 15

# 3. Confirmar Documentação Online e Landing Page
curl -sI https://docs.bolayetu.com
curl -sI https://yetustream.bolayetu.com
```
