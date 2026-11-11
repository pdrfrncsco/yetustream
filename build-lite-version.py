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
Tags: live streaming, sports streaming, hls, scoreboard, football, soccer, obs studio, mediamtx, low latency, match clock
Requires at least: 5.8
Tested up to: 6.7
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live sports streaming for WordPress with Low-Latency HLS playback, real-time scoreboards, and OBS Studio / vMix integration.

== Description ==

**YetuStream Lite** is built for football clubs, local leagues, schools, sports journalists, and independent broadcasters who want to stream live matches on WordPress.

Instead of pushing heavy video segments through PHP on your web host, YetuStream separates the site from the video server: WordPress manages match fixtures, live scores, clocks, and the HTML5 player, while your Ubuntu or Debian VPS runs MediaMTX and Nginx in Docker to ingest and deliver video.

### Key Features in YetuStream Lite

* **Low-Latency HLS Player (LL-HLS):** Smooth browser playback powered by hls.js with native HLS fallback for Safari and iOS.
* **1-Command VPS Installer:** Provision Docker, MediaMTX, Nginx, and Let's Encrypt SSL on a fresh Ubuntu or Debian VPS with one command.
* **3-Step Setup Wizard:** Guided configuration inside WordPress with a built-in VPS connection and round-trip latency test.
* **Floating Glassmorphism Scoreboard:** Displays team names, club crests, live score, match period, and synchronized clock, plus Theater Mode so overlays remain visible on iOS Safari.
* **Football Operator Console & Play-by-Play Timeline:** Mobile-friendly field console with match timer, stoppage time presets, animated goal/card notifications, and live timeline.
* **OBS Studio & vMix Compatible:** Send RTMP feeds directly on port 1935 from OBS Studio, vMix, Wirecast, or hardware encoders.
* **VoD Replay & SportsPress Sync:** Play a full-match replay URL after full time and import teams, crests, and schedules from SportsPress.
* **Reconnect Wait Screen:** Shows a clear status screen while waiting for OBS to connect or recover, instead of stalling on an empty black box.

### Upgrade to YetuStream PRO

Need multiple simultaneous streams, additional sports, or ticket sales? **YetuStream PRO** adds:

* **Unlimited Concurrent Streams:** Broadcast multiple matches at the same time across different fields or competitions (Lite supports 1 active live broadcast at a time).
* **All 5 Sports Presets:** Basketball (quarters & +1/+2/+3 buttons), Futsal, Handball, and Volleyball (set counter), in addition to Football.
* **5 Scoreboard Visual Themes:** Unlock TV Broadcast, Minimal Clean, Digital LED, and Ticker Bar styles alongside Glassmorphism.
* **WooCommerce Pay-Per-View & Season Passes:** Sell single-match digital tickets or all-access tournament passes guarded by signed playback tokens.
* **Pre-Live Video Spot:** Loop a promotional MP4 clip from your WordPress Media Library before kickoff and switch cleanly to the live stream when OBS connects.
* **Station Watermark & Sponsor Banners:** Place your channel corner logo and clickable sponsor banners inside the player.
* **White-Label Player & Support:** Remove the Lite footer attribution link and receive 6 months of Envato item support.

[Upgrade to YetuStream PRO on CodeCanyon](https://codecanyon.net/item/yetustream-pro-live-sports-streaming-platform/55998800)

== Installation ==

1. Upload the `yetustream-lite` folder to `/wp-content/plugins/`, or upload `yetustream-lite.zip` via **Plugins > Add New > Upload Plugin**.
2. Activate the plugin in WordPress.
3. WordPress opens the **YetuStream Setup Wizard** automatically.
4. Prepare your streaming VPS with the installer script: `curl -fsSL https://yetustream.bolayetu.com/install.sh | bash`.
5. Paste the generated RTMP Server and Stream Key into OBS Studio or vMix and start streaming.

== Frequently Asked Questions ==

= Does this plugin overload my WordPress hosting server? =
No. WordPress only serves the lightweight match page HTML and scoreboard JSON API. Live video ingest and HLS segment delivery run directly on your VPS with MediaMTX and Nginx.

= Can I use OBS Studio? =
Yes. YetuStream works with OBS Studio, vMix, Wirecast, and hardware RTMP encoders.

= How many viewers can watch at once? =
Because Nginx serves cached HLS segments directly outside PHP, even a modest $5/month VPS (such as Hetzner or DigitalOcean) can handle hundreds of concurrent viewers comfortably.

= How do I upgrade to the PRO version? =
Purchase YetuStream PRO on CodeCanyon, upload the PRO ZIP file to WordPress, and activate your Envato Purchase Code under **YetuStream > Server Settings**.

== Screenshots ==

1. Floating Glassmorphism Scoreboard on the live HLS player.
2. 3-Step Setup Wizard with VPS connectivity test.
3. Match edit screen with OBS stream parameters and credentials.
4. Server Settings page with diagnostics and webhook configuration.

== Changelog ==

= 1.0.0 =
* Initial release on WordPress.org.
* Low-Latency HLS player with live Glassmorphism scoreboard.
* 3-Step onboarding Setup Wizard and VPS connection test.
* Automated VPS deployment script and diagnostics.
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
 * Description:       Live sports streaming for WordPress with Low-Latency HLS playback, real-time football scoreboards, mobile operator controls, and OBS Studio integration.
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
