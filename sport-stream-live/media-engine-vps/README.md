# 📡 YetuStream — Media Engine (VPS de Produção)

Este diretório contém a infraestrutura completa do **Media Plane** do YetuStream para correr na sua VPS dedicada (Hetzner, DigitalOcean, Contabo, Linode, AWS Lightsail, etc.) com **Docker**, **MediaMTX**, **Nginx Reverso** e **SSL Let's Encrypt**.

---

## 🎯 Por que a VPS é necessária se o WordPress está em Hospedagem Partilhada?

| Componente | Onde Roda? | O que Faz? | Porquê? |
| :--- | :--- | :--- | :--- |
| **YetuStream Plugin** | **Hospedagem Partilhada** (cPanel / Hostinger) | Gere jogos, placar, cronómetro, bilhetes Pay-Per-View e autoriza streams. | É PHP/MySQL padrão. Não consome CPU pesada nem exige portas especiais. |
| **Media Engine** | **VPS Dedicada** (Ubuntu 22.04 / 24.04) | Recebe o vídeo pesado via RTMP (1935) e entrega HLS/WebRTC em HTTPS. | Hospedagem partilhada bloqueia Docker, portas de streaming e processos longos. |

A comunicação é 100% segura e desacoplada: o MediaMTX na VPS consulta o seu WordPress por Webhook HTTPS a cada nova transmissão.

---

## 🚀 Guia Rápido de Instalação na VPS (5 Minutos)

### Passo 1: Apontar o Subdomínio no seu DNS
No painel do seu domínio (cPanel, Cloudflare, Namecheap, etc.), crie um registo DNS do tipo **A**:
- **Tipo:** `A`
- **Nome:** `live` (resultando em `live.seusite.com`)
- **Destino / IP:** O endereço IP público da sua VPS
- **TTL:** Automático ou 300s

*(Se utilizar o Cloudflare, certifique-se de deixar a nuvem em modo "DNS Only / Cinzenta" para permitir a passagem direta do tráfego RTMP na porta 1935).*

---

### Passo 2: Copiar os Ficheiros para a VPS
No seu computador ou via SSH na VPS, clone ou copie esta pasta `vps-media-engine` para a VPS:

```bash
# Na sua máquina local (PowerShell):
scp -r c:\ndeascloud\kiandastream\vps-media-engine root@IP_DA_SUA_VPS:/opt/yetustream-media
```
Ou crie o diretório diretamente na VPS:
```bash
ssh root@IP_DA_SUA_VPS
mkdir -p /opt/yetustream-media
```

---

### Passo 3: Executar o Assistente Automático de Instalação
Na VPS, entre no diretório e execute o script:

```bash
cd /opt/yetustream-media
chmod +x setup-vps.sh test-stream.sh
sudo ./setup-vps.sh
```

O assistente irá solicitar 3 informações:
1. **Subdomínio:** `live.seusite.com`
2. **URL do Webhook do WordPress:** `https://seusite.com/wp-json/yetustream/v1/auth`
3. **Email para SSL:** `seu-email@dominio.com`

O script automaticamente:
- ✅ Atualiza o sistema e instala Docker e Nginx.
- ✅ Configura o Firewall UFW abrindo as portas `22`, `80`, `443`, `1935` e `8189/udp`.
- ✅ Emite certificado SSL oficial Let's Encrypt com renovação automática.
- ✅ Configura o proxy reverso Nginx com cache inteligente (manifestos `.m3u8` sem cache, chunks `.m4s` com cache rápido e buffering desativado para baixa latência).
- ✅ Inicia o contentor do MediaMTX em Docker.

---

### Passo 4: Configurar o WordPress
No painel de administração do seu WordPress na hospedagem partilhada:
1. Vá a **YetuStream > Definições**.
2. Preencha os campos com os dados da sua VPS:
   - **URL de Ingestão RTMP:** `rtmp://live.seusite.com:1935`
   - **URL de Saída HLS / LL-HLS:** `https://live.seusite.com/hls`
   - **URL WebRTC (WHEP / WHIP):** `https://live.seusite.com/webrtc`
3. Clique em **Guardar Definições**.

---

## 🧪 Testar a Transmissão

### Teste Rápido sem OBS Studio (Direto na VPS):
Para simular uma câmara ao vivo transmitindo com FFmpeg:
```bash
./test-stream.sh <SLUG_DO_CANAL> <STREAM_KEY>
# Exemplo:
./test-stream.sh jogo_demo_123 minha_chave_secreta_456
```

### Transmissão Real com OBS Studio:
1. No WordPress, abra o jogo em **YetuStream > Eventos Desportivos**.
2. No metabox **Dados de Transmissão para o Operador**:
   - Copie o **Servidor:** `rtmp://live.seusite.com:1935`
   - Copie a **Chave de Transmissão:** `jogo_xyz?key=sua_chave`
3. No **OBS Studio**:
   - Vá a `Definições > Transmissão`.
   - Serviço: `Personalizado...`
   - Servidor: `rtmp://live.seusite.com:1935`
   - Chave de Transmissão: `jogo_xyz?key=sua_chave`
4. Clique em **Iniciar Transmissão**.
5. Abra a página do jogo no seu site WordPress — o player começará a tocar automaticamente em Low-Latency HLS com placar e cronómetro ao vivo!

---

## 🛠️ Comandos de Manutenção

- **Ver logs de transmissão em direto:**
  ```bash
  docker compose logs -f media_engine
  ```
- **Reiniciar o Media Engine:**
  ```bash
  docker compose restart
  ```
- **Parar o serviço:**
  ```bash
  docker compose down
  ```
