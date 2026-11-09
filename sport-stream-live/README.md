# KyandaStream Live (SportStream MVP)

Plataforma de transmissão desportiva ao vivo de alta performance com baixa latência para WordPress, desenhada com separação estrita entre o **Plano de Controlo (WordPress)** e o **Plano de Media (MediaMTX em Docker)**.

---

## 🏗️ 1. Arquitetura do Sistema

```text
               +-------------------------------------------+
               |             Ingestão de Vídeo             |
               |  - OBS Studio / vMix (RTMP :1935)         |
               |  - Navegador / Mobile (WebRTC WHIP :8889) |
               +---------------------+---------------------+
                                     |
                                     v
+------------------------------------+------------------------------------+
|               Media Plane (Docker — MediaMTX v1.9+)                     |
|  - Ingestão RTMP: :1935                                                 |
|  - LL-HLS (Low-Latency HLS): :8888                                      |
|  - WebRTC (WHIP / WHEP): :8889 (UDP :8189)                              |
|  - Webhook de Autenticação HTTP -> WordPress                            |
+------------------------------------+------------------------------------+
                                     | Webhook POST /auth
                                     v
+------------------------------------+------------------------------------+
|            Control Plane (WordPress + Plugin SportStream)               |
|  - CPT `sport_event` com gestão de placar em tempo real                 |
|  - Validação criptográfica de stream keys com hash_equals()             |
|  - Integração Pay-Per-View nativa com WooCommerce                       |
|  - Polling REST dinâmico de placar (/wp-json/sportstream/v1/score/{id}) |
+------------------------------------+------------------------------------+
                                     |
                                     v
+------------------------------------+------------------------------------+
|                Frontend Player & Scoreboard Overlay                     |
|  - Player Low-Latency hls.js + Fallback nativo Safari/iOS               |
|  - Scoreboard translúcido Glassmorphism com crachá AO VIVO pulsante     |
|  - Auto-reconexão inteligente quando a transmissão inicia no OBS        |
+-------------------------------------------------------------------------+
```

---

## 🚀 2. Iniciar o Ambiente de Desenvolvimento Completo (All-in-One)

Podes subir toda a infraestrutura (WordPress + MariaDB + MediaMTX + WP-CLI) num único comando:

```powershell
cd sport-stream-live
# Executar o script de auto-instalação e configuração rápida:
.\init-dev.ps1
```

*(Em Linux/macOS: `./init-dev.sh` ou simplesmente `docker compose up -d`).*

O script executa automaticamente:
1. Sobe os contentores em rede bridge isolada (`kyanda_stream_network`).
2. Instala o WordPress e configura Permalinks para suporte à REST API (`/%postname%/`).
3. Ativa o plugin **KyandaStream Live** montado em modo de desenvolvimento com hot-reload.
4. Cria um jogo de teste: **Petro de Luanda vs 1º de Agosto** com a chave `kyanda_secreta_teste_123`.

### 🌐 Acessos Rápidos do Ambiente Dev:
- **Painel WordPress:** `http://localhost:8000/wp-admin` *(Utilizador: `admin` | Palavra-passe: `admin`)*
- **Página do Jogo ao Vivo:** `http://localhost:8000/live/petro-de-luanda-vs-1o-de-agosto/`
- **Player HLS Direto:** `http://localhost:8888/petro_vs_agosto`
- **WebRTC Direto:** `http://localhost:8889/petro_vs_agosto`

---

## 📦 3. Iniciar Apenas o Media Engine Standalone (Sem WordPress)

Se pretenderes correr apenas o motor de media isolado:

```bash
cd sport-stream-live/media-engine
docker compose up -d
```

Verifica o estado e logs do contentor:
```bash
docker compose ps
docker compose logs -f sport_stream_engine
```

### Portas Mapeadas:
- `1935`: Ingestão RTMP (OBS Studio, câmaras, codificadores)
- `8888`: Distribuição Low-Latency HLS (consumido pelo player web)
- `8889`: WebRTC WHIP (ingestão pelo browser) e WHEP (reprodução ultra rápida)
- `8189/udp`: WebRTC ICE UDP
- `9997`: API de Controlo do MediaMTX

---

## 🔌 3. Instalar e Ativar o Plugin WordPress

1. Copia a pasta `sport-stream-live/wp-plugin/sport-stream-live/` para a diretoria de plugins do teu WordPress:
   ```text
   wp-content/plugins/sport-stream-live/
   ```
2. Acede ao painel **Plugins -> Plugins Instalados** no WordPress e ativa o **KyandaStream Live (SportStream)**.
3. Acede a **Definições -> KyandaStream Live** para verificar ou ajustar:
   - **URL RTMP:** `rtmp://localhost:1935` (ou o IP/domínio da VPS)
   - **URL HLS:** `http://localhost:8888` (ou subdomínio com HTTPS)
   - **URL WebRTC:** `http://localhost:8889`

---

## ⚽ 4. Criar um Jogo e Transmitir

1. No WordPress, clica em **SportStream -> Criar Novo Jogo / Evento**.
2. Preenche os dados da partida:
   - **Título:** ex: `Petro de Luanda vs 1º de Agosto`
   - **Equipa Casa:** `Petro de Luanda`
   - **Equipa Visitante:** `1º de Agosto`
   - **Tipo de Acesso:**
     - `Público`: Qualquer visitante assiste.
     - `Utilizadores Registados`: Requer login.
     - `Pay-Per-View (WooCommerce)`: Bloqueia o player e apresenta o Paywall Card até à compra do produto/bilhete.
3. Clica em **Publicar**.

### Como configurar no OBS Studio:
Na metabox **Dados de Transmissão para o Operador**, copia as credenciais:
- **Serviço:** Personalizado
- **Servidor:** `rtmp://localhost:1935` (ou IP da máquina)
- **Chave de Transmissão:** `jogo_XYZ?key=CHAVE_SECRETA_32_CHARS`
- Clica em **Iniciar Transmissão** no OBS. O MediaMTX validará a chave com o WordPress e atualizará o jogo para `AO VIVO` automaticamente!

---

## 🧪 5. Simular e Testar o Webhook via cURL

Podes testar o webhook de autorização diretamente no terminal:

### Teste de Autenticação Válida (HTTP 200 OK):
```bash
curl -i -X POST http://localhost:8000/wp-json/sportstream/v1/auth \
  -H "Content-Type: application/json" \
  -d '{
    "action": "publish",
    "path": "SEU_CHANNEL_SLUG",
    "query": "key=SUA_CHAVE_STREAM_32_CHARS"
  }'
```

### Teste de Autenticação Rejeitada (HTTP 401 Unauthorized):
```bash
curl -i -X POST http://localhost:8000/wp-json/sportstream/v1/auth \
  -H "Content-Type: application/json" \
  -d '{
    "action": "publish",
    "path": "SEU_CHANNEL_SLUG",
    "query": "key=CHAVE_ERRADA"
  }'
```

---

## 💻 6. Exibir o Player no Frontend

### Opção A: Shortcode
Insere em qualquer página, post ou construtor (Elementor / Gutenberg):
```text
[sportstream_player id="123"]
```
*(Também suporta o alias `[sport_stream id="123"]`).*

### Opção B: Página Dedicada do Evento
Visita o URL direto gerado pelo CPT:
```text
https://seusite.com/live/nome-do-jogo/
```
Renderiza automaticamente o template `templates/single-sport_event.php` com o player, overlay do placar e ficha técnica.
