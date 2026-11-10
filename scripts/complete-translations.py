#!/usr/bin/env python3
"""
Completes all translations in yetustream-pt_PT.po and yetustream-pt_BR.po,
and compiles them into yetustream-pt_PT.mo and yetustream-pt_BR.mo.
"""

from pathlib import Path
import re
import struct

PLUGIN_DIR = Path("sport-stream-live/wp-plugin/yetustream")
LANG_DIR = PLUGIN_DIR / "languages"

PT_TRANSLATIONS = {
    # CPT Context & Post Type
    ("Post type general name", "Sports Events"): "Eventos Desportivos",
    ("Post type singular name", "Sports Event"): "Evento Desportivo",
    ("Admin Menu text", "YetuStream"): "YetuStream",
    ("Add New on Toolbar", "YetuStream Event"): "Evento YetuStream",
    
    # CPT Labels
    "Add New Match / Event": "Adicionar Novo Jogo / Evento",
    "Add New Sports Event": "Adicionar Novo Evento Desportivo",
    "New Sports Event": "Novo Evento Desportivo",
    "Edit Sports Event": "Editar Evento Desportivo",
    "View Sports Event": "Ver Evento Desportivo",
    "All Sports Events": "Todos os Eventos Desportivos",
    "All Events": "Todos os Eventos",
    "Search Sports Events": "Pesquisar Eventos Desportivos",
    "Parent Sports Events:": "Eventos Desportivos Ascendentes:",
    "No sports events found.": "Nenhum evento desportivo encontrado.",
    "No events found in Trash.": "Nenhum evento encontrado no Lixo.",
    "Insert into sports event": "Inserir no evento desportivo",
    "Uploaded to this sports event": "Carregado para este evento desportivo",
    "Sports Event Archives": "Arquivo de Eventos Desportivos",
    "Sports Event Attributes": "Atributos do Evento Desportivo",
    "Filter sports events list": "Filtrar lista de eventos desportivos",
    "Sports Events list navigation": "Navegação da lista de eventos desportivos",
    "Sports Events list": "Lista de Eventos Desportivos",
    
    # Sports Names & Scoring
    "Football / Soccer": "Futebol",
    "Basketball": "Basquetebol",
    "Futsal": "Futsal",
    "Handball": "Andebol",
    "Volleyball": "Voleibol",
    "Goal / Score": "Golo / Ponto",
    "Point / Basket": "Ponto / Cesto",
    "Points / Sets": "Pontos / Sets",
    "Goals": "Golos",
    "Points": "Pontos",
    
    # CPT Metaboxes
    "Live Match Operator Console (Mobile Scoreboard & Clock):": "Consola do Operador de Jogo (Placar & Relógio Móvel):",
    "Open Operator Console": "Abrir Consola do Operador",
    "Open Admin Console": "Abrir Consola de Administração",
    "Mobile / Field Mode": "Modo Campo / Telemóvel",
    "Back to Matches List": "Voltar à Lista de Jogos",
    "Copy mobile operator link for WhatsApp": "Copiar link de operador para WhatsApp",
    "Copy Operator Link": "Copiar Link do Operador",
    "Send this secure link via WhatsApp or email so stadium operators can update scores and the match clock from any phone or tablet without logging into WordPress.": "Envie este link seguro por WhatsApp ou e-mail para os operadores no estádio atualizarem o placar e cronómetro em qualquer telemóvel ou tablet sem aceder ao painel WordPress.",
    
    # Ingest keys & OBS
    "Broadcast Parameters for Operator": "Parâmetros de Transmissão para o Operador",
    "Configuration in OBS Studio (or vMix):": "Configuração no OBS Studio (ou vMix):",
    "Server (URL RTMP):": "Servidor (URL RTMP):",
    "Stream Key:": "Chave da Transmissão (Stream Key):",
    "Copy Server": "Copiar Servidor",
    "Copy OBS Key": "Copiar Chave OBS",
    "Copy OBS Stream Key": "Copiar Chave de Transmissão OBS",
    "Copy Key for OBS": "Copiar Chave para OBS",
    "Click to view or copy": "Clique para ver ou copiar",
    "Regenerate Stream Key": "Regenerar Chave de Transmissão",
    "Broadcast via Browser (WebRTC WHIP)": "Transmitir via Navegador (WebRTC WHIP)",
    "Ready to Stream on OBS?": "Pronto para Transmitir no OBS?",
    "How to start streaming:": "Como iniciar a transmissão:",
    "1. In OBS Studio, open <strong>Settings &gt; Stream</strong>.<br>2. Under <strong>Service</strong>, select <strong>Custom...</strong><br>3. Paste the <strong>Server</strong> and <strong>Stream Key</strong> from above.<br>4. Click <strong>Start Streaming</strong> in OBS. YetuStream will detect the signal and automatically switch the match to 🔴 <strong>LIVE</strong>!": "1. No OBS Studio, abra <strong>Definições &gt; Transmissão</strong>.<br>2. Em <strong>Serviço</strong>, selecione <strong>Personalizado...</strong><br>3. Cole o <strong>Servidor</strong> e a <strong>Chave da Transmissão</strong> indicados acima.<br>4. Clique em <strong>Iniciar Transmissão</strong> no OBS. O YetuStream detetará o sinal e mudará automaticamente o jogo para 🔴 <strong>EM DIRETO</strong>!",
    "MediaMTX on the VPS will accept the OBS connection as soon as you click Start Streaming.": "O MediaMTX na VPS aceitará a ligação do OBS assim que clicar em Iniciar Transmissão.",
    "Generated on publish": "Gerado ao publicar",
    "OBS Stream Key": "Chave de Transmissão OBS",
    
    # Broadcast status & match controls
    "Broadcast Status:": "Estado da Transmissão:",
    "Match Period:": "Período do Jogo:",
    "Score": "Resultado / Placar",
    "Home Team": "Equipa Casa",
    "Away Team": "Equipa Visitante",
    "Scheduled (Waiting for Signal)": "Agendado (Aguardando Sinal)",
    "Scheduled": "Agendado",
    "LIVE / On Air": "EM DIRETO / No Ar",
    "Ended (Finished)": "Terminado (Finalizado)",
    "Halftime": "Intervalo",
    "Extra Time": "Prolongamento",
    "FT": "Terminado",
    "1st Half": "1ª Parte",
    "2nd Half": "2ª Parte",
    "Half Time": "Intervalo",
    "Date & Time (Kickoff):": "Data e Hora (Início):",
    "Competition / Tournament:": "Competição / Torneio:",
    "Stadium / Venue:": "Estádio / Pavilhão:",
    "e.g. Estádio 11 de Novembro": "ex: Estádio 11 de Novembro",
    "e.g. Girabola 2026": "ex: Girabola 2026",
    
    # Scoreboard customizer in CPT
    "Scoreboard Theme, Position & Scale": "Tema, Posição e Escala do Scoreboard",
    "Inherit Global Plugin Settings Default": "Herdar Predefinição Global do Plugin",
    "Glassmorphism (Dark / Modern Frosted Glass)": "Glassmorphism (Vidro Fosco Escuro / Moderno)",
    "TV Broadcast (Glossy Championship Gradient)": "Transmissão de TV (Gradiente Profissional)",
    "Minimal Floating (Pure Typography)": "Minimalista Flutuante (Tipografia Pura)",
    "Digital LED Stadium (Retro High-Tech Display)": "Estádio LED Digital (Ecrã Retro High-Tech)",
    "Ticker Bar (Full Bottom Screen Span)": "Barra Ticker (Faixa Inferior Completa)",
    "Top Left": "Canto Superior Esquerdo",
    "Top Right": "Canto Superior Direito",
    "Top Center": "Centro Superior",
    "Bottom Left": "Canto Inferior Esquerdo",
    "Bottom Right": "Canto Inferior Direito",
    "Normal (Balanced / Default)": "Normal (Equilibrado / Padrão)",
    "Compact (Discreet / Mobile Optimized)": "Compacto (Discreto / Otimizado Mobile)",
    "Large (High Visibility / Big Screens)": "Grande (Alta Visibilidade / Ecrãs Grandes)",
    "Granular Scoreboard Visibility Controls": "Controlos de Visibilidade Detalhada do Scoreboard",
    "Customize exactly which elements to show or hide in this match broadcast:": "Personalize com precisão quais elementos exibir ou ocultar na transmissão deste jogo:",
    "Display Scoreboard on Screen:": "Exibir Placar no Ecrã:",
    "Enabled (Visible)": "Ativado (Visível)",
    "Disabled / Hidden by default": "Desativado / Oculto por padrão",
    "Club Logos / Crests": "Emblemas / Logótipos dos Clubes",
    "Team Names": "Nomes das Equipas",
    "Match Period Badge (1st Half, etc.)": "Indicador de Período do Jogo (1ª Parte, etc.)",
    "Live Match Clock": "Cronómetro de Jogo ao Vivo",
    "Live Viewers Counter": "Contador de Espectadores ao Vivo",
    "Pulsing LIVE Indicator": "Indicador Pulsante EM DIRETO",
    "Viewer On/Off Scoreboard Toggle Button (HUD)": "Botão do Espectador para Ligar/Desligar Placar (HUD)",
    
    # Media & Prelive
    "Pre-Live Video Spot (Automation Without OBS)": "Spot de Vídeo Pré-Live (Automação sem OBS)",
    "Pre-Live Video Spot (WordPress Media Library)": "Spot de Vídeo Pré-Live (Biblioteca de Media)",
    "In YetuStream PRO, upload promotional MP4 teaser videos directly from the WordPress Media Library to loop before the match, with instant seamless switch to live HLS without keeping OBS running.": "No YetuStream PRO, carregue teasers MP4 promocionais diretamente da Biblioteca de Media para reproduzir em loop antes do jogo, com transição instantânea para o sinal HLS sem necessidade do OBS ligado antecipadamente.",
    "Select Pre-Live Video Spot (MP4)": "Selecionar Spot de Vídeo Pré-Live (MP4)",
    "Select from Media Library": "Selecionar da Biblioteca de Media",
    "Loop promo video continuously": "Repetir vídeo promocional continuamente",
    "TV Watermark Logo & Sponsor Banner": "Marca d'Água de TV e Banner de Patrocinador",
    "In YetuStream PRO, overlay your TV / broadcast station logo and monetize your stream with customizable sponsor banners.": "No YetuStream PRO, adicione o logótipo da sua estação de TV e monetize a transmissão com banners personalizáveis de patrocinadores.",
    "Select Watermark Logo": "Selecionar Marca d'Água",
    "Select Sponsor Banner": "Selecionar Banner de Patrocinador",
    "Banner URL (728x90 or responsive image)": "URL do Banner (728x90 ou imagem responsiva)",
    "Click Link (Optional):": "Link de Clique (Opcional):",
    "Display Duration:": "Duração de Exibição:",
    "Permanent (with close button ✕)": "Permanente (com botão de fechar ✕)",
    "Auto-hide after 15 seconds": "Ocultar após 15 segundos",
    "Auto-hide after 30 seconds": "Ocultar após 30 segundos",
    "Auto-hide after 60 seconds": "Ocultar após 60 segundos",
    "Opacity (%):": "Opacidade (%):",
    "Logo URL (Transparent PNG)": "URL do Logótipo (PNG Transparente)",
    
    # Access & PPV
    "Match Access Control:": "Controlo de Acesso ao Jogo:",
    "Public": "Público",
    "Registered": "Membros Registados",
    "Pay-Per-View (WooCommerce)": "Pay-Per-View (WooCommerce)",
    "Linked Ticket Product:": "Produto de Bilhete Vinculado:",
    "Create Ticket": "Criar Bilhete",
    "Generates an instant virtual WooCommerce ticket ready to sell.": "Gera um bilhete virtual WooCommerce pronto a vender instantaneamente.",
    "Edit Product": "Editar Produto",
    "Price": "Preço",
    "Or select an existing product:": "Ou selecione um produto existente:",
    "— None —": "— Nenhum —",
    "Season / Tournament Pass (Optional):": "Passe de Temporada / Torneio (Opcional):",
    "Customers who purchase this Season Pass will automatically have access to this match without needing an individual ticket.": "Os clientes que adquirirem este Passe de Temporada terão acesso automático a este jogo sem necessitarem de bilhete individual.",
    "Active Ticket:": "Bilhete Ativo:",
    "Full Recording / VoD Replay URL (Optional):": "URL da Gravação Completa / Replay VoD (Opcional):",
    
    # PRO features banner in CPT
    "Active License • All 5 TV Themes, Unlimited Channels, Pre-Live Video Spot and Pay-Per-View Unlocked.": "Licença Ativa • Todos os 5 Temas de TV, Canais Ilimitados, Spot de Vídeo Pré-Live e Pay-Per-View Desbloqueados.",
    "Free Mode Active (1 Concurrent Channel)": "Modo Gratuito Ativo (1 Canal Simultâneo)",
    "Features with the [⭐ PRO] badge (TV Themes, Pre-Live Video Spot without OBS, and PPV) require YetuStream PRO.": "As funcionalidades com o selo [⭐ PRO] (Temas de TV, Vídeo Pré-Live sem OBS e Pay-Per-View) requerem o YetuStream PRO.",
    "Explore YetuStream PRO": "Conhecer o YetuStream PRO",
    "Channel Ready and Authorized for Streaming": "Canal Pronto e Autorizado para Transmissão",
    
    # Columns in WP list table
    "Crest": "Emblema",
    "Match / Title": "Jogo / Título",
    "Sport": "Desporto",
    "Kickoff": "Início",
    "Shortcode": "Shortcode",
    "Quick Actions": "Ações Rápidas",
    "Copy Shortcode": "Copiar Shortcode",
    "Paste this shortcode anywhere on your site to display the player with live scoreboard and match clock:": "Cole este shortcode em qualquer página ou artigo para exibir o player com placar e cronómetro ao vivo:",
    
    # Settings Page
    "Streaming Server Settings": "Definições do Servidor de Streaming",
    "Server Settings": "Definições do Servidor",
    "YetuStream — Settings": "YetuStream — Definições",
    "YetuStream": "YetuStream",
    "YetuStream — Streaming Server Settings": "YetuStream — Definições do Servidor de Streaming",
    "PRO ACTIVE": "PRO ATIVO",
    "LITE": "LITE",
    "Quick Setup Wizard": "Assistente de Configuração Rápida",
    "Configure Media Plane addresses (MediaMTX in Docker on VPS) for low-latency live sports streaming and stream authentication.": "Configure os endereços do Media Plane (MediaMTX em Docker na VPS) para streaming desportivo de baixa latência e autenticação de canais.",
    "Where to find the Stream Key for OBS Studio?": "Onde encontrar a Chave de Transmissão para o OBS Studio?",
    "Each match or event has its own dedicated stream key.": "Cada jogo ou evento possui a sua chave de transmissão dedicada exclusiva.",
    "To start streaming, go to": "Para iniciar a transmissão, aceda a",
    "YetuStream > All Events": "YetuStream > Todos os Eventos",
    'click "Edit" on your match and copy the credentials from the "Broadcast Parameters for Operator" box.': 'clique em "Editar" no seu jogo e copie as credenciais da caixa "Parâmetros de Transmissão para o Operador".',
    "RTMP Ingest URL": "URL de Ingestão RTMP",
    "Direct address for OBS Studio without proxy. Example: rtmp://stream.bolayetu.com:1935": "Endereço direto para o OBS Studio sem proxy. Exemplo: rtmp://stream.bolayetu.com:1935",
    "HLS / LL-HLS Output URL": "URL de Saída HLS / LL-HLS",
    "Must end with /hls. Example: https://live.bolayetu.com/hls": "Deve terminar com /hls. Exemplo: https://live.bolayetu.com/hls",
    "WebRTC URL (WHEP / WHIP)": "URL WebRTC (WHEP / WHIP)",
    "Production VPS Example: https://live.bolayetu.com/webrtc (sub-second ultra low latency streaming).": "Exemplo da VPS de Produção: https://live.bolayetu.com/webrtc (streaming ultra-rápido sub-segundo).",
    "Global Webhook Secret (Internal Server Handshake)": "Chave Secreta Global do Webhook (Comunicação Interna)",
    "Warning: This secret is for internal handshake between MediaMTX and WordPress. DO NOT PASTE THIS INTO OBS STUDIO! Each match generates its own stream key in the Add New Event menu.": "Aviso: Este segredo é para a autenticação interna entre o MediaMTX e o WordPress. NÃO COLE NO OBS STUDIO! Cada jogo gera a sua própria chave no menu Adicionar Evento.",
    "MediaMTX API URL (Optional):": "URL da API do MediaMTX (Opcional):",
    "Allows querying real concurrent viewer connections directly on VPS port :9997.": "Permite consultar conexões reais de espectadores em simultâneo diretamente na porta :9997 da VPS.",
    "Live Audience Counter & Social Proof:": "Contador de Audiência ao Vivo & Prova Social:",
    "Base Audience (Initial Offset):": "Audiência Base (Valor Inicial):",
    "Multiplier:": "Multiplicador:",
    "Displays live viewer count badge to visitors (👁️ 1,250). Formula: (Real Viewers × Multiplier) + Base.": "Exibe o crachá de espectadores aos visitantes (👁️ 1.250). Fórmula: (Espectadores Reais × Multiplicador) + Base.",
    "Global Season Pass (All-Access Pass):": "Passe Global de Temporada (Acesso a Todos os Jogos):",
    "— No Global Season Pass Active —": "— Sem Passe de Temporada Ativo —",
    "Customers with this product in their account will have unlimited access to all live matches on the site.": "Os clientes com este produto na sua conta terão acesso ilimitado a todos os jogos em direto do site.",
    "Global Station Watermark Logo (TV / Broadcaster):": "Logótipo de Marca d'Água Global da Estação (TV / Canal):",
    "Institutional station logo overlay displayed on the corner of the player across all broadcasts.": "Logótipo institucional sobreposto no canto do player em todas as transmissões do site.",
    "Player & Scoreboard Visual Defaults:": "Predefinições Visuais do Player & Scoreboard:",
    "Default Theme:": "Tema Padrão:",
    "Default Position:": "Posição Padrão:",
    "Default Scale:": "Escala Padrão:",
    'These styles will be applied to all sports events configured to "Inherit Global Plugin Settings Default".': 'Estes estilos serão aplicados a todos os eventos desportivos configurados para "Herdar Predefinição Global do Plugin".',
    "Save Settings": "Guardar Definições",
    "VPS Authentication Webhook": "Webhook de Autenticação na VPS",
    "Copy this URL and set it in the authHTTPAddress directive within your VPS mediamtx.yml:": "Copie este URL e configure-o na diretiva authHTTPAddress no ficheiro mediamtx.yml da sua VPS:",
    "cURL Connectivity Test": "Teste de Conectividade via cURL",
    "Run in your VPS terminal to verify that WordPress responds with 200 OK:": "Execute no terminal da sua VPS para verificar se o WordPress responde com 200 OK:",
    "Staging / Test VPS Environment:": "Ambiente de Testes / Homologação da VPS:",
    "How it Works with Shared Hosting + VPS": "Como Funciona com Alojamento Partilhado + VPS",
    "WordPress (Current Web Host):": "WordPress (Alojamento Web Atual):",
    "Manages matches, scoreboards, WooCommerce ticketing, and authorizes who can stream or watch.": "Gere jogos, placares, bilhética WooCommerce e autoriza quem pode transmitir ou assistir.",
    "VPS MediaMTX:": "VPS MediaMTX:",
    "Ingests heavy video streams via RTMP and distributes HLS/WebRTC segments to spectators.": "Recebe fluxos de vídeo pesados via RTMP e distribui os segmentos HLS/WebRTC aos espectadores.",
    "Zero load on shared hosting:": "Carga zero no alojamento partilhado:",
    "Zero CPU consumption from video transcoding or massive concurrent streaming connections.": "Consumo nulo de CPU do site por codificação de vídeo ou tráfego massivo de conexões em simultâneo.",
    
    # Licensing in Settings
    "CodeCanyon / Envato Market Licensing": "Licenciamento CodeCanyon / Envato Market",
    "Your YetuStream PRO license is active. All multi-channel, Pay-Per-View, and advanced match clock features are unlocked.": "A sua licença YetuStream PRO está ativa. Todos os recursos de múltiplos canais, Pay-Per-View e cronómetro avançado estão desbloqueados.",
    "Enter your CodeCanyon Purchase Code to unlock unlimited channels, WooCommerce PPV, and official updates.": "Insira o Código de Compra (Purchase Code) do CodeCanyon para desbloquear canais ilimitados, PPV e atualizações.",
    "Buyer:": "Comprador:",
    "License Type:": "Tipo de Licença:",
    "Active Support:": "Suporte Ativo:",
    "Lifetime": "Vitalício",
    "Deactivate License": "Desativar Licença",
    "Activate PRO License": "Ativar Licença PRO",
    "Deactivating...": "A desativar...",
    "Verifying license...": "A verificar licença...",
    "Validating with Envato...": "A validar com a Envato...",
    "Insert Demo Key": "Inserir Chave de Demonstração",
    "You can use the official demo testing key": "Pode utilizar a chave de demonstração oficial",
    "to unlock 100% of PRO features on this VPS prior to CodeCanyon release.": "para desbloquear 100% das funcionalidades PRO nesta VPS antes do lançamento no CodeCanyon.",
    "Are you sure you want to deactivate the PRO license from this site?": "Tem a certeza que pretende desativar a licença PRO deste site?",
    "Please enter your CodeCanyon Purchase Code.": "Por favor, insira o seu Código de Compra do CodeCanyon.",
    "Failed to connect to HLS VPS: ": "Falha ao ligar à VPS HLS: ",
    "Successfully connected to Media Plane! HTTP response %d in %d ms.": "Ligação bem-sucedida ao Media Plane! Resposta HTTP %d em %d ms.",
    "Server responded with unexpected HTTP status: %d (%d ms).": "O servidor respondeu com código HTTP inesperado: %d (%d ms).",
    "Diagnostic address rejected for security reasons.": "Endereço de diagnóstico rejeitado por motivos de segurança.",
    "Error connecting to VPS.": "Erro ao ligar à VPS.",
    "Error contacting server.": "Erro ao contactar o servidor.",
    "Error deactivating.": "Erro ao desativar.",
    "Local network error in WordPress.": "Erro de rede local no WordPress.",
    "Testing connectivity...": "A testar conectividade...",
    "Sending HTTP ping to VPS...": "A enviar ping HTTP para a VPS...",
    "Test Again": "Testar Novamente",
    
    # Operator Console details
    "Live Match Operator Console": "Consola do Operador Desportivo ao Vivo",
    "Operator Console": "Consola do Operador",
    "Operator Restricted Access": "Acesso Restrito do Operador",
    "Unauthorized access. Invalid or expired operator key.": "Acesso não autorizado. Chave do operador inválida ou expirada.",
    "Select the match you want to manage in real time (score, clock, and events):": "Selecione a partida que deseja gerir em tempo real (placar, cronómetro e eventos):",
    "Invalid sports event.": "Evento desportivo inválido.",
    
    # Sports match events & buttons
    "GOAL": "GOLO",
    "Goal": "Golo",
    "Yellow Card": "Cartão Amarelo",
    "Red Card": "Cartão Vermelho",
    "Blue Card (Report)": "Cartão Azul (Relatório)",
    "2-Minute Suspension": "Exclusão de 2 Minutos",
    "Substitution": "Substituição",
    "Penalty Missed": "Penálti Falhado",
    "6m/10m Penalty": "Penálti 6m/10m",
    "7m Penalty Throw": "Livre de 7 Metros",
    "7m Missed": "7m Falhado",
    "7m Shootout": "Desempate por 7 Metros",
    "Accumulated Foul": "Falta Acumulada",
    "Personal Foul": "Falta Pessoal",
    "Technical Foul": "Falta Técnica",
    "Timeout": "Desconto de Tempo",
    "Technical Timeout": "Pausa Técnica",
    "VAR Decision": "Decisão do VAR",
    "Video Challenge": "Desafio de Vídeo",
    "POINT": "PONTO",
    "POINTS": "PONTOS",
    "PTS": "PTS",
    "Point": "Ponto",
    "2 Points": "2 Pontos",
    "3 Points": "3 Pontos",
    "Free Throw (+1)": "Lance Livre (+1)",
    "Block": "Bloco",
    "Block Point": "Ponto de Bloco",
    "Service Ace": "Ás de Serviço",
    "Attack Error / Out": "Erro de Ataque / Fora",
    "Set Won": "Set Vencido",
    "Set 1": "1º Set",
    "Set 2": "2º Set",
    "Set 3": "3º Set",
    "Set 4": "4º Set",
    "Set 5 (Tie-Break)": "5º Set (Tie-Break)",
    "Extra Time 1": "Prolongamento 1",
    "Extra Time 2": "Prolongamento 2",
    "Compact": "Compacto",
    "Normal": "Normal",
    "Large": "Grande",
    "Top Center": "Centro Superior",
    "Bottom Left": "Canto Inferior Esquerdo",
    "Select Team": "Selecionar Equipa",
    "Match Period": "Período do Jogo",
    "Home Club Crest": "Emblema do Clube Mandante",
    "Away Club Crest": "Emblema do Clube Visitante",
    "Select or Upload Crest": "Selecionar ou Carregar Emblema",
    "Upload Crest": "Carregar Emblema",
    "Remove": "Remover",
    "Select Crest": "Selecionar Emblema"
}

def update_po_and_compile(po_path: Path, mo_path: Path, lang_code: str):
    content = po_path.read_text(encoding="utf-8")
    blocks = content.split("\n\n")
    
    new_blocks = []
    updated_count = 0
    total_count = 0
    
    for b in blocks:
        if 'msgid ""' in b and 'msgstr ""' in b and 'Project-Id-Version' in b:
            new_blocks.append(b)
            continue
            
        lines = b.splitlines()
        msgctxt = None
        msgid = None
        msgstr = None
        other_lines = []
        
        for l in lines:
            if l.startswith("msgctxt "):
                msgctxt = l[8:].strip('"')
                other_lines.append(l)
            elif l.startswith("msgid "):
                msgid = l[6:].strip('"')
                other_lines.append(l)
            elif l.startswith("msgstr "):
                msgstr = l[7:].strip('"')
            else:
                other_lines.append(l)
                
        if msgid is not None:
            total_count += 1
            # Check translation
            lookup_key = (msgctxt, msgid) if msgctxt else msgid
            trans = PT_TRANSLATIONS.get(lookup_key)
            if not trans and msgctxt:
                # fallback to plain msgid
                trans = PT_TRANSLATIONS.get(msgid)
                
            if trans:
                updated_count += 1
                escaped_trans = trans.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n"\n"')
                other_lines.append(f'msgstr "{escaped_trans}"')
            elif msgstr:
                updated_count += 1
                other_lines.append(f'msgstr "{msgstr}"')
            else:
                other_lines.append('msgstr ""')
                
            new_blocks.append("\n".join(other_lines))
        else:
            new_blocks.append(b)
            
    updated_content = "\n\n".join(new_blocks)
    po_path.write_text(updated_content, encoding="utf-8")
    print(f"[{lang_code}] Updated PO: {updated_count}/{total_count} strings translated.")
    
    # Now compile MO
    compile_mo_from_po(po_path, mo_path)

def compile_mo_from_po(po_path: Path, mo_path: Path):
    content = po_path.read_text(encoding="utf-8")
    
    def clean_str(raw_list):
        return "".join(raw_list).replace(r'\"', '"').replace(r'\n', '\n').replace(r'\t', '\t').replace(r'\\', '\\')
        
    entries = {}
    current_ctxt = None
    current_id = None
    current_str = None
    state = None
    raw_ctxt = []
    raw_id = []
    raw_str = []
    
    for line in content.splitlines():
        line = line.strip()
        if not line or line.startswith('#'):
            continue
            
        if line.startswith('msgctxt '):
            if current_id is not None and current_str is not None:
                orig = clean_str(raw_id)
                trans = clean_str(raw_str)
                if orig:
                    if raw_ctxt:
                        orig = clean_str(raw_ctxt) + "\x04" + orig
                    entries[orig] = trans
            raw_ctxt = [line[8:].strip().strip('"')]
            raw_id = []
            raw_str = []
            state = 'ctxt'
        elif line.startswith('msgid '):
            if state != 'ctxt':
                if current_id is not None and current_str is not None:
                    orig = clean_str(raw_id)
                    trans = clean_str(raw_str)
                    if orig:
                        if raw_ctxt:
                            orig = clean_str(raw_ctxt) + "\x04" + orig
                        entries[orig] = trans
                raw_ctxt = []
            raw_id = [line[6:].strip().strip('"')]
            raw_str = []
            current_id = True
            current_str = None
            state = 'id'
        elif line.startswith('msgstr '):
            raw_str = [line[7:].strip().strip('"')]
            current_str = True
            state = 'str'
        elif line.startswith('"') and line.endswith('"'):
            val = line[1:-1]
            if state == 'ctxt':
                raw_ctxt.append(val)
            elif state == 'id':
                raw_id.append(val)
            elif state == 'str':
                raw_str.append(val)
                
    if current_id is not None and current_str is not None:
        orig = clean_str(raw_id)
        trans = clean_str(raw_str)
        if orig:
            if raw_ctxt:
                orig = clean_str(raw_ctxt) + "\x04" + orig
            entries[orig] = trans

    keys = sorted(entries.keys())
    header_key = ""
    header_val = (
        "Project-Id-Version: YetuStream 1.2.0\n"
        "MIME-Version: 1.0\n"
        "Content-Type: text/plain; charset=UTF-8\n"
        "Content-Transfer-Encoding: 8bit\n"
        "Plural-Forms: nplurals=2; plural=(n > 1);\n"
    )
    all_keys = [header_key] + [k for k in keys if k and entries[k]]
    N = len(all_keys)
    
    O = 28
    T = O + N * 8
    
    orig_data = b""
    trans_data = b""
    orig_table = []
    trans_table = []
    
    data_start = T + N * 8
    current_orig_offset = data_start
    
    for k in all_keys:
        b_k = k.encode('utf-8') + b'\x00'
        orig_table.append((len(k.encode('utf-8')), current_orig_offset))
        orig_data += b_k
        current_orig_offset += len(b_k)
        
    current_trans_offset = current_orig_offset
    for k in all_keys:
        v = header_val if k == "" else entries[k]
        b_v = v.encode('utf-8') + b'\x00'
        trans_table.append((len(v.encode('utf-8')), current_trans_offset))
        trans_data += b_v
        current_trans_offset += len(b_v)
        
    mo_bytes = bytearray()
    mo_bytes += struct.pack('<I', 0x950412de)
    mo_bytes += struct.pack('<I', 0)
    mo_bytes += struct.pack('<I', N)
    mo_bytes += struct.pack('<I', O)
    mo_bytes += struct.pack('<I', T)
    mo_bytes += struct.pack('<I', 0)
    mo_bytes += struct.pack('<I', 0)
    
    for length, offset in orig_table:
        mo_bytes += struct.pack('<II', length, offset)
        
    for length, offset in trans_table:
        mo_bytes += struct.pack('<II', length, offset)
        
    mo_bytes += orig_data
    mo_bytes += trans_data
    
    mo_path.write_bytes(mo_bytes)
    print(f"Compiled MO with {N} entries: {mo_path} ({len(mo_bytes)} bytes)")

def main():
    po_pt = LANG_DIR / "yetustream-pt_PT.po"
    mo_pt = LANG_DIR / "yetustream-pt_PT.mo"
    update_po_and_compile(po_pt, mo_pt, "pt_PT")
    
    po_br = LANG_DIR / "yetustream-pt_BR.po"
    mo_br = LANG_DIR / "yetustream-pt_BR.mo"
    update_po_and_compile(po_br, mo_br, "pt_BR")

if __name__ == "__main__":
    main()
