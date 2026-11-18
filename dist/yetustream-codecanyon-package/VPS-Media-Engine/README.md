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
- ✅ Configura a rota `/recordings/` para distribuição de ficheiros VoD em fMP4 com suporte a HTTP 206 Byte Ranges.
- ✅ Configura o proxy para a API interna de Playback do MediaMTX na porta `:9996` (`/playback/`).
- ✅ Inicia o contentor do MediaMTX em Docker com gravação automática e webhooks vinculados ao WordPress.

---

### Passo 4: Configurar o WordPress
No painel de administração do seu WordPress na hospedagem partilhada:
1. Vá a **YetuStream > Definições**.
2. Preencha os campos com os dados da sua VPS:
   - **URL de Ingestão RTMP:** `rtmp://live.seusite.com:1935`
   - **URL de Saída HLS / LL-HLS:** `https://live.seusite.com/hls`
   - **URL WebRTC (WHEP / WHIP):** `https://live.seusite.com/webrtc`
   - **URL Base de Gravações VoD:** `https://live.seusite.com/recordings`
3. Clique em **Guardar Definições**.

---

## 📼 Gravação Automática & VoD Replays

O MediaMTX grava todas as transmissões em **Fragmented MP4 (fMP4)** na pasta `/opt/yetustream-media/recordings/<canal>/`:

- **Imunidade a falhas:** Caso o OBS encerre abruptamente ou a internet caia, o ficheiro permanece 100% íntegro e reproduzível.
- **Margem de Tolerância de 10 minutos:** Se o streamer desconectar, o jogo não é finalizado de imediato, permitindo reconexões rápidas do operador.
- **Webhook Automático:** Ao concluir a gravação, o webhook `runOnRecordSegmentComplete` envia o caminho e duração para o WordPress (`/wp-json/yetustream/v1/recording-complete`), vinculando o replay ao evento e mudando o estado para `ended`.
- **Transição Dinâmica:** O player dos espectadores muda automaticamente de live HLS para a gravação VoD com barra de seek/scrub sem necessidade de atualizar a página.

---

## 👁️ Contador de Espectadores Reais (Métricas MediaMTX & Nginx)

O YetuStream Pro v1.8.0 inclui medição de audiência híbrida em tempo real combinando sessões ativas de rede no MediaMTX com heartbeats dos players dos navegadores:

1. **Proxy Reverso Nginx (`/api/metrics/`):**
   Encaminha pedidos seguros de leitura para a API interna do MediaMTX na porta `:9997`:
   ```nginx
   location ~ ^/api/metrics/(.*)$ {
       limit_except GET HEAD { deny all; }
       proxy_pass http://127.0.0.1:9997/v3/$1$is_args$args;
       proxy_http_version 1.1;
       proxy_set_header Host $host;
       proxy_set_header X-Real-IP $remote_addr;
       proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
       proxy_set_header X-Forwarded-Proto $scheme;
       add_header Access-Control-Allow-Origin * always;
       add_header Cache-Control "no-cache, no-store, must-revalidate" always;
   }
   ```

2. **Isenção de Autenticação (`authHTTPExclude`):**
   No `mediamtx.yml`, a API interna de métricas está isenta de autenticação via webhook para prevenir erros `401 Unauthorized`:
   ```yaml
   authHTTPExclude:
     - action: api
       path: ""
     - action: playback
       path: ""
   ```

3. **Como Testar as Métricas:**
   - **Local na VPS:** `curl -s http://127.0.0.1:9997/v3/paths/list`
   - **Via Nginx (Subdomínio Real):** `curl -s https://live.seusite.com/api/metrics/paths/list`
     *(Nota: Em servidores com múltiplos domínios virtuais, fazer curl para `http://127.0.0.1` sem cabeçalho Host cai no site padrão do Ubuntu e retorna 404. Teste sempre através do seu subdomínio de streaming configurado).*

---

## 🧪 Testar a Transmissão e Gravações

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

### Teste de Range Requests VoD no Nginx:
```bash
curl -I -H "Range: bytes=0-1024" https://live.seusite.com/recordings/jogo_demo_123/nome_arquivo.mp4
# Deve retornar: HTTP/2 206 Partial Content e Accept-Ranges: bytes
```

---

## 🛠️ Comandos de Manutenção e Atualização

- **Atualizar VPS existente para suporte VoD:**
  ```bash
  sudo ./update-vps.sh
  ```
- **Ver logs de transmissão e gravação em tempo real:**
  ```bash
  docker compose logs -f
  ```
- **Reiniciar o Media Engine:**
  ```bash
  docker compose restart
  ```
- **Parar o serviço:**
  ```bash
  docker compose down
  ```
