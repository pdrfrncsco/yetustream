# YetuStream PRO — CodeCanyon Listing Copy & Submission Kit

Utilize este conteúdo oficial para preencher a ficha de submissão do produto no **CodeCanyon.net (Envato Market)**.

---

## 1. Dados Básicos do Item (Item Details)

* **Item Name / Title:**  
  `YetuStream PRO — Live Sports Streaming Platform for WordPress & WooCommerce PPV`
* **Short Tagline:**  
  *Low-latency HLS sports streaming with live scoreboards, synced match clock, goal notifications, mobile operator console, and WooCommerce Pay-Per-View ticketing.*
* **Category:**  
  `WordPress` > `Media` ou `Video`
* **Tags (15 Tags Máximas):**  
  `live streaming`, `sports streaming`, `football live`, `hls player`, `low latency`, `mediamtx`, `scoreboard`, `woocommerce ppv`, `pay per view`, `obs studio`, `vmix`, `rtmp`, `webrtc`, `sports scoreboard`, `match clock`
* **Suggested Regular Price:**  
  `$49` (Preço de lançamento; avaliar `$69` após as primeiras 20 vendas)
* **Suggested Extended Price:**  
  `$199`

---

## 2. Descrição Completa do Produto (HTML Formatted for CodeCanyon)

Copie e cole o código HTML abaixo na caixa **Description** do formulário do CodeCanyon:

```html
<!-- Insert your hosted 750x380 inline preview banner <img> tag here before submitting -->

<h3>🏆 Live Sports Streaming for WordPress Without Overloading Your Web Host</h3>

<p>
  <strong>YetuStream PRO</strong> is built for football clubs, regional sports federations, news outlets, tournament organizers, and live event broadcasters.
</p>

<p>
  Instead of pushing heavy video streams through PHP on your WordPress host, YetuStream separates the site from the video server: your Ubuntu or Debian VPS runs MediaMTX and Nginx in Docker to ingest RTMP/WebRTC feeds and deliver HLS segments, while WordPress manages match fixtures, live scoreboards, synchronized clocks, match timelines, and WooCommerce Pay-Per-View tickets.
</p>

<hr />

<h3>⚡ Key Features</h3>

<ul>
  <li><strong>5 Scoreboard Styles &amp; Layout Controls (v1.5.0):</strong> Choose from Glassmorphism, TV Broadcast, Minimal Clean, Digital LED, and Ticker Bar, with 5 screen positions, 3 sizes, and per-element toggles.</li>
  <li><strong>Viewer Scoreboard Toggle:</strong> Viewers can hide or show the scoreboard overlay directly from the player control bar (saved in <code>localStorage</code>).</li>
  <li><strong>Pre-Live Promo Video Spot:</strong> Loop an MP4 teaser from your WordPress Media Library before kickoff and switch cleanly into the live HLS stream when OBS connects—no page reload needed.</li>
  <li><strong>Theater Mode (Keeps Overlays Visible on iOS):</strong> Expands the player cleanly inside the viewport on iPhone Safari and Android so the scoreboard and goal notifications remain visible.</li>
  <li><strong>Station Watermark &amp; Sponsor Banners:</strong> Add your channel logo watermark to a corner and display clickable sponsor graphics with optional auto-hide timers.</li>
  <li><strong>Club Crests &amp; Team Logos:</strong> Upload home and away team badges from the WordPress Media Library to display inside the scoreboard and match grid.</li>
  <li><strong>Floating Unmute Button:</strong> One-tap unmute control to pair cleanly with browser muted-autoplay rules.</li>
  <li><strong>OBS Studio / vMix Browser Source HUD Overlay (100% Transparent):</strong> Dedicated Browser Source URL (1920x1080) with a transparent background that burns the live scoreboard, match clock, and automated goal celebration toasts directly into your camera feed—zero delay and no green screen needed.</li>
  <li><strong>Team Lineups &amp; Squad Rosters ([yetustream_lineups]):</strong> Input official starting lineups and substitutes per team in the WordPress admin or mobile operator console, rendering responsive 2-column squad cards on the frontend.</li>
  <li><strong>Live Match Statistics ([yetustream_stats]):</strong> Real-time comparative stat bars for Possession %, Total Shots, Shots on Target, Corner Kicks, and Fouls Committed.</li>
  <li><strong>Real-Time Live Viewer Counter &amp; Hybrid Engine (v1.8.0):</strong> Ultra-accurate live viewer detection combining MediaMTX active playback sessions with sliding-window browser heartbeats. Features pulsing emerald status indicator, mobile operator console audience badge, minimum viewer display threshold, and configurable social proof multipliers.</li>
  <li><strong>Professional Matches Grid &amp; Fixtures Engine (v1.9.0):</strong> Tri-state chronological sorting (LIVE &rarr; upcoming day matches from first to last &rarr; results), contextual day grouping headers ("Today", "Tomorrow", "Yesterday"), tab counters with animated indicators, and broadcaster-grade friendly wait screen with live signal wave animations, official crests, and instant retry recovery.</li>
  <li><strong>Matches Grid Shortcode [yetustream_matches]:</strong> Filterable grid of upcoming, live, and finished fixtures ("All Matches", "🔴 Live", "📅 Upcoming", "🏁 Results").</li>
  <li><strong>Match Timeline [yetustream_timeline] &amp; Standalone Scoreboard:</strong> Live play-by-play feed that polls for new incidents without a page reload, plus a scoreboard-only card for live blogs.</li>
  <li><strong>WooCommerce Pay-Per-View &amp; Season Passes:</strong> Gate individual matches behind single tickets or tournament passes protected by HMAC playback tokens.</li>
  <li><strong>SportsPress Sync:</strong> Pull teams, logos, and fixture dates from an existing SportsPress installation in one click.</li>
  <li><strong>Low-Latency HLS (LL-HLS):</strong> Tuned HLS delivery via MediaMTX and <code>hls.js</code> with Safari/iOS native HLS fallback.</li>
  <li><strong>1-Command VPS Installer:</strong> Run <code>curl -fsSL https://yetustream.bolayetu.com/install.sh | bash</code> on a fresh Ubuntu or Debian VPS to set up Docker, MediaMTX, Nginx, and Let's Encrypt SSL.</li>
  <li><strong>3-Step Setup Wizard:</strong> Configure server URLs, sport defaults, and branding in WordPress, with a built-in latency and connectivity check.</li>
  <li><strong>Goal &amp; Card Notifications:</strong> Animated banner overlays appear inside the player whenever a goal, yellow card, red card, or substitution is logged.</li>
  <li><strong>Mobile Operator Console:</strong> Stadium staff can update scores, stoppages, match periods, sets, and incidents from any phone or tablet using a passwordless token link—no WordPress login required.</li>
  <li><strong>5 Multi-Sport Presets:</strong> Built-in layouts and actions for Football (90 min), Basketball (4 quarters + 1/2/3 pts), Futsal (20 min halves), Handball, and Volleyball (sets tracking).</li>
  <li><strong>Automated VoD Pipeline &amp; Replays (v1.7.0):</strong> Zero-corruption Fragmented MP4 (fMP4) recording at the Media Plane with automatic webhook linking, 10-minute disconnect grace period, dynamic live-to-VoD player transition, multi-quality presets (1080p/720p/480p), and Cloudflare R2 / AWS S3 cloud offloading readiness.</li>
  <li><strong>VoD Replay Gallery [yetustream_vod_gallery]:</strong> On-demand match replay archive grid with formatted duration badges (<code>HH:MM:SS</code>), seek/scrub timeline support via HTTP 206 Byte Ranges, and Pay-Per-View access control.</li>
  <li><strong>OBS Studio &amp; vMix Ready:</strong> Stream over RTMP (port 1935) or WebRTC/WHIP from desktop encoders or mobile cameras.</li>
  <li><strong>Encoder Wait Screen:</strong> Displays an animated waiting screen and auto-reconnects when the encoder is offline or restarting.</li>
  <li><strong>Cloudflare Real-IP Support:</strong> Nginx config handles proxied WordPress auth webhooks reliably while keeping ingest/streaming subdomains on DNS Only.</li>
</ul>

<hr />

<h3>🏛️ Decoupled vs. Single-Server PHP Streaming</h3>

<table width="100%" cellpadding="8" cellspacing="0" border="1" style="border-collapse: collapse; border-color: #e2e8f0;">
  <thead style="background: #f8fafc;">
    <tr>
      <th>Area</th>
      <th>Single-Server WordPress Video Plugins</th>
      <th>YetuStream PRO (Decoupled)</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>Video Engine</strong></td>
      <td>Runs inside PHP / WordPress (heavy CPU and RAM use)</td>
      <td><strong>MediaMTX + Nginx in Docker on your VPS</strong></td>
    </tr>
    <tr>
      <td><strong>Infrastructure Cost</strong></td>
      <td>Often needs costly dedicated hosting</td>
      <td><strong>WordPress on shared hosting + a $5/mo VPS (Hetzner, DO, Linode)</strong></td>
    </tr>
    <tr>
      <td><strong>Latency</strong></td>
      <td>25 to 60 seconds with standard buffered HLS</td>
      <td><strong>Low-Latency HLS + optional WebRTC</strong></td>
    </tr>
    <tr>
      <td><strong>Streaming Costs</strong></td>
      <td>SaaS per-minute or per-viewer usage fees</td>
      <td><strong>Self-hosted with no per-minute video billing</strong></td>
    </tr>
    <tr>
      <td><strong>Live Score Overlay</strong></td>
      <td>Static text or separate third-party embed</td>
      <td><strong>Built-in HTML5 scoreboard + mobile operator console</strong></td>
    </tr>
    <tr>
      <td><strong>Pay-Per-View</strong></td>
      <td>Locked to provider's built-in checkout</td>
      <td><strong>Native WooCommerce (use any local or global gateway)</strong></td>
    </tr>
  </tbody>
</table>

<hr />

<h3>📦 What's Inside the Package</h3>
<ol>
  <li><strong>yetustream.zip:</strong> The installable WordPress plugin.</li>
  <li><strong>VPS-Media-Engine/:</strong> Docker Compose, Nginx reverse proxy templates, and MediaMTX configuration files.</li>
  <li><strong>install.sh:</strong> Automated VPS installation script.</li>
  <li><strong>Documentation/:</strong> Interactive HTML documentation covering DNS, Cloudflare, OBS settings, shortcodes, and troubleshooting.</li>
  <li><strong>Licensing/:</strong> Envato Market license files.</li>
</ol>

<hr />

<h3>💻 System Requirements</h3>
<ul>
  <li><strong>WordPress Site:</strong> WordPress 5.8+ on PHP 7.4 - 8.3 (with cURL, OpenSSL, and JSON enabled).</li>
  <li><strong>Streaming VPS:</strong> Clean Ubuntu 20.04/22.04/24.04 or Debian 11/12 VPS with 1 vCPU, 2 GB RAM, and ports 80, 443, and 1935 open.</li>
  <li><strong>Broadcasting Software:</strong> OBS Studio, vMix, Wirecast, or any RTMP hardware encoder.</li>
</ul>

<hr />

<p align="center">
  <strong>Questions before buying? Reach out via our website or documentation.</strong><br />
  <a href="https://yetustream.bolayetu.com" target="_blank">🌐 Official Website</a> &nbsp;|&nbsp;
  <a href="https://docs.bolayetu.com" target="_blank">📖 Documentation</a>
</p>
```

---

## 3. Especificações dos Ficheiros Gráficos (Assets)

Para aprovação na Envato Market, é necessário preparar os ficheiros gráficos com os seguintes tamanhos exatos:

1. **Thumbnail (Obrigatório):**
   * **Dimensões:** `80 x 80 px`
   * **Formato:** PNG ou JPG
   * **Conteúdo:** Ícone do YetuStream (Antena parabólica estilizada ou 'Y' desportivo sobre fundo escuro `#0f172a` com azul `#0284c7`).
2. **Main Preview (Obrigatório):**
   * **Dimensões:** `590 x 300 px`
   * **Formato:** PNG ou JPG (sem transparência)
   * **Conteúdo:** Título "YetuStream PRO", mockups do player com o placar ao vivo, crachá "Low-Latency HLS", "WooCommerce Pay-Per-View" e "OBS Ready".
3. **Screenshots / Inline Presentation (Recomendado):**
   * **Dimensões:** `750 px` de largura (altura variável, recomendada `1200 - 3000 px`).
   * **Conteúdo:** Infográfico visual completo detalhando o assistente de instalação, o painel do operador, a tela do player e os relatórios.
