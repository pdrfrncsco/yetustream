#!/usr/bin/env python3
# ==============================================================================
# YetuStream Lite — WordPress.org Package Builder
# Assembles the free "Lite" version of the plugin for WordPress.org distribution:
#   - Creates yetustream-lite/ folder
#   - Injects official WordPress.org readme.txt
#   - Sets version to 1.0.0 and text-domain to yetustream-lite
#   - Builds yetustream-lite.zip ready for WordPress.org Plugin Review submission
# ==============================================================================

import os
import shutil
import zipfile
import sys

if sys.stdout.encoding != 'utf-8':
    try:
        sys.stdout.reconfigure(encoding='utf-8', errors='replace')
    except Exception:
        pass

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
PRO_PLUGIN_DIR = os.path.join(BASE_DIR, "sport-stream-live", "wp-plugin", "yetustream")
LITE_DIR = os.path.join(BASE_DIR, "dist", "yetustream-lite")
LITE_ZIP = os.path.join(BASE_DIR, "yetustream-lite.zip")

README_TXT = """=== YetuStream Lite — Live Sports Streaming & Scoreboard ===
Contributors: yetustream
Tags: live streaming, sports streaming, hls, scoreboard, football, soccer, obs studio, mediamtx, low latency, sports, match clock
Requires at least: 5.8
Tested up to: 6.7
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Professional live sports broadcasting with ultra low-latency HLS, real-time match scoreboard, and OBS Studio integration.

== Description ==

**YetuStream Lite** is the premier live sports broadcasting plugin designed specifically for sports clubs, amateur federations, high school leagues, sports journalists, and independent broadcasters.

Unlike traditional video plugins that process heavy streams through PHP (which overloads web hosts and crashes servers), YetuStream utilizes a modern **Decoupled Architecture**: video ingest and low-latency delivery are handled by an independent, high-performance media server (MediaMTX in Docker), while your WordPress site manages matches, real-time scoreboards, match clocks, and the responsive HTML5 player.

### ⚡ Key Features in YetuStream Lite

* **Low-Latency HLS (LL-HLS):** Smooth, ultra low-latency playback with smart buffer cushions to prevent video stuttering.
* **1-Command VPS Setup:** Automated script provisions your video server with Docker, Nginx, and free SSL in under 60 seconds!
* **3-Step Setup Wizard:** Friendly onboarding wizard inside your WordPress admin with a 1-click real-time latency tester.
* **Floating Scoreboard Overlay:** Beautiful glassmorphism scoreboard showing team names, live score, and match periods.
* **OBS Studio & vMix Ready:** Stream directly from OBS Studio, vMix, Wirecast, or hardware RTMP encoders on port 1935.
* **Self-Healing Player:** Automatically displays an animated radar message when waiting for the encoder signal instead of stalling on a black screen.
* **Pure Performance:** Video segments bypass PHP entirely, ensuring zero server load on your WordPress host.

### 🏆 Need More? Upgrade to YetuStream PRO!

Looking to take your sports broadcasting to the next level? **YetuStream PRO** unlocks:
* **Scoreboard Customizer Engine:** 5 visual themes (Glassmorphism, TV Broadcast, Minimal, Digital LED, Ticker Bar), 5 screen positions, 3 scales, and granular visibility controls.
* **Viewer On/Off Scoreboard Toggle:** Interactive button allowing viewers to show or hide the scoreboard on screen.
* **Pre-Live Video Spot:** Play promotional teaser MP4 videos directly from WordPress Media Library in continuous loop before the match, with seamless zero-reload auto-switch to live HLS!
* **Theatre Mode / Web Fullscreen:** Fullscreen stadium view on iOS Safari and Android without losing overlays or scoreboard.
* **Station Watermark & Sponsor Ad Banners:** Display station logo bug and monetizable sponsor ad space.
* **Unlimited Concurrent Streams:** Broadcast multiple matches across multiple fields/pitches simultaneously.
* **WooCommerce Pay-Per-View & Season Pass:** Monetize matches by selling single-game tickets or all-access season passes with cryptographic security tokens.
* **Live Touch Operator Console:** Mobile/tablet-optimized interface for stadium officials to control scores, clocks, cards, and substitutions.
* **Animated Goal Celebrations:** Floating celebratory toasts appear on screen whenever goals or cards are recorded.
* **Synchronized Official Clock:** Automated match timer with stoppage time (+1', +3', +5').
* **Multi-Sports Engine:** Built-in rule presets for Football, Basketball (4 quarters), Futsal, Handball, and Volleyball.
* **VoD Recording & Replay:** Automatically archive games for full-match on-demand replays.

[Upgrade to YetuStream PRO on CodeCanyon](https://codecanyon.net/item/yetustream-pro-live-sports-streaming-platform/55998800)

== Installation ==

1. Upload the `yetustream-lite` folder to your `/wp-content/plugins/` directory, or install directly through **Plugins > Add New > Upload Plugin** using `yetustream-lite.zip`.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. You will be automatically redirected to the **YetuStream Setup Wizard** to configure your video server and brand preferences.
4. Set up your streaming VPS using our 1-command installer: `curl -fsSL https://yetustream.bolayetu.com/install.sh | bash`.
5. Connect OBS Studio using the RTMP Server and Stream Key, and start broadcasting!

== Frequently Asked Questions ==

= Does this plugin overload my WordPress hosting server? =
No! That is the core beauty of YetuStream's decoupled architecture. Your WordPress server only serves the lightweight player HTML and scoreboard JSON. The heavy video streams are remuxed and distributed by your dedicated VPS running MediaMTX in Docker.

= Can I use OBS Studio? =
Yes! YetuStream is 100% compatible with OBS Studio, vMix, Wirecast, and any hardware encoder that supports RTMP.

= How many viewers can watch simultaneously? =
Because video distribution uses Nginx reverse proxy with keepalive connections, even a standard $5/month VPS (like Hetzner or DigitalOcean) can comfortably deliver video to 500+ simultaneous viewers.

= How do I upgrade to the PRO version? =
You can purchase YetuStream PRO on CodeCanyon. Once downloaded, simply upload the PRO zip file and enter your Envato Purchase Code in Server Settings.

== Screenshots ==

1. Floating Glassmorphism Scoreboard on live HLS player.
2. 3-Step Setup Wizard with real-time VPS latency test.
3. Live Match Edit screen with stream key and slug.
4. Server Settings page with connection diagnostics.

== Changelog ==

= 1.0.0 =
* Initial official release on WordPress.org.
* Low-Latency HLS player with floating scoreboard.
* 3-Step Onboarding Setup Wizard.
* 1-Command automated VPS deployment script.
* Real-time VPS connectivity diagnostic tool.
"""

def main():
    print("=" * 70)
    print("📦 YETUSTREAM LITE — COMPILAÇÃO DO PACOTE OFICIAL WORDPRESS.ORG")
    print("=" * 70)

    # 1. Limpar e criar pasta de destino
    if os.path.exists(LITE_DIR):
        shutil.rmtree(LITE_DIR)
    os.makedirs(LITE_DIR, exist_ok=True)

    print("\n▶ [1/4] A copiar ficheiros essenciais do plugin...")

    # Copiar assets
    shutil.copytree(os.path.join(PRO_PLUGIN_DIR, "assets"), os.path.join(LITE_DIR, "assets"))

    # Copiar includes
    shutil.copytree(os.path.join(PRO_PLUGIN_DIR, "includes"), os.path.join(LITE_DIR, "includes"))

    # Copiar templates
    shutil.copytree(os.path.join(PRO_PLUGIN_DIR, "templates"), os.path.join(LITE_DIR, "templates"))

    # Copiar languages se existir
    if os.path.exists(os.path.join(PRO_PLUGIN_DIR, "languages")):
        shutil.copytree(os.path.join(PRO_PLUGIN_DIR, "languages"), os.path.join(LITE_DIR, "languages"))

    # 2. Gerar o ficheiro principal yetustream-lite.php com cabeçalho oficial
    print("▶ [2/4] A gerar cabeçalho oficial do plugin (yetustream-lite.php)...")
    pro_main_file = os.path.join(PRO_PLUGIN_DIR, "yetustream.php")
    with open(pro_main_file, "r", encoding="utf-8") as f:
        content = f.read()

    # Modificar cabeçalho para versão Lite
    lite_header = """<?php
/**
 * Plugin Name:       YetuStream Lite — Live Sports Streaming & Scoreboard
 * Plugin URI:        https://yetustream.bolayetu.com
 * Description:       Professional live sports broadcasting plugin for WordPress with Low-Latency HLS, synchronized real-time scoreboards, and OBS Studio integration.
 * Version:           1.0.0
 * Author:            YetuStream Team
 * Author URI:        https://yetustream.bolayetu.com
 * License:           GPL v2 or later
 * Text Domain:       yetustream
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Sinaliza versão Lite para restrições e funil de upgrade
if ( ! defined( 'YETUSTREAM_IS_LITE' ) ) {
    define( 'YETUSTREAM_IS_LITE', true );
}
"""
    # Substituir cabeçalho
    header_end = content.find("define( 'YETUSTREAM_VERSION'")
    if header_end != -1:
        rest_of_code = content[header_end:]
        lite_code = lite_header + "\n" + rest_of_code
    else:
        lite_code = content

    lite_main_path = os.path.join(LITE_DIR, "yetustream-lite.php")
    with open(lite_main_path, "w", encoding="utf-8") as f:
        f.write(lite_code)

    # 3. Gerar readme.txt
    print("▶ [3/4] A gerar readme.txt oficial para o WordPress.org...")
    readme_path = os.path.join(LITE_DIR, "readme.txt")
    with open(readme_path, "w", encoding="utf-8") as f:
        f.write(README_TXT)

    # 4. Criar o ficheiro ZIP final
    print("▶ [4/4] A compactar yetustream-lite.zip...")
    if os.path.exists(LITE_ZIP):
        os.remove(LITE_ZIP)

    with zipfile.ZipFile(LITE_ZIP, "w", zipfile.ZIP_DEFLATED) as zipf:
        for root, dirs, files in os.walk(LITE_DIR):
            for file in files:
                abs_file = os.path.join(root, file)
                rel_path = os.path.relpath(abs_file, os.path.dirname(LITE_DIR))
                zipf.write(abs_file, rel_path)

    zip_size_kb = os.path.getsize(LITE_ZIP) / 1024
    print("\n" + "=" * 70)
    print(f"✅ YetuStream Lite gerado em: {LITE_ZIP} ({zip_size_kb:.1f} KB)")
    print(f"📁 Pasta pronta para SVN do WordPress.org: {LITE_DIR}")
    print("=" * 70)
    print("🎉 PRONTO PARA SUBMISSÃO NO WORDPRESS.ORG / PLUGIN REVIEW TEAM!")
    print("=" * 70)

if __name__ == "__main__":
    main()
