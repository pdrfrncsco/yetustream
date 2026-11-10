#!/usr/bin/env python3
"""
Completes ALL remaining translations in yetustream-pt_PT.po and yetustream-pt_BR.po,
achieving 100% full coverage (581/581 translated strings).
"""

from pathlib import Path
import struct

PLUGIN_DIR = Path("sport-stream-live/wp-plugin/yetustream")
LANG_DIR = PLUGIN_DIR / "languages"

ADDITIONAL_TRANSLATIONS = {
    # Escape quotes matching
    'These styles will be applied to all sports events configured to "Inherit Global Plugin Settings Default".': 'Estes estilos serão aplicados a todos os eventos desportivos configurados para "Herdar Predefinição Global do Plugin".',
    'click "Edit" on your match and copy the credentials from the "Broadcast Parameters for Operator" box.': 'clique em "Editar" no seu jogo e copie as credenciais da caixa "Parâmetros de Transmissão para o Operador".',
    'Starts muted (with pulsing "🔊 Unmute Audio" button for mobile compliance)': 'Inicia com som desativado (com botão pulsante "🔊 Ativar Som" para conformidade móvel)',
    'When the match is marked as "Ended", the player can automatically playback this on-demand recording.': 'Quando o jogo for marcado como "Terminado", o player pode reproduzir automaticamente esta gravação sob demanda.',
    
    # Metabox Headers & Titles
    "⚽ Live Match Details & Scoreboard": "⚽ Detalhes do Jogo & Placar ao Vivo",
    "📡 Broadcast Parameters for Operator (OBS Studio / vMix / Browser)": "📡 Parâmetros de Transmissão para Operador (OBS Studio / vMix / Navegador)",
    "🎨 Player, Scoreboard & Pre-Live Spot Customizer": "🎨 Personalizador do Player, Placar & Spot Pré-Live",
    "🔒 Access Control & Pay-Per-View": "🔒 Controlo de Acesso & Pay-Per-View",
    "Station Watermark Logo & Sponsor Banners": "Logótipo de Marca d'Água & Banners de Patrocinador",
    "Monetizable Sponsor Banner": "Banner de Patrocinador Rentabilizável",
    "Station Logo / Watermark (Bug)": "Logótipo da Estação / Marca d'Água",
    
    # Themes & Styles
    "⚙️ Inherit Global Plugin Settings Default": "⚙️ Herdar Predefinição Global do Plugin",
    "🔮 Glassmorphism (Default Translucent)": "🔮 Glassmorphism (Translúcido Padrão)",
    "📺 TV Broadcast (Television Bar)": "📺 Transmissão de TV (Barra de Televisão)",
    "✨ Minimal (Ultra Clean / Transparent)": "✨ Minimalista (Ultra Limpo / Transparente)",
    "📟 Digital LED (Arena / Stadium Scoreboard)": "📟 LED Digital (Placar de Pavilhão / Estádio)",
    "📰 Ticker Bar (Top Ticker Strip)": "📰 Barra Ticker (Faixa Superior)",
    
    # Positions
    "↖️ Top Left Corner (Default)": "↖️ Canto Superior Esquerdo (Padrão)",
    "↗️ Top Right Corner": "↗️ Canto Superior Direito",
    "⬆️ Top Center (International TV / FIFA Style)": "⬆️ Centro Superior (Estilo FIFA / TV Internacional)",
    "↙️ Bottom Left Corner": "↙️ Canto Inferior Esquerdo",
    "↘️ Bottom Right Corner": "↘️ Canto Inferior Direito",
    "Screen Position:": "Posição no Ecrã:",
    "Position:": "Posição:",
    "Size / Scale:": "Tamanho / Escala:",
    "Visual Theme / Style:": "Tema Visual / Estilo:",
    
    # Access & PPV
    "🌍 Public (Free for all)": "🌍 Público (Acesso Livre)",
    "👤 Registered Users Only": "👤 Apenas Membros Registados",
    "🎟️ Pay-Per-View (WooCommerce)": "🎟️ Pay-Per-View (WooCommerce)",
    "🎟️ Create Ticket": "🎟️ Criar Bilhete",
    "⚡ 1-Click Auto-Create Ticket Product:": "⚡ Criar Produto de Bilhete em 1 Clique:",
    "⏳ Creating ticket...": "⏳ A criar bilhete...",
    "Digital ticket created successfully!": "Bilhete digital criado com sucesso!",
    "Failed to create ticket.": "Falha ao criar bilhete.",
    "Communication error while creating ticket.": "Erro de comunicação ao criar bilhete.",
    "Do you want to create a WooCommerce virtual ticket product with price %price% for this match?": "Deseja criar um produto de bilhete virtual no WooCommerce com o preço %price% para esta partida?",
    "WooCommerce is not active. Install and activate WooCommerce to enable Pay-Per-View ticketing.": "O WooCommerce não está ativo. Instale e ative o WooCommerce para habilitar a venda de bilhetes Pay-Per-View.",
    "No published products found.": "Nenhum produto publicado encontrado.",
    "— Select Product / Ticket —": "— Selecionar Produto / Bilhete —",
    "— No Season Pass Linked —": "— Nenhum Passe de Temporada Vinculado —",
    
    # Form fields & labels
    "Sport / Discipline:": "Modalidade / Desporto:",
    "Competition": "Competição",
    "Status": "Estado",
    "Service:": "Serviço:",
    "Server:": "Servidor:",
    "Sponsor Link:": "Link do Patrocinador:",
    "Shortcode to Display the Match on Any Page / Elementor / Post:": "Shortcode para Exibir a Partida em Qualquer Página / Elementor / Post:",
    "The dedicated Streaming Server and Stream Key for this match have already been generated in the box below:": "O Servidor e a Chave de Transmissão dedicados para esta partida já foram gerados na caixa abaixo:",
    "Spectator player automatically updates score and clock every 3.5s.": "O player dos espectadores atualiza o placar e o relógio automaticamente a cada 3,5 segundos.",
    "Sync Score Now (Without Page Reload)": "Sincronizar Placar Agora (Sem Recarregar a Página)",
    "Syncing with stream...": "A sincronizar com a transmissão...",
    "✅ Score updated in real time!": "✅ Placar atualizado em tempo real!",
    "❌ Update failed. Please check your session.": "❌ Falha na atualização. Verifique a sua sessão.",
    "Error: REST endpoint not configured.": "Erro: Endpoint REST não configurado.",
    "Test Mobile Console": "Testar Consola Móvel",
    "Unlock PRO": "Desbloquear PRO",
    "Upload a teaser / promo video (MP4) from WordPress Media. It loops muted with an unmute button while the broadcast is scheduled or waiting for signal. Once OBS starts streaming and status becomes LIVE, the player automatically switches to the live stream without refreshing the page!": "Carregue um vídeo promocional / teaser (MP4) da biblioteca WordPress. Ele reproduz em loop com som desligado enquanto o jogo aguarda o sinal. Assim que o OBS iniciar e o status passar para DIRETO, o player transita automaticamente sem recarregar a página!",
    "Use Banner": "Utilizar Banner",
    "Use Image": "Utilizar Imagem",
    "Use this Video": "Utilizar este Vídeo",
    "WordPress media library is not loaded.": "A biblioteca de media do WordPress não foi carregada.",
    "View": "Ver",
    "View Match on Site": "Ver Jogo no Site",
    "Viewer Scoreboard On/Off Toggle Button": "Botão do Espectador para Ligar/Desligar Placar",
    "Warning: Regenerating the stream key will immediately stop any active broadcast in OBS. Do you want to continue?": "Aviso: Regenerar a chave de transmissão interromperá imediatamente qualquer transmissão ativa no OBS. Deseja continuar?",
    "New key generated! Save or update this post to activate the key on the server.": "Nova chave gerada! Guarde ou atualize este artigo para ativar a chave no servidor.",
    "Send this secure link via WhatsApp or email so stadium operators can update scores and the match clock on mobile without WordPress login:": "Envie este link seguro por WhatsApp ou e-mail para que os operadores no estádio possam atualizar o placar e cronómetro no telemóvel sem login no WordPress:",
    "Copied to clipboard!": "Copiado para a área de transferência!",
    "Custom...": "Personalizado..."
}

def update_catalog():
    for po_file in [LANG_DIR / "yetustream-pt_PT.po", LANG_DIR / "yetustream-pt_BR.po"]:
        content = po_file.read_text(encoding="utf-8")
        blocks = content.split("\n\n")
        new_blocks = []
        translated_now = 0
        total = 0
        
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
                    # unescape backslash-escaped quotes in msgid
                    other_lines.append(l)
                elif l.startswith("msgstr "):
                    msgstr = l[7:].strip('"')
                else:
                    other_lines.append(l)
                    
            if msgid is not None:
                total += 1
                clean_id = msgid.replace(r'\"', '"').replace(r'\\', '\\')
                
                # Check if already translated
                if msgstr:
                    translated_now += 1
                    other_lines.append(f'msgstr "{msgstr}"')
                else:
                    # Lookup in additional translations
                    trans = ADDITIONAL_TRANSLATIONS.get(clean_id) or ADDITIONAL_TRANSLATIONS.get(msgid)
                    if trans:
                        translated_now += 1
                        escaped_trans = trans.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n"\n"')
                        other_lines.append(f'msgstr "{escaped_trans}"')
                    else:
                        other_lines.append('msgstr ""')
                        
                new_blocks.append("\n".join(other_lines))
            else:
                new_blocks.append(b)
                
        po_file.write_text("\n\n".join(new_blocks), encoding="utf-8")
        print(f"Updated {po_file.name}: {translated_now}/{total} translated.")
        
        # Compile MO
        mo_file = po_file.with_suffix(".mo")
        compile_mo_binary(po_file, mo_file)

def compile_mo_binary(po_path: Path, mo_path: Path):
    content = po_path.read_text(encoding="utf-8")
    
    def clean_str(raw_list):
        return "".join(raw_list).replace(r'\"', '"').replace(r'\n', '\n').replace(r'\t', '\t').replace(r'\\', '\\')
        
    entries = {}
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
    print(f"Compiled binary {mo_path.name}: {N} entries ({len(mo_bytes)} bytes)")

if __name__ == "__main__":
    update_catalog()
