# YetuStream Live — Plataforma Profissional de Streaming Desportivo para WordPress (v1.8.0)

YetuStream é uma solução completa de transmissão de desporto ao vivo com sinal de vídeo ultra-rápido (baixa latência de 1 a 3 segundos), placar dinâmico em tempo real, painel de controlo de operador móvel (PWA), gravação automática de partidas (VoD Replay), overlay transparente para OBS Studio / vMix e monetização Pay-Per-View integrada com o WooCommerce.

---

## 🏛️ Arquitetura Desacoplada de Alta Performance

YetuStream separa estritamente o processamento pesado de vídeo da gestão do site WordPress:

```text
┌─────────────────────────────────┐           ┌───────────────────────────────────┐
│     MEDIA PLANE (VPS Docker)    │           │    CONTROL PLANE (WordPress CMS)  │
│  MediaMTX (RTMP/LL-HLS/WebRTC)  │◄─────────►│  YetuStream Plugin + REST APIs    │
│  Portas: 1935, 8888, 8889       │  Webhooks │  Chaves de Stream & Pay-Per-View  │
│  Gravação Automática (fMP4)     │  de Auth  │  Scoreboard, Cronómetro & Lineups │
└─────────────────────────────────┘           └───────────────────────────────────┘
                ▲                                               │
                │ Ingestão OBS / vMix / WHIP                    │ REST Polling (3.5s)
                │                                               ▼
┌─────────────────────────────────┐           ┌───────────────────────────────────┐
│        EMISSOR / OPERADOR       │           │        ESPETADOR (Frontend)       │
│  OBS Studio / vMix / Hardware   │           │  Player HLS.js Desportivo         │
│  Consola Mobile no Estádio      │           │  Placar, Estatísticas & Lineups   │
│  Overlay HUD Transparente       │           │  Match Center (Tema PB YetuStream)│
└─────────────────────────────────┘           └───────────────────────────────────┘
```

1. **Media Plane (VPS com Docker):** Motor MediaMTX responsável por receber fluxos RTMP ou WebRTC WHIP e distribuí-los em Low-Latency HLS (LL-HLS) e WHEP. Grava automaticamente as transmissões em formato fMP4.
2. **Control Plane (WordPress):** Gestão de eventos desportivos (`sport_event`), autenticação de streamers via webhooks HTTP REST (`/yetustream/v1/auth`), validação de bilhetes Pay-Per-View e controlo de placar minuto a minuto.
3. **Presentation Plane (Frontend):** Player desportivo desacoplado consumindo `hls.js`, mini-placar flutuante no scroll, abas de estatísticas e escalações, e overlay de ecrã para o software de transmissão.

---

## 🚀 Principais Funcionalidades

- **⚡ Baixa Latência Real:** LL-HLS (1.5s - 3s) e WebRTC WHIP/WHEP sub-segundo para broadcast direto a partir do navegador.
- **🎬 Overlay HUD Transparente para OBS Studio & vMix:** URL dedicado para Browser Source (1920x1080) com placar ao vivo, cronómetro e celebrações de golo automáticas sobre a câmara.
- **👥 Escalações de Equipas (`[yetustream_lineups]`):** Gestão de plantéis titulares e suplentes com renderização responsiva de 2 colunas.
- **📊 Estatísticas da Partida em Direto (`[yetustream_stats]`):** Barras comparativas de posse de bola, remates, cantos e faltas.
- **📼 Gravação Automática & VoD Replay:** Transições automáticas para Replay VoD após o apito final via webhook `on_record_segment_created`, com suporte a armazenamento local ou Cloud S3 / Cloudflare R2.
- **🏆 Integração SportsPress:** Associação em 1-clique a jogos do SportsPress (`sp_event`) com importação de equipas, emblemas e estádios.
- **📱 Consola Móvel de Operador (PWA):** Interface tátil rápida para o repórter ou operador de campo atualizar o placar, cartões, golos e períodos a partir de qualquer smartphone.
- **🎟️ Pay-Per-View WooCommerce:** Criação rápida de bilhete digital em 1-clique, bloqueio seguro antes da compra e acesso imediato após pagamento.
- **👁️ Motor Híbrido de Contagem de Espetadores:** Sessões TCP/UDP MediaMTX combinadas com presença de navegador (heartbeat) para contagem fiel de audiência.
- **🌐 Catálogos de Tradução 100% Cobertos:** Ficheiros `.pot`, `.po` e binários `.mo` para Português de Portugal (`pt_PT`), Português do Brasil (`pt_BR`) e mapeamento automático para dialetos (`pt_AO`, `pt_MZ`, `pt_CV`).

---

## 📁 Estrutura do Projeto

```text
yetustream/
├── yetustream/
│   ├── Documentation/                # Manual oficial de instalação em HTML (56 secções)
│   ├── sport-stream-live/
│   │   ├── media-engine-vps/         # Configurações Docker e MediaMTX do servidor de vídeo
│   │   └── wp-plugin/yetustream/     # Código fonte do plugin WordPress YetuStream
│   ├── vps-media-engine/             # Instalador automatizado para VPS Ubuntu/Debian
│   ├── build-plugin-zip.py           # Script de empacotamento oficial do plugin
│   ├── build-codecanyon-package.py   # Compilador do pacote de distribuição CodeCanyon
│   └── CODECANYON_LISTING.md         # Ficha técnica de submissão no Envato Market
└── yetustream-theme/                 # Tema WordPress PB YetuStream v1.2.0 (Match Center)
```

---

## 🛠️ Empacotamento de Distribuição

Para gerar os pacotes ZIP prontos para envio no WordPress ou CodeCanyon:

```bash
# Gerar yetustream.zip (Plugin WordPress)
python yetustream/build-plugin-zip.py

# Gerar yetustream-theme.zip (Tema WordPress)
python yetustream-theme/build-theme-zip.py

# Gerar pacote mestre para submissão Envato / CodeCanyon
python yetustream/build-codecanyon-package.py
```

Para mais detalhes, consulte a [Documentação Oficial em HTML](Documentation/index.html).
