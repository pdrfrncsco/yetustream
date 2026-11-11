#!/usr/bin/env python3
"""
YetuStream i18n Builder & Compiler
Extracts gettext strings from PHP/JS files, builds .pot template,
creates Portuguese .po catalogs (pt_PT and pt_BR), and compiles them to binary .mo format.
"""

import os
import re
import struct
import sys
from pathlib import Path

PLUGIN_DIR = Path(__file__).resolve().parent.parent / "sport-stream-live" / "wp-plugin" / "yetustream"
LANG_DIR = PLUGIN_DIR / "languages"

# Regex patterns for WordPress i18n functions
# Matches: __("str", "yetustream"), esc_html__("str", "yetustream"), esc_attr__("str", "yetustream"),
# _e("str", "yetustream"), esc_html_e("str", "yetustream"), esc_attr_e("str", "yetustream"),
# _x("str", "context", "yetustream")
REGEX_STANDARD = re.compile(
    r'(?:__|esc_html__|esc_attr__|_e|esc_html_e|esc_attr_e)\s*\(\s*([\'"])(.*?)(?<!\\)\1\s*,\s*[\'"]yetustream[\'"]\s*\)',
    re.DOTALL
)

REGEX_CONTEXT = re.compile(
    r'(?:_x|esc_html_x|esc_attr_x)\s*\(\s*([\'"])(.*?)(?<!\\)\1\s*,\s*([\'"])(.*?)(?<!\\)\3\s*,\s*[\'"]yetustream[\'"]\s*\)',
    re.DOTALL
)

def unescape_str(s: str, quote: str) -> str:
    if quote == "'":
        s = s.replace(r"\'", "'")
    elif quote == '"':
        s = s.replace(r'\"', '"')
    return s.replace(r'\n', '\n').replace(r'\t', '\t')

def extract_strings_from_files():
    extracted = {} # msgid -> list of (file_rel, lineno, msgctxt)

    scan_extensions = [".php", ".js"]
    for ext in scan_extensions:
        for file_path in PLUGIN_DIR.rglob(f"*{ext}"):
            if "node_modules" in file_path.parts or ".git" in file_path.parts:
                continue
            
            rel_path = file_path.relative_to(PLUGIN_DIR).as_posix()
            try:
                content = file_path.read_text(encoding="utf-8")
            except Exception as e:
                print(f"Error reading {file_path}: {e}")
                continue

            lines = content.splitlines()

            # Standard
            for match in REGEX_STANDARD.finditer(content):
                quote = match.group(1)
                raw_msg = match.group(2)
                msgid = unescape_str(raw_msg, quote)
                if not msgid:
                    continue
                # compute line number
                lineno = content[:match.start()].count('\n') + 1
                if msgid not in extracted:
                    extracted[msgid] = []
                extracted[msgid].append((rel_path, lineno, None))

            # Context
            for match in REGEX_CONTEXT.finditer(content):
                quote1 = match.group(1)
                raw_msg = match.group(2)
                quote2 = match.group(3)
                raw_ctxt = match.group(4)
                msgid = unescape_str(raw_msg, quote1)
                msgctxt = unescape_str(raw_ctxt, quote2)
                if not msgid:
                    continue
                lineno = content[:match.start()].count('\n') + 1
                key = (msgctxt, msgid)
                if key not in extracted:
                    extracted[key] = []
                extracted[key].append((rel_path, lineno, msgctxt))

    return extracted

def generate_pot(extracted, pot_path: Path):
    lines = [
        '# Copyright (C) 2026 YetuStream Live',
        '# This file is distributed under the GPLv2 or later.',
        'msgid ""',
        'msgstr ""',
        '"Project-Id-Version: YetuStream 1.5.0\\n"',
        '"Report-Msgid-Bugs-To: https://docs.bolayetu.com\\n"',
        '"POT-Creation-Date: 2026-11-11 13:20+0000\\n"',
        '"MIME-Version: 1.0\\n"',
        '"Content-Type: text/plain; charset=UTF-8\\n"',
        '"Content-Transfer-Encoding: 8bit\\n"',
        '"PO-Revision-Date: 2026-YEAR-MO-DA HO:MI+ZONE\\n"',
        '"Last-Translator: YetuStream Team <support@bolayetu.com>\\n"',
        '"Language-Team: English <support@bolayetu.com>\\n"',
        '"Language: en\\n"',
        '"Plural-Forms: nplurals=2; plural=(n != 1);\\n"',
        ''
    ]

    for key, occurrences in sorted(extracted.items(), key=lambda x: str(x[0])):
        if isinstance(key, tuple):
            msgctxt, msgid = key
        else:
            msgctxt, msgid = None, key

        # comments
        ref_lines = []
        for rel_path, lineno, _ in occurrences:
            ref_lines.append(f"#: {rel_path}:{lineno}")
        lines.append("\n".join(ref_lines))

        if msgctxt:
            lines.append(f'msgctxt "{msgctxt}"')
        
        escaped_id = msgid.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n"\n"')
        lines.append(f'msgid "{escaped_id}"')
        lines.append('msgstr ""')
        lines.append('')

    pot_path.write_text('\n'.join(lines), encoding="utf-8")
    print(f"Generated POT template with {len(extracted)} strings at: {pot_path}")

# Translation dictionary mapping English source strings to Portuguese (pt_PT base)
PT_TRANSLATIONS = {
    # Plugin meta & CPT
    "YetuStream": "YetuStream",
    "Sports Events": "Eventos Desportivos",
    "Sports Event": "Evento Desportivo",
    "YetuStream Event": "Evento YetuStream",
    "Add New Match / Event": "Adicionar Novo Jogo / Evento",
    "Add New Sports Event": "Adicionar Novo Evento Desportivo",
    "New Sports Event": "Novo Evento Desportivo",
    "Edit Sports Event": "Editar Evento Desportivo",
    "View Sports Event": "Ver Evento Desportivo",
    "All Events": "Todos os Eventos",
    "Search Events": "Pesquisar Eventos",
    "No sports events found.": "Nenhum evento desportivo encontrado.",
    "No events found in Trash.": "Nenhum evento encontrado no Lixo.",

    # Sports & periods
    "Football / Soccer": "Futebol",
    "Basketball": "Basquetebol",
    "Futsal": "Futsal",
    "Handball": "Andebol",
    "Volleyball": "Voleibol",
    "Home Team": "Equipa da Casa",
    "Away Team": "Equipa Visitante",
    "Home": "Casa",
    "Away": "Visitante",
    "1st Half": "1.ª Parte",
    "Halftime": "Intervalo",
    "2nd Half": "2.ª Parte",
    "Extra Time": "Prolongamento",
    "Extra Time 1": "Prolongamento (1.ª)",
    "Extra Time 2": "Prolongamento (2.ª)",
    "Penalties": "Grandes Penalidades",
    "7m Shootout": "Livres de 7m",
    "Ended": "Terminado",
    "1st Quarter": "1.º Quarto",
    "2nd Quarter": "2.º Quarto",
    "3rd Quarter": "3.º Quarto",
    "4th Quarter": "4.º Quarto",
    "Overtime": "Prolongamento",
    "Set 1": "1.º Set",
    "Set 2": "2.º Set",
    "Set 3": "3.º Set",
    "Set 4": "4.º Set",
    "Set 5 (Tie-Break)": "5.º Set (Tie-Break)",
    "5th Set (Tie-Break)": "5.º Set (Tie-Break)",
    "%dth Set": "%d.º Set",
    "FT": "FIM",
    "PTS": "PTS",

    # Sport events / play-by-play labels
    "Goal": "Golo",
    "GOAL": "GOLO",
    "Yellow Card": "Cartão Amarelo",
    "YELLOW CARD": "CARTÃO AMARELO",
    "Red Card": "Cartão Vermelho",
    "RED CARD": "CARTÃO VERMELHO",
    "Blue Card (Report)": "Cartão Azul (Relatório)",
    "Substitution": "Substituição",
    "SUBSTITUTION": "SUBSTITUIÇÃO",
    "Penalty Missed": "Penálti Falhado",
    "VAR Decision": "Decisão VAR",
    "Accumulated Foul": "Falta Acumulada",
    "6m/10m Penalty": "Penálti 6m/10m",
    "Timeout": "Desconto de Tempo",
    "2 Points": "2 Pontos",
    "3 Points": "3 Pontos",
    "Free Throw (+1)": "Lance Livre (+1)",
    "Personal Foul": "Falta Pessoal",
    "Technical Foul": "Falta Técnica",
    "Block": "Desarme",
    "Block Point": "Ponto de Bloco",
    "7m Penalty Throw": "Livre de 7m",
    "7m Missed": "7m Falhado",
    "2-Minute Suspension": "Exclusão (2 min)",
    "Point": "Ponto",
    "POINT": "PONTO",
    "POINTS": "PONTOS",
    "Service Ace": "Ás de Serviço",
    "Attack Error / Out": "Erro de Ataque / Fora",
    "Technical Timeout": "Paragem Técnica",
    "Set Won": "Set Vencido",
    "Video Challenge": "Desafio de Vídeo",

    # CPT Metaboxes & Admin Columns
    "⚽ Live Match Details & Scoreboard": "⚽ Dados do Jogo e Placar ao Vivo",
    "📡 Broadcast Parameters for Operator (OBS Studio / vMix / Browser)": "📡 Parâmetros de Transmissão (OBS Studio / vMix / Navegador)",
    "🔒 Access Control & Pay-Per-View": "🔒 Controlo de Acesso e Pay-Per-View",
    "🎨 Player, Scoreboard & Pre-Live Spot Customizer": "🎨 Personalização do Player, Placar e Vídeo Pré-Direto",
    "PRO active — all 5 scoreboard themes, 5 sports, Pre-Live Video Spot, and WooCommerce Pay-Per-View are unlocked.": "PRO ativo — todos os 5 temas de placar, 5 modalidades, Vídeo Pré-Direto e Pay-Per-View WooCommerce estão desbloqueados.",
    "Lite Plan Active (1 Concurrent Match)": "Plano Lite Ativo (1 Jogo em Simultâneo)",
    "Options marked [⭐ PRO] (extra sports, TV themes, Pre-Live Video Spot, and WooCommerce PPV) require YetuStream PRO.": "As opções marcadas com [⭐ PRO] (modalidades extra, temas de TV, Vídeo Pré-Direto e PPV WooCommerce) requerem o YetuStream PRO.",
    "Unlock PRO": "Desbloquear PRO",
    "Ready for OBS?": "Pronto para o OBS?",
    "The RTMP Server and Stream Key for this match are ready below in": "O Servidor RTMP e a Chave de Transmissão deste jogo estão logo abaixo em",
    "Broadcast Parameters for Operator": "Parâmetros de Transmissão",
    "Copy OBS Stream Key": "Copiar Chave para o OBS",
    "Sport / Discipline:": "Modalidade:",
    "Competition / Tournament:": "Competição / Torneio:",
    "Date & Time (Kickoff):": "Data e Hora do Início:",
    "Stadium / Venue:": "Estádio / Pavilhão:",
    "Crest": "Emblema",
    "Match Period:": "Período do Jogo:",
    "Broadcast Status:": "Estado da Transmissão:",
    "Scheduled (Waiting for Signal)": "Agendado (A Aguardar Sinal)",
    "LIVE / On Air": "AO VIVO / No Ar",
    "Full Recording / VoD Replay URL (Optional):": "URL da Gravação Completa / Repetição VoD (Opcional):",
    "When the match status changes to \"Ended\", the player automatically plays this recording.": "Quando o estado do jogo muda para \"Terminado\", o player reproduz esta gravação automaticamente.",
    "Sync Score Now (Without Page Reload)": "Sincronizar Placar Agora (Sem Recarregar)",
    "Public players check for score and clock updates every 3.5 seconds.": "Os players públicos verificam atualizações de resultado e cronómetro a cada 3,5 segundos.",
    "WordPress media library is not loaded.": "A biblioteca multimédia do WordPress não está carregada.",
    "Warning: Regenerating the stream key will immediately stop any active broadcast in OBS. Do you want to continue?": "Aviso: gerar uma nova chave de transmissão interrompe de imediato qualquer emissão ativa no OBS. Pretende continuar?",
    "New key generated! Save or update this post to activate the key on the server.": "Nova chave gerada! Guarde ou atualize este evento para ativar a chave no servidor.",
    "Do you want to create a WooCommerce virtual ticket product with price %price% for this match?": "Pretende criar um produto virtual de bilhete no WooCommerce com o preço %price% para este jogo?",
    "⏳ Creating ticket...": "⏳ A criar bilhete...",
    "🎟️ Create Ticket": "🎟️ Criar Bilhete",
    "Digital ticket created successfully!": "Bilhete digital criado com sucesso!",
    "Failed to create ticket.": "Não foi possível criar o bilhete.",
    "Communication error while creating ticket.": "Erro de comunicação ao criar o bilhete.",
    "Error: REST endpoint not configured.": "Erro: endpoint REST não configurado.",
    "Syncing with stream...": "A sincronizar com o stream...",
    "✅ Score updated in real time!": "✅ Placar atualizado em tempo real!",
    "❌ Update failed. Please check your session.": "❌ A atualização falhou. Verifique a sua sessão.",
    "Copied to clipboard!": "Copiado para a área de transferência!",
    "Channel Ready for Streaming": "Canal Pronto a Transmitir",
    "Your VPS MediaMTX server will accept your OBS or vMix stream as soon as you click Start Streaming.": "O servidor MediaMTX da sua VPS aceita a emissão do OBS ou vMix assim que clicar em Iniciar Transmissão.",
    "Configuration in OBS Studio (or vMix):": "Configuração no OBS Studio (ou vMix):",
    "Service:": "Serviço:",
    "Custom...": "Personalizado...",
    "Server:": "Servidor:",
    "Copy Server": "Copiar Servidor",
    "Copy OBS Key": "Copiar Chave OBS",
    "How to start streaming:": "Como iniciar a transmissão:",
    "1. In OBS Studio, open <strong>Settings &gt; Stream</strong>.<br>2. Under <strong>Service</strong>, select <strong>Custom...</strong><br>3. Paste the <strong>Server</strong> and <strong>Stream Key</strong> from above.<br>4. Click <strong>Start Streaming</strong> in OBS. YetuStream will detect the feed and switch the match status to 🔴 <strong>LIVE</strong>.": "1. No OBS Studio, abra <strong>Definições &gt; Transmissão</strong>.<br>2. Em <strong>Serviço</strong>, escolha <strong>Personalizado...</strong><br>3. Cole o <strong>Servidor</strong> e a <strong>Chave de Transmissão</strong> acima.<br>4. Clique em <strong>Iniciar Transmissão</strong> no OBS. O YetuStream deteta o sinal e passa o estado do jogo para 🔴 <strong>AO VIVO</strong>.",
    "Shortcode to Display the Match on Any Page / Elementor / Post:": "Shortcode para Mostrar o Jogo em Qualquer Página / Elementor / Artigo:",
    "Paste this shortcode anywhere on your site to display the player with live scoreboard and match clock:": "Cole este shortcode onde quiser no site para apresentar o player com o placar e o cronómetro ao vivo:",
    "Copy Shortcode": "Copiar Shortcode",
    "Live Match Operator Console (Mobile Scoreboard & Clock):": "Consola de Operador do Jogo (Placar e Cronómetro no Telemóvel):",
    "Send this secure link via WhatsApp or email so stadium operators can update scores and the match clock on mobile without WordPress login:": "Envie este link seguro por WhatsApp ou e-mail para que a equipa no estádio atualize o resultado e o cronómetro pelo telemóvel sem entrar no painel do WordPress:",
    "Copy Operator Link": "Copiar Link do Operador",
    "Open Admin Console": "Abrir Consola de Administração",
    "Test Mobile Console": "Testar Consola Móvel",
    "Broadcast via Browser (WebRTC WHIP)": "Transmitir pelo Navegador (WebRTC WHIP)",
    "Regenerate Stream Key": "Gerar Nova Chave de Transmissão",
    "Match Access Control:": "Controlo de Acesso ao Jogo:",
    "🌍 Public (Free for all)": "🌍 Público (Acesso Livre)",
    "👤 Registered Users Only": "👤 Apenas Utilizadores Registados",
    "🎟️ Pay-Per-View (WooCommerce)": "🎟️ Pay-Per-View (WooCommerce)",
    "Linked Ticket Product:": "Produto / Bilhete Associado:",
    "Active Ticket:": "Bilhete Ativo:",
    "Edit Product": "Editar Produto",
    "⚡ 1-Click Auto-Create Ticket Product:": "⚡ Criar Bilhete num Clique:",
    "Price": "Preço",
    "Create Ticket": "Criar Bilhete",
    "Creates a virtual WooCommerce ticket product linked to this match.": "Cria um produto virtual de bilhete no WooCommerce ligado a este jogo.",
    "Or select an existing product:": "Ou selecione um produto existente:",
    "— Select Product / Ticket —": "— Selecionar Produto / Bilhete —",
    "No published products found.": "Nenhum produto publicado encontrado.",
    "Season / Tournament Pass (Optional):": "Passe de Época / Torneio (Opcional):",
    "— No Season Pass Linked —": "— Nenhum Passe de Época Associado —",
    "Customers who purchase this Season Pass will automatically have access to this match without needing an individual ticket.": "Quem comprar este Passe de Época fica com acesso automático a este jogo sem precisar de bilhete individual.",
    "WooCommerce is not active. Install and activate WooCommerce to enable Pay-Per-View ticketing.": "O WooCommerce não está ativo. Instale e ative o WooCommerce para usar bilhética Pay-Per-View.",
    "⚙️ Default (Plugin Settings)": "⚙️ Padrão (Definições do Plugin)",
    "🔮 Glassmorphism (Translucent)": "🔮 Vidro Translúcido (Glassmorphism)",
    "📺 TV Broadcast (Solid Bar)": "📺 Barra de TV (Broadcast)",
    "✨ Minimal Clean (Transparent)": "✨ Minimalista (Transparente)",
    "📟 Digital LED (Arena Display)": "📟 Painel LED (Pavilhão)",
    "📰 Ticker Bar (Top Strip)": "📰 Barra Superior (Ticker)",
    "↖️ Top Left (Default)": "↖️ Topo Esquerdo (Padrão)",
    "⬆️ Top Center (Broadcast Style)": "⬆️ Topo Centro (Estilo TV)",
    "↗️ Top Right": "↗️ Topo Direito",
    "↙️ Bottom Left": "↙️ Fundo Esquerdo",
    "↘️ Bottom Right": "↘️ Fundo Direito",
    "Compact (Mobile Friendly)": "Compacto (Para Telemóvel)",
    "Normal (Default)": "Normal (Padrão)",
    "Large (TV / Desktop)": "Grande (TV / Ecrã Largo)",
    "Scoreboard Theme, Position & Scale": "Tema, Posição e Escala do Placar",
    "Display Scoreboard on Screen:": "Mostrar Placar no Ecrã:",
    "Enabled (Visible)": "Ativo (Visível)",
    "Disabled / Hidden by default": "Desativado / Oculto por padrão",
    "Visual Theme / Style:": "Tema Visual / Estilo:",
    "Screen Position:": "Posição no Ecrã:",
    "Size / Scale:": "Tamanho / Escala:",
    "Visible Elements": "Elementos Visíveis",
    "Choose which details appear inside the live scoreboard overlay:": "Escolha os elementos apresentados na barra do placar ao vivo:",
    "Club Logos / Crests": "Emblemas dos Clubes",
    "Team Names": "Nomes das Equipas",
    "Match Period Badge (1st Half, etc.)": "Etiqueta do Período (1.ª Parte, etc.)",
    "Live Match Clock": "Cronómetro de Jogo",
    "Live Viewer Counter": "Contador de Espectadores",
    "LIVE Status Badge": "Distintivo AO VIVO",
    "Viewer Toggle Scoreboard Button": "Botão para o Espectador Ocultar/Mostrar Placar",
    "Pre-Live Video Spot (MP4 Loop)": "Vídeo Pré-Direto (Loop MP4)",
    "Upgrade to PRO": "Atualizar para PRO",
    "Play a promotional MP4 teaser video from the WordPress Media Library before kickoff. When OBS starts streaming, the player switches directly to live HLS with no page refresh.": "Reproduza um vídeo MP4 promocional da Biblioteca Multimédia antes do apito inicial. Assim que o OBS começar a emitir, o player muda logo para o direto em HLS sem recarregar a página.",
    "Pre-Live Video Spot (WordPress Media Library)": "Vídeo Pré-Direto (Biblioteca Multimédia)",
    "Pick an MP4 promo or teaser video from the WordPress Media Library. It loops muted with an Unmute button while the match is scheduled. As soon as OBS connects and status turns LIVE, the player switches directly to the live stream.": "Escolha um vídeo MP4 promocional ou de antevisão na Biblioteca Multimédia. Fica em loop sem som (com botão para ativar o áudio) enquanto o jogo estiver agendado e muda para o direto assim que o OBS ligar.",
    "Select Pre-Live Video Spot (MP4)": "Selecionar Vídeo Pré-Direto (MP4)",
    "Use this Video": "Usar este Vídeo",
    "Select from Media Library": "Selecionar da Biblioteca",
    "Remove": "Remover",
    "Loop promo video continuously": "Repetir vídeo promocional em loop contínuo",
    "Starts muted so autoplay works on desktop and mobile browsers (with an Unmute button).": "Começa sem som para que o autoplay funcione nos navegadores de computador e telemóvel (com botão para ativar o som).",
    "Station Watermark & Sponsor Banners": "Marca d'Água do Canal e Faixas de Patrocinador",
    "Add your channel logo watermark to a player corner and display clickable sponsor banners during live matches.": "Coloque o logótipo do seu canal num canto do player e apresente faixas clicáveis de patrocinadores durante os jogos.",
    "Station Logo / Watermark": "Logótipo / Marca d'Água do Canal",
    "Logo URL (Transparent PNG)": "URL do Logótipo (PNG Transparente)",
    "Select Watermark Logo": "Selecionar Logótipo da Marca d'Água",
    "Use Image": "Usar Imagem",
    "Position:": "Posição:",
    "Top Right": "Topo Direito",
    "Top Left": "Topo Esquerdo",
    "Bottom Right": "Fundo Direito",
    "Opacity (%):": "Opacidade (%):",
    "Click Link (Optional):": "Link ao Clicar (Opcional):",
    "Sponsor Banner": "Faixa de Patrocinador",
    "Banner URL (728x90 or responsive image)": "URL da Faixa (728x90 ou imagem responsiva)",
    "Select Sponsor Banner": "Selecionar Faixa de Patrocinador",
    "Use Banner": "Usar Faixa",
    "Sponsor Link:": "Link do Patrocinador:",
    "Display Duration:": "Duração da Exibição:",
    "Permanent (with ✕ close button)": "Permanente (com botão ✕ para fechar)",
    "Hide after 15 seconds": "Ocultar após 15 segundos",
    "Hide after 30 seconds": "Ocultar após 30 segundos",
    "Hide after 60 seconds": "Ocultar após 60 segundos",
    "Match / Title": "Jogo / Título",
    "Competition": "Competição",
    "Score": "Resultado",
    "Status": "Estado",
    "OBS Stream Key": "Chave OBS",
    "Quick Actions": "Ações Rápidas",
    "Scheduled": "Agendado",
    "Generated on publish": "Gerada ao publicar",
    "Click to view or copy": "Clique para ver ou copiar",
    "Copy Key for OBS": "Copiar Chave para o OBS",
    "Registered": "Registados",
    "Public": "Público",
    "Copy mobile operator link for WhatsApp": "Copiar link do operador para WhatsApp",
    "View Match on Site": "Ver Jogo no Site",
    "View": "Ver",

    # Operator Console
    "Operator Console": "Consola do Operador",
    "Invalid sports event.": "Evento desportivo inválido.",
    "Unauthorized access. Invalid or expired operator key.": "Acesso não autorizado. A chave do operador é inválida ou expirou.",
    "Operator Restricted Access": "Acesso Restrito ao Operador",
    "Back to Matches List": "Voltar à Lista de Jogos",
    "Live Match Operator Console": "Consola de Operador de Jogo",
    "Select the match you want to manage in real time (score, clock, and events):": "Selecione o jogo que pretende acompanhar em tempo real (resultado, cronómetro e lances):",
    "Open Operator Console": "Abrir Consola do Operador",
    "Mobile / Field Mode": "Modo de Campo / Telemóvel",
    "Sound: ON": "Som: LIGADO",
    "Sound: OFF": "Som: DESLIGADO",
    "Toggle Sound Effects": "Ativar / Desativar Sons",
    "Connected to server": "Ligado ao servidor",
    "Server connection lost": "Ligação ao servidor perdida",
    "Generate New Operator Link Token": "Gerar Novo Token do Link do Operador",
    "New Token": "Novo Token",
    "Copy link for field operator": "Copiar link para o operador de campo",
    "Copy Link": "Copiar Link",
    "Open public match page": "Abrir página pública do jogo",
    "View Live": "Ver Direto",
    "Scored by Sets and Points. Use this clock freely if you want to track total match duration.": "Modalidade por Sets e Pontos. Pode usar este cronómetro livremente para medir a duração total do jogo.",
    "⏸️ PAUSE TIMER": "⏸️ PAUSAR CRONÓMETRO",
    "▶️ START TIMER": "▶️ INICIAR CRONÓMETRO",
    "Reset to 00:00": "Repor a 00:00",
    "Reset": "Repor",
    "Stoppage / Extra Time:": "Compensação:",
    "Clear": "Limpar",
    "Sets Control (Volleyball)": "Controlo de Sets (Voleibol)",
    "Finish Current Set": "Terminar Set Atual",
    "Sets Won": "Sets Ganhos",
    "Set %d in progress": "Set %d em curso",
    "Set %1$s: %2$d-%3$d": "Set %1$s: %2$d-%3$d",
    "No sets completed yet": "Ainda sem sets terminados",
    "Undo / Reduce score": "Corrigir / Reduzir pontuação",
    "Undo": "Corrigir",
    "Match Events Timeline": "Linha do Tempo do Jogo",
    "Add Event": "Adicionar Lance",
    "Remove event": "Remover lance",
    "No events recorded for this match yet.": "Ainda não existem lances registados neste jogo.",
    "Record Event": "Registar Lance / Evento",
    "Event Type:": "Tipo de Lance:",
    "Team:": "Equipa:",
    "Minute / Time:": "Minuto / Tempo:",
    "Player Name / Number:": "Nome / N.º do Jogador:",
    "e.g. 9 - Tiago Azulão": "Ex: 9 - Tiago Azulão",
    "Optional Details:": "Notas Opcionais:",
    "e.g. Penalty / Out #7 In #11": "Ex: Penálti / Sai n.º 7 entra n.º 11",
    "Cancel": "Cancelar",
    "Save and Broadcast": "Guardar e Atualizar",
    "Confirm the set score to archive points and advance the set counter:": "Confirme a pontuação do set para registar o parcial e avançar para o próximo set:",
    "Winning Team for this Set:": "Equipa Vencedora deste Set:",
    "Archive Set and Continue": "Registar Set e Continuar",
    "Set": "Set",
    "in progress": "em curso",
    "Player": "Jogador",
    "Copy operator link:": "Copie o link do operador:",
    "Start/Pause Timer": "Iniciar/Pausar Cronómetro",
    "Event": "Lance",
    "🔊 Sound effects enabled": "🔊 Efeitos sonoros ligados",
    "🔇 Sound effects disabled": "🔇 Efeitos sonoros desligados",
    "⚠️ Network synchronization error": "⚠️ Erro de rede ao sincronizar",
    "▶️ Timer running": "▶️ Cronómetro a contar",
    "⏸️ Timer paused": "⏸️ Cronómetro em pausa",
    "Reset the match timer to 00:00?": "Repor o cronómetro do jogo para 00:00?",
    "🔄 Timer reset to 00:00": "🔄 Cronómetro reposto para 00:00",
    "Mark this match as ENDED? The status will switch to ended.": "Marcar este jogo como TERMINADO? O estado passa a terminado.",
    "Period changed to:": "Período alterado para:",
    "min stoppage time": "min de compensação",
    "Stoppage time cleared": "Compensação limpa",
    "Score reverted to": "Resultado corrigido para",
    "🏆 Set saved.": "🏆 Set guardado.",
    "🏆 Match concluded by sets won.": "🏆 Jogo concluído pelos sets ganhos.",
    "⚠️ Could not save set.": "⚠️ Não foi possível guardar o set.",
    "✅ Event saved.": "✅ Lance registado.",
    "⚠️ Could not save event.": "⚠️ Não foi possível guardar o lance.",
    "Remove this event from the timeline?": "Remover este lance da linha do tempo?",
    "Event removed": "Lance removido",
    "Generate a new operator link token for this match?\n\nThe old link will stop working right away.": "Gerar um novo token de link do operador para este jogo?\n\nO link antigo deixa de funcionar de imediato.",
    "🔑 New operator token generated.": "🔑 Novo token de operador gerado.",
    "📋 Operator link copied.": "📋 Link do operador copiado.",
    "Operator [%1$s]: %2$s vs %3$s — YetuStream": "Operador [%1$s]: %2$s vs %3$s — YetuStream",

    # Player & Shortcodes
    "Sport event not specified or invalid.": "Evento desportivo não especificado ou inválido.",
    "Spot • Coming Soon": "Antevisão • Em Breve",
    "🔴 LIVE": "🔴 AO VIVO",
    "LIVE": "AO VIVO",
    "ENDED": "TERMINADO",
    "UPCOMING": "EM BREVE",
    "Official Sponsor": "Patrocinador Oficial",
    "Close Banner": "Fechar Faixa",
    "GOAL!": "GOLO!",
    "Unmute": "Ativar som",
    "Back to live broadcast": "Voltar ao tempo real da transmissão",
    "GO TO LIVE": "IR PARA O DIRETO",
    "Toggle Scoreboard on Screen (Shortcut: S)": "Mostrar / Ocultar Placar no Ecrã (Atalho: S)",
    "Toggle Scoreboard": "Alternar Placar",
    "Theater Mode (Shortcut: T)": "Modo Cinema (Atalho: T)",
    "Theater Mode": "Modo Cinema",
    "Picture-in-Picture (Shortcut: P)": "Mini-Player Picture-in-Picture (Atalho: P)",
    "Picture-in-Picture": "Picture-in-Picture",
    "Broadcast ended. Thank you for watching.": "Transmissão terminada. Obrigado por assistir.",
    "Waiting for the live stream signal...": "A aguardar o sinal da transmissão ao vivo...",
    "Waiting for OBS or encoder signal... Reconnecting automatically.": "A aguardar o sinal do OBS ou codificador... A tentar novamente automaticamente.",
    "Auto-reconnect active.": "Reconexão automática ativa.",
    "Live sports streaming via": "Transmissão desportiva via",
    "Upgrade to PRO ➔": "Atualizar para PRO ➔",
    "All Matches": "Todos os Jogos",
    "Live": "Ao Vivo",
    "Upcoming": "Próximos",
    "Results": "Resultados",
    "Official Match": "Jogo Oficial",
    "Buy PPV Ticket": "Comprar Bilhete PPV",
    "Watch Live": "Assistir em Direto",
    "View Results / Replay": "Ver Resultado / Repetição",
    "Details & Reminder": "Detalhes e Lembrete",
    "No matches found.": "Nenhum jogo encontrado.",
    "Please check back later for new broadcasts.": "Volte mais tarde para acompanhar novas transmissões.",
    "Real-Time": "Em Direto",
    "No match events recorded yet.": "Ainda sem lances registados no jogo.",
    "Share Broadcast:": "Partilhar Transmissão:",
    "Watch Live: ": "Assistir em direto: ",
    "Match Information": "Informações do Jogo",
    "Match Status": "Estado do Jogo",
    "Access": "Acesso",
    "Pay-Per-View (Ticket Required)": "Pay-Per-View (Requer Bilhete)",
    "Registered Members": "Membros Registados",
    "Free Access": "Acesso Livre",
    "⏳ Scheduled": "⏳ Agendado",
    "🏁 Ended": "🏁 Terminado",

    # Paywall & PPV
    "Digital Ticket: %1$s vs %2$s": "Bilhete Digital: %1$s vs %2$s",
    "Pay-Per-View access ticket for %1$s vs %2$s.": "Bilhete de acesso Pay-Per-View para %1$s vs %2$s.",
    "Permission denied.": "Permissão negada.",
    "Invalid event ID.": "ID de evento inválido.",
    "Ticket created and linked successfully!": "Bilhete criado e associado com sucesso!",
    "Failed to create WooCommerce product.": "Falha ao criar produto no WooCommerce.",
    "Your Ticket Is Active!": "O Seu Bilhete Está Ativo!",
    'Your purchase for "%s" is confirmed.': 'A sua compra de "%s" foi confirmada.',
    "Watch Live Broadcast": "Assistir à Transmissão",
    "This live stream is exclusive to registered members.": "Esta transmissão ao vivo é exclusiva para membros registados.",
    "Log In to Watch": "Iniciar Sessão para Assistir",
    "This live event requires a Pay-Per-View digital ticket.": "Este evento ao vivo requer um bilhete digital Pay-Per-View.",
    "Buy Access Ticket": "Comprar Bilhete de Acesso",
    "Log In": "Iniciar Sessão",
    "Buy as Guest": "Comprar sem Conta",
    "Access tickets are temporarily unavailable.": "Os bilhetes de acesso estão temporariamente indisponíveis.",
    "Or save with the Season Pass (All Matches):": "Ou poupe com o Passe de Época Completo (Todos os Jogos):",

    # Setup Wizard
    "Setup Wizard — YetuStream": "Assistente de Configuração — YetuStream",
    "🚀 Setup Wizard": "🚀 Assistente de Início",
    "Sample match configured for low-latency live streaming with YetuStream.": "Jogo de demonstração preparado para transmissão ao vivo de baixa latência no YetuStream.",
    "Unauthorized access.": "Acesso não autorizado.",
    "Failed to connect: ": "Falha ao ligar: ",
    " (Make sure Cloudflare proxy is set to DNS Only / Grey Cloud).": " (Confirme se o proxy da Cloudflare está definido como DNS Only / Nuvem Cinzenta).",
    "Successfully connected to Media Plane! HTTP %1$d response in %2$d ms.": "Ligação ao Media Plane bem-sucedida! Resposta HTTP %1$d em %2$d ms.",
    "Server responded with unexpected status code: %1$d (%2$d ms).": "O servidor respondeu com um código de estado inesperado: %1$d (%2$d ms).",
    "You do not have permission to access this page.": "Não tem permissão para aceder a esta página.",
    "Quick Setup Wizard": "Assistente de Configuração Rápida",
    "Set up your video server and broadcast defaults in a few steps.": "Configure o servidor de vídeo e os padrões da transmissão em poucos passos.",
    "VPS Server": "Servidor VPS",
    "Brand & Sport": "Marca e Desporto",
    "Match & OBS": "Jogo e OBS",
    "Step 1: Connect Video Server (Media Plane)": "Passo 1: Ligar o Servidor de Vídeo (Media Plane)",
    "YetuStream keeps video off your web host: MediaMTX in Docker handles streaming on your VPS, while WordPress manages matches, scoreboards, and the player.": "O YetuStream mantém o tráfego de vídeo fora do seu alojamento web: o MediaMTX em Docker trata da emissão na VPS, enquanto o WordPress gere os jogos, o placar e o player.",
    "One-command VPS installation:": "Instalação da VPS num comando:",
    "Copied!": "Copiado!",
    "Copy": "Copiar",
    "VPS HLS / LL-HLS Output URL (with /hls)": "URL de Saída HLS / LL-HLS da VPS (com /hls)",
    "Public HTTPS URL where Nginx delivers live streams to viewers.": "Endereço público HTTPS onde o Nginx entrega as transmissões ao vivo aos espectadores.",
    "RTMP Ingest URL (OBS Studio / Encoders)": "URL de Ingestão RTMP (OBS Studio / Codificadores)",
    "Port 1935 ingest address (use DNS Only / Grey Cloud on Cloudflare).": "Endereço de ingestão na porta 1935 (use DNS Only / Nuvem Cinzenta na Cloudflare).",
    "Webhook Secret Key (Internal Usage)": "Chave Secreta do Webhook (Uso Interno)",
    "Generate": "Gerar",
    "Connection Check": "Verificação de Ligação",
    "Test whether your VPS responds before continuing.": "Teste se a sua VPS responde antes de continuar.",
    "Test VPS Connection": "Testar Ligação à VPS",
    "Configure Later": "Configurar Mais Tarde",
    "Save and Continue ➔": "Guardar e Avançar ➔",
    "Step 2: Primary Sport & Visual Branding": "Passo 2: Modalidade Principal e Identidade Visual",
    "Customize player colors to match your club or channel, and set default sports rules.": "Personalize as cores do player para combinar com o seu clube ou canal e defina a modalidade padrão.",
    "Select Default Sport": "Selecionar Modalidade Padrão",
    "Channel / Platform Name": "Nome do Canal / Plataforma",
    "Scoreboard and Player Accent Color": "Cor Principal do Placar e Player",
    "⬅ Back": "⬅ Voltar",
    "Step 3: Create First Test Match": "Passo 3: Criar Primeiro Jogo de Teste",
    "Create a sample match with OBS Studio or vMix credentials already generated.": "Crie um jogo de demonstração com as credenciais para OBS Studio ou vMix já geradas.",
    "Yes, create a sample match now": "Sim, criar um jogo de demonstração agora",
    "Finish Setup 🎉": "Concluir Configuração 🎉",
    "Setup Complete — Ready to Stream": "Configuração Concluída — Tudo Pronto",
    "Your streaming server and match player settings are saved.": "As definições do servidor de vídeo e do player ficaram guardadas.",
    "Credentials to paste into OBS Studio / vMix:": "Dados para colar no OBS Studio / vMix:",
    "Server (RTMP URL):": "Servidor (URL RTMP):",
    "Stream Key:": "Chave da Transmissão (Stream Key):",
    "Watch Live Match in Browser": "Ver Jogo ao Vivo no Navegador",
    "Open Operator Panel": "Abrir Painel do Operador",
    "Go to YetuStream Dashboard": "Ir para o Painel YetuStream",
    "Testing...": "A testar...",
    "Connection error.": "Erro de ligação.",
    "AJAX request failed: ": "Falha no pedido AJAX: ",

    # Settings & Licensing UI
    "Streaming Server Settings": "Definições do Servidor de Vídeo",
    "Server Settings": "Definições do Servidor",
    "YetuStream — Settings": "YetuStream — Definições",
    "Diagnostic address rejected for security reasons.": "Endereço de diagnóstico rejeitado por motivos de segurança.",
    "Failed to connect to HLS VPS: ": "Falha ao ligar à VPS HLS: ",
    "Successfully connected to Media Plane! HTTP response %d in %d ms.": "Ligação ao Media Plane bem-sucedida! Resposta HTTP %d em %d ms.",
    "Server responded with unexpected HTTP status: %d (%d ms).": "O servidor respondeu com um estado HTTP inesperado: %d (%d ms).",
    "YetuStream — Streaming Server Settings": "YetuStream — Definições do Servidor de Vídeo",
    "PRO ACTIVE": "PRO ATIVO",
    "LITE": "LITE",
    "Set your MediaMTX VPS server URLs, viewer counter, default scoreboard styling, and license key.": "Defina os endereços do servidor VPS MediaMTX, o contador de espectadores, o estilo padrão do placar e a chave de licença.",
    "CodeCanyon / Envato Market Licensing": "Licenciamento CodeCanyon / Envato Market",
    "Your YetuStream PRO license is active. Unlimited channels, all 5 sports, custom scoreboard styles, Pre-Live Spots, and WooCommerce Pay-Per-View are unlocked.": "A sua licença YetuStream PRO está ativa. Canais ilimitados, 5 modalidades, estilos personalizados de placar, Vídeos Pré-Direto e Pay-Per-View WooCommerce estão desbloqueados.",
    "Enter your CodeCanyon Purchase Code to unlock unlimited channels, all 5 sports, custom scoreboard themes, and WooCommerce PPV.": "Introduza o seu Purchase Code do CodeCanyon para desbloquear canais ilimitados, todas as 5 modalidades, temas personalizados e Pay-Per-View com WooCommerce.",
    "Deactivate License": "Desativar Licença",
    "Activate PRO License": "Ativar Licença PRO",
    "Staging / Test VPS Environment:": "Ambiente de Testes / Staging:",
    "Use the demo key": "Use a chave de demonstração",
    "to test PRO features on a staging VPS.": "para testar as funcionalidades PRO numa VPS de testes.",
    "Insert Demo Key": "Inserir Chave de Demonstração",
    "Buyer:": "Comprador:",
    "License Type:": "Tipo de Licença:",
    "Active Support:": "Suporte Ativo:",
    "Lifetime": "Vitalício",
    "Where to find the Stream Key for OBS Studio?": "Onde encontrar a Chave de Transmissão para o OBS Studio?",
    "Each match generates its own stream key.": "Cada jogo gera a sua própria chave de transmissão.",
    "Go to": "Aceda a",
    "YetuStream > All Events": "YetuStream > Todos os Eventos",
    "edit your match, and copy the RTMP server and stream key from \"Broadcast Parameters for Operator\".": "edite o seu jogo e copie o servidor RTMP e a chave em \"Parâmetros de Transmissão\".",
    "RTMP Ingest URL": "URL de Ingestão RTMP",
    "Direct RTMP address for OBS Studio or vMix (no proxy). Example: rtmp://stream.bolayetu.com:1935": "Endereço RTMP direto para OBS Studio ou vMix (sem proxy). Exemplo: rtmp://stream.bolayetu.com:1935",
    "HLS / LL-HLS Output URL": "URL de Saída HLS / LL-HLS",
    "Must end with /hls. Example: https://live.bolayetu.com/hls": "Deve terminar em /hls. Exemplo: https://live.bolayetu.com/hls",
    "WebRTC URL (WHEP / WHIP)": "URL WebRTC (WHEP / WHIP)",
    "Optional WebRTC address for browser streaming. Example: https://live.bolayetu.com/webrtc": "Endereço WebRTC opcional para emitir pelo navegador. Exemplo: https://live.bolayetu.com/webrtc",
    "Webhook Secret Key (Internal)": "Chave Secreta do Webhook (Interna)",
    "Internal secret between MediaMTX and WordPress. Do not paste this into OBS Studio—use the match stream key in YetuStream > All Events.": "Segredo interno entre o MediaMTX e o WordPress. Não cole esta chave no OBS Studio — use a chave de transmissão do jogo em YetuStream > Todos os Eventos.",
    "MediaMTX API URL (Optional)": "URL da API do MediaMTX (Opcional)",
    "Lets WordPress read active viewer connections from MediaMTX on port :9997.": "Permite ao WordPress ler as ligações ativas diretamente do MediaMTX na porta :9997.",
    "Base Offset:": "Base Inicial:",
    "Multiplier:": "Multiplicador:",
    "Shows a live viewer badge (👁️ 1,250) on active matches. Formula: (Active Readers × Multiplier) + Base.": "Mostra um contador de espectadores (👁️ 1.250) nos jogos ao vivo. Fórmula: (Leitores Ativos × Multiplicador) + Base.",
    "Global Season Pass (All-Access)": "Passe de Época Global (Acesso Total)",
    "— No Global Season Pass Active —": "— Nenhum Passe Global Ativo —",
    "Customers who purchase this product get automatic access to every live match on your site.": "Os clientes que comprarem este produto ganham acesso automático a todos os jogos transmitidos no site.",
    "Default Player & Scoreboard Style": "Estilo Padrão do Player e Placar",
    "Default Theme:": "Tema Padrão:",
    "Default Position:": "Posição Padrão:",
    "Top Center": "Topo Centro",
    "Bottom Left": "Fundo Esquerdo",
    "Bottom Right": "Fundo Direito",
    "Default Scale:": "Escala Padrão:",
    "Compact": "Compacto",
    "Normal": "Normal",
    "Large": "Grande",
    "Applied whenever an individual match is set to \"Default (Plugin Settings)\".": "Aplicado sempre que um jogo estiver configurado com \"Padrão (Definições do Plugin)\".",
    "Global Station Watermark URL": "URL Global da Marca d'Água do Canal",
    "Corner logo shown across all broadcasts unless overridden per match.": "Logótipo de canto apresentado em todas as transmissões, salvo se substituído num jogo específico.",
    "Save Settings": "Guardar Definições",
    "MediaMTX Authentication Webhook": "Webhook de Autenticação do MediaMTX",
    "Copy this URL into authHTTPAddress in your VPS mediamtx.yml file:": "Copie este URL para a diretiva authHTTPAddress no ficheiro mediamtx.yml da sua VPS:",
    "cURL Connectivity Test": "Teste de Conectividade cURL",
    "Run this on your VPS to check that WordPress reaches the webhook endpoint:": "Execute este comando na sua VPS para confirmar se o WordPress responde ao webhook:",
    "How Shared Hosting + VPS Work Together": "Como o Alojamento Web e a VPS Trabalham em Conjunto",
    "WordPress (Web Host):": "WordPress (Alojamento Web):",
    "Handles match listings, scoreboards, ticket checks, and OBS/viewer authorization.": "Gere a lista de jogos, placares, validação de bilhetes e autorização de emissão.",
    "VPS (MediaMTX):": "VPS (MediaMTX):",
    "Receives RTMP video feeds and serves HLS/WebRTC segments directly to viewers.": "Recebe os sinais de vídeo RTMP e serve os segmentos HLS/WebRTC diretamente aos espectadores.",
    "No heavy load on WordPress:": "Sem carga pesada no WordPress:",
    "Video never passes through PHP, keeping hosting CPU and bandwidth usage low.": "O vídeo nunca passa pelo PHP, mantendo baixo o consumo de CPU e largura de banda no site.",
    "Testing connectivity...": "A testar conectividade...",
    "Sending HTTP ping to VPS...": "A enviar ping HTTP para a VPS...",
    "Test Again": "Testar Novamente",
    "Error connecting to VPS.": "Erro ao ligar à VPS.",
    "Local network error in WordPress.": "Erro de rede local no WordPress.",
    "Please enter your CodeCanyon Purchase Code.": "Por favor, introduza o seu Purchase Code do CodeCanyon.",
    "Validating with Envato...": "A validar na Envato...",
    "Verifying license...": "A verificar licença...",
    "Error contacting server.": "Erro ao contactar o servidor.",
    "Are you sure you want to deactivate the PRO license from this site?": "Tem a certeza que pretende desativar a licença PRO deste site?",
    "Deactivating...": "A desativar...",
    "Error deactivating.": "Erro ao desativar.",

    # License API messages
    "Exclusive YetuStream PRO Feature": "Funcionalidade Exclusiva YetuStream PRO",
    "You do not have permission to manage licenses.": "Não tem permissão para gerir licenças.",
    "Please enter the CodeCanyon Purchase Code.": "Por favor, introduza o Purchase Code do CodeCanyon.",
    "YetuStream PRO license activated. All PRO features are now unlocked.": "Licença YetuStream PRO ativada. Todas as funcionalidades PRO estão desbloqueadas.",
    "Error contacting Envato API: ": "Erro ao contactar a API da Envato: ",
    "Envato license verified and activated successfully!": "Licença Envato verificada e ativada com sucesso!",
    "Invalid or not found Purchase Code on CodeCanyon.": "Purchase Code inválido ou não encontrado no CodeCanyon.",
    "Invalid purchase code. Expected format: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx": "Purchase Code inválido. Formato esperado: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "You do not have permission to deactivate licenses.": "Não tem permissão para desativar licenças.",
    "License deactivated for this site.": "Licença desativada para este site.",

    # Upgrade & Lite vs PRO
    "Upgrade to YetuStream PRO — Unlimited Channels & Pay-Per-View": "Atualizar para YetuStream PRO — Canais Ilimitados e Pay-Per-View",
    "⭐ Upgrade to PRO": "⭐ Atualizar para PRO",
    "Simultaneous Streams Limit (YetuStream Lite)": "Limite de Transmissões em Simultâneo (YetuStream Lite)",
    "YetuStream Lite allows 1 active live broadcast at a time. More than one event is currently marked as LIVE. Upgrade to YetuStream PRO to run multiple concurrent streams across different fields or leagues.": "O YetuStream Lite permite 1 transmissão ativa de cada vez. Tem mais do que um evento marcado como AO VIVO. Atualize para o YetuStream PRO para emitir jogos em simultâneo noutros campos ou ligas.",
    "See PRO Features ➔": "Ver Funcionalidades PRO ➔",
    "Upgrade to YetuStream PRO": "Atualizar para YetuStream PRO",
    "Run unlimited concurrent live streams, sell match tickets or season passes through WooCommerce, customize 5 scoreboard themes, and broadcast across 5 sports.": "Faça transmissões em simultâneo sem limite de canais, venda bilhetes ou passes de época via WooCommerce, personalize 5 temas de placar e transmita em 5 modalidades.",
    "Get PRO on CodeCanyon ($49)": "Obter PRO no CodeCanyon ($49)",
    "Feature Comparison": "Comparação de Funcionalidades",
    "YetuStream Lite": "YetuStream Lite",
    "YetuStream PRO": "YetuStream PRO",
    "Concurrent Live Matches": "Jogos em Direto em Simultâneo",
    "1 Active Stream": "1 Transmissão Ativa",
    "Unlimited": "Ilimitadas",
    "Low-Latency HLS Player & Match Clock": "Player HLS de Baixa Latência e Cronómetro",
    "Included": "Incluído",
    "Included (+ optional WebRTC)": "Incluído (+ WebRTC opcional)",
    "WooCommerce Pay-Per-View & Season Passes": "Pay-Per-View WooCommerce e Passes de Época",
    "Not Included": "Não Incluído",
    "Signed Token Tickets": "Bilhetes com Tokens Assinados",
    "Mobile Field Operator Console": "Consola Móvel para Operador de Campo",
    "Sports Supported": "Modalidades Suportadas",
    "Football Only": "Apenas Futebol",
    "All 5 Sports": "Todas as 5 Modalidades",
    "Football, Basketball, Futsal, Handball, Volleyball": "Futebol, Basquetebol, Futsal, Andebol, Voleibol",
    "Scoreboard Visual Themes": "Temas Visuais do Placar",
    "Glassmorphism (1 Theme)": "Glassmorphism (1 Tema)",
    "5 TV & Arena Themes": "5 Temas de TV e Pavilhão",
    "Pre-Live Video Spot (MP4 Loop Before OBS)": "Vídeo Pré-Direto (Loop MP4 antes do OBS)",
    "Auto-Switch to Live": "Transição Automática para o Direto",
    "Custom Watermark & Ads": "Marca d'Água e Patrocinadores",
    "Player Footer Attribution": "Atribuição no Rodapé do Player",
    "Shows Lite Credit Link": "Mostra Link de Crédito Lite",
    "White-Label (Removed)": "White-Label (Removido)",
    "VoD Match Replay URL": "URL de Repetição VoD do Jogo",
    "Included (+ Pre-Live Spots)": "Incluído (+ Vídeos Pré-Direto)",
    "Updates & Technical Support": "Atualizações e Suporte Técnico",
    "Community Forum": "Fórum Comunitário",
    "6 Months Envato Support": "6 Meses de Suporte Envato",
    "Sell Match Tickets via WooCommerce": "Venda Bilhetes de Jogo no WooCommerce",
    "Sell single-game tickets or tournament passes using your existing WooCommerce payment gateways, protected by timed stream tokens.": "Venda bilhetes individuais ou passes de torneio usando os métodos de pagamento já configurados no WooCommerce, protegidos por tokens temporizados.",
    "Sideline Control on Any Phone": "Controlo na Linha Lateral em Qualquer Telemóvel",
    "Send a private operator link so staff at the venue can update scores, cards, sets, and clock stoppage time without logging into WordPress.": "Envie um link privado para que a equipa no recinto atualize golos, cartões, sets e compensação sem precisar de entrar no painel do WordPress.",
    "Self-Hosted with No Per-Minute Fees": "Alojamento Próprio Sem Taxas por Minuto",
    "One-time plugin license. Your VPS runs MediaMTX and Nginx directly, so you never pay streaming SaaS fees per viewer or minute.": "Licença única para o plugin. A sua VPS corre o MediaMTX e o Nginx diretamente, sem pagar mensalidades nem taxas por espectador ou minuto.",
    "Get YetuStream PRO": "Obter YetuStream PRO",

    # SportsPress
    "🏆 SportsPress Integration": "🏆 Integração com SportsPress",
    "Link this broadcast to a match recorded in SportsPress to import teams, crests, and schedule.": "Associe esta transmissão a um jogo registado no SportsPress para importar equipas, emblemas e calendário.",
    "— Not linked to SportsPress —": "— Não associado ao SportsPress —",
    "Import Teams and Crests": "Importar Equipas e Emblemas",
    "Please select a SportsPress match first.": "Selecione primeiro um jogo do SportsPress.",
    "Syncing data...": "A sincronizar dados...",
    "Data imported successfully!": "Dados importados com sucesso!",
    "Failed to import data.": "Falha ao importar dados.",
    "Communication error.": "Erro de comunicação.",
    "Unauthorized": "Não autorizado",
    "Invalid SportsPress match": "Jogo do SportsPress inválido",

    # REST API & Plugin Action Links
    "Too many failed authentication attempts. Temporary block active.": "Demasiadas tentativas de autenticação falhadas. Bloqueio temporário ativo.",
    "Invalid MediaMTX webhook secret.": "Chave secreta do webhook MediaMTX inválida.",
    "Stream channel not found.": "Canal de transmissão não encontrado.",
    "This broadcast requires a Pay-Per-View access token.": "Esta transmissão requer um token de acesso Pay-Per-View.",
    "Invalid or expired playback token, or ticket not purchased.": "Token de reprodução inválido ou expirado, ou bilhete não adquirido.",
    "Missing path or stream key.": "Falta o path ou a stream key.",
    "Stream authorized via Master Webhook Secret.": "Transmissão autorizada via Chave Mestra do Webhook.",
    "No channel matches this slug (%s). Create an event under YetuStream > All Events.": "Nenhum canal corresponde a este slug (%s). Crie um evento em YetuStream > Todos os Eventos.",
    "Invalid stream key for channel %s.": "Chave de transmissão inválida para o canal %s.",
    "Stream authorized.": "Transmissão autorizada.",
    "Stream disconnect logged.": "Desligamento da transmissão registado.",
    "Unsupported stream action.": "Ação de transmissão não suportada.",
    "Event not found": "Evento não encontrado",
    'Event type "%1$s" is not valid for sport %2$s.': 'O tipo de lance "%1$s" não é válido para a modalidade %2$s.',
    "Maximum limit of 100 match events reached for this match.": "Limite máximo de 100 lances atingido para este jogo.",
    "Event added successfully.": "Lance adicionado com sucesso.",
    "Event removed successfully.": "Lance removido com sucesso.",
    "Invalid event action": "Ação de evento inválida",
    "Operator security key regenerated successfully.": "Chave de segurança do operador regenerada com sucesso.",
    "Set %1$d Won (%2$d-%3$d)": "Set %1$d ganho (%2$d-%3$d)",
    "Sets record: %1$d-%2$d": "Sets: %1$d-%2$d",
    "Set %d concluded successfully.": "Set %d concluído com sucesso.",
    "Invalid set action": "Ação de set inválida",
    "Settings": "Definições",
    "Docs": "Documentação",
}

# Brazilian Portuguese overrides (inherits everything else from PT_TRANSLATIONS)
PT_BR_OVERRIDES = {
    "Sports Events": "Eventos Esportivos",
    "Sports Event": "Evento Esportivo",
    "Add New Sports Event": "Adicionar Novo Evento Esportivo",
    "New Sports Event": "Novo Evento Esportivo",
    "Edit Sports Event": "Editar Evento Esportivo",
    "View Sports Event": "Ver Evento Esportivo",
    "No sports events found.": "Nenhum evento esportivo encontrado.",
    "No matches found.": "Nenhuma partida encontrada.",
    "Home Team": "Time da Casa",
    "Away Team": "Time Visitante",
    "1st Half": "1º Tempo",
    "2nd Half": "2º Tempo",
    "1st Quarter": "1º Quarto",
    "2nd Quarter": "2º Quarto",
    "3rd Quarter": "3º Quarto",
    "4th Quarter": "4º Quarto",
    "Extra Time": "Prorrogação",
    "Extra Time 1": "Prorrogação (1º)",
    "Extra Time 2": "Prorrogação (2º)",
    "Overtime": "Prorrogação",
    "Penalties": "Pênaltis",
    "Goal": "Gol",
    "GOAL": "GOL",
    "GOAL!": "GOL!",
    "Penalty Missed": "Pênalti Perdido",
    "7m Missed": "7m Perdido",
    "Basketball": "Basquete",
    "Handball": "Handebol",
    "Volleyball": "Vôlei",
    "All 5 Sports": "Todas as 5 Modalidades",
    "Football, Basketball, Futsal, Handball, Volleyball": "Futebol, Basquete, Futsal, Handebol, Vôlei",
    "Broadcast Status:": "Status da Transmissão:",
    "Match Status": "Status da Partida",
    "Status": "Status",
    "View Live": "Ver Ao Vivo",
    "Watch Live": "Assistir Ao Vivo",
    "Watch Live Match in Browser": "Assistir ao Jogo Ao Vivo no Navegador",
    "Watch Live: ": "Assistir ao vivo: ",
    "GO TO LIVE": "IR PARA AO VIVO",
    "Live": "Ao Vivo",
    "Sport / Discipline:": "Esporte / Modalidade:",
    "Competition / Tournament:": "Campeonato / Torneio:",
    "Team Names": "Nomes dos Times",
    "Club Logos / Crests": "Escudos dos Clubes",
    "Display Scoreboard on Screen:": "Exibir Placar na Tela:",
    "Screen Position:": "Posição na Tela:",
    "Score": "Placar",
    "Compact (Mobile Friendly)": "Compacto (Para Celular)",
    "Live Match Operator Console (Mobile Scoreboard & Clock):": "Console de Operador do Jogo (Placar e Cronômetro no Celular):",
    "Send this secure link via WhatsApp or email so stadium operators can update scores and the match clock on mobile without WordPress login:": "Envie este link seguro por WhatsApp ou e-mail para que a equipe no estádio atualize o placar e o cronômetro pelo celular sem fazer login no WordPress:",
    "Mobile / Field Mode": "Modo Campo / Celular",
    "Team:": "Time:",
    "Winning Team for this Set:": "Time Vencedor deste Set:",
    "⏸️ PAUSE TIMER": "⏸️ PAUSAR CRONÔMETRO",
    "▶️ START TIMER": "▶️ INICIAR CRONÔMETRO",
    "Start/Pause Timer": "Iniciar/Pausar Cronômetro",
    "Reset the match timer to 00:00?": "Resetar o cronômetro do jogo para 00:00?",
    "🔄 Timer reset to 00:00": "🔄 Cronômetro resetado para 00:00",
    "▶️ Timer running": "▶️ Cronômetro rodando",
    "⏸️ Timer paused": "⏸️ Cronômetro pausado",
    "Broadcast ended. Thank you for watching.": "Transmissão encerrada. Obrigado por assistir.",
    "Waiting for the live stream signal...": "Aguardando o sinal da transmissão ao vivo...",
    "Waiting for OBS or encoder signal... Reconnecting automatically.": "Aguardando o sinal do OBS ou codificador... Reconectando automaticamente.",
    "Syncing data...": "Sincronizando dados...",
    "Syncing with stream...": "Sincronizando com o stream...",
    "Testing...": "Testando...",
    "Testing connectivity...": "Testando conectividade...",
    "Sending HTTP ping to VPS...": "Enviando ping HTTP para a VPS...",
    "Validating with Envato...": "Validando na Envato...",
    "Verifying license...": "Verificando licença...",
    "Deactivating...": "Desativando...",
    "⏳ Creating ticket...": "⏳ Criando ingresso...",
    "Buy PPV Ticket": "Comprar Ingresso PPV",
    "Buy Access Ticket": "Comprar Ingresso de Acesso",
    "Create Ticket": "Criar Ingresso",
    "🎟️ Create Ticket": "🎟️ Criar Ingresso",
    "Active Ticket:": "Ingresso Ativo:",
    "Linked Ticket Product:": "Produto / Ingresso Vinculado:",
    "Digital Ticket: %1$s vs %2$s": "Ingresso Digital: %1$s vs %2$s",
    "Pay-Per-View access ticket for %1$s vs %2$s.": "Ingresso de acesso Pay-Per-View para %1$s vs %2$s.",
    "Digital ticket created successfully!": "Ingresso digital criado com sucesso!",
    "Ticket created and linked successfully!": "Ingresso criado e vinculado com sucesso!",
    "Failed to create ticket.": "Falha ao criar ingresso.",
    "Failed to create WooCommerce product.": "Falha ao criar produto no WooCommerce.",
    "Communication error while creating ticket.": "Erro de comunicação ao criar ingresso.",
    "Access tickets are temporarily unavailable.": "Os ingressos de acesso estão temporariamente indisponíveis.",
    "Your Ticket Is Active!": "Seu Ingresso Está Ativo!",
    'Your purchase for "%s" is confirmed.': 'Sua compra de "%s" foi confirmada.',
    "Customers who purchase this Season Pass will automatically have access to this match without needing an individual ticket.": "Clientes que comprarem este Passe de Temporada terão acesso automático a esta partida sem precisar de ingresso individual.",
    "Log In to Watch": "Fazer Login para Assistir",
    "Log In": "Fazer Login",
    "Registered": "Cadastrados",
    "Registered Members": "Membros Cadastrados",
    "👤 Registered Users Only": "👤 Apenas Usuários Cadastrados",
    "Connected to server": "Conectado ao servidor",
    "Server connection lost": "Conexão com o servidor perdida",
    "Connection Check": "Verificação de Conexão",
    "Test VPS Connection": "Testar Conexão com a VPS",
    "Connection error.": "Erro de conexão.",
    "Error connecting to VPS.": "Erro ao conectar à VPS.",
    "Failed to connect: ": "Falha ao conectar: ",
    "Failed to connect to HLS VPS: ": "Falha ao conectar à VPS HLS: ",
    "Successfully connected to Media Plane! HTTP %1$d response in %2$d ms.": "Conectado ao Media Plane! Resposta HTTP %1$d em %2$d ms.",
    "Successfully connected to Media Plane! HTTP response %d in %d ms.": "Conectado ao Media Plane! Resposta HTTP %d em %d ms.",
    "Server responded with unexpected status code: %1$d (%2$d ms).": "O servidor respondeu com código inesperado: %1$d (%2$d ms).",
    "Server responded with unexpected HTTP status: %d (%d ms).": "O servidor respondeu com status HTTP inesperado: %d (%d ms).",
    "Settings": "Configurações",
    "YetuStream — Settings": "YetuStream — Configurações",
    "Streaming Server Settings": "Configurações do Servidor de Vídeo",
    "Server Settings": "Configurações do Servidor",
    "YetuStream — Streaming Server Settings": "YetuStream — Configurações do Servidor de Vídeo",
    "Save Settings": "Salvar Configurações",
    "Default Theme:": "Tema Padrão:",
    "Default Position:": "Posição Padrão:",
    "Default Scale:": "Escala Padrão:",
    "Normal (Default)": "Normal (Padrão)",
    "↖️ Top Left (Default)": "↖️ Topo Esquerdo (Padrão)",
    "Disabled / Hidden by default": "Desativado / Oculto por padrão",
    "Broadcast via Browser (WebRTC WHIP)": "Transmitir pelo Navegador (WebRTC WHIP)",
    "Copy this URL into authHTTPAddress in your VPS mediamtx.yml file:": "Copie esta URL para a diretiva authHTTPAddress no arquivo mediamtx.yml da sua VPS:",
    "Save and Continue ➔": "Salvar e Continuar ➔",
    "Save and Broadcast": "Salvar e Transmitir",
    "✅ Event saved.": "✅ Evento salvo.",
    "⚠️ Could not save set.": "⚠️ Não foi possível salvar o set.",
    "⚠️ Could not save event.": "⚠️ Não foi possível salvar o evento.",
    "You do not have permission to access this page.": "Você não tem permissão para acessar esta página.",
    "You do not have permission to manage licenses.": "Você não tem permissão para gerenciar licenças.",
    "You do not have permission to deactivate licenses.": "Você não tem permissão para desativar licenças.",
    "Your streaming server and match player settings are saved.": "Suas configurações de servidor de vídeo e player foram salvas.",
    "Your YetuStream PRO license is active. Unlimited channels, all 5 sports, custom scoreboard styles, Pre-Live Spots, and WooCommerce Pay-Per-View are unlocked.": "Sua licença YetuStream PRO está ativa. Canais ilimitados, todas as 5 modalidades, estilos personalizados de placar, Vídeos Pré-Live e Pay-Per-View WooCommerce estão liberados.",
    "The RTMP Server and Stream Key for this match are ready below in": "O Servidor RTMP e a Chave de Transmissão desta partida estão logo abaixo em",
    "How Shared Hosting + VPS Work Together": "Como a Hospedagem Web e a VPS Trabalham Juntas",
    "WordPress (Web Host):": "WordPress (Hospedagem Web):",
    "No heavy load on WordPress:": "Sem carga pesada no WordPress:",
    "Starts muted so autoplay works on desktop and mobile browsers (with an Unmute button).": "Inicia sem som para o autoplay funcionar nos navegadores de computador e celular (com botão para ativar o áudio).",
    "Or save with the Season Pass (All Matches):": "Ou economize com o Passe de Temporada (Todos os Jogos):",
    "Sideline Control on Any Phone": "Controle na Beira do Campo em Qualquer Celular",
    "Send a private operator link so staff at the venue can update scores, cards, sets, and clock stoppage time without logging into WordPress.": "Envie um link privado para que a equipe no estádio atualize gols, cartões, sets e acréscimos sem fazer login no WordPress.",
    "Stoppage / Extra Time:": "Acréscimos:",
    "min stoppage time": "min de acréscimo",
    "Stoppage time cleared": "Acréscimos removidos",
    "Score reverted to": "Placar corrigido para",
    "🏆 Set saved.": "🏆 Set salvo.",
}

def generate_po(extracted, locale_code, lang_name, po_path: Path, overrides=None):
    lines = [
        f'# Portuguese ({locale_code}) translation for YetuStream Live.',
        '# Copyright (C) 2026 YetuStream Team',
        '# This file is distributed under the GPLv2 or later.',
        'msgid ""',
        'msgstr ""',
        '"Project-Id-Version: YetuStream 1.5.0\\n"',
        '"Report-Msgid-Bugs-To: https://docs.bolayetu.com\\n"',
        '"POT-Creation-Date: 2026-11-11 13:20+0000\\n"',
        '"PO-Revision-Date: 2026-11-11 13:20+0000\\n"',
        '"Last-Translator: YetuStream Team <support@bolayetu.com>\\n"',
        f'"Language-Team: {lang_name} <support@bolayetu.com>\\n"',
        f'"Language: {locale_code}\\n"',
        '"MIME-Version: 1.0\\n"',
        '"Content-Type: text/plain; charset=UTF-8\\n"',
        '"Content-Transfer-Encoding: 8bit\\n"',
        '"Plural-Forms: nplurals=2; plural=(n > 1);\\n"',
        ''
    ]

    translated_count = 0
    total_count = len(extracted)

    for key, occurrences in sorted(extracted.items(), key=lambda x: str(x[0])):
        if isinstance(key, tuple):
            msgctxt, msgid = key
        else:
            msgctxt, msgid = None, key

        ref_lines = [f"#: {rel}:{line}" for rel, line, _ in occurrences]
        lines.append("\n".join(ref_lines))

        if msgctxt:
            lines.append(f'msgctxt "{msgctxt}"')

        escaped_id = msgid.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n"\n"')
        lines.append(f'msgid "{escaped_id}"')

        # Lookup translation (locale override first, then base PT_TRANSLATIONS)
        trans = (overrides or {}).get(msgid) or PT_TRANSLATIONS.get(msgid, "")
        if trans:
            translated_count += 1
            escaped_trans = trans.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n"\n"')
            lines.append(f'msgstr "{escaped_trans}"')
        else:
            lines.append('msgstr ""')
        lines.append('')

    po_path.write_text('\n'.join(lines), encoding="utf-8")
    print(f"Generated PO ({locale_code}): {translated_count}/{total_count} strings translated -> {po_path}")


def compile_mo(po_path: Path, mo_path: Path):
    """
    Compiles a .po file to GNU gettext binary .mo format.
    Standard .mo format:
    Magic number: 0x950412de
    File format revision: 0
    Number of strings: N
    Offset of table with original strings: O
    Offset of table with translation strings: T
    Size of hashing table: S
    Offset of hashing table: H
    """
    content = po_path.read_text(encoding="utf-8")

    entries = {} # original -> translation
    current_ctxt = None
    current_id = None
    current_str = None
    state = None

    def clean_str(raw_list):
        return "".join(raw_list).replace(r'\"', '"').replace(r'\n', '\n').replace(r'\t', '\t').replace(r'\\', '\\')

    raw_id = []
    raw_str = []
    raw_ctxt = []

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

    # Filter only non-empty translations for .mo compilation (except header "")
    keys = sorted(entries.keys())
    # Ensure header is first
    header_key = ""
    header_val = (
        "Project-Id-Version: YetuStream 1.5.0\n"
        "MIME-Version: 1.0\n"
        "Content-Type: text/plain; charset=UTF-8\n"
        "Content-Transfer-Encoding: 8bit\n"
        "Plural-Forms: nplurals=2; plural=(n > 1);\n"
    )
    all_keys = [header_key] + [k for k in keys if k and entries[k]]
    
    N = len(all_keys)
    
    # Offsets and tables
    # Header: 7 unsigned ints = 28 bytes
    # Originals table: N * 2 ints = N * 8 bytes
    # Translations table: N * 2 ints = N * 8 bytes
    O = 28
    T = O + N * 8
    
    orig_data = b""
    trans_data = b""
    
    orig_table = []
    trans_table = []
    
    data_start = T + N * 8
    current_orig_offset = data_start
    
    # First pack all orig strings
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
        
    # Build binary output
    # Magic number: 0x950412de
    mo_bytes = bytearray()
    mo_bytes += struct.pack('<I', 0x950412de) # magic
    mo_bytes += struct.pack('<I', 0)          # revision
    mo_bytes += struct.pack('<I', N)          # number of strings
    mo_bytes += struct.pack('<I', O)          # offset of original strings table
    mo_bytes += struct.pack('<I', T)          # offset of translation strings table
    mo_bytes += struct.pack('<I', 0)          # size of hashing table
    mo_bytes += struct.pack('<I', 0)          # offset of hashing table
    
    for length, offset in orig_table:
        mo_bytes += struct.pack('<II', length, offset)
        
    for length, offset in trans_table:
        mo_bytes += struct.pack('<II', length, offset)
        
    mo_bytes += orig_data
    mo_bytes += trans_data
    
    mo_path.write_bytes(mo_bytes)
    print(f"Compiled MO binary with {N} items: {mo_path} ({len(mo_bytes)} bytes)")


def main():
    LANG_DIR.mkdir(parents=True, exist_ok=True)
    print(f"Scanning codebase for gettext strings in {PLUGIN_DIR}...")
    extracted = extract_strings_from_files()
    print(f"Total unique string entities extracted: {len(extracted)}")

    pot_file = LANG_DIR / "yetustream.pot"
    generate_pot(extracted, pot_file)

    # pt_PT
    po_pt_file = LANG_DIR / "yetustream-pt_PT.po"
    mo_pt_file = LANG_DIR / "yetustream-pt_PT.mo"
    generate_po(extracted, "pt_PT", "Portuguese (Portugal)", po_pt_file)
    compile_mo(po_pt_file, mo_pt_file)

    # pt_BR
    po_br_file = LANG_DIR / "yetustream-pt_BR.po"
    mo_br_file = LANG_DIR / "yetustream-pt_BR.mo"
    generate_po(extracted, "pt_BR", "Portuguese (Brazil)", po_br_file, overrides=PT_BR_OVERRIDES)
    compile_mo(po_br_file, mo_br_file)

    print("\n✅ Internationalization files created and compiled successfully!")

if __name__ == "__main__":
    main()
