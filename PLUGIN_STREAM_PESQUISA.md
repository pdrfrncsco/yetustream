Para construir uma solução robusta de transmissão ao vivo de eventos desportivos — que comece como um plugin WordPress mas seja facilmente extensível para outros ecossistemas (como plataformas em Django, Next.js ou apps mobile) — o segredo arquitetural é **nunca processar vídeo dentro do WordPress**.

O WordPress (ou qualquer futuro CMS/Framework) deve funcionar estritamente como **Plano de Controlo** (gestão de utilizadores, bilheteira/Pay-Per-View, criação de canais e exibição do player), enquanto uma infraestrutura independente funciona como **Motor de Media e Streaming** (ingestão, transcodificação e distribuição do vídeo).

---

### 1. Avaliação do Repositório: `videowhisper-webrtc`

O repositório `videowhisper/videowhisper-webrtc` é um **servidor de sinalização (Signaling Server) em Node.js** baseado em Socket.IO, acompanhado de módulos para gestão de salas, chat e validação de tokens via MySQL ou webhooks HTTP.

**O que ele faz bem (e como nos pode ser útil):**

* **Referência de Arquitetura de Controlo:** O código mostra de forma muito clara como estruturar a autenticação entre um site externo (WordPress) e um servidor de streaming. O mecanismo de *webhook* (onde o servidor Node faz um `POST` para uma `loginURL` no teu site para validar `account`, `user` e `pin`) e o controlo de limites de plano (`totalBitrate`, `frameRate`, `width`, `height`) são excelentes modelos para copiares na tua própria API.
* **Gestão de Salas e Chat em Tempo Real:** O módulo `room.js` serve como uma boa base se quiseres implementar um chat ao vivo ao lado do jogo usando WebSockets.
* **Configuração Nginx/HLS:** As instruções do repositório sobre como proteger *playlists* `.m3u8` no Nginx validando chaves de acesso são diretamente aplicáveis ao teu projeto.

**Onde ele falha para Eventos Desportivos (Atenção Crítica):**

* **Ele não é um Servidor de Media Escalável:** O WebRTC puro (Peer-to-Peer ou relay básico via TURN/Coturn, como configurado neste repositório) serve para videochamadas ou *webcams* com poucos espectadores. Se tentares transmitir um jogo de futebol usando a arquitetura base de WebRTC deste repositório para 500 ou 5.000 pessoas, o servidor ou a largura de banda de quem transmite vai colapsar imediatamente.
* **Em desporto, o padrão de ouro é Ingestão Profissional + Distribuição HLS:** Quem transmite um jogo na quadra ou no estádio geralmente usa o **OBS Studio**, câmaras IP ou codificadores de hardware (via protocolo **RTMP** ou **SRT**), ou telemóveis (via **WHIP/WebRTC**). Já quem assiste precisa de estabilidade em redes móveis oscilantes e suporte a *Adaptive Bitrate* (mudar de 1080p para 480p automaticamente se a internet cair), o que exige distribuição via **HLS / Low-Latency HLS (LL-HLS)** apoiada por uma CDN (como Cloudflare).

> **Veredito sobre o repositório:** Usa o `videowhisper-webrtc` como **material de estudo** para a lógica de negócio (autenticação de tokens, estrutura de eventos Socket.IO e regras de proteção Nginx), mas **não o uses como motor principal de vídeo** para transmissões desportivas em escala.

---

### 2. As Melhores Opções de Motor de Streaming (Backend de Vídeo)

Para criar um produto próprio estilo WpStream (que é um SaaS em nuvem com plugin conector), tens três caminhos principais para o teu servidor de vídeo. Como a ideia é escalar e manter o controlo nos teus próprios servidores (VPS/Dedicated com Docker), as opções Open Source modernas superam largamente a pilha antiga do VideoWhisper:

| Motor / Solução | Tipo | Protocolos Suportados | Vantagens para Desporto | Complexidade / Custo |
| --- | --- | --- | --- | --- |
| **MediaMTX** *(Recomendado)* | Open Source (Go) / Self-Hosted | Entrada: RTMP, SRT, WebRTC (WHIP)<br>

<br>Saída: HLS, LL-HLS, WebRTC (WHEP) | Binário único super leve em Docker; converte WebRTC ou RTMP diretamente em Low-Latency HLS; tem webhooks nativos de autenticação. | Baixa complexidade, custo apenas de VPS + tráfego CDN. |
| **OvenMediaEngine (OME)** | Open Source (C++) / Self-Hosted | Entrada: RTMP, SRT, WebRTC<br>

<br>Saída: LL-HLS, WebRTC Sub-segundo | Transcodificação embutida de altíssima performance; ideal para apostas desportivas ou jogos onde 1 segundo de atraso importa. | Média/Alta (exige mais CPU na VPS para transcodificar). |
| **SRS (Simple Realtime Server)** | Open Source (C++) / Self-Hosted | RTMP, WebRTC, HLS, SRT, MPEG-DASH | Muito maduro, excelente integração com FFmpeg para gravar os jogos (VOD) ou colocar marcas d'água/placares. | Média, excelente documentação para clusters. |
| **Cloudflare Stream / Mux** | API Cloud (PaaS) | RTMP/SRT/WebRTC $\rightarrow$ HLS Global | Zero gestão de servidores de vídeo; tu só crias a API e o plugin, e pagas por minuto transmitido/assistido. | Baixíssima complexidade técnica, mas custo variável por uso. |

**A escolha mais inteligente para começar:** Subir um contentor Docker com **MediaMTX** (ou **SRS**) + **FFmpeg** na tua VPS, colocado atrás da **Cloudflare CDN**. Com o MediaMTX, um operador no campo pode transmitir pelo telemóvel via navegador (WebRTC/WHIP) ou pelo PC com OBS (RTMP), e os adeptos assistem em qualquer telemóvel via **LL-HLS** (através de um player como Video.js ou Hls.js), com o tráfego pesado de vídeo a ser absorvido pelo cache da Cloudflare.

---

### 3. Arquitetura Multi-Plataforma (WordPress hoje, qualquer sistema amanhã)

Se acoplares a lógica de streaming dentro do código PHP do WordPress, terás de reescrever tudo quando quiseres lançar para outros sistemas. A estrutura ideal divide-se em **3 camadas independentes**:

1. **Core Streaming API & Media Server (O teu Backend Central):**
* Uma API central (podes construí-la em Python/Django REST ou Node.js/TypeScript) que gere contas de clientes, chaves de transmissão (*Stream Keys*), estatísticas de visualização e comunica com o servidor de media (MediaMTX/SRS).
* Quando alguém tenta iniciar uma transmissão no OBS ou abrir o vídeo, o MediaMTX bate num endpoint desta tua API (`/api/v1/stream/auth`) para saber se a chave é válida.


2. **Web Player & Broadcaster App (Frontend Isolado):**
* Em vez de misturar HTML/JS legado dentro de *shortcodes* PHP (como o VideoWhisper faz em várias partes), constrói um micro-frontend em **React / TypeScript** compilado num único bundle (ou Web Component `<sport-stream-player channel-id="123" token="xyz">`).
* Este componente sabe lidar com duas coisas: **Modo Broadcaster** (captura a câmara/ecrã via WebRTC se a pessoa quiser transmitir direto do browser) e **Modo Viewer** (reproduz o stream HLS com placar ao vivo e chat).


3. **Plugins Conectores (WordPress, e futuramente outros):**
* O plugin WordPress passa a ser incrivelmente leve. Ele apenas:
* Cria um *Custom Post Type* (ex: `Jogos / Eventos`).
* Comunica com a tua **Core Streaming API** para gerar a chave daquele jogo.
* Integra-se ao **WooCommerce** (verifica se o utilizador comprou o bilhete digital para ver o jogo e gera um token JWT temporário).
* Injeta o teu Web Component (React) na página através de um *shortcode* `[meu_stream id="45"]` ou bloco Gutenberg.





---

### 4. Roteiro Prático: Como Iniciar Passo a Passo

Para não ficares paralisado pela complexidade de tentar fazer tudo de uma vez (Monetização + Chat + Transcodificação + Plugin WP), divide a construção em 4 fases claras:

#### Fase 1: Prova de Conceito do Motor de Vídeo (Em VPS com Docker)

1. Sobe uma instância do **MediaMTX** via Docker.
2. Configura a entrada **RTMP** (para testar com o OBS Studio) e **WebRTC/WHIP** (para testar transmissão pelo navegador).
3. Configura a saída **HLS / LL-HLS** servida por um proxy **Nginx** com suporte a SSL e CORS.
4. Testa transmitir do teu computador e abrir o link `.m3u8` num player simples em HTML5 usando a biblioteca `hls.js`.

#### Fase 2: Segurança, Tokens e Placar Desportivo

1. Ativa o sistema de autenticação externa no MediaMTX (`authInternalUsers` ou webhook HTTP) apontando para um pequeno serviço backend.
2. Implementa tokens temporários (JWT) para que ninguém consiga copiar o link `.m3u8` e partilhar gratuitamente em grupos de WhatsApp (podes validar o IP ou a sessão como no exemplo do Nginx do repositório VideoWhisper).
3. Como o foco é **desporto**, adiciona um pequeno canal de WebSockets (ou Server-Sent Events) para enviar dados leves em tempo real para o player: *Tempo de jogo, Placar (Equipa A 1 x 0 Equipa B) e Chat*.

#### Fase 3: O Plugin WordPress (MVP)

1. Cria a estrutura base do plugin WordPress com uma página de configurações onde o administrador insere a `URL do Servidor de Streaming` e a `API Secret Key`.
2. Regista um Custom Post Type `sport_event` (Evento Desportivo). Ao publicar um evento, o WordPress gera um `stream_key` único e mostra ao administrador os dados para colocar no OBS (URL RTMP + Chave) ou um botão "Transmitir pelo Navegador".
3. Cria o shortcode `[live_sport_event id="X"]` que carrega o player de vídeo na página pública e só libera o token de reprodução se o utilizador tiver permissão (ex: utilizador logado ou comprador no WooCommerce).

#### Fase 4: Gravação (VOD) e Escalabilidade

1. Configura o servidor de media (com auxílio do FFmpeg) para gravar automaticamente a transmissão em ficheiros `.mp4` assim que o apito final soar, enviando para um Object Storage compatível com S3 (como Cloudflare R2 ou Backblaze B2) para que o site possa exibir o *replay* do jogo.

Queres que eu detalhe a arquitetura do `docker-compose.yml` com o servidor de streaming (MediaMTX + Nginx) para fazeres o primeiro teste de transmissão, ou preferes começar pelo esqueleto de código do plugin WordPress e da validação de tokens?

A minha sugestão é iniciarmos **de trás para a frente: primeiro o Motor de Vídeo (Fase 1), depois o Plugin WordPress**.

Se começares pelo código do WordPress agora, vais construir formulários e botões às cegas, sem ter um fluxo de vídeo real para testar no player. Por outro lado, se subires o motor de streaming hoje, em **menos de 30 minutos** já consegues abrir o OBS Studio ou o navegador do telemóvel, transmitir um vídeo ao vivo e vê-lo a rodar num player HTML5 com proteção por chave.

Além disso, como o motor vai rodar isolado em **Docker**, tu já resolves 80% do trabalho pesado e deixas a infraestrutura pronta tanto para o WordPress quanto para futuros projetos em Django ou React.

Aqui está o guia prático para colocares o **Marco Zero** de pé ainda hoje (podes testar primeiro na tua máquina local e depois subir para a tua VPS).

---

### Passo 1: Estrutura do Servidor de Streaming (`MediaMTX`)

Cria uma pasta para o projeto do servidor (ex: `sport-stream-engine`) e dentro dela cria dois ficheiros: `docker-compose.yml` e `mediamtx.yml`.

#### 1. O ficheiro `docker-compose.yml`

O **MediaMTX** é extremamente leve (consome menos de 30MB de RAM em repouso). Vamos expor as portas essenciais para receber o vídeo do estádio/OBS e entregá-lo aos espectadores:

```yaml
services:
  mediamtx:
    image: bluenviron/mediamtx:latest-ffmpeg
    container_name: sport_stream_engine
    restart: unless-stopped
    ports:
      - "1935:1935"     # Entrada RTMP (OBS Studio / Câmaras profissionais)
      - "8888:8888"     # Saída HLS / LL-HLS (Para os espectadores assistirem)
      - "8889:8889"     # WebRTC (Transmitir ou assistir direto pelo navegador com latência zero)
      - "8189:8189/udp" # Porta UDP para tráfego de vídeo WebRTC (ICE/STUN)
      - "9997:9997"     # API de Controlo interno do MediaMTX
    volumes:
      - ./mediamtx.yml:/mediamtx.yml
      - ./recordings:/recordings

```

*(Nota: Usamos a tag `latest-ffmpeg` porque já traz o FFmpeg embutido caso queiras gravar os jogos ou transcodificar resoluções mais tarde).*

#### 2. O ficheiro `mediamtx.yml` (Configuração otimizada para Desporto)

Aqui configuramos o **Low-Latency HLS**, permissões de CORS (para o teu site WordPress conseguir ler o vídeo sem bloqueios do browser) e deixamos preparado o gancho (*webhook*) de autenticação:

```yaml
###############################################
# Configurações Globais
###############################################
logLevel: info
api: yes
apiAddress: :9997

# Autenticação: No início deixamos interno para testar, 
# mas na Fase 2 mudaremos para 'http' apontando para o WordPress/API
authMethod: internal
authInternalUsers:
  # Regra para quem transmite (Broadcaster) - exige utilizador e senha
  - user: broadcaster
    pass: senha_secreta_123
    permissions:
      - action: publish
      - action: read
  # Regra para quem assiste (Espectadores) - leitura aberta por enquanto
  - user: any
    pass:
    permissions:
      - action: read

###############################################
# Entrada RTMP (OBS Studio)
###############################################
rtmp: yes
rtmpAddress: :1935

###############################################
# Entrada/Saída WebRTC (Browser / Telemóvel)
###############################################
webrtc: yes
webrtcAddress: :8889
webrtcAllowOrigin: '*'
webrtcLocalUDPAddress: :8189
# IMPORTANTE: Quando subires para a VPS, descomenta a linha abaixo com o IP público da VPS:
# webrtcAdditionalHosts: [ "SEU_IP_DA_VPS" ]

###############################################
# Saída HLS (Espectadores em massa)
###############################################
hls: yes
hlsAddress: :8888
hlsAllowOrigin: '*'
hlsVariant: lowLatency # Reduz o atraso do jogo de ~15s para ~2 a 4 segundos
hlsSegmentCount: 7
hlsSegmentDuration: 1s
hlsPartDuration: 200ms

###############################################
# Caminhos (Canais de Jogos)
###############################################
paths:
  all_others:
    # Permite criar canais dinamicamente (ex: jogo_1, jogo_2)
    record: no # Muda para 'yes' quando quiseres gravar os jogos em MP4
    recordPath: /recordings/%path/%Y-%m-%d_%H-%M-%S-%f

```

Para iniciar o servidor, basta abrir o terminal na pasta e correr:

```bash
docker compose up -d

```

---

### Passo 2: Fazer a Primeira Transmissão (Teste Real)

Com o contentor a rodar, já tens duas formas imediatas de transmitir um evento desportivo:

#### Opção A: Transmitir pelo Navegador (Estilo VideoWhisper / Telemóvel no campo)

1. Abre o navegador e acede a: `http://localhost:8889/jogo_final/publish`
2. O navegador vai pedir o utilizador e senha que definimos no `mediamtx.yml` (`broadcaster` / `senha_secreta_123`).
3. Autoriza o uso da câmara/microfone e a transmissão começa instantaneamente via **WebRTC**.

#### Opção B: Transmitir pelo OBS Studio (Produção com placar e múltiplas câmaras)

1. No OBS Studio, vai a **Definições $\rightarrow$ Transmissão**.
2. Em **Serviço**, escolhe *Personalizado...*
3. Em **Servidor**, coloca: `rtmp://localhost:1935`
4. Em **Chave de Transmissão**, coloca o nome do canal + credenciais:
`jogo_final?user=broadcaster&pass=senha_secreta_123`
5. Clica em **Iniciar Transmissão**.

---

### Passo 3: Assistir ao Jogo (O Embrião do nosso Plugin)

Enquanto a transmissão estiver ativa (seja pelo OBS ou pelo navegador), abre uma nova aba em:

* **Para ver via HLS (Ideal para milhares de adeptos):** `http://localhost:8888/jogo_final`
* **Para ver via WebRTC (Zero atraso):** `http://localhost:8889/jogo_final`

Repara no que o MediaMTX faz automaticamente: mesmo que tu transmitas via **RTMP** pelo OBS, ele converte em tempo real para **HLS** (`.m3u8`) e **WebRTC**, e já te entrega uma página web funcional com o player embutido!

Para colocares isto dentro do teu futuro plugin WordPress (ou em qualquer site), basta um pequeno bloco de HTML com `hls.js` apontando para o fluxo `.m3u8` do canal:

```html
<video id="player-desportivo" controls autoplay muted style="width: 100%; max-width: 800px; background: #000;"></video>
<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
<script>
  const video = document.getElementById('player-desportivo');
  // O nome do canal ('jogo_final') virá dinamicamente do teu plugin WordPress
  const streamUrl = 'http://localhost:8888/jogo_final/index.m3u8';

  if (Hls.isSupported()) {
    const hls = new Hls({ lowLatencyMode: true });
    hls.loadSource(streamUrl);
    hls.attachMedia(video);
  } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
    // Suporte nativo para iPhone / Safari
    video.src = streamUrl;
  }
</script>

```

---

### Como avançamos a partir daqui?

Assim que testares este `docker-compose` (no teu PC ou na VPS) e vires a imagem a chegar ao player, passamos para o **Passo Seguinte**: criar o esqueleto do **Plugin WordPress** que:

1. Gera o canal automaticamente quando crias um "Jogo" no painel WP.
2. Substitui aquele utilizador fixo (`broadcaster`) por uma validação dinâmica onde o MediaMTX pergunta ao WordPress (via REST API) se aquela chave de transmissão e aquele espectador têm permissão para aceder ao jogo.

Consegues testar este contentor Docker agora, ou preferes que já desenhemos a comunicação entre o MediaMTX e a API do WordPress?