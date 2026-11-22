<?php
/**
 * Plugin Name:       YetuStream
 * Plugin URI:        https://yetustream.bolayetu.com
 * Description:       Live sports streaming for WordPress. Connects to a MediaMTX server on your VPS for Low-Latency HLS and WebRTC while handling matches, live scoreboards, match clocks, mobile scoring, and WooCommerce Pay-Per-View.
 * Version:           1.5.0
 * Author:            YetuStream Team
 * Author URI:        https://yetustream.bolayetu.com
 * License:           GPL v2 or later
 * Text Domain:       yetustream
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Definição de constantes principais
define( 'YETUSTREAM_VERSION', '1.5.0' );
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
        add_action( 'init', array( $this, 'check_version_and_flush_rewrite' ), 99 );
        add_filter( 'template_include', array( $this, 'load_event_template' ) );
        add_filter( 'plugin_action_links_' . YETUSTREAM_BASENAME, array( $this, 'add_plugin_action_links' ) );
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
     *
     * @param string $template
     * @return string
     */
    public function load_event_template( string $template ): string {
        if ( is_singular( 'sport_event' ) ) {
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
