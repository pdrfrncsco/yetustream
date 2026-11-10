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
        '"POT-Creation-Date: 2026-11-10 15:30+0000\\n"',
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

# Translation dictionary mapping English source strings to Portuguese (pt_PT / pt_BR)
PT_TRANSLATIONS = {
    # Plugin meta & headers
    "YetuStream Live — Ultra low-latency sports streaming with real-time scoreboards, WooCommerce Pay-Per-View, live match operator console, and multi-sport scoreboard presets.": "YetuStream Live — Streaming desportivo de ultra-baixa latência com placares ao vivo, Pay-Per-View com WooCommerce, consola de operador e predefinições multi-desporto.",
    "Sport Events": "Eventos Desportivos",
    "Sport Event": "Evento Desportivo",
    "Add New Event": "Adicionar Novo Evento",
    "New Sport Event": "Novo Evento Desportivo",
    "Edit Event": "Editar Evento",
    "View Event": "Ver Evento",
    "All Sport Events": "Todos os Eventos Desportivos",
    "Search Events": "Pesquisar Eventos",
    "No events found": "Nenhum evento encontrado",
    "No events found in Trash": "Nenhum evento encontrado no Lixo",
    "Live sports broadcast channel": "Canal de transmissão desportiva ao vivo",
    
    # Sports & periods
    "Football / Soccer": "Futebol",
    "Basketball": "Basquetebol",
    "Futsal": "Futsal",
    "Handball": "Andebol",
    "Volleyball": "Voleibol",
    "Home Team": "Equipa Casa",
    "Away Team": "Equipa Visitante",
    "Home": "Casa",
    "Away": "Visitante",
    "1st Half": "1ª Parte",
    "Half Time": "Intervalo",
    "2nd Half": "2ª Parte",
    "Extra Time (1st)": "Prolongamento (1ª Parte)",
    "Extra Time (2nd)": "Prolongamento (2ª Parte)",
    "Penalties": "Grandes Penalidades",
    "Ended": "Terminado",
    "1st Quarter": "1º Quarto",
    "2nd Quarter": "2º Quarto",
    "3rd Quarter": "3º Quarto",
    "4th Quarter": "4º Quarto",
    "Overtime": "Prolongamento",
    "1st Set": "1º Set",
    "2nd Set": "2º Set",
    "3rd Set": "3º Set",
    "4th Set": "4º Set",
    "5th Set (Tie-Break)": "5º Set (Tie-Break)",
    "%dth Set": "%dº Set",
    
    # Operator
    "Sport Event Operator": "Operador de Evento Desportivo",
    "Live Match Operator": "Operador de Jogo ao Vivo",
    "Live Sports Operator Console": "Consola do Operador Desportivo ao Vivo",
    "Tactile Operator Screen": "Ecrã Tátil do Operador",
    "Open Operator Console": "Abrir Consola do Operador",
    "Sound: ON": "Som: ON",
    "Sound: OFF": "Som: OFF",
    "Toggle Sound Effects": "Alternar Efeitos Sonoros",
    "Regenerate Secret Security Token": "Regenerar Token Secreto de Segurança",
    "New Token": "Novo Token",
    "Copy Link": "Copiar Link",
    "Copy secure link for field operator": "Copiar link seguro para o operador de campo",
    "View public broadcast on player": "Ver transmissão pública no player",
    "View Live": "Ver Live",
    "Active Connection to Server": "Ligação Ativa ao Servidor",
    "Sport decided by Sets and Points. The timer below can be used freely to measure total match duration.": "Modalidade disputada por Sets e Pontos. O cronómetro abaixo pode ser usado livremente para medir a duração total da partida.",
    "⏸️ PAUSE TIMER": "⏸️ PAUSAR CRONÓMETRO",
    "▶️ START TIMER": "▶️ INICIAR CRONÓMETRO",
    "Reset to 00:00": "Repor a 00:00",
    "Reset": "Repor",
    "Quick Period Transitions:": "Transições Rápidas de Período:",
    "Stoppage / Extra Time:": "Tempo Extra / Compensação:",
    "Clear": "Limpar",
    "Sets Control (Volleyball)": "Controlo de Sets (Voleibol)",
    "Finish Current Set": "Concluir Set Atual",
    "Sets Won": "Sets Vencidos",
    "Set %d in progress": "Set %d em curso",
    "Set %1$s: %2$d-%3$d": "Set %1$s: %2$d-%3$d",
    "No sets completed yet": "Nenhum set concluído ainda",
    "Undo / Reduce score": "Anular / Reduzir pontuação",
    "Undo": "Anular",
    "Match Events Timeline": "Linha do Tempo de Acontecimentos",
    "Add Event": "Adicionar Evento",
    "Remove event": "Remover acontecimento",
    "No events recorded for this match yet.": "Nenhum acontecimento registado nesta partida ainda.",
    "Record Event": "Registar Acontecimento",
    "Event Type:": "Tipo de Evento:",
    "Team:": "Equipa:",
    "Minute / Time:": "Minuto / Tempo:",
    "Player Name / Number:": "Nome / Nº do Jogador:",
    "e.g. 9 - Tiago Azulão": "Ex: 9 - Tiago Azulão",
    "Optional Details:": "Detalhes Opcionais:",
    "e.g. Penalty / Out #7 In #11": "Ex: Grande penalidade / Sai nº 7 entra nº 11",
    "Cancel": "Cancelar",
    "Save and Broadcast": "Gravar e Transmitir",
    "Confirm the set score to archive points and advance the set counter:": "Confirme o resultado do set para arquivar os pontos e avançar a contagem de sets:",
    "Winning Team for this Set:": "Equipa Vencedora deste Set:",
    "Archive Set and Continue": "Arquivar Set e Continuar",
    "Start/Pause Timer": "Iniciar/Pausar Cronómetro",
    "Event": "Evento",
    "🔊 Sound effects enabled": "🔊 Efeitos sonoros ativados",
    "🔇 Sound effects disabled": "🔇 Efeitos sonoros desativados",
    "⚠️ Network synchronization error": "⚠️ Erro de rede na sincronização",
    "▶️ Timer running": "▶️ Cronómetro em andamento",
    "⏸️ Timer paused": "⏸️ Cronómetro pausado",
    "Are you sure you want to reset the timer to 00:00?": "Tem a certeza que pretende repor o cronómetro a 00:00?",
    "🔄 Timer reset to 00:00": "🔄 Cronómetro reposto a 00:00",
    "Do you really want to mark this match as ENDED? The status will change to ended.": "Deseja realmente marcar esta partida como TERMINADA? O status passará para finalizado.",
    "Period changed to:": "Período alterado para:",
    "min stoppage time": "min de compensação",
    "Stoppage time cleared": "Compensação removida",
    "Score reverted to": "Pontuação revertida para",
    "🏆 Set successfully archived!": "🏆 Set arquivado com sucesso!",
    "🏆 Match concluded by sets won!": "🏆 Partida concluída por Sets vencidos!",
    "⚠️ Error archiving set": "⚠️ Erro ao arquivar set",
    "✅ Event recorded!": "✅ Acontecimento registado!",
    "⚠️ Error recording event": "⚠️ Erro ao registar evento",
    "Are you sure you want to remove this event?": "Tem a certeza que pretende remover este acontecimento?",
    "Event removed": "Acontecimento removido",
    "Do you really want to generate a new Secret Token for this match?\n\nThe previous link will stop working immediately for security reasons.": "Deseja realmente gerar um novo Token Secreto para este jogo?\n\nO link anterior deixará de funcionar imediatamente por motivos de segurança.",
    "🔑 New security token generated!": "🔑 Novo Token de segurança gerado!",
    "📋 Operator link copied to clipboard!": "📋 Link do Operador copiado para a área de transferência!",
    "Operator [%1$s]: %2$s vs %3$s — YetuStream": "Operador [%1$s]: %2$s vs %3$s — YetuStream",

    # Player & Shortcodes
    "Sport event not specified or invalid.": "Evento desportivo não especificado ou inválido.",
    "Spot • Coming Soon": "Spot • Em Breve",
    "LIVE": "AO VIVO",
    "ENDED": "TERMINADO",
    "UPCOMING": "EM BREVE",
    "Official Sponsor": "Patrocinador Oficial",
    "Close Banner": "Fechar Banner",
    "GOAL!": "GOLO!",
    "Unmute": "Ativar som",
    "Back to live broadcast": "Voltar à transmissão em tempo real",
    "GO TO LIVE": "IR PARA DIRETO",
    "Toggle Scoreboard on Screen (Shortcut: S)": "Ligar / Desligar Placar na Tela (Atalho: S)",
    "Toggle Scoreboard": "Alternar Placar",
    "Theater Mode / Full Window with Scoreboard (Shortcut: T)": "Modo Cinema / Ecrã Total com Placar (Atalho: T)",
    "Theater Mode": "Modo Cinema",
    "Mini-Player Picture-in-Picture (Shortcut: P)": "Mini-Player Picture-in-Picture (Atalho: P)",
    "Picture-in-Picture": "Picture-in-Picture",
    "Broadcast ended. Thank you for watching!": "Transmissão finalizada. Obrigado por assistir!",
    "Waiting for the live broadcast signal...": "A aguardar o início da transmissão ao vivo...",
    "Auto-reconnect active.": "Auto-reconexão ativa.",
    "Live sports streaming via": "Transmissão desportiva via",
    "Get PRO (White-Label & TV Themes) ➔": "Obter PRO (White-Label & Temas de TV) ➔",
    "All Matches": "Todos os Jogos",
    "Live": "Em Direto",
    "Upcoming": "Próximos",
    "Results": "Resultados",
    "Official Match": "Partida Oficial",
    "Buy PPV Ticket": "Comprar Bilhete PPV",
    "Watch Live": "Assistir em Direto",
    "View Results / Replay": "Ver Resultados / Resumo",
    "Details & Reminder": "Detalhes & Lembrete",
    "No matches found.": "Nenhuma partida encontrada.",
    "Please check back later for new broadcasts.": "Volte mais tarde para novas transmissões.",
    "Real-Time": "Tempo Real",
    "No match events recorded yet.": "Ainda sem acontecimentos registados na partida.",
    "Share Broadcast:": "Partilhar Transmissão:",
    "Watch Live: ": "Assistir ao vivo: ",
    "Copy Link": "Copiar Link",
    "Match Information": "Informações do Jogo",
    "Match Status": "Estado da Partida",
    "Access": "Acesso",
    "Pay-Per-View (Ticket Required)": "Pay-Per-View (Bilhete Requerido)",
    "Registered Members": "Membros Registados",
    "Free Access": "Acesso Livre",
    "⏳ Scheduled": "⏳ Agendado",
    "🔴 Live Broadcast / LIVE": "🔴 Em Direto / AO VIVO",
    "🏁 Ended": "🏁 Terminado",

    # Paywall & PPV
    "Digital Ticket: %1$s vs %2$s": "Bilhete Digital: %1$s vs %2$s",
    "Pay-Per-View access ticket for the live stream of %1$s vs %2$s on the YetuStream platform.": "Bilhete de acesso Pay-Per-View para a transmissão ao vivo de %1$s vs %2$s na plataforma YetuStream.",
    "Permission denied.": "Permissão negada.",
    "Invalid event ID.": "ID do evento inválido.",
    "Ticket created and linked successfully!": "Bilhete criado e vinculado com sucesso!",
    "Failed to create WooCommerce product.": "Falha ao criar produto WooCommerce.",
    "Your Access Ticket is Active!": "O seu Bilhete de Acesso está Ativo!",
    'Your purchase for the event "%s" was confirmed successfully.': 'A sua compra para o evento "%s" foi confirmada com sucesso.',
    "Go to Live Broadcast Now": "Ir para a Transmissão ao Vivo Agora",
    "This live stream is exclusive to registered members.": "Esta transmissão ao vivo é exclusiva para membros registados.",
    "Log In to Watch": "Iniciar Sessão para Assistir",
    "This live event requires a Pay-Per-View digital ticket.": "Este evento ao vivo requer bilhete digital Pay-Per-View.",
    "Buy Access Ticket": "Comprar Bilhete de Acesso",
    "Log In": "Iniciar Sessão",
    "Buy as Guest": "Comprar como Convidado",
    "Access tickets are temporarily unavailable.": "Bilhetes de acesso temporariamente indisponíveis.",
    "Or save with the Season Pass (All Matches):": "Ou poupe com o Passe de Temporada Completo (Todos os Jogos):",

    # Setup Wizard
    "Setup Wizard — YetuStream": "Assistente de Configuração — YetuStream",
    "🚀 Setup Wizard": "🚀 Assistente de Início",
    "Official opening match streamed with ultra low latency by YetuStream Live.": "Partida de abertura oficial transmitida com baixa latência pelo YetuStream Live.",
    "Unauthorized access.": "Acesso não autorizado.",
    "Failed to connect: ": "Falha ao conectar: ",
    " (Make sure Cloudflare proxy is GREY CLOUD / DNS Only).": " (Certifique-se de que a Nuvem da Cloudflare está em CINZENTA / DNS Only).",
    "Successfully connected to Media Plane! HTTP %1$d response in %2$d ms.": "Conectado com sucesso ao Media Plane! Resposta HTTP %1$d em %2$d ms.",
    "Server responded with unexpected status code: %1$d (%2$d ms).": "O servidor respondeu com código inesperado: %1$d (%2$d ms).",
    "You do not have permission to access this page.": "Não tem permissão para aceder a esta página.",
    "Quick Setup Wizard": "Assistente de Configuração Rápida",
    "Configure your live sports streaming infrastructure in under 2 minutes.": "Configure a sua infraestrutura de streaming desportivo ao vivo em menos de 2 minutos.",
    "VPS Server": "Servidor VPS",
    "Brand & Sport": "Marca & Desporto",
    "Match & OBS": "Partida & OBS",
    "Step 1: Connect Video Server (Media Plane)": "Passo 1: Conectar o Servidor de Vídeo (Media Plane)",
    "YetuStream uses a decoupled architecture: videos are processed by your VPS (Docker + MediaMTX) while WordPress manages scoreboards and the web player.": "O YetuStream utiliza uma arquitetura desacoplada: os vídeos são processados pela sua VPS (com Docker e MediaMTX) e o WordPress comanda o placar e o player.",
    "One-command VPS installation:": "Instalação da VPS em 1 comando:",
    "Copied!": "Copiado!",
    "Copy": "Copiar",
    "VPS HLS / LL-HLS Output URL (with /hls)": "URL de Saída HLS / LL-HLS da VPS (com /hls)",
    "Secure HTTPS URL where Nginx delivers live streams to the player.": "Endereço seguro HTTPS onde o Nginx entrega as transmissões para o player.",
    "RTMP Ingest URL (OBS Studio / Encoders)": "URL de Ingestão RTMP (OBS Studio / Encoders)",
    "Port 1935 ingest URL (Grey Cloud / DNS Only on Cloudflare).": "Endereço da porta 1935 (com Nuvem Cinzenta no Cloudflare).",
    "Webhook Secret Key (Internal Usage)": "Chave Secreta do Webhook (Uso Interno)",
    "Generate": "Gerar",
    "Real-Time Connectivity Diagnostics": "Diagnóstico de Conectividade em Tempo Real",
    "Ensure your VPS is online before continuing.": "Verifique se a VPS já está online antes de continuar.",
    "Test VPS Connection": "Testar Conexão com a VPS",
    "Configure Later": "Configurar Mais Tarde",
    "Save and Continue ➔": "Guardar e Avançar ➔",
    "Step 2: Primary Sport & Visual Branding": "Passo 2: Desporto Principal e Identidade Visual",
    "Customize player colors to match your club or channel, and set default sports rules.": "Personalize as cores do player para combinar com o seu clube ou canal, e defina as regras desportivas padrão.",
    "Select Default Sport": "Selecione a Modalidade Desportiva Padrão",
    "Channel / Platform Name": "Nome do Canal / Plataforma",
    "Scoreboard and Player Accent Color": "Cor de Destaque do Scoreboard e Player",
    "⬅ Back": "⬅ Voltar",
    "Step 3: Create First Test Match": "Passo 3: Criar Primeira Partida de Teste",
    "We will generate a sample match ready for streaming from OBS Studio or vMix.": "Vamos gerar uma partida pronta para testar o envio de vídeo com o OBS Studio ou vMix.",
    "Yes, create a sample match now": "Sim, criar uma partida de demonstração agora",
    "Finish Setup 🎉": "Concluir Configuração 🎉",
    "All Set for Your First Live Broadcast!": "Tudo Pronto para a Sua Primeira Transmissão!",
    "Your infrastructure is configured and your high-performance player is ready.": "A infraestrutura está configurada e o seu player de alta performance está pronto.",
    "Credentials to paste into OBS Studio / vMix:": "Dados para colar no OBS Studio / vMix:",
    "Server (RTMP URL):": "Servidor (URL RTMP):",
    "Stream Key:": "Chave da Transmissão (Stream Key):",
    "Watch Live Match in Browser": "Ver Jogo ao Vivo no Navegador",
    "Open Operator Panel": "Abrir Painel do Operador",
    "Go to YetuStream Dashboard": "Ir para o Painel YetuStream",
    "Testing...": "A testar...",
    "Connection error.": "Erro de conexão.",
    "AJAX request failed: ": "Falha na requisição AJAX: ",

    # Settings
    "YetuStream Settings": "Definições YetuStream",
    "⚙️ Settings": "⚙️ Definições",
    "Settings saved successfully.": "Definições guardadas com sucesso.",
    "YetuStream Live — Control Panel": "YetuStream Live — Painel de Controlo",
    "High performance live sports streaming infrastructure, HLS player and real-time scoreboards.": "Infraestrutura desportiva de alta performance, player HLS e placares em tempo real.",
    "General & VPS": "Geral & VPS",
    "Scoreboard Customizer": "Personalizador do Scoreboard",
    "Sports Rules": "Regras Desportivas",
    "Monetization & PPV": "Monetização & PPV",
    "License & PRO": "Licença & PRO",
    "Documentation": "Documentação",

    # License
    "Exclusive YetuStream PRO Feature": "Recurso Exclusivo do YetuStream PRO",
    "No permission to manage licenses.": "Sem permissão para gerir licenças.",
    "Please enter the CodeCanyon Purchase Code.": "Por favor, insira o Código de Compra (Purchase Code) do CodeCanyon.",
    "YetuStream PRO license activated successfully! All premium features are 100% unlocked.": "Licença YetuStream PRO ativada com sucesso! Todos os recursos premium estão 100% desbloqueados.",
    "Error contacting Envato API: ": "Erro ao contactar a API da Envato: ",
    "Envato license verified and activated successfully!": "Licença Envato verificada e ativada com sucesso!",
    "Invalid or not found Purchase Code on CodeCanyon.": "Código de Compra inválido ou não encontrado no CodeCanyon.",
    "Invalid purchase code. Expected format: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx": "Código de compra inválido. Formato esperado: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "No permission to deactivate licenses.": "Sem permissão para desativar licenças.",
    "License successfully deactivated from this site.": "Licença desativada deste site com sucesso.",

    # Upgrade
    "Upgrade to YetuStream PRO — Unlimited Channels & Pay-Per-View": "Upgrade para YetuStream PRO — Canais Ilimitados & Pay-Per-View",
    "⭐ Upgrade to PRO": "⭐ Upgrade para PRO",
    "Simultaneous Streams Limit (YetuStream Lite)": "Limite de Transmissões Simultâneas (YetuStream Lite)",
    'The Lite version allows 1 simultaneous live broadcast at a time. You have multiple events marked as "LIVE". To broadcast concurrent games across multiple courts or leagues, unlock YetuStream PRO.': 'A versão Lite permite transmitir 1 partida em direto por vez. Tem múltiplos jogos marcados como "AO VIVO". Para transmitir partidas simultâneas em múltiplos campos ou ligas, desbloqueie o YetuStream PRO.',
    "Unlock Unlimited Streams ➔": "Desbloquear Transmissões Ilimitadas ➔",
    "Professional Edition": "Edição Profissional",
    "Unlock the Full Power of YetuStream PRO": "Desbloqueie o Poder Total do YetuStream PRO",
    "Stream multiple concurrent matches, sell tickets online with WooCommerce Pay-Per-View, use the tactile field operator console, and broadcast any sport without restrictions.": "Transmita múltiplos jogos simultâneos, venda bilhetes online com WooCommerce Pay-Per-View, utilize a consola tátil de operador e transmita qualquer desporto sem limitações.",
    "Purchase License on CodeCanyon ($49)": "Adquirir Licença no CodeCanyon ($49)",
    "Features & Capabilities": "Funcionalidades & Recursos",
    "YetuStream Lite": "YetuStream Lite",
    "YetuStream PRO": "YetuStream PRO",
    "Active Simultaneous Streams": "Transmissões Simultâneas Ativas",
    "1 Match / Stream": "1 Jogo / Transmissão",
    "Unlimited": "Ilimitadas",
    "Low-Latency HLS Player with Scoreboard": "Player Low-Latency HLS com Placar",
    "Yes": "Sim",
    "Yes (Optimized)": "Sim (Otimizado)",
    "Pay-Per-View Ticketing with WooCommerce": "Bilhética Pay-Per-View com WooCommerce",
    "No": "Não",
    "Yes (Cryptographic Tokens)": "Sim (Tokens Criptográficos)",
    "Tactile Match Operator Console": "Consola Tátil de Operador de Jogo",
    "Yes (Desk & Referee)": "Sim (Mesa & Árbitro)",
    "Floating Toast Celebrations for Goals & Cards": "Celebração Flutuante de Golos & Cartões",
    "Yes (Animated Toasts)": "Sim (Toasts Animados)",
    "Official Match Clock & Stoppage Time": "Cronómetro Oficial & Minutos de Compensação",
    "Manual": "Manual",
    "Synchronized (+Stoppage)": "Sincronizado (+Compensação)",
    "Multiple Sports Disciplines": "Múltiplas Modalidades Desportivas",
    "Football, Basketball, Futsal, Handball, Volleyball": "Futebol, Basquete, Futsal, Andebol, Volei",
    "Automated VoD Recording & Replay": "Gravação e Replay VoD Automático",
    "Yes (VPS MP4 Storage)": "Sim (MP4 na VPS)",
    "Brand Color & Whitelabel Customization": "Personalização de Cores da Marca",
    "Default": "Padrão",
    "Full Whitelabel": "Whitelabel Total",
    "Direct Technical Support & Updates": "Suporte Técnico Direto & Atualizações",
    "Community Forum": "Fórum Comunitário",
    "6 Months Official Envato Support": "Suporte Oficial Envato 6 Meses",
    "Monetize Your Live Matches": "Monetize os Seus Jogos",
    "With WooCommerce PPV, you can charge per day pass, whole season, or individual ticket with instant automated checkouts.": "Com o WooCommerce PPV, pode cobrar por passe diário, época inteira ou bilhete individual com pagamentos automáticos.",
    "Hassle-Free Field Control": "Controlo no Estádio sem Complicações",
    "Any operator can update match time, scores, and events directly from a tablet on the sideline without touching the WordPress admin.": "Qualquer operador pode gerir o cronómetro e eventos da partida num tablet no banco de suplentes sem tocar no painel de administração.",
    "Zero Video Monthly Fees": "Sem Mensalidades de Vídeo",
    "Pay once for the plugin. Your self-hosted MediaMTX servers stream without per-minute fees or arbitrary limits.": "Pague uma única vez pelo plugin. Os seus servidores transmitem sem taxas por minuto ou limites impostos por plataformas SaaS.",
    "Upgrade to YetuStream PRO Now": "Fazer Upgrade para YetuStream PRO Agora",

    # SportsPress
    "🏆 SportsPress Integration": "🏆 Integração com SportsPress",
    "Link this broadcast to a match recorded in SportsPress to import teams, crests, and schedule.": "Vincule esta transmissão a uma partida registada no SportsPress para importar equipas, emblemas e calendário.",
    "— Not linked to SportsPress —": "— Não vinculado ao SportsPress —",
    "Import Teams and Crests": "Importar Equipas e Emblemas",
    "Please select a SportsPress match first.": "Selecione primeiro uma partida do SportsPress.",
    "Syncing data...": "A sincronizar dados...",
    "Data imported successfully!": "Dados importados com sucesso!",
    "Failed to import data.": "Falha ao importar dados.",
    "Communication error.": "Erro de comunicação.",
    "Unauthorized": "Não autorizado",
    "Invalid SportsPress match": "Partida do SportsPress inválida",

    # REST API
    "Event not found": "Evento não encontrado",
    'Event type "%1$s" is not valid for sport %2$s.': 'Tipo de evento "%1$s" não é válido para a modalidade %2$s.',
    "Maximum limit of 100 match events reached for this match.": "Limite máximo de 100 acontecimentos atingido para esta partida.",
    "Event added successfully.": "Evento adicionado com sucesso.",
    "Event removed successfully.": "Evento removido com sucesso.",
    "Invalid event action": "Ação de evento inválida",
    "Operator security key regenerated successfully.": "Chave de segurança do operador regenerada com sucesso.",
    "Set %1$d Won (%2$d-%3$d)": "Set %1$d Vencido (%2$d-%3$d)",
    "Sets record: %1$d-%2$d": "Sets acumulados: %1$d-%2$d",
    "Set %d concluded successfully.": "Set %d concluído com sucesso.",
    "Invalid set action": "Ação de set inválida",
    "Settings": "Configurações",
    "Docs": "Documentação"
}

def generate_po(extracted, locale_code, lang_name, po_path: Path):
    lines = [
        f'# Portuguese ({locale_code}) translation for YetuStream Live.',
        '# Copyright (C) 2026 YetuStream Team',
        '# This file is distributed under the GPLv2 or later.',
        'msgid ""',
        'msgstr ""',
        '"Project-Id-Version: YetuStream 1.5.0\\n"',
        '"Report-Msgid-Bugs-To: https://docs.bolayetu.com\\n"',
        '"POT-Creation-Date: 2026-11-10 15:30+0000\\n"',
        '"PO-Revision-Date: 2026-11-10 15:30+0000\\n"',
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

        # Lookup translation
        trans = PT_TRANSLATIONS.get(msgid, "")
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
    generate_po(extracted, "pt_BR", "Portuguese (Brazil)", po_br_file)
    compile_mo(po_br_file, mo_br_file)

    print("\n✅ Internationalization files created and compiled successfully!")

if __name__ == "__main__":
    main()
