=== YetuStream Lite — Live Sports Streaming & Scoreboard ===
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
