#!/usr/bin/env python3
"""
Completes ALL 231 remaining translations in YetuStream plugin, achieving true 100% (583/583)
coverage for both pt_PT and pt_BR.
"""

import polib
from pathlib import Path

BASE_DIR = Path(r"c:\ndeascloud\yetustream\yetustream")
LANG_DIR = BASE_DIR / "sport-stream-live" / "wp-plugin" / "yetustream" / "languages"

PT_TRANSLATIONS = {
    # 1-5
    ("Add New on Toolbar", "YetuStream Event"): "Evento YetuStream",
    ("Admin Menu text", "YetuStream"): "YetuStream",
    ("Post type general name", "Sports Events"): "Eventos Desportivos",
    ("Post type singular name", "Sports Event"): "Evento Desportivo",
    ("", "1. In OBS Studio, open <strong>Settings &gt; Stream</strong>.<br>2. Under <strong>Service</strong>, select <strong>Custom...</strong><br>3. Paste the <strong>Server</strong> and <strong>Stream Key</strong> from above.<br>4. Click <strong>Start Streaming</strong> in OBS. YetuStream will detect the signal and automatically switch the match to 🔴 <strong>LIVE</strong>!"):
        "1. No OBS Studio, abra <strong>Definições &gt; Transmissão</strong>.<br>2. Em <strong>Serviço</strong>, selecione <strong>Personalizado...</strong><br>3. Cole o <strong>Servidor</strong> e a <strong>Chave de Transmissão</strong> acima.<br>4. Clique em <strong>Iniciar Transmissão</strong> no OBS. O YetuStream detetará o sinal e mudará automaticamente o jogo para 🔴 <strong>EM DIRETO</strong>!",
    
    # 6-15
    ("", "2 Points"): "2 Pontos",
    ("", "2-Minute Suspension"): "Suspensão de 2 Minutos",
    ("", "3 Points"): "3 Pontos",
    ("", "6m/10m Penalty"): "Penálti 6m/10m",
    ("", "7m Missed"): "7m Falhado",
    ("", "7m Penalty Throw"): "Livre de 7 Metros",
    ("", "7m Shootout"): "Desempate por 7 Metros",
    ("", "Accumulated Foul"): "Falta Acumulada",
    ("", "Activate PRO License"): "Ativar Licença PRO",
    ("", "Active License • All 5 TV Themes, Unlimited Channels, Pre-Live Video Spot and Pay-Per-View Unlocked."): "Licença Ativa • Todos os 5 Temas de TV, Canais Ilimitados, Spot de Vídeo Pré-Live e Pay-Per-View Desbloqueados.",
    
    # 16-25
    ("", "Active Support:"): "Suporte Ativo:",
    ("", "Active Ticket:"): "Bilhete Ativo:",
    ("", "Add New Match / Event"): "Adicionar Novo Jogo / Evento",
    ("", "Add New Sports Event"): "Adicionar Novo Evento Desportivo",
    ("", "All Events"): "Todos os Eventos",
    ("", "Allows querying real concurrent viewer connections directly on VPS port :9997."): "Permite consultar ligações reais de espetadores simultâneos diretamente na porta :9997 da VPS.",
    ("", "Are you sure you want to deactivate the PRO license from this site?"): "Tem a certeza de que deseja desativar a licença PRO deste site?",
    ("", "Attack Error / Out"): "Erro de Ataque / Fora",
    ("", "Auto-hide after 15 seconds"): "Ocultar automaticamente após 15 segundos",
    ("", "Auto-hide after 30 seconds"): "Ocultar automaticamente após 30 segundos",
    
    # 26-35
    ("", "Auto-hide after 60 seconds"): "Ocultar automaticamente após 60 segundos",
    ("", "Back to Matches List"): "Voltar à Lista de Jogos",
    ("", "Banner URL (728x90 or responsive image)"): "URL do Banner (728x90 ou imagem responsiva)",
    ("", "Base Audience (Initial Offset):"): "Audiência Base (Offset Inicial):",
    ("", "Block"): "Bloqueio",
    ("", "Block Point"): "Ponto de Bloqueio",
    ("", "Blue Card (Report)"): "Cartão Azul (Relatório)",
    ("", "Bottom Left"): "Canto Inferior Esquerdo",
    ("", "Bottom Right"): "Canto Inferior Direito",
    ("", "Broadcast Parameters for Operator"): "Parâmetros de Transmissão para o Operador",
    
    # 36-45
    ("", "Broadcast Status:"): "Estado da Transmissão:",
    ("", "Broadcast via Browser (WebRTC WHIP)"): "Transmitir via Navegador (WebRTC WHIP)",
    ("", "Buyer:"): "Comprador:",
    ("", "Channel Ready and Authorized for Streaming"): "Canal Pronto e Autorizado para Transmissão",
    ("", "Click Link (Optional):"): "Link de Destino (Opcional):",
    ("", "Click to view or copy"): "Clique para visualizar ou copiar",
    ("", "Club Logos / Crests"): "Logótipos / Emblemas dos Clubes",
    ("", "CodeCanyon / Envato Market Licensing"): "Licenciamento CodeCanyon / Envato Market",
    ("", "Compact"): "Compacto",
    ("", "Compact (Discreet / Mobile Optimized)"): "Compacto (Discreto / Otimizado para Mobile)",
    
    # 46-55
    ("", "Competition / Tournament:"): "Competição / Torneio:",
    ("", "Configuration in OBS Studio (or vMix):"): "Configuração no OBS Studio (ou vMix):",
    ("", "Configure Media Plane addresses (MediaMTX in Docker on VPS) for low-latency live sports streaming and stream authentication."): "Configure os endereços do Media Plane (MediaMTX em Docker na VPS) para streaming desportivo de baixa latência e autenticação de streams.",
    ("", "Copy Key for OBS"): "Copiar Chave para OBS",
    ("", "Copy OBS Key"): "Copiar Chave OBS",
    ("", "Copy OBS Stream Key"): "Copiar Chave de Transmissão OBS",
    ("", "Copy Operator Link"): "Copiar Link do Operador",
    ("", "Copy Server"): "Copiar Servidor",
    ("", "Copy Shortcode"): "Copiar Shortcode",
    ("", "Copy mobile operator link for WhatsApp"): "Copiar link do operador mobile para WhatsApp",
    
    # 56-65
    ("", "Copy this URL and set it in the authHTTPAddress directive within your VPS mediamtx.yml:"): "Copie este URL e configure-o na diretiva authHTTPAddress no seu mediamtx.yml da VPS:",
    ("", "Create Ticket"): "Criar Bilhete",
    ("", "Crest"): "Emblema",
    ("", "Customers who purchase this Season Pass will automatically have access to this match without needing an individual ticket."): "Os clientes que adquirirem este Passe de Temporada terão acesso automático a este jogo sem precisarem de bilhete individual.",
    ("", "Customers with this product in their account will have unlimited access to all live matches on the site."): "Os clientes com este produto na sua conta terão acesso ilimitado a todos os jogos em direto no site.",
    ("", "Customize exactly which elements to show or hide in this match broadcast:"): "Personalize exatamente quais os elementos a exibir ou ocultar nesta transmissão:",
    ("", "Date & Time (Kickoff):"): "Data e Hora (Início):",
    ("", "Deactivate License"): "Desativar Licença",
    ("", "Deactivating..."): "A desativar...",
    ("", "Default Position:"): "Posição Predefinida:",
    
    # 66-75
    ("", "Default Scale:"): "Escala Predefinida:",
    ("", "Default Theme:"): "Tema Predefinido:",
    ("", "Diagnostic address rejected for security reasons."): "Endereço de diagnóstico rejeitado por razões de segurança.",
    ("", "Direct address for OBS Studio without proxy. Example: rtmp://stream.bolayetu.com:1935"): "Endereço direto para OBS Studio sem proxy. Exemplo: rtmp://stream.bolayetu.com:1935",
    ("", "Disabled / Hidden by default"): "Desativado / Oculto por padrão",
    ("", "Display Duration:"): "Duração de Exibição:",
    ("", "Display Scoreboard on Screen:"): "Exibir Placar no Ecrã:",
    ("", "Displays live viewer count badge to visitors (👁️ 1,250). Formula: (Real Viewers × Multiplier) + Base."): "Exibe o selo de espetadores em direto para os visitantes (👁️ 1.250). Fórmula: (Espetadores Reais × Multiplicador) + Base.",
    ("", "Each match or event has its own dedicated stream key."): "Cada jogo ou evento tem a sua própria chave de transmissão dedicada.",
    ("", "Edit Product"): "Editar Produto",
    
    # 76-85
    ("", "Edit Sports Event"): "Editar Evento Desportivo",
    ("", "Enabled (Visible)"): "Ativado (Visível)",
    ("", "Ended (Finished)"): "Terminado (Finalizado)",
    ("", "Enter your CodeCanyon Purchase Code to unlock unlimited channels, WooCommerce PPV, and official updates."): "Insira o seu Código de Compra da CodeCanyon para desbloquear canais ilimitados, WooCommerce PPV e atualizações oficiais.",
    ("", "Error connecting to VPS."): "Erro ao ligar à VPS.",
    ("", "Error contacting server."): "Erro ao contactar o servidor.",
    ("", "Error deactivating."): "Erro ao desativar.",
    ("", "Explore YetuStream PRO"): "Explorar YetuStream PRO",
    ("", "Extra Time"): "Prolongamento",
    ("", "Extra Time 1"): "1ª Parte do Prolongamento",
    
    # 86-95
    ("", "Extra Time 2"): "2ª Parte do Prolongamento",
    ("", "FT"): "Final",
    ("", "Failed to connect to HLS VPS: "): "Falha ao ligar à VPS HLS: ",
    ("", "Features with the [⭐ PRO] badge (TV Themes, Pre-Live Video Spot without OBS, and PPV) require YetuStream PRO."): "As funcionalidades com o selo [⭐ PRO] (Temas de TV, Spot de Vídeo Pré-Live sem OBS e PPV) requerem o YetuStream PRO.",
    ("", "Free Mode Active (1 Concurrent Channel)"): "Modo Gratuito Ativo (1 Canal Simultâneo)",
    ("", "Free Throw (+1)"): "Lance Livre (+1)",
    ("", "Full Recording / VoD Replay URL (Optional):"): "URL da Gravação Completa / Repetição VoD (Opcional):",
    ("", "GOAL"): "GOLO",
    ("", "Generated on publish"): "Gerado ao publicar",
    ("", "Generates an instant virtual WooCommerce ticket ready to sell."): "Gera um bilhete virtual instantâneo no WooCommerce pronto a vender.",
    
    # 96-105
    ("", "Global Season Pass (All-Access Pass):"): "Passe Global de Temporada (Acesso Total):",
    ("", "Global Station Watermark Logo (TV / Broadcaster):"): "Logótipo de Marca d'Água Global da Estação (TV / Emissora):",
    ("", "Global Webhook Secret (Internal Server Handshake)"): "Segredo Global do Webhook (Handshake Interno do Servidor)",
    ("", "Goal"): "Golo",
    ("", "Granular Scoreboard Visibility Controls"): "Controlos Granulares de Visibilidade do Placar",
    ("", "HLS / LL-HLS Output URL"): "URL de Saída HLS / LL-HLS",
    ("", "Halftime"): "Intervalo",
    ("", "How it Works with Shared Hosting + VPS"): "Como Funciona com Alojamento Partilhado + VPS",
    ("", "How to start streaming:"): "Como iniciar a transmissão:",
    ("", "In YetuStream PRO, overlay your TV / broadcast station logo and monetize your stream with customizable sponsor banners."): "No YetuStream PRO, sobreponha o logótipo do seu canal de TV / emissora e rentabilize a sua transmissão com banners de patrocinadores personalizáveis.",
    
    # 106-115
    ("", "In YetuStream PRO, upload promotional MP4 teaser videos directly from the WordPress Media Library to loop before the match, with instant seamless switch to live HLS without keeping OBS running."): "No YetuStream PRO, carregue vídeos promocionais MP4 diretamente da Biblioteca de Multimédia para passar em loop antes do jogo, com transição instantânea e suave para o HLS em direto sem precisar de manter o OBS ligado.",
    ("", "Ingests heavy video streams via RTMP and distributes HLS/WebRTC segments to spectators."): "Recebe streams pesadas de vídeo via RTMP e distribui segmentos HLS/WebRTC aos espetadores.",
    ("", "Insert Demo Key"): "Inserir Chave de Demonstração",
    ("", "Institutional station logo overlay displayed on the corner of the player across all broadcasts."): "Sobreposição institucional do logótipo da estação exibida no canto do player em todas as transmissões.",
    ("", "Invalid sports event."): "Evento desportivo inválido.",
    ("", "LITE"): "LITE",
    ("", "LIVE / On Air"): "EM DIRETO / No Ar",
    ("", "Large"): "Grande",
    ("", "Large (High Visibility / Big Screens)"): "Grande (Alta Visibilidade / Ecrãs Grandes)",
    ("", "License Type:"): "Tipo de Licença:",
    
    # 116-125
    ("", "Lifetime"): "Vitalícia",
    ("", "Linked Ticket Product:"): "Produto de Bilhete Associado:",
    ("", "Live Audience Counter & Social Proof:"): "Contador de Audiência ao Vivo & Prova Social:",
    ("", "Live Match Clock"): "Relógio de Jogo ao Vivo",
    ("", "Live Match Operator Console"): "Consola do Operador do Jogo",
    ("", "Live Match Operator Console (Mobile Scoreboard & Clock):"): "Consola do Operador de Jogo (Placar & Relógio Mobile):",
    ("", "Live Viewers Counter"): "Contador de Espetadores em Direto",
    ("", "Local network error in WordPress."): "Erro de rede local no WordPress.",
    ("", "Logo URL (Transparent PNG)"): "URL do Logótipo (PNG Transparente)",
    ("", "Loop promo video continuously"): "Repetir vídeo promocional continuamente em loop",
    
    # 126-135
    ("", "Manages matches, scoreboards, WooCommerce ticketing, and authorizes who can stream or watch."): "Gere jogos, placares, bilheteira WooCommerce e autoriza quem pode transmitir ou assistir.",
    ("", "Match / Title"): "Jogo / Título",
    ("", "Match Access Control:"): "Controlo de Acesso ao Jogo:",
    ("", "Match Period Badge (1st Half, etc.)"): "Distintivo do Período de Jogo (1ª Parte, etc.)",
    ("", "Match Period:"): "Período de Jogo:",
    ("", "MediaMTX API URL (Optional):"): "URL da API MediaMTX (Opcional):",
    ("", "MediaMTX on the VPS will accept the OBS connection as soon as you click Start Streaming."): "O MediaMTX na VPS aceitará a ligação do OBS assim que clicar em Iniciar Transmissão.",
    ("", "Mobile / Field Mode"): "Modo Móvel / Campo",
    ("", "Multiplier:"): "Multiplicador:",
    ("", "Must end with /hls. Example: https://live.bolayetu.com/hls"): "Deve terminar com /hls. Exemplo: https://live.bolayetu.com/hls",
    
    # 136-145
    ("", "New Sports Event"): "Novo Evento Desportivo",
    ("", "No events found in Trash."): "Nenhum evento encontrado no Lixo.",
    ("", "No sports events found."): "Nenhum evento desportivo encontrado.",
    ("", "Normal"): "Normal",
    ("", "Normal (Balanced / Default)"): "Normal (Equilibrado / Padrão)",
    ("", "OBS Stream Key"): "Chave de Transmissão OBS",
    ("", "Opacity (%):"): "Opacidade (%):",
    ("", "Open Admin Console"): "Abrir Consola de Administração",
    ("", "Operator Console"): "Consola do Operador",
    ("", "Operator Restricted Access"): "Acesso Restrito do Operador",
    
    # 146-155
    ("", "Or select an existing product:"): "Ou selecione um produto existente:",
    ("", "POINT"): "PONTO",
    ("", "POINTS"): "PONTOS",
    ("", "PRO ACTIVE"): "PRO ATIVO",
    ("", "PTS"): "PTS",
    ("", "Paste this shortcode anywhere on your site to display the player with live scoreboard and match clock:"): "Cole este shortcode em qualquer local do seu site para exibir o player com placar ao vivo e cronómetro de jogo:",
    ("", "Penalty Missed"): "Penálti Falhado",
    ("", "Permanent (with close button ✕)"): "Permanente (com botão fechar ✕)",
    ("", "Personal Foul"): "Falta Pessoal",
    ("", "Player & Scoreboard Visual Defaults:"): "Predefinições Visuais do Player & Placar:",
    
    # 156-165
    ("", "Please enter your CodeCanyon Purchase Code."): "Por favor, insira o seu Código de Compra da CodeCanyon.",
    ("", "Point"): "Ponto",
    ("", "Pre-Live Video Spot (Automation Without OBS)"): "Spot de Vídeo Pré-Live (Automação sem OBS)",
    ("", "Pre-Live Video Spot (WordPress Media Library)"): "Spot de Vídeo Pré-Live (Biblioteca de Multimédia do WordPress)",
    ("", "Price"): "Preço",
    ("", "Production VPS Example: https://live.bolayetu.com/webrtc (sub-second ultra low latency streaming)."): "Exemplo de VPS de Produção: https://live.bolayetu.com/webrtc (streaming ultra rápido de baixa latência sub-segundo).",
    ("", "Public"): "Público",
    ("", "Pulsing LIVE Indicator"): "Indicador Pulsante EM DIRETO",
    ("", "Quick Actions"): "Ações Rápidas",
    ("", "RTMP Ingest URL"): "URL de Ingestão RTMP",
    
    # 166-175
    ("", "Ready to Stream on OBS?"): "Pronto para Transmitir no OBS?",
    ("", "Red Card"): "Cartão Vermelho",
    ("", "Regenerate Stream Key"): "Regenerar Chave de Transmissão",
    ("", "Registered"): "Registado",
    ("", "Remove"): "Remover",
    ("", "Run in your VPS terminal to verify that WordPress responds with 200 OK:"): "Execute no terminal da sua VPS para verificar se o WordPress responde com 200 OK:",
    ("", "Save Settings"): "Guardar Definições",
    ("", "Scheduled"): "Agendado",
    ("", "Scheduled (Waiting for Signal)"): "Agendado (A Aguardar Sinal)",
    ("", "Score"): "Marcador",
    
    # 176-185
    ("", "Scoreboard Theme, Position & Scale"): "Tema, Posição & Escala do Placar",
    ("", "Season / Tournament Pass (Optional):"): "Passe de Temporada / Torneio (Opcional):",
    ("", "Select Pre-Live Video Spot (MP4)"): "Selecionar Spot de Vídeo Pré-Live (MP4)",
    ("", "Select Sponsor Banner"): "Selecionar Banner de Patrocinador",
    ("", "Select Watermark Logo"): "Selecionar Logótipo de Marca d'Água",
    ("", "Select from Media Library"): "Selecionar da Biblioteca de Multimédia",
    ("", "Select the match you want to manage in real time (score, clock, and events):"): "Selecione o jogo que deseja gerir em tempo real (resultado, relógio e eventos):",
    ("", "Sending HTTP ping to VPS..."): "A enviar ping HTTP para a VPS...",
    ("", "Server Settings"): "Definições do Servidor",
    ("", "Server responded with unexpected HTTP status: %d (%d ms)."): "O servidor respondeu com estado HTTP inesperado: %d (%d ms).",
    
    # 186-195
    ("", "Service Ace"): "Ás de Serviço (Ace)",
    ("", "Set 1"): "1º Set",
    ("", "Set 2"): "2º Set",
    ("", "Set 3"): "3º Set",
    ("", "Set 4"): "4º Set",
    ("", "Set 5 (Tie-Break)"): "5º Set (Tie-Break)",
    ("", "Set Won"): "Set Vencido",
    ("", "Stadium / Venue:"): "Estádio / Pavilhão:",
    ("", "Staging / Test VPS Environment:"): "Ambiente VPS de Testes / Staging:",
    ("", "Streaming Server Settings"): "Definições do Servidor de Transmissão",
    
    # 196-205
    ("", "Substitution"): "Substituição",
    ("", "Successfully connected to Media Plane! HTTP response %d in %d ms."): "Ligação bem-sucedida ao Media Plane! Resposta HTTP %d em %d ms.",
    ("", "Team Names"): "Nomes das Equipas",
    ("", "Technical Foul"): "Falta Técnica",
    ("", "Technical Timeout"): "Tempo Técnico",
    ("", "Test Again"): "Testar Novamente",
    ("", "Testing connectivity..."): "A testar conectividade...",
    ("", "Timeout"): "Tempo de Desconto",
    ("", "To start streaming, go to"): "Para iniciar a transmissão, aceda a",
    ("", "Top Center"): "Centro Superior",
    
    # 206-215
    ("", "Top Left"): "Canto Superior Esquerdo",
    ("", "Top Right"): "Canto Superior Direito",
    ("", "Unauthorized access. Invalid or expired operator key."): "Acesso não autorizado. Chave do operador inválida ou expirada.",
    ("", "VAR Decision"): "Decisão do VAR",
    ("", "VPS Authentication Webhook"): "Webhook de Autenticação da VPS",
    ("", "VPS MediaMTX:"): "MediaMTX na VPS:",
    ("", "Validating with Envato..."): "A validar com a Envato...",
    ("", "Verifying license..."): "A verificar licença...",
    ("", "Video Challenge"): "Desafio de Vídeo (Video Challenge)",
    ("", "View Sports Event"): "Ver Evento Desportivo",
    
    # 216-231
    ("", "Warning: This secret is for internal handshake between MediaMTX and WordPress. DO NOT PASTE THIS INTO OBS STUDIO! Each match generates its own stream key in the Add New Event menu."): "Aviso: Este segredo destina-se ao handshake interno entre o MediaMTX e o WordPress. NÃO COLE ISTO NO OBS STUDIO! Cada jogo gera a sua própria chave de transmissão no menu Adicionar Novo Evento.",
    ("", "WebRTC URL (WHEP / WHIP)"): "URL WebRTC (WHEP / WHIP)",
    ("", "Where to find the Stream Key for OBS Studio?"): "Onde encontrar a Chave de Transmissão para o OBS Studio?",
    ("", "WordPress (Current Web Host):"): "WordPress (Alojamento Web Atual):",
    ("", "Yellow Card"): "Cartão Amarelo",
    ("", "YetuStream"): "YetuStream",
    ("", "YetuStream > All Events"): "YetuStream > Todos os Eventos",
    ("", "YetuStream — Settings"): "YetuStream — Definições",
    ("", "YetuStream — Streaming Server Settings"): "YetuStream — Definições do Servidor de Transmissão",
    ("", "You can use the official demo testing key"): "Pode utilizar a chave de teste de demonstração oficial",
    ("", "Your YetuStream PRO license is active. All multi-channel, Pay-Per-View, and advanced match clock features are unlocked."): "A sua licença YetuStream PRO está ativa. Todas as funcionalidades multicanal, Pay-Per-View e cronómetro de jogo avançado estão desbloqueadas.",
    ("", "Zero CPU consumption from video transcoding or massive concurrent streaming connections."): "Zero consumo de CPU em transcodificação de vídeo ou ligações simultâneas massivas de espetadores.",
    ("", "Zero load on shared hosting:"): "Zero carga no alojamento partilhado:",
    ("", "cURL Connectivity Test"): "Teste de Conectividade cURL",
    ("", "to unlock 100% of PRO features on this VPS prior to CodeCanyon release."): "para desbloquear 100% das funcionalidades PRO nesta VPS antes do lançamento na CodeCanyon.",
    ("", "— No Global Season Pass Active —"): "— Nenhum Passe Global de Temporada Ativo —"
}

# pt_BR variants for slight regional differences
BR_OVERRIDES = {
    ("", "Save Settings"): "Salvar Configurações",
    ("", "Server Settings"): "Configurações do Servidor",
    ("", "Streaming Server Settings"): "Configurações do Servidor de Streaming",
    ("", "YetuStream — Settings"): "YetuStream — Configurações",
    ("", "YetuStream — Streaming Server Settings"): "YetuStream — Configurações do Servidor de Streaming",
    ("", "Default Position:"): "Posição Padrão:",
    ("", "Default Scale:"): "Escala Padrão:",
    ("", "Default Theme:"): "Tema Padrão:",
    ("", "Player & Scoreboard Visual Defaults:"): "Padrões Visuais do Player & Placar:",
    ("", "GOAL"): "GOL",
    ("", "Goal"): "Gol",
    ("", "Registered"): "Registrado",
    ("", "1. In OBS Studio, open <strong>Settings &gt; Stream</strong>.<br>2. Under <strong>Service</strong>, select <strong>Custom...</strong><br>3. Paste the <strong>Server</strong> and <strong>Stream Key</strong> from above.<br>4. Click <strong>Start Streaming</strong> in OBS. YetuStream will detect the signal and automatically switch the match to 🔴 <strong>LIVE</strong>!"):
        "1. No OBS Studio, abra <strong>Configurações &gt; Transmissão</strong>.<br>2. Em <strong>Serviço</strong>, selecione <strong>Personalizado...</strong><br>3. Cole o <strong>Servidor</strong> e a <strong>Chave de Transmissão</strong> acima.<br>4. Clique em <strong>Iniciar Transmissão</strong> no OBS. O YetuStream detectará o sinal e mudará automaticamente a partida para 🔴 <strong>AO VIVO</strong>!",
    ("", "LIVE / On Air"): "AO VIVO / No Ar",
    ("", "Pulsing LIVE Indicator"): "Indicador Pulsante AO VIVO",
}

def update_po_file(po_path: Path, is_br: bool = False):
    po = polib.pofile(str(po_path))
    applied = 0
    already_translated = 0
    
    for entry in po:
        if entry.translated():
            already_translated += 1
            continue
            
        key = (entry.msgctxt or "", entry.msgid)
        trans = None
        if is_br and key in BR_OVERRIDES:
            trans = BR_OVERRIDES[key]
        elif key in PT_TRANSLATIONS:
            trans = PT_TRANSLATIONS[key]
        elif ("", entry.msgid) in PT_TRANSLATIONS:
            trans = PT_TRANSLATIONS[("", entry.msgid)]
            
        if trans:
            entry.msgstr = trans
            applied += 1
        else:
            print(f"Warning: No translation found for [{entry.msgctxt}] '{entry.msgid}'")
            
    po.save()
    mo_path = po_path.with_suffix(".mo")
    po.save_as_mofile(str(mo_path))
    
    untranslated_count = len([e for e in po if not e.translated()])
    print(f"[{po_path.name}] Applied: {applied}, Existing: {already_translated}, Remaining untranslated: {untranslated_count}/{len(po)}")
    print(f"Saved binary MO file: {mo_path} ({mo_path.stat().st_size} bytes)")

def main():
    print("=== Updating YetuStream pt_PT and pt_BR PO/MO files ===")
    pt_po = LANG_DIR / "yetustream-pt_PT.po"
    br_po = LANG_DIR / "yetustream-pt_BR.po"
    
    update_po_file(pt_po, is_br=False)
    update_po_file(br_po, is_br=True)

if __name__ == "__main__":
    main()
