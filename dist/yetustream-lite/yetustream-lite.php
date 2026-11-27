<?php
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

define( 'YETUSTREAM_VERSION', '1.9.1' );
define( 'YETUSTREAM_FILE', __FILE__ );
define( 'YETUSTREAM_DIR', plugin_dir_path( __FILE__ ) );
define( 'YETUSTREAM_URL', plugin_dir_url( __FILE__ ) );
define( 'YETUSTREAM_BASENAME', plugin_basename( __FILE__ ) );
define( 'YETUSTREAM_PATH', YETUSTREAM_DIR );

// Constantes de compatibilidade interna (SSL_)
if ( ! defined( 'SSL_VERSION' ) ) {
    define( 'SSL_VERSION', YETUSTREAM_VERSION );
}
if ( ! defined( 'SSL_PLUGIN_FILE' ) ) {
    define( 'SSL_PLUGIN_FILE', YETUSTREAM_FILE );
}
if ( ! defined( 'SSL_PLUGIN_DIR' ) ) {
    define( 'SSL_PLUGIN_DIR', YETUSTREAM_DIR );
}
if ( ! defined( 'SSL_PLUGIN_URL' ) ) {
    define( 'SSL_PLUGIN_URL', YETUSTREAM_URL );
}
if ( ! defined( 'SSL_PLUGIN_BASENAME' ) ) {
    define( 'SSL_PLUGIN_BASENAME', YETUSTREAM_BASENAME );
}

/**
 * Classe Principal do Plugin YetuStream
 */
final class YetuStream_Live {

    /**
     * Instância única (Singleton)
     *
     * @var YetuStream_Live|null
     */
    private static ?YetuStream_Live $instance = null;

    /**
     * Instâncias dos módulos
     */
    public ?SSL_Settings $settings = null;
    public ?SSL_CPT $cpt = null;
    public ?SSL_API $api = null;
    public ?SSL_Shortcode $shortcode = null;
    public ?SSL_PPV $ppv = null;
    public ?SSL_Operator $operator = null;
    public ?SSL_License $license = null;
    public ?SSL_Wizard $wizard = null;
    public ?SSL_Upgrade $upgrade = null;
    public ?SSL_SportsPress $sportspress = null;

    /**
     * Recupera a instância única
     *
     * @return YetuStream_Live
     */
    public static function instance(): YetuStream_Live {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Construtor privado
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Carrega as classes e dependências modulares
     */
    private function load_dependencies(): void {
        require_once YETUSTREAM_DIR . 'includes/class-ssl-stream-resolver.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-settings.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-ppv.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-cpt.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-api.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-shortcode.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-operator.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-license.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-wizard.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-upgrade.php';
        require_once YETUSTREAM_DIR . 'includes/class-ssl-sportspress.php';

        $this->settings   = new SSL_Settings();
        $this->ppv        = new SSL_PPV();
        $this->cpt        = new SSL_CPT();
        $this->api        = new SSL_API();
        $this->shortcode  = new SSL_Shortcode();
        $this->operator   = new SSL_Operator();
        $this->license    = new SSL_License();
        $this->wizard     = new SSL_Wizard();
        $this->upgrade    = new SSL_Upgrade();
        $this->sportspress = new SSL_SportsPress();
    }

    /**
     * Inicializa hooks do WordPress
     */
    private function init_hooks(): void {
        register_activation_hook( YETUSTREAM_FILE, array( $this, 'activate' ) );
        register_deactivation_hook( YETUSTREAM_FILE, array( $this, 'deactivate' ) );

        add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
        add_filter( 'load_textdomain_mofile', array( $this, 'map_portuguese_dialects' ), 10, 2 );
        add_action( 'init', array( $this, 'check_version_and_flush_rewrite' ), 99 );
        add_filter( 'template_include', array( $this, 'load_event_template' ) );
        add_filter( 'plugin_action_links_' . YETUSTREAM_BASENAME, array( $this, 'add_plugin_action_links' ) );
        add_action( 'template_redirect', array( $this, 'render_obs_scoreboard_overlay' ), 1 );
        add_action( 'wp_head', array( $this, 'output_opengraph_meta_tags' ), 5 );
    }

    /**
     * Mapeia automaticamente dialetos de língua portuguesa (pt_AO, pt_MZ, pt_CV)
     * para o ficheiro yetustream-pt_PT.mo caso o ficheiro específico não exista.
     *
     * @param string $mofile Caminho completo para o ficheiro .mo.
     * @param string $domain Text domain.
     * @return string
     */
    public function map_portuguese_dialects( string $mofile, string $domain ): string {
        if ( 'yetustream' === $domain && ! file_exists( $mofile ) ) {
            $locale = determine_locale();
            if ( 0 === strpos( $locale, 'pt_' ) && 'pt_BR' !== $locale ) {
                $pt_pt_file = YETUSTREAM_DIR . 'languages/yetustream-pt_PT.mo';
                if ( file_exists( $pt_pt_file ) ) {
                    return $pt_pt_file;
                }
            }
        }
        return $mofile;
    }

    /**
     * Renderiza o Overlay Transparente do Placar dedicado para Browser Source no OBS Studio e vMix
     */
    public function render_obs_scoreboard_overlay(): void {
        $event_id = 0;
        if ( isset( $_GET['yetustream_obs_hud'] ) ) {
            $event_id = absint( $_GET['yetustream_obs_hud'] );
        } elseif ( isset( $_GET['ssl_obs_hud'] ) ) {
            $event_id = absint( $_GET['ssl_obs_hud'] );
        }

        if ( ! $event_id || 'sport_event' !== get_post_type( $event_id ) ) {
            return;
        }

        // Cabeçalhos HTTP para prevenir cache agressivo no OBS Studio
        header( 'Content-Type: text/html; charset=UTF-8' );
        header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );

        $score_url       = rest_url( 'yetustream/v1/score/' . $event_id );
        $scoreboard_pos  = get_post_meta( $event_id, '_ssl_scoreboard_position', true ) ?: 'top-left';
        $team_home       = get_post_meta( $event_id, '_ssl_team_home', true ) ?: __( 'Home Team', 'yetustream' );
        $team_away       = get_post_meta( $event_id, '_ssl_team_away', true ) ?: __( 'Away Team', 'yetustream' );
        $score_home      = get_post_meta( $event_id, '_ssl_score_home', true );
        $score_away      = get_post_meta( $event_id, '_ssl_score_away', true );
        $period          = get_post_meta( $event_id, '_ssl_match_period', true ) ?: __( '1st Half', 'yetustream' );
        $team_home_logo  = get_post_meta( $event_id, '_ssl_team_home_logo', true );
        $team_away_logo  = get_post_meta( $event_id, '_ssl_team_away_logo', true );
        ?>
        <!DOCTYPE html>
        <html lang="<?php echo esc_attr( get_locale() ); ?>">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>YetuStream OBS Overlay — <?php echo esc_html( "$team_home vs $team_away" ); ?></title>
            <style>
                *, *::before, *::after { box-sizing: border-box; }
                html, body {
                    background: transparent !important;
                    background-color: transparent !important;
                    margin: 0;
                    padding: 0;
                    overflow: hidden;
                    width: 100vw;
                    height: 100vh;
                    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                }
                .ssl-obs-container {
                    position: relative;
                    width: 100%;
                    height: 100%;
                    pointer-events: none;
                }
                .ssl-scoreboard-overlay {
                    position: absolute;
                    z-index: 100;
                    display: flex;
                    align-items: center;
                    border-radius: 8px;
                    overflow: hidden;
                    box-shadow: 0 8px 32px rgba(0,0,0,0.55);
                    font-family: inherit;
                    pointer-events: auto;
                    background: rgba(15, 23, 42, 0.90);
                    backdrop-filter: blur(12px);
                    -webkit-backdrop-filter: blur(12px);
                    border: 1px solid rgba(255, 255, 255, 0.18);
                    color: #fff;
                }
                .ssl-pos-top-left { top: 32px; left: 32px; }
                .ssl-pos-top-center { top: 32px; left: 50%; transform: translateX(-50%); }
                .ssl-pos-top-right { top: 32px; right: 32px; }
                .ssl-pos-bottom-left { bottom: 32px; left: 32px; }
                .ssl-pos-bottom-right { bottom: 32px; right: 32px; }

                .ssl-team-block {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    padding: 8px 14px;
                }
                .ssl-team-crest {
                    width: 28px;
                    height: 28px;
                    object-fit: contain;
                }
                .ssl-team-title {
                    font-weight: 800;
                    font-size: 15px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                .ssl-score-center {
                    display: flex;
                    align-items: center;
                    background: rgba(0, 0, 0, 0.45);
                    padding: 8px 16px;
                    font-weight: 900;
                    font-size: 20px;
                    letter-spacing: 2px;
                    border-left: 1px solid rgba(255,255,255,0.1);
                    border-right: 1px solid rgba(255,255,255,0.1);
                    color: #38bdf8;
                }
                .ssl-meta-block {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    padding: 8px 12px;
                    font-size: 12px;
                    font-weight: 700;
                    background: rgba(0, 0, 0, 0.6);
                    color: #e2e8f0;
                }
                .ssl-live-indicator {
                    width: 8px;
                    height: 8px;
                    border-radius: 50%;
                    background: #ef4444;
                    box-shadow: 0 0 8px #ef4444;
                    animation: sslPulse 1.5s infinite;
                }
                .ssl-clock-display {
                    font-family: monospace;
                    font-size: 14px;
                    color: #fbbf24;
                }
                @keyframes sslPulse {
                    0%, 100% { opacity: 1; transform: scale(1); }
                    50% { opacity: 0.4; transform: scale(0.85); }
                }
                .ssl-goal-toast {
                    position: absolute;
                    top: 100px;
                    left: 50%;
                    transform: translateX(-50%);
                    background: linear-gradient(135deg, #10b981, #059669);
                    color: #fff;
                    padding: 12px 32px;
                    border-radius: 9999px;
                    font-size: 24px;
                    font-weight: 900;
                    text-transform: uppercase;
                    box-shadow: 0 10px 25px rgba(0,0,0,0.5);
                    display: none;
                }
            </style>
        </head>
        <body>
            <div class="ssl-obs-container">
                <div class="ssl-scoreboard-overlay ssl-pos-<?php echo esc_attr( $scoreboard_pos ); ?>" id="ssl-obs-hud">
                    <div class="ssl-team-block">
                        <?php if ( ! empty( $team_home_logo ) ) : ?>
                            <img src="<?php echo esc_url( $team_home_logo ); ?>" class="ssl-team-crest" id="hud-home-logo" alt="">
                        <?php endif; ?>
                        <span class="ssl-team-title" id="hud-home-name"><?php echo esc_html( $team_home ); ?></span>
                    </div>

                    <div class="ssl-score-center">
                        <span id="hud-home-score"><?php echo esc_html( '' !== $score_home ? $score_home : '0' ); ?></span>
                        <span style="margin: 0 4px; opacity: 0.6;">-</span>
                        <span id="hud-away-score"><?php echo esc_html( '' !== $score_away ? $score_away : '0' ); ?></span>
                    </div>

                    <div class="ssl-team-block">
                        <span class="ssl-team-title" id="hud-away-name"><?php echo esc_html( $team_away ); ?></span>
                        <?php if ( ! empty( $team_away_logo ) ) : ?>
                            <img src="<?php echo esc_url( $team_away_logo ); ?>" class="ssl-team-crest" id="hud-away-logo" alt="">
                        <?php endif; ?>
                    </div>

                    <div class="ssl-meta-block">
                        <span class="ssl-live-indicator"></span>
                        <span id="hud-period"><?php echo esc_html( $period ); ?></span>
                        <span class="ssl-clock-display" id="hud-clock">00:00</span>
                    </div>
                </div>

                <div class="ssl-goal-toast" id="ssl-goal-banner">
                    ⚽ GOLO! <span id="ssl-goal-team"></span>
                </div>
            </div>

            <script>
                (function() {
                    const scoreEndpoint = <?php echo wp_json_encode( $score_url ); ?>;
                    let lastEventId = null;

                    function fetchHudData() {
                        fetch(scoreEndpoint)
                            .then(res => res.json())
                            .then(data => {
                                if (!data) return;
                                if (data.score_home !== undefined) document.getElementById('hud-home-score').textContent = data.score_home;
                                if (data.score_away !== undefined) document.getElementById('hud-away-score').textContent = data.score_away;
                                if (data.team_home) document.getElementById('hud-home-name').textContent = data.team_home;
                                if (data.team_away) document.getElementById('hud-away-name').textContent = data.team_away;
                                if (data.match_period) document.getElementById('hud-period').textContent = data.match_period;

                                if (data.clock) {
                                    const m = String(data.clock.minute || 0).padStart(2, '0');
                                    const s = String(data.clock.seconds || 0).padStart(2, '0');
                                    document.getElementById('hud-clock').textContent = m + ':' + s;
                                }

                                if (data.latest_event && data.latest_event.id !== lastEventId) {
                                    if (lastEventId !== null && (data.latest_event.type === 'goal' || data.latest_event.type === 'point')) {
                                        showGoalToast(data.latest_event);
                                    }
                                    lastEventId = data.latest_event.id;
                                }
                            })
                            .catch(err => console.error("HUD Sync Error:", err));
                    }

                    function showGoalToast(event) {
                        const banner = document.getElementById('ssl-goal-banner');
                        const teamSpan = document.getElementById('ssl-goal-team');
                        teamSpan.textContent = (event.player ? ('(' + event.player + ')') : '');
                        banner.style.display = 'block';
                        setTimeout(() => {
                            banner.style.display = 'none';
                        }, 5000);
                    }

                    setInterval(fetchHudData, 3000);
                    fetchHudData();
                })();
            </script>
        </body>
        </html>
        <?php
        exit;
    }

    /**
     * Injeta meta tags OpenGraph / Twitter Card dinâmicas com dados da partida
     */
    public function output_opengraph_meta_tags(): void {
        if ( ! is_singular( 'sport_event' ) ) {
            return;
        }

        $post_id    = get_the_ID();
        $team_home  = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home', 'yetustream' );
        $team_away  = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away', 'yetustream' );
        $score_home = get_post_meta( $post_id, '_ssl_score_home', true );
        $score_away = get_post_meta( $post_id, '_ssl_score_away', true );
        $status     = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
        $comp       = get_post_meta( $post_id, '_ssl_competition', true );
        $status_txt = ( 'live' === $status ) ? '🔴 AO VIVO' : ( ( 'ended' === $status ) ? '🏁 FINAL' : '⏳ AGENDADO' );

        $score_txt  = ( '' !== $score_home && '' !== $score_away ) ? " $score_home - $score_away " : ' vs ';
        $og_title   = "$status_txt: $team_home$score_txt$team_away" . ( $comp ? " ($comp)" : '' );
        $og_desc    = sprintf(
            /* translators: 1: Home team, 2: Away team */
            __( 'Assista à transmissão desportiva em direto de %1$s vs %2$s com placar em tempo real e baixa latência no YetuStream.', 'yetustream' ),
            $team_home,
            $team_away
        );

        echo "\n<!-- YetuStream Dynamic OpenGraph -->\n";
        echo '<meta property="og:type" content="video.other" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
        echo '<meta property="og:description" content="' . esc_attr( $og_desc ) . '" />' . "\n";
        echo '<meta property="og:url" content="' . esc_url( get_permalink( $post_id ) ) . '" />' . "\n";
        echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr( $og_title ) . '" />' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr( $og_desc ) . '" />' . "\n";
        if ( has_post_thumbnail( $post_id ) ) {
            $img_url = get_the_post_thumbnail_url( $post_id, 'large' );
            echo '<meta property="og:image" content="' . esc_url( $img_url ) . '" />' . "\n";
            echo '<meta name="twitter:image" content="' . esc_url( $img_url ) . '" />' . "\n";
        }
        echo "<!-- /YetuStream Dynamic OpenGraph -->\n\n";
    }

    /**
     * Adiciona atalhos rápidos na listagem de Plugins do WordPress
     *
     * @param array $links
     * @return array
     */
    public function add_plugin_action_links( array $links ): array {
        $custom_links = array(
            '<a href="' . esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-settings' ) ) . '">' . esc_html__( 'Settings', 'yetustream' ) . '</a>',
            '<a href="https://docs.bolayetu.com" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Docs', 'yetustream' ) . '</a>',
        );
        return array_merge( $custom_links, $links );
    }

    /**
     * Auto-regenera regras de URLs amigáveis (/live/...) após atualização de versão
     */
    public function check_version_and_flush_rewrite(): void {
        if ( get_option( 'yetustream_version' ) !== YETUSTREAM_VERSION ) {
            if ( $this->cpt ) {
                $this->cpt->register_post_type();
            }
            flush_rewrite_rules( false );
            update_option( 'yetustream_version', YETUSTREAM_VERSION );
        }
    }

    /**
     * Executado na ativação do plugin
     */
    public function activate(): void {
        // Regista o CPT temporariamente para flush das regras de reescrita
        if ( $this->cpt ) {
            $this->cpt->register_post_type();
        }
        flush_rewrite_rules();

        // Sinaliza redirecionamento para o Assistente de Configuração (Setup Wizard)
        set_transient( 'yetustream_activation_redirect', true, 60 );

        // Configura valores padrão de opções
        if ( ! get_option( 'ssl_rtmp_url' ) ) {
            update_option( 'ssl_rtmp_url', 'rtmp://stream.bolayetu.com:1935' );
        }
        if ( ! get_option( 'ssl_hls_url' ) ) {
            update_option( 'ssl_hls_url', 'https://live.bolayetu.com/hls' );
        }
        if ( ! get_option( 'ssl_webrtc_url' ) ) {
            update_option( 'ssl_webrtc_url', 'https://live.bolayetu.com/webrtc' );
        }
        if ( ! get_option( 'ssl_webhook_secret' ) ) {
            update_option( 'ssl_webhook_secret', wp_generate_password( 32, false ) );
        }
        if ( ! get_option( 'ssl_stream_mode' ) ) {
            update_option( 'ssl_stream_mode', 'mediamtx' );
        }
        if ( false === get_option( 'ssl_fallback_timeout' ) ) {
            update_option( 'ssl_fallback_timeout', 4 );
        }
    }

    /**
     * Executado na desativação do plugin
     */
    public function deactivate(): void {
        flush_rewrite_rules();
    }

    /**
     * Internacionalização
     */
    public function load_textdomain(): void {
        load_plugin_textdomain(
            'yetustream',
            false,
            dirname( YETUSTREAM_BASENAME ) . '/languages/'
        );
    }

    /**
     * Carrega o template single-sport_event.php quando aplicável
     * Prioriza sempre o template do tema ativo; usa o template embutido apenas como fallback.
     *
     * @param string $template
     * @return string
     */
    public function load_event_template( string $template ): string {
        if ( is_singular( 'sport_event' ) ) {
            $theme_template = locate_template( array( 'single-sport_event.php' ) );
            if ( ! empty( $theme_template ) ) {
                return $theme_template;
            }

            $custom_template = YETUSTREAM_DIR . 'templates/single-sport_event.php';
            if ( file_exists( $custom_template ) ) {
                return $custom_template;
            }
        }
        return $template;
    }
}

// Alias de classe para manter retrocompatibilidade com código legado
if ( ! class_exists( 'SportStream_Live' ) ) {
    class_alias( 'YetuStream_Live', 'SportStream_Live' );
}

/**
 * Ponto de entrada de execução
 */
if ( ! function_exists( 'yetustream' ) ) {
    function yetustream(): YetuStream_Live {
        return YetuStream_Live::instance();
    }
}

/**
 * Função de retrocompatibilidade
 */
if ( ! function_exists( 'ssl_sportstream_live' ) ) {
    function ssl_sportstream_live(): YetuStream_Live {
        return yetustream();
    }
}

/**
 * Devolve a sigla/abreviação desportiva de uma equipa (ex: MCI, RMA, NVG)
 *
 * @param string $team_name Nome da equipa
 * @param string $explicit_short Sigla opcional já definida
 * @return string Sigla em maiúsculas
 */
if ( ! function_exists( 'ssl_get_team_abbr' ) ) {
    function ssl_get_team_abbr( $team_name, $explicit_short = '' ): string {
        if ( ! empty( $explicit_short ) ) {
            return strtoupper( trim( (string) $explicit_short ) );
        }

        $clean = function_exists( 'remove_accents' ) ? remove_accents( (string) $team_name ) : (string) $team_name;
        $clean = preg_replace( '/[^A-Za-z0-9\s]/', '', $clean );
        $words = array_values( array_filter( explode( ' ', $clean ) ) );

        if ( empty( $words ) ) {
            return 'TM';
        }

        if ( 1 === count( $words ) ) {
            return strtoupper( mb_substr( $words[0], 0, 3 ) );
        }

        $stop_words = array( 'de', 'do', 'da', 'dos', 'das', 'of', 'the', 'e', 'and', 'd' );
        $sig_words  = array();
        foreach ( $words as $w ) {
            if ( ! in_array( strtolower( $w ), $stop_words, true ) ) {
                $sig_words[] = $w;
            }
        }

        if ( count( $sig_words ) >= 3 ) {
            return strtoupper( mb_substr( $sig_words[0], 0, 1 ) . mb_substr( $sig_words[1], 0, 1 ) . mb_substr( $sig_words[2], 0, 1 ) );
        } elseif ( count( $sig_words ) === 2 ) {
            return strtoupper( mb_substr( $sig_words[0], 0, 1 ) . mb_substr( $sig_words[1], 0, 2 ) );
        } elseif ( count( $sig_words ) === 1 ) {
            return strtoupper( mb_substr( $sig_words[0], 0, 3 ) );
        }

        return strtoupper( mb_substr( $clean, 0, 3 ) );
    }
}

// Inicializa o plugin
yetustream();
