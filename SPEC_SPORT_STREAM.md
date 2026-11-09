# Technical Specification & Implementation Plan: SportStream Live (Engine + WordPress Plugin MVP)

## 1. System Overview & Objective
You are tasked with implementing the MVP of **SportStream Live**, a scalable live-streaming solution for sports events (similar to WpStream / VideoWhisper). 
The architecture strictly separates the **Media Streaming Engine** (Dockerized MediaMTX) from the **Control Plane** (WordPress Plugin initially, extensible to external APIs later).

Your goal is to generate the complete file tree, configuration files, and source code for both components so the system can run immediately out-of-the-box.

---

## 2. Target Directory Structure
Create the following project structure in the workspace:

```text
sport-stream-live/
├── media-engine/
│   ├── docker-compose.yml
│   ├── mediamtx.yml
│   ├── .env.example
│   └── recordings/               # Directory for VOD .mp4 recordings
└── wp-plugin/
    └── sport-stream-live/
        ├── sport-stream-live.php # Main plugin bootstrap
        ├── includes/
        │   ├── class-ssl-cpt.php      # Custom Post Type 'sport_event' & Meta Boxes
        │   ├── class-ssl-settings.php # Admin Settings Page (Server URLs & Secrets)
        │   ├── class-ssl-api.php      # WP REST API Webhook for MediaMTX Auth
        │   └── class-ssl-shortcode.php# Frontend Player & WebRTC Broadcaster UI
        └── assets/
            ├── css/
            │   └── style.css
            └── js/
                └── player.js

```

---

## 3. Component 1: Media Streaming Engine (`media-engine/`)

### 3.1. `docker-compose.yml`

Configure the `bluenviron/mediamtx:latest-ffmpeg` image:

* Container name: `sport_stream_engine`
* Restart policy: `unless-stopped`
* Exposed ports:
* `1935:1935` (RTMP Ingest - OBS Studio)
* `8888:8888` (HLS / Low-Latency HLS Output)
* `8889:8889` (WebRTC WHIP/WHEP - Browser Broadcast & Playback)
* `8189:8189/udp` (WebRTC ICE/UDP)
* `9997:9997` (Control API)


* Volumes:
* `./mediamtx.yml:/mediamtx.yml:ro`
* `./recordings:/recordings`


* Enable `extra_hosts: ["host.docker.internal:host-gateway"]` so the container can communicate with a local WordPress instance during development.

### 3.2. `mediamtx.yml`

Configure MediaMTX with the following specifications:

1. **Authentication (`authMethod: http`)**:
* Configure `authHTTPAddress` pointing to the WordPress REST API endpoint: `http://host.docker.internal/wp-json/sportstream/v1/auth` (add comments explaining how to change this to the production domain).
* Exclude internal API queries if needed, or handle `publish` and `read` actions via the webhook.
* Also include a commented-out `authMethod: internal` fallback block in `mediamtx.yml` for standalone testing without WordPress.


2. **Protocols**:
* Enable `rtmp` on `:1935`.
* Enable `webrtc` on `:8889`, `webrtcAllowOrigin: '*'`, `webrtcLocalUDPAddress: :8189`.
* Enable `hls` on `:8888`, `hlsAllowOrigin: '*'`, `hlsVariant: lowLatency`, `hlsSegmentCount: 7`, `hlsSegmentDuration: 1s`, `hlsPartDuration: 200ms`.


3. **Paths**:
* Under `paths: all_others:`, set `record: no` by default (with comments to enable MP4 recording to `/recordings/%path/%Y-%m-%d_%H-%M-%S-%f`).



---

## 4. Component 2: WordPress Plugin (`wp-plugin/sport-stream-live/`)

Write clean, secure, object-oriented PHP 8.0+ code following WordPress Coding Standards. Sanitize all inputs and escape all outputs.

### 4.1. Admin Settings (`includes/class-ssl-settings.php`)

Create a settings page under **Settings -> SportStream Live** with the following options stored in `wp_options`:

* `ssl_rtmp_url` (Default: `rtmp://localhost:1935`)
* `ssl_hls_url` (Default: `http://localhost:8888`)
* `ssl_webrtc_url` (Default: `http://localhost:8889`)
* `ssl_webhook_secret` (Auto-generated UUID/token on plugin activation to secure communication if needed)

### 4.2. Custom Post Type & Meta Boxes (`includes/class-ssl-cpt.php`)

Register a Custom Post Type named `sport_event` ("Eventos Desportivos"):

* **Auto-generated Meta Fields on Post Save**:
* `_ssl_channel_slug`: A unique URL-safe identifier for the match (e.g., `match_104_a8f9`).
* `_ssl_stream_key`: A cryptographically secure 32-character secret token generated via `wp_generate_password(32, false)`.


* **Additional Meta Fields (Editable in Metabox)**:
* `_ssl_event_status`: Select (`scheduled`, `live`, `ended`).
* `_ssl_access_type`: Select (`public`, `logged_in`).
* `_ssl_team_home`: Text (e.g., "Equipa Casa").
* `_ssl_team_away`: Text (e.g., "Equipa Visitante").
* `_ssl_score_home`: Number (Default `0`).
* `_ssl_score_away`: Number (Default `0`).


* **Broadcaster Instructions Metabox (Read-Only UI in WP Admin)**:
Display clear copy-paste boxes for the producer/broadcaster:
1. **OBS Studio (RTMP) Server**: Value of `ssl_rtmp_url`
2. **OBS Stream Key**: `{_ssl_channel_slug}?key={_ssl_stream_key}`
3. **Browser WebRTC Publish URL**: `{ssl_webrtc_url}/{_ssl_channel_slug}/publish?key={_ssl_stream_key}`
4. **Frontend Shortcode**: `[sport_stream id="{post_id}"]`



### 4.3. REST API Authentication Webhook (`includes/class-ssl-api.php`)

Register two REST routes under the namespace `sportstream/v1`:

1. **`POST /wp-json/sportstream/v1/auth` (MediaMTX Webhook)**:
MediaMTX sends a JSON payload on every connection attempt:
```json
{
  "user": "",
  "password": "",
  "ip": "...",
  "action": "publish|read",
  "path": "match_104_a8f9",
  "protocol": "rtmp|webrtc|hls",
  "id": "...",
  "query": "key=SECRET_STREAM_KEY"
}

```


**Validation Logic**:
* If `action === 'publish'`:
* Parse `query` string to extract `key` (or check `password` if sent via Basic Auth).
* Query `sport_event` posts where `_ssl_channel_slug === path`.
* Verify that `_ssl_stream_key` matches `key` AND `_ssl_event_status !== 'ended'`.
* If valid, automatically update `_ssl_event_status` to `live` and return HTTP `200 OK`.
* Otherwise, return HTTP `401 Unauthorized`.


* If `action === 'read'`:
* Allow playback by returning HTTP `200 OK` if the event exists (or validate playback token if implemented).




2. **`GET /wp-json/sportstream/v1/score/(?P<id>\d+)` (Live Score Polling Endpoint)**:
* Returns JSON with `team_home`, `team_away`, `score_home`, `score_away`, and `status` so the frontend video player overlay updates the scoreboard dynamically without refreshing the page.



### 4.4. Frontend Shortcode & Player (`includes/class-ssl-shortcode.php`, `assets/`)

Implement the shortcode `[sport_stream id="X"]`:

* Check `_ssl_access_type`: if set to `logged_in` and `!is_user_logged_in()`, render a clean "Faça login para assistir a esta transmissão ao vivo" message instead of the player.
* Otherwise, enqueue `hls.js` (via CDN `https://cdn.jsdelivr.net/npm/hls.js@latest`), `assets/js/player.js`, and `assets/css/style.css`.
* Render a responsive 16:9 dark-themed video container featuring:
* A `<video id="ssl-video-{id}" controls autoplay muted playsinline>` element.
* A sleek top-left **Live Scoreboard Overlay** displaying: `[LIVE BADGE] Team Home 0 - 0 Team Away`.
* Initialize `Hls.js` in `player.js` with `lowLatencyMode: true` pointing to `{ssl_hls_url}/{_ssl_channel_slug}/index.m3u8` (with native fallback for iOS Safari).
* Include a lightweight JS polling interval (every 10 seconds) hitting `/wp-json/sportstream/v1/score/{id}` to update the scoreboard overlay and event status in real time.



---

## 5. Execution Steps for the Agent

1. Create the directory structure and all files inside `media-engine/`.
2. Create the complete WordPress plugin inside `wp-plugin/sport-stream-live/`.
3. Generate a `README.md` in the root folder explaining:
* How to start the Docker container (`docker compose up -d`).
* How to install/activate the plugin in WordPress.
* How to run a full end-to-end test using OBS Studio or Browser WebRTC.



```

---

### Dica Rápida para quando o Antigravity terminar:
1. Se estiveres a rodar o WordPress localmente (ex: via Docker, Laragon ou XAMPP) na mesma máquina do MediaMTX, o `host.docker.internal` que incluí na especificação já vai permitir que o contentor do MediaMTX valide a chave diretamente no teu WordPress local.
2. Caso queiras testar o vídeo **antes** mesmo de ativar o plugin no WordPress, pedi no documento para o Antigravity deixar o bloco `authMethod: internal` comentado no `mediamtx.yml` — assim podes alternar com um clique se quiseres isolar testes de rede.

<ElicitationsGroup message="Próximos passos para evoluir a plataforma:">
  <Elicitation label="Adicionar integração Pay-Per-View com WooCommerce" query="Gera uma especificação complementar para o Antigravity integrar o plugin SportStream Live com o WooCommerce, permitindo vender bilhetes digitais (Pay-Per-View) para cada jogo."/>
  <Elicitation label="Configurar Nginx + Cloudflare para produção na VPS" query="Como configuro o Nginx como Reverse Proxy com SSL e a Cloudflare CDN na minha VPS para proteger e escalar as portas 8888 (HLS) e 8889 (WebRTC) do MediaMTX?"/>
  <Elicitation label="Criar painel de operador de placar e cronómetro ao vivo" query="Cria uma especificação para adicionar um ecrã de 'Operador de Jogo' no WordPress onde uma pessoa no estádio possa clicar em botões rápidos (+1 Golo/Ponto, Iniciar 1ª Parte, Intervalo) pelo telemóvel."/>
</ElicitationsGroup>

```