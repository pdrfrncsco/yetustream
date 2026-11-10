=== YetuStream Lite — Live Sports Streaming & Scoreboard ===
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
