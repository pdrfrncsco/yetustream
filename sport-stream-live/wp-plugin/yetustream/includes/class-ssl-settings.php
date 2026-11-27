<?php
/**
 * Gestão de Configurações do YetuStream (Servidor de Streaming, Licenças e Diagnósticos)
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_Settings {

    /**
     * Construtor
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_settings_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_filter( 'kses_allowed_protocols', array( $this, 'allow_stream_protocols' ) );
        add_action( 'wp_ajax_yetustream_test_vps_connection', array( $this, 'ajax_test_vps_connection' ) );
    }

    /**
     * Adiciona protocolos de streaming rtmp e rtmps à lista de protocolos permitidos pelo WordPress
     *
     * @param array $protocols
     * @return array
     */
    public function allow_stream_protocols( array $protocols ): array {
        if ( ! in_array( 'rtmp', $protocols, true ) ) {
            $protocols[] = 'rtmp';
        }
        if ( ! in_array( 'rtmps', $protocols, true ) ) {
            $protocols[] = 'rtmps';
        }
        return $protocols;
    }

    /**
     * Sanitiza URLs de streaming garantindo que protocolos rtmp/rtmps não são removidos
     *
     * @param string $url
     * @return string
     */
    public function sanitize_stream_url( $url ): string {
        $url = trim( (string) $url );
        if ( empty( $url ) ) {
            return '';
        }
        return esc_url_raw( $url, array( 'http', 'https', 'rtmp', 'rtmps' ) );
    }

    /**
     * Sanitização rigorosa da URL HLS, garantindo o sufixo /hls
     *
     * @param string $url
     * @return string
     */
    public function sanitize_hls_url( $url ): string {
        $url = $this->sanitize_stream_url( $url );
        if ( ! empty( $url ) ) {
            // Não altera URLs diretas .m3u8 ou quando em modo externo
            if ( false !== stripos( $url, '.m3u8' ) ) {
                return $url;
            }
            // Substitui porta interna antiga
            if ( false !== strpos( $url, ':8888' ) ) {
                $url = str_replace( ':8888', '/hls', $url );
            }
            // Garante o prefixo /hls
            if ( false === strpos( $url, '/hls' ) ) {
                $url = rtrim( $url, '/' ) . '/hls';
            }
        }
        return $url;
    }

    /**
     * Sanitiza URL externa ou Playback ID (Mux/Cloudflare)
     *
     * @param mixed $val
     * @return string
     */
    public function sanitize_external_input( $val ): string {
        $raw = trim( sanitize_text_field( (string) $val ) );
        if ( '' === $raw ) {
            return '';
        }
        if ( preg_match( '/^[A-Za-z0-9_-]{6,64}$/', $raw ) ) {
            return $raw;
        }
        return esc_url_raw( $raw, array( 'http', 'https' ) );
    }

    /**
     * Adiciona item de menu em YetuStream -> Definições e em Opções Gerais
     */
    public function add_settings_menu(): void {
        // Submenu dentro de YetuStream (CPT)
        add_submenu_page(
            'edit.php?post_type=sport_event',
            __( 'Streaming Server Settings', 'yetustream' ),
            __( 'Server Settings', 'yetustream' ),
            'manage_options',
            'yetustream-settings',
            array( $this, 'render_settings_page' )
        );

        // Acesso rápido em Configurações do WordPress
        add_options_page(
            __( 'YetuStream — Settings', 'yetustream' ),
            __( 'YetuStream', 'yetustream' ),
            'manage_options',
            'yetustream-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Regista as opções no WordPress
     */
    public function register_settings(): void {
        register_setting( 'ssl_settings_group', 'ssl_stream_mode', array(
            'type'              => 'string',
            'sanitize_callback' => function( $v ) {
                return in_array( $v, array( 'mediamtx', 'external' ), true ) ? $v : 'mediamtx';
            },
            'default'           => 'mediamtx',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_global_external_url', array(
            'type'              => 'string',
            'sanitize_callback' => array( $this, 'sanitize_external_input' ),
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_global_fallback_url', array(
            'type'              => 'string',
            'sanitize_callback' => array( $this, 'sanitize_external_input' ),
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_fallback_timeout', array(
            'type'              => 'integer',
            'sanitize_callback' => function( $v ) {
                return max( 1, min( 15, absint( $v ) ) );
            },
            'default'           => 4,
        ) );

        register_setting( 'ssl_settings_group', 'ssl_rtmp_url', array(
            'type'              => 'string',
            'sanitize_callback' => array( $this, 'sanitize_stream_url' ),
            'default'           => 'rtmp://stream.bolayetu.com:1935',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_hls_url', array(
            'type'              => 'string',
            'sanitize_callback' => array( $this, 'sanitize_hls_url' ),
            'default'           => 'https://live.bolayetu.com/hls',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_webrtc_url', array(
            'type'              => 'string',
            'sanitize_callback' => array( $this, 'sanitize_stream_url' ),
            'default'           => 'https://live.bolayetu.com/webrtc',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_webhook_secret', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_mediamtx_api_url', array(
            'type'              => 'string',
            'sanitize_callback' => array( $this, 'sanitize_stream_url' ),
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_viewers_base', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 0,
        ) );

        register_setting( 'ssl_settings_group', 'ssl_viewers_multiplier', array(
            'type'              => 'number',
            'sanitize_callback' => 'floatval',
            'default'           => 1.0,
        ) );

        register_setting( 'ssl_settings_group', 'ssl_viewers_engine', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'hybrid',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_viewers_min_display', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 1,
        ) );

        register_setting( 'ssl_settings_group', 'ssl_viewers_api_secret', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_global_season_pass_id', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 0,
        ) );

        // Definições Globais do Player e Scoreboard
        register_setting( 'ssl_settings_group', 'ssl_default_scoreboard_theme', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'glassmorphism',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_default_scoreboard_position', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'top-left',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_default_scoreboard_size', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'normal',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_global_watermark_url', array(
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_global_watermark_link', array(
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default'           => '',
        ) );

        // Definições de Gravação e VoD (Video on Demand)
        register_setting( 'ssl_settings_group', 'ssl_recordings_enabled', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '1',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_recordings_base_url', array(
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default'           => 'https://live.bolayetu.com/recordings',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_record_quality', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'source',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_record_grace_period', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 10,
        ) );

        register_setting( 'ssl_settings_group', 'ssl_auto_switch_vod', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '1',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_vod_storage_driver', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'local',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_s3_endpoint', array(
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_s3_bucket', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_s3_access_key', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_s3_secret_key', array(
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_s3_public_domain', array(
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default'           => '',
        ) );

        register_setting( 'ssl_settings_group', 'ssl_record_retention_days', array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 30,
        ) );
    }

    /**
     * Diagnóstico em tempo real da conexão com o servidor de vídeo (VPS)
     */
    public function ajax_test_vps_connection(): void {
        check_ajax_referer( 'yetustream_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'yetustream' ) ) );
        }

        $hls_url = ! empty( $_POST['hls_url'] ) ? sanitize_text_field( wp_unslash( $_POST['hls_url'] ) ) : get_option( 'ssl_hls_url', 'https://live.bolayetu.com/hls' );
        if ( false === strpos( $hls_url, '/hls' ) ) {
            $hls_url = rtrim( $hls_url, '/' ) . '/hls';
        }

        // Prevenção de SSRF contra serviços internos de metadados de Cloud
        $parsed_host = (string) wp_parse_url( $hls_url, PHP_URL_HOST );
        if ( in_array( $parsed_host, array( '169.254.169.254', 'metadata.google.internal', 'instance-data' ), true ) ) {
            wp_send_json_error( array( 'message' => __( 'Diagnostic address rejected for security reasons.', 'yetustream' ) ) );
        }

        $start_time = microtime( true );
        $response   = wp_remote_get( $hls_url, array(
            'timeout'   => 8,
            'sslverify' => true,
        ) );
        $duration   = round( ( microtime( true ) - $start_time ) * 1000 );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array(
                'status'  => 'error',
                'latency' => $duration,
                'message' => __( 'Failed to connect to HLS VPS: ', 'yetustream' ) . $response->get_error_message(),
            ) );
        }

        $code = wp_remote_retrieve_response_code( $response );

        // Códigos válidos de serviço ativo no MediaMTX / Nginx
        if ( in_array( $code, array( 200, 301, 302, 401, 404 ), true ) ) {
            wp_send_json_success( array(
                'status'    => 'success',
                'http_code' => $code,
                'latency'   => $duration,
                'message'   => sprintf( __( 'Successfully connected to Media Plane! HTTP response %d in %d ms.', 'yetustream' ), $code, $duration ),
            ) );
        } else {
            wp_send_json_error( array(
                'status'    => 'warning',
                'http_code' => $code,
                'latency'   => $duration,
                'message'   => sprintf( __( 'Server responded with unexpected HTTP status: %d (%d ms).', 'yetustream' ), $code, $duration ),
            ) );
        }
    }

    /**
     * Renderiza a página de configurações
     */
    public function render_settings_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $rtmp_url = get_option( 'ssl_rtmp_url' );
        if ( empty( $rtmp_url ) ) {
            $rtmp_url = 'rtmp://stream.bolayetu.com:1935';
        }

        $stream_mode     = get_option( 'ssl_stream_mode', 'mediamtx' );
        $global_ext_url  = get_option( 'ssl_global_external_url', '' );
        $global_fb_url   = get_option( 'ssl_global_fallback_url', '' );
        $fallback_timeout = max( 1, min( 15, (int) get_option( 'ssl_fallback_timeout', 4 ) ) );

        $hls_url = get_option( 'ssl_hls_url' );
        if ( empty( $hls_url ) ) {
            $hls_url = 'https://live.bolayetu.com/hls';
        }

        $webrtc_url = get_option( 'ssl_webrtc_url' );
        if ( empty( $webrtc_url ) ) {
            $webrtc_url = 'https://live.bolayetu.com/webrtc';
        }

        $webhook_secret = get_option( 'ssl_webhook_secret', '' );
        $auth_webhook   = rest_url( 'yetustream/v1/auth' );

        $mediamtx_api   = get_option( 'ssl_mediamtx_api_url', '' );
        $viewers_base   = (int) get_option( 'ssl_viewers_base', 0 );
        $viewers_mult   = (float) get_option( 'ssl_viewers_multiplier', 1.0 );
        $viewers_engine = get_option( 'ssl_viewers_engine', 'hybrid' );
        $viewers_min    = (int) get_option( 'ssl_viewers_min_display', 1 );
        $viewers_secret = get_option( 'ssl_viewers_api_secret', '' );
        $season_pass_id = (int) get_option( 'ssl_global_season_pass_id', 0 );
        $def_theme      = get_option( 'ssl_default_scoreboard_theme', 'glassmorphism' );
        $def_pos        = get_option( 'ssl_default_scoreboard_position', 'top-left' );
        $def_size       = get_option( 'ssl_default_scoreboard_size', 'normal' );
        $global_wtm_url = get_option( 'ssl_global_watermark_url', '' );
        $global_wtm_lnk = get_option( 'ssl_global_watermark_link', '' );

        // Definições de Gravação e VoD
        $vod_enabled    = ( '0' !== get_option( 'ssl_recordings_enabled', '1' ) );
        $vod_base_url   = get_option( 'ssl_recordings_base_url', 'https://live.bolayetu.com/recordings' );
        $vod_quality    = get_option( 'ssl_record_quality', 'source' );
        $vod_grace_min  = (int) get_option( 'ssl_record_grace_period', 10 );
        $vod_auto_sw    = ( '0' !== get_option( 'ssl_auto_switch_vod', '1' ) );
        $vod_driver     = get_option( 'ssl_vod_storage_driver', 'local' );
        $s3_endpoint    = get_option( 'ssl_s3_endpoint', '' );
        $s3_bucket      = get_option( 'ssl_s3_bucket', '' );
        $s3_access_key  = get_option( 'ssl_s3_access_key', '' );
        $s3_secret_key  = get_option( 'ssl_s3_secret_key', '' );
        $s3_domain      = get_option( 'ssl_s3_public_domain', '' );
        $vod_retention  = (int) get_option( 'ssl_record_retention_days', 30 );
        $record_webhook = rest_url( 'yetustream/v1/recording-complete' );

        $is_pro        = SSL_License::is_pro();
        $purchase_code = SSL_License::get_purchase_code();
        $license_data  = SSL_License::get_license_data();

        ?>
        <div class="wrap ssl-admin-wrap" style="max-width: 1200px;">
            <h1 style="display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 28px;">📡</span>
                <span><?php esc_html_e( 'YetuStream — Streaming Server Settings', 'yetustream' ); ?></span>
                <?php if ( $is_pro ) : ?>
                    <span style="background: #10b981; color: #fff; font-size: 12px; font-weight: 800; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.05em;"><?php esc_html_e( 'PRO ACTIVE', 'yetustream' ); ?></span>
                <?php else : ?>
                    <span style="background: #64748b; color: #fff; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 20px; text-transform: uppercase;"><?php esc_html_e( 'LITE', 'yetustream' ); ?></span>
                <?php endif; ?>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-wizard' ) ); ?>" class="button button-secondary" style="margin-left: auto; font-weight: 700;">🚀 <?php esc_html_e( 'Quick Setup Wizard', 'yetustream' ); ?></a>
            </h1>
            <p class="description" style="font-size: 14px; margin-top: 4px;">
                <?php esc_html_e( 'Set your MediaMTX VPS server URLs, viewer counter, default scoreboard styling, and license key.', 'yetustream' ); ?>
            </p>

            <!-- CARD DE LICENCIAMENTO CODECANYON PRO -->
            <div style="background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px 24px; margin: 20px 0; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                    <div>
                        <h2 style="margin: 0 0 6px 0; font-size: 16px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                            <span>🏆</span>
                            <span><?php esc_html_e( 'CodeCanyon / Envato Market Licensing', 'yetustream' ); ?></span>
                        </h2>
                        <p style="margin: 0; font-size: 13.5px; color: #64748b;">
                            <?php if ( $is_pro ) : ?>
                                <?php esc_html_e( 'Your YetuStream PRO license is active. Unlimited channels, all 5 sports, custom scoreboard styles, Pre-Live Spots, and WooCommerce Pay-Per-View are unlocked.', 'yetustream' ); ?>
                            <?php else : ?>
                                <?php esc_html_e( 'Enter your CodeCanyon Purchase Code to unlock unlimited channels, all 5 sports, custom scoreboard themes, and WooCommerce PPV.', 'yetustream' ); ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px;">
                        <?php if ( $is_pro ) : ?>
                            <button type="button" id="ssl-deactivate-license-btn" class="button button-secondary" style="color: #ef4444; border-color: #fca5a5;">
                                <?php esc_html_e( 'Deactivate License', 'yetustream' ); ?>
                            </button>
                        <?php else : ?>
                            <input type="text" id="ssl-purchase-code-input" placeholder="Ex: 8c49e2c5-511a-4293-8b43-..." value="<?php echo esc_attr( $purchase_code ); ?>" class="regular-text code" style="width: 320px;" />
                            <button type="button" id="ssl-activate-license-btn" class="button button-primary" style="font-weight: 700;">
                                <?php esc_html_e( 'Activate PRO License', 'yetustream' ); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="ssl-license-feedback" style="margin-top: 14px; font-size: 13px; display: none;"></div>

                <?php if ( ! $is_pro ) : ?>
                    <div style="margin-top: 14px; background: #f0fdf4; border: 1px dashed #86efac; border-radius: 6px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                        <div style="font-size: 13px; color: #166534;">
                            🔑 <strong><?php esc_html_e( 'Staging / Test VPS Environment:', 'yetustream' ); ?></strong> <?php esc_html_e( 'Use the demo key', 'yetustream' ); ?> <code>YETUSTREAM-PRO-MASTER-DEMO-KEY</code> <?php esc_html_e( 'to test PRO features on a staging VPS.', 'yetustream' ); ?>
                        </div>
                        <button type="button" id="ssl-fill-test-code-btn" class="button button-secondary" style="font-size: 11px; padding: 2px 10px; font-weight: 700; color: #166534; border-color: #86efac;">
                            ⚡ <?php esc_html_e( 'Insert Demo Key', 'yetustream' ); ?>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if ( $is_pro && ! empty( $license_data ) ) : ?>
                    <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid #f1f5f9; display: flex; gap: 24px; font-size: 12.5px; color: #475569; flex-wrap: wrap;">
                        <div><strong><?php esc_html_e( 'Buyer:', 'yetustream' ); ?></strong> <?php echo esc_html( $license_data['buyer'] ?? 'N/A' ); ?></div>
                        <div><strong><?php esc_html_e( 'License Type:', 'yetustream' ); ?></strong> <?php echo esc_html( $license_data['license_type'] ?? 'Regular License' ); ?></div>
                        <div><strong><?php esc_html_e( 'Active Support:', 'yetustream' ); ?></strong> <?php echo esc_html( ! empty( $license_data['supported_until'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $license_data['supported_until'] ) ) : __( 'Lifetime', 'yetustream' ) ); ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- BANNER INFORMATIVO OBS STUDIO -->
            <div style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #fff; padding: 18px 22px; border-radius: 8px; margin: 20px 0; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2);">
                <div style="display: flex; align-items: flex-start; gap: 16px;">
                    <span style="font-size: 32px; line-height: 1;">🎬</span>
                    <div>
                        <h2 style="margin: 0 0 6px 0; color: #fff; font-size: 16px; font-weight: 700;">
                            <?php esc_html_e( 'Where to find the Stream Key for OBS Studio?', 'yetustream' ); ?>
                        </h2>
                        <p style="margin: 0 0 8px 0; font-size: 13.5px; line-height: 1.5; color: #f0f9ff;">
                            <?php esc_html_e( 'Each match generates its own stream key.', 'yetustream' ); ?>
                            <?php esc_html_e( 'Go to', 'yetustream' ); ?>
                            <strong><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event' ) ); ?>" style="color: #fff; text-decoration: underline;"><?php esc_html_e( 'YetuStream > All Events', 'yetustream' ); ?></a></strong>,
                            <?php esc_html_e( 'edit your match, and copy the RTMP server and stream key from "Broadcast Parameters for Operator".', 'yetustream' ); ?>
                        </p>
                    </div>
                </div>
            </div>

            <div style="display: flex; gap: 30px; flex-wrap: wrap; margin-top: 20px;">
                <!-- Formulário Principal de Configurações -->
                <div style="flex: 2 1 540px; background: #fff; padding: 24px; border: 1px solid #cbd5e1; border-radius: 8px;">
                    <form method="post" action="options.php">
                        <?php
                        settings_fields( 'ssl_settings_group' );
                        do_settings_sections( 'ssl_settings_group' );
                        ?>

                        <table class="form-table" role="presentation">
                            <!-- 0. Modo Global de Streaming & Fallback Imediato -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_stream_mode"><strong><?php esc_html_e( 'Global Streaming Mode', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <select id="ssl_stream_mode" name="ssl_stream_mode" style="width: 100%; max-width: 460px;">
                                        <option value="mediamtx" <?php selected( $stream_mode, 'mediamtx' ); ?>>
                                            🖥️ <?php esc_html_e( 'Own MediaMTX VPS (LL-HLS + WebRTC + Auto-Recording)', 'yetustream' ); ?>
                                        </option>
                                        <option value="external" <?php selected( $stream_mode, 'external' ); ?>>
                                            🌐 <?php esc_html_e( 'External Streams / No-VPS Mode (YouTube, Mux, Cloudflare, Vimeo, HLS)', 'yetustream' ); ?>
                                        </option>
                                    </select>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Choose "External Streams / No-VPS Mode" to test in 5 minutes without a VPS. Individual matches can always override this setting.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row">
                                    <label for="ssl_global_external_url"><strong><?php esc_html_e( 'Default External Stream URL', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_global_external_url" name="ssl_global_external_url" value="<?php echo esc_attr( $global_ext_url ); ?>" placeholder="https://stream.mux.com/PLAYBACK_ID.m3u8 | https://youtube.com/live/..." class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Used when a match is set to Global Default in No-VPS Mode and has no per-match URL set.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row">
                                    <label for="ssl_global_fallback_url"><strong><?php esc_html_e( 'Global Immediate Fallback URL', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_global_fallback_url" name="ssl_global_fallback_url" value="<?php echo esc_attr( $global_fb_url ); ?>" placeholder="https://youtube.com/live/... ou https://stream.mux.com/...m3u8" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Backup stream (HLS .m3u8, YouTube Live, Vimeo, or MP4) used immediately if the primary VPS/stream fails and the match has no custom fallback.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row">
                                    <label for="ssl_fallback_timeout"><strong><?php esc_html_e( 'Immediate Failover Timeout', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <input type="number" id="ssl_fallback_timeout" name="ssl_fallback_timeout" value="<?php echo esc_attr( $fallback_timeout ); ?>" min="1" max="15" step="1" class="small-text" />
                                        <span><?php esc_html_e( 'seconds (Default: 4s)', 'yetustream' ); ?></span>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Maximum wait time before switching to the Fallback URL if the primary stream hangs or fails to respond.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 1. URL RTMP -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_rtmp_url"><strong><?php esc_html_e( 'RTMP Ingest URL', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_rtmp_url" name="ssl_rtmp_url" value="<?php echo esc_attr( $rtmp_url ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Direct RTMP address for OBS Studio or vMix (no proxy). Example: rtmp://stream.bolayetu.com:1935', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 2. URL HLS -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_hls_url"><strong><?php esc_html_e( 'HLS / LL-HLS Output URL', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_hls_url" name="ssl_hls_url" value="<?php echo esc_attr( $hls_url ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Must end with /hls. Example: https://live.bolayetu.com/hls', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 3. URL WebRTC -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_webrtc_url"><strong><?php esc_html_e( 'WebRTC URL (WHEP / WHIP)', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_webrtc_url" name="ssl_webrtc_url" value="<?php echo esc_attr( $webrtc_url ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Optional WebRTC address for browser streaming. Example: https://live.bolayetu.com/webrtc', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 4. Chave Secreta Global -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_webhook_secret"><strong><?php esc_html_e( 'Webhook Secret Key (Internal)', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_webhook_secret" name="ssl_webhook_secret" value="<?php echo esc_attr( $webhook_secret ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="color: #b91c1c; font-weight: 600; margin-top: 6px;">
                                        ⚠️ <?php esc_html_e( 'Internal secret between MediaMTX and WordPress. Do not paste this into OBS Studio—use the match stream key in YetuStream > All Events.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 5. API Interna do MediaMTX (Métricas de Espectadores) -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_mediamtx_api_url"><strong><?php esc_html_e( 'MediaMTX Metrics / API URL', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_mediamtx_api_url" name="ssl_mediamtx_api_url" value="<?php echo esc_attr( $mediamtx_api ); ?>" placeholder="Ex: https://live.bolayetu.com/api/metrics ou http://127.0.0.1:9997" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'URL of the MediaMTX metrics endpoint (via Nginx proxy https://live.yourdomain.com/api/metrics or direct :9997) to read raw network streaming sessions.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 6. Contador de Espectadores & Prova Social -->
                            <tr>
                                <th scope="row">
                                    <label><strong><?php esc_html_e( 'Live Viewer Counter & Engine', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="margin-bottom: 12px;">
                                        <label for="ssl_viewers_engine" style="font-size: 13px; font-weight: 600; color: #1e293b; display: block; margin-bottom: 4px;">
                                            <?php esc_html_e( 'Counting Architecture:', 'yetustream' ); ?>
                                        </label>
                                        <select id="ssl_viewers_engine" name="ssl_viewers_engine" style="width: 100%; max-width: 460px;">
                                            <option value="hybrid" <?php selected( $viewers_engine, 'hybrid' ); ?>>
                                                <?php esc_html_e( '⚡ Hybrid Engine (MediaMTX Network + Browser Heartbeat Fallback) — Recommended', 'yetustream' ); ?>
                                            </option>
                                            <option value="heartbeat" <?php selected( $viewers_engine, 'heartbeat' ); ?>>
                                                <?php esc_html_e( '🌐 Browser Heartbeat Only (100% Real Active Spectator Tabs)', 'yetustream' ); ?>
                                            </option>
                                            <option value="mediamtx" <?php selected( $viewers_engine, 'mediamtx' ); ?>>
                                                <?php esc_html_e( '📡 MediaMTX Network Sessions Only (HLS + WebRTC TCP/UDP)', 'yetustream' ); ?>
                                            </option>
                                        </select>
                                        <p class="description" style="margin-top: 4px;">
                                            <?php esc_html_e( 'The Hybrid engine combines network TCP/UDP streaming sessions with active browser presence, guaranteeing an accurate viewer count even if the VPS API or CDN is isolated.', 'yetustream' ); ?>
                                        </p>
                                    </div>

                                    <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                                        <div>
                                            <label for="ssl_viewers_min_display" style="font-size: 12px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Min Viewers to Show:', 'yetustream' ); ?>
                                            </label>
                                            <input type="number" id="ssl_viewers_min_display" name="ssl_viewers_min_display" value="<?php echo esc_attr( $viewers_min ); ?>" min="0" step="1" style="width: 110px;" />
                                        </div>
                                        <div>
                                            <label for="ssl_viewers_base" style="font-size: 12px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Base Offset (Social Proof):', 'yetustream' ); ?>
                                            </label>
                                            <input type="number" id="ssl_viewers_base" name="ssl_viewers_base" value="<?php echo esc_attr( $viewers_base ); ?>" min="0" step="1" style="width: 110px;" />
                                        </div>
                                        <div>
                                            <label for="ssl_viewers_multiplier" style="font-size: 12px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Multiplier (Scale):', 'yetustream' ); ?>
                                            </label>
                                            <input type="number" id="ssl_viewers_multiplier" name="ssl_viewers_multiplier" value="<?php echo esc_attr( $viewers_mult ); ?>" min="1.0" step="0.1" style="width: 110px;" />
                                        </div>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Formula: (Detected Viewers × Multiplier) + Base Offset. Displays 👁️ on active matches. Hidden when viewers count is below minimum.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 7. Passe Global de Temporada WooCommerce -->
                            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
                                <?php
                                $wc_all_prods = wc_get_products( array( 'limit' => -1, 'status' => 'publish' ) );
                                ?>
                                <tr>
                                    <th scope="row">
                                        <label for="ssl_global_season_pass_id"><strong><?php esc_html_e( 'Global Season Pass (All-Access)', 'yetustream' ); ?></strong></label>
                                    </th>
                                    <td>
                                        <select id="ssl_global_season_pass_id" name="ssl_global_season_pass_id" class="widefat" style="max-width: 460px;">
                                            <option value="0"><?php esc_html_e( '— No Global Season Pass Active —', 'yetustream' ); ?></option>
                                            <?php foreach ( $wc_all_prods as $prod ) : ?>
                                                <option value="<?php echo esc_attr( $prod->get_id() ); ?>" <?php selected( $season_pass_id, $prod->get_id() ); ?>>
                                                    <?php echo esc_html( $prod->get_name() . ' (' . wc_price( $prod->get_price() ) . ')' ); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <p class="description" style="margin-top: 6px;">
                                            <?php esc_html_e( 'Customers who purchase this product get automatic access to every live match on your site.', 'yetustream' ); ?>
                                        </p>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <!-- 8. Configurações Padrão do Player e Scoreboard -->
                            <tr>
                                <th scope="row">
                                    <label><strong><?php esc_html_e( 'Default Player & Scoreboard Style', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; background: #f8fafc; padding: 12px; border: 1px solid #e2e8f0; border-radius: 6px;">
                                        <div>
                                            <label style="font-size: 11.5px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Default Theme:', 'yetustream' ); ?>
                                            </label>
                                            <select name="ssl_default_scoreboard_theme" class="widefat">
                                                <option value="glassmorphism" <?php selected( $def_theme, 'glassmorphism' ); ?>>Glassmorphism</option>
                                                <option value="tv_broadcast" <?php selected( $def_theme, 'tv_broadcast' ); ?>>TV Broadcast</option>
                                                <option value="minimal" <?php selected( $def_theme, 'minimal' ); ?>>Minimal</option>
                                                <option value="digital_led" <?php selected( $def_theme, 'digital_led' ); ?>>Digital LED</option>
                                                <option value="ticker_bar" <?php selected( $def_theme, 'ticker_bar' ); ?>>Ticker Bar</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label style="font-size: 11.5px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Default Position:', 'yetustream' ); ?>
                                            </label>
                                            <select name="ssl_default_scoreboard_position" class="widefat">
                                                <option value="top-left" <?php selected( $def_pos, 'top-left' ); ?>><?php esc_html_e( 'Top Left', 'yetustream' ); ?></option>
                                                <option value="top-center" <?php selected( $def_pos, 'top-center' ); ?>><?php esc_html_e( 'Top Center', 'yetustream' ); ?></option>
                                                <option value="top-right" <?php selected( $def_pos, 'top-right' ); ?>><?php esc_html_e( 'Top Right', 'yetustream' ); ?></option>
                                                <option value="bottom-left" <?php selected( $def_pos, 'bottom-left' ); ?>><?php esc_html_e( 'Bottom Left', 'yetustream' ); ?></option>
                                                <option value="bottom-right" <?php selected( $def_pos, 'bottom-right' ); ?>><?php esc_html_e( 'Bottom Right', 'yetustream' ); ?></option>
                                            </select>
                                        </div>
                                        <div>
                                            <label style="font-size: 11.5px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Default Scale:', 'yetustream' ); ?>
                                            </label>
                                            <select name="ssl_default_scoreboard_size" class="widefat">
                                                <option value="compact" <?php selected( $def_size, 'compact' ); ?>><?php esc_html_e( 'Compact', 'yetustream' ); ?></option>
                                                <option value="normal" <?php selected( $def_size, 'normal' ); ?>><?php esc_html_e( 'Normal', 'yetustream' ); ?></option>
                                                <option value="large" <?php selected( $def_size, 'large' ); ?>><?php esc_html_e( 'Large', 'yetustream' ); ?></option>
                                            </select>
                                        </div>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Applied whenever an individual match is set to "Default (Plugin Settings)".', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 9. Marca d\'Água Global da Emissora -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_global_watermark_url"><strong><?php esc_html_e( 'Global Station Watermark URL', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <input type="text" id="ssl_global_watermark_url" name="ssl_global_watermark_url" value="<?php echo esc_attr( $global_wtm_url ); ?>" placeholder="https://yoursite.com/logo-tv.png" class="regular-text" style="width: 100%; max-width: 460px;" />
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Corner logo shown across all broadcasts unless overridden per match.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- ======================================================= -->
                            <!-- SEPARADOR: VIDEO ON DEMAND (VOD) & GRAVAÇÕES           -->
                            <!-- ======================================================= -->
                            <tr>
                                <th colspan="2" style="padding: 24px 0 10px 0; border-bottom: 2px solid #0284c7;">
                                    <div style="display: flex; align-items: center; gap: 8px; font-size: 16px; color: #0284c7; font-weight: 800;">
                                        <span>📹</span>
                                        <span><?php esc_html_e( 'Video on Demand (VoD) & Automatic Recording Settings', 'yetustream' ); ?></span>
                                    </div>
                                </th>
                            </tr>

                            <!-- 10. Ativação de Gravação Automática -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_recordings_enabled"><strong><?php esc_html_e( 'Auto-Record Broadcasts', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="ssl_recordings_enabled" name="ssl_recordings_enabled" value="1" <?php checked( $vod_enabled, true ); ?> />
                                        <?php esc_html_e( 'Automatically record all live broadcasts to disk in resilient Fragmented MP4 (fMP4) format.', 'yetustream' ); ?>
                                    </label>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'When active, the Media Plane writes the live stream to /recordings/ without risk of file corruption if the connection drops.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 11. Qualidade da Gravação -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_record_quality"><strong><?php esc_html_e( 'Recording Video Quality', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <select id="ssl_record_quality" name="ssl_record_quality" style="width: 100%; max-width: 460px;">
                                        <option value="source" <?php selected( $vod_quality, 'source' ); ?>><?php esc_html_e( '1080p / Source Quality (Direct Stream Copy - 0% CPU)', 'yetustream' ); ?></option>
                                        <option value="720p" <?php selected( $vod_quality, '720p' ); ?>><?php esc_html_e( '720p HD (Balanced Quality & Storage)', 'yetustream' ); ?></option>
                                        <option value="480p" <?php selected( $vod_quality, '480p' ); ?>><?php esc_html_e( '480p SD (Optimized for Low Bandwidth & Small Disk Size)', 'yetustream' ); ?></option>
                                    </select>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Source quality copies the raw incoming stream with zero CPU transcoding overhead. 720p/480p utilize FFmpeg on the VPS.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 12. Margem de Tolerância na Desconexão (Grace Period) -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_record_grace_period"><strong><?php esc_html_e( 'Disconnect Grace Period', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <input type="number" id="ssl_record_grace_period" name="ssl_record_grace_period" value="<?php echo esc_attr( $vod_grace_min ); ?>" min="1" max="60" step="1" class="small-text" />
                                        <span><?php esc_html_e( 'minutes (Default: 10 minutes)', 'yetustream' ); ?></span>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'If OBS Studio or the stadium camera disconnects, WordPress waits this long before marking the match as "Ended", allowing operators to recover from temporary network drops.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 13. URL Base Pública das Gravações -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_recordings_base_url"><strong><?php esc_html_e( 'Recordings Public URL Base', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_recordings_base_url" name="ssl_recordings_base_url" value="<?php echo esc_attr( $vod_base_url ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'The public HTTPS path where Nginx exposes the /recordings/ folder. Example: https://live.bolayetu.com/recordings', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 14. Transição Automática de Estado para VoD -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_auto_switch_vod"><strong><?php esc_html_e( 'Auto-Publish VoD Replay', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <label>
                                        <input type="checkbox" id="ssl_auto_switch_vod" name="ssl_auto_switch_vod" value="1" <?php checked( $vod_auto_sw, true ); ?> />
                                        <?php esc_html_e( 'Automatically populate VoD URL and switch match status to "Ended" when the final recording segment is finalized.', 'yetustream' ); ?>
                                    </label>
                                </td>
                            </tr>

                            <!-- 15. Destino de Armazenamento (Local vs Nuvem S3/R2) -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_vod_storage_driver"><strong><?php esc_html_e( 'VoD Storage Driver', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <select id="ssl_vod_storage_driver" name="ssl_vod_storage_driver" style="width: 100%; max-width: 460px;">
                                        <option value="local" <?php selected( $vod_driver, 'local' ); ?>><?php esc_html_e( 'Local VPS Storage (/recordings/ served via Nginx)', 'yetustream' ); ?></option>
                                        <option value="s3" <?php selected( $vod_driver, 's3' ); ?>><?php esc_html_e( 'Cloud Storage (Cloudflare R2 / AWS S3 / MinIO)', 'yetustream' ); ?></option>
                                    </select>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Choose where recordings are archived and streamed to viewers.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 16. Configuração S3 / Cloudflare R2 (Exibido quando driver for s3) -->
                            <tr id="ssl-s3-config-row" style="<?php echo ( 's3' === $vod_driver ) ? '' : 'display: none;'; ?>">
                                <th scope="row">
                                    <label><strong><?php esc_html_e( 'Cloud S3 / R2 Parameters', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 14px; max-width: 520px; display: flex; flex-direction: column; gap: 10px;">
                                        <div>
                                            <label style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'S3 Endpoint URL:', 'yetustream' ); ?>
                                            </label>
                                            <input type="text" name="ssl_s3_endpoint" value="<?php echo esc_attr( $s3_endpoint ); ?>" placeholder="Ex: https://<accountid>.r2.cloudflarestorage.com" class="widefat code" />
                                        </div>
                                        <div>
                                            <label style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Bucket Name:', 'yetustream' ); ?>
                                            </label>
                                            <input type="text" name="ssl_s3_bucket" value="<?php echo esc_attr( $s3_bucket ); ?>" placeholder="Ex: yetustream-recordings" class="widefat" />
                                        </div>
                                        <div style="display: flex; gap: 10px;">
                                            <div style="flex: 1;">
                                                <label style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 2px;">
                                                    <?php esc_html_e( 'Access Key ID:', 'yetustream' ); ?>
                                                </label>
                                                <input type="text" name="ssl_s3_access_key" value="<?php echo esc_attr( $s3_access_key ); ?>" class="widefat code" />
                                            </div>
                                            <div style="flex: 1;">
                                                <label style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 2px;">
                                                    <?php esc_html_e( 'Secret Access Key:', 'yetustream' ); ?>
                                                </label>
                                                <input type="password" name="ssl_s3_secret_key" value="<?php echo esc_attr( $s3_secret_key ); ?>" class="widefat code" />
                                            </div>
                                        </div>
                                        <div>
                                            <label style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Public CDN / Custom Domain for Playback:', 'yetustream' ); ?>
                                            </label>
                                            <input type="text" name="ssl_s3_public_domain" value="<?php echo esc_attr( $s3_domain ); ?>" placeholder="Ex: https://vod.bolayetu.com" class="widefat" />
                                        </div>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Compatible with Cloudflare R2 (zero egress fees), Amazon AWS S3, Wasabi, or MinIO.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 17. Retenção de Gravações na VPS -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_record_retention_days"><strong><?php esc_html_e( 'Local Retention Period', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <input type="number" id="ssl_record_retention_days" name="ssl_record_retention_days" value="<?php echo esc_attr( $vod_retention ); ?>" min="1" max="365" step="1" class="small-text" />
                                        <span><?php esc_html_e( 'days (Default: 30 days)', 'yetustream' ); ?></span>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'MediaMTX automatically removes recordings older than this from the VPS disk to prevent storage exhaustion.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>

                        <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 24px; padding-top: 18px; border-top: 1px solid #e2e8f0;">
                            <?php submit_button( __( 'Save Settings', 'yetustream' ), 'primary', 'submit', false ); ?>

                            <!-- BOTÃO DE DIAGNÓSTICO EM TEMPO REAL -->
                            <button type="button" id="ssl-test-vps-btn" class="button button-secondary" style="font-weight: 700;">
                                🧪 <?php esc_html_e( 'Test VPS Connection', 'yetustream' ); ?>
                            </button>
                        </div>

                        <!-- Feedback do Teste VPS -->
                        <div id="ssl-vps-test-result" style="margin-top: 14px; display: none;"></div>
                    </form>
                </div>

                <!-- Painel Lateral de Integração & Teste cURL -->
                <div style="flex: 1 1 380px; display: flex; flex-direction: column; gap: 20px;">
                    <!-- Card Webhook -->
                    <div style="background: #f8fafc; padding: 22px; border: 1px solid #cbd5e1; border-radius: 8px;">
                        <h3 style="margin-top: 0; color: #0f172a; font-size: 16px;">
                            🔗 <?php esc_html_e( 'MediaMTX Authentication Webhook', 'yetustream' ); ?>
                        </h3>
                        <p style="font-size: 13px; color: #475569; line-height: 1.5;">
                            <?php esc_html_e( 'Copy this URL into authHTTPAddress in your VPS mediamtx.yml file:', 'yetustream' ); ?>
                        </p>
                        <div style="background: #0f172a; color: #38bdf8; padding: 12px 14px; border-radius: 6px; font-family: monospace; font-size: 12px; word-break: break-all; margin-bottom: 16px; border-left: 4px solid #38bdf8;">
                            <?php echo esc_html( $auth_webhook ); ?>
                        </div>

                        <h4 style="margin-bottom: 8px; color: #0f172a; font-size: 14px;">🧪 <?php esc_html_e( 'cURL Connectivity Test', 'yetustream' ); ?></h4>
                        <p style="font-size: 12px; color: #64748b; margin-bottom: 10px;">
                            <?php esc_html_e( 'Run this on your VPS to check that WordPress reaches the webhook endpoint:', 'yetustream' ); ?>
                        </p>
                        <textarea readonly rows="6" style="width: 100%; font-family: monospace; font-size: 11px; background: #1e293b; color: #e2e8f0; border: none; border-radius: 6px; padding: 10px; resize: vertical;" onclick="this.select();">curl -i -X POST <?php echo esc_attr( $auth_webhook ); ?> \
  -H "Content-Type: application/json" \
  -d '{
    "action": "publish",
    "path": "demo_channel",
    "query": "key=YOUR_STREAM_KEY_HERE"
  }'</textarea>
                    </div>

                    <!-- Card Webhook Gravação VoD -->
                    <div style="background: #f0fdf4; padding: 22px; border: 1px solid #bbf7d0; border-radius: 8px;">
                        <h3 style="margin-top: 0; color: #166534; font-size: 16px;">
                            📹 <?php esc_html_e( 'VoD Recording Webhook', 'yetustream' ); ?>
                        </h3>
                        <p style="font-size: 13px; color: #15803d; line-height: 1.5;">
                            <?php esc_html_e( 'Used by MediaMTX in runOnRecordSegmentComplete to automatically populate match replays:', 'yetustream' ); ?>
                        </p>
                        <div style="background: #0f172a; color: #4ade80; padding: 12px 14px; border-radius: 6px; font-family: monospace; font-size: 12px; word-break: break-all; margin-bottom: 16px; border-left: 4px solid #4ade80;">
                            <?php echo esc_html( $record_webhook ); ?>
                        </div>
                    </div>

                    <!-- Card Arquitetura Hospedagem Partilhada + VPS -->
                    <div style="background: #eff6ff; padding: 20px; border: 1px solid #bfdbfe; border-radius: 8px;">
                        <h4 style="margin: 0 0 10px 0; color: #1e40af; font-size: 14px;">
                            💡 <?php esc_html_e( 'How Shared Hosting + VPS Work Together', 'yetustream' ); ?>
                        </h4>
                        <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #1e3a8a; line-height: 1.6;">
                            <li><strong><?php esc_html_e( 'WordPress (Web Host):', 'yetustream' ); ?></strong> <?php esc_html_e( 'Handles match listings, scoreboards, ticket checks, and OBS/viewer authorization.', 'yetustream' ); ?></li>
                            <li><strong><?php esc_html_e( 'VPS (MediaMTX):', 'yetustream' ); ?></strong> <?php esc_html_e( 'Receives RTMP video feeds and serves HLS/WebRTC segments directly to viewers.', 'yetustream' ); ?></li>
                            <li><strong><?php esc_html_e( 'No heavy load on WordPress:', 'yetustream' ); ?></strong> <?php esc_html_e( 'Video never passes through PHP, keeping hosting CPU and bandwidth usage low.', 'yetustream' ); ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <script>
        (function() {
            // 1. Diagnóstico da Conexão com a VPS
            var testBtn = document.getElementById('ssl-test-vps-btn');
            var resultDiv = document.getElementById('ssl-vps-test-result');

            if (testBtn && resultDiv) {
                testBtn.addEventListener('click', function() {
                    testBtn.disabled = true;
                    testBtn.textContent = '⏳ <?php echo esc_js( __( 'Testing connectivity...', 'yetustream' ) ); ?>';
                    resultDiv.style.display = 'block';
                    resultDiv.innerHTML = '<div style="padding: 10px 14px; background: #f1f5f9; border-radius: 6px; color: #475569;"><?php echo esc_js( __( 'Sending HTTP ping to VPS...', 'yetustream' ) ); ?></div>';

                    var data = new FormData();
                    data.append('action', 'yetustream_test_vps_connection');
                    data.append('nonce', '<?php echo esc_js( wp_create_nonce( 'yetustream_admin_nonce' ) ); ?>');

                    fetch(ajaxurl, {
                        method: 'POST',
                        body: data
                    })
                    .then(function(res) { return res.json(); })
                    .then(function(resp) {
                        testBtn.disabled = false;
                        testBtn.textContent = '🧪 <?php echo esc_js( __( 'Test Again', 'yetustream' ) ); ?>';
                        if (resp.success) {
                            resultDiv.innerHTML = '<div style="padding: 12px 16px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; color: #065f46; font-weight: 600;">' +
                                '✅ ' + resp.data.message + '</div>';
                        } else {
                            resultDiv.innerHTML = '<div style="padding: 12px 16px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #991b1b; font-weight: 600;">' +
                                '❌ ' + (resp.data ? resp.data.message : '<?php echo esc_js( __( 'Error connecting to VPS.', 'yetustream' ) ); ?>') + '</div>';
                        }
                    })
                    .catch(function(err) {
                        testBtn.disabled = false;
                        testBtn.textContent = '🧪 <?php echo esc_js( __( 'Test Again', 'yetustream' ) ); ?>';
                        resultDiv.innerHTML = '<div style="padding: 12px 16px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #991b1b;"><?php echo esc_js( __( 'Local network error in WordPress.', 'yetustream' ) ); ?></div>';
                    });
                });
            }

            // 2. Ativação de Licença Envato
            var activateBtn = document.getElementById('ssl-activate-license-btn');
            var deactivateBtn = document.getElementById('ssl-deactivate-license-btn');
            var codeInput = document.getElementById('ssl-purchase-code-input');
            var licenseFeedback = document.getElementById('ssl-license-feedback');
            var fillTestBtn = document.getElementById('ssl-fill-test-code-btn');

            if (fillTestBtn && codeInput) {
                fillTestBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    codeInput.value = 'YETUSTREAM-PRO-MASTER-DEMO-KEY';
                    codeInput.focus();
                    if (activateBtn) {
                        activateBtn.click();
                    }
                });
            }

            if (activateBtn && codeInput) {
                activateBtn.addEventListener('click', function() {
                    var code = codeInput.value.trim();
                    if (!code) {
                        alert('<?php echo esc_js( __( 'Please enter your CodeCanyon Purchase Code.', 'yetustream' ) ); ?>');
                        return;
                    }

                    activateBtn.disabled = true;
                    activateBtn.textContent = '<?php echo esc_js( __( 'Validating with Envato...', 'yetustream' ) ); ?>';
                    licenseFeedback.style.display = 'block';
                    licenseFeedback.innerHTML = '<span style="color: #64748b;"><?php echo esc_js( __( 'Verifying license...', 'yetustream' ) ); ?></span>';

                    var data = new FormData();
                    data.append('action', 'yetustream_activate_license');
                    data.append('purchase_code', code);
                    data.append('nonce', '<?php echo esc_js( wp_create_nonce( 'yetustream_license_nonce' ) ); ?>');

                    fetch(ajaxurl, {
                        method: 'POST',
                        body: data
                    })
                    .then(function(res) { return res.json(); })
                    .then(function(resp) {
                        activateBtn.disabled = false;
                        activateBtn.textContent = '<?php echo esc_js( __( 'Activate PRO License', 'yetustream' ) ); ?>';
                        if (resp.success) {
                            licenseFeedback.innerHTML = '<span style="color: #10b981; font-weight: 700;">' + resp.data.message + '</span>';
                            setTimeout(function() { window.location.reload(); }, 1200);
                        } else {
                            licenseFeedback.innerHTML = '<span style="color: #ef4444; font-weight: 600;">' + resp.data.message + '</span>';
                        }
                    })
                    .catch(function() {
                        activateBtn.disabled = false;
                        activateBtn.textContent = '<?php echo esc_js( __( 'Activate PRO License', 'yetustream' ) ); ?>';
                        licenseFeedback.innerHTML = '<span style="color: #ef4444;"><?php echo esc_js( __( 'Error contacting server.', 'yetustream' ) ); ?></span>';
                    });
                });
            }

            if (deactivateBtn) {
                deactivateBtn.addEventListener('click', function() {
                    if (!confirm('<?php echo esc_js( __( 'Are you sure you want to deactivate the PRO license from this site?', 'yetustream' ) ); ?>')) {
                        return;
                    }

                    deactivateBtn.disabled = true;
                    deactivateBtn.textContent = '<?php echo esc_js( __( 'Deactivating...', 'yetustream' ) ); ?>';

                    var data = new FormData();
                    data.append('action', 'yetustream_deactivate_license');
                    data.append('nonce', '<?php echo esc_js( wp_create_nonce( 'yetustream_license_nonce' ) ); ?>');

                    fetch(ajaxurl, {
                        method: 'POST',
                        body: data
                    })
                    .then(function(res) { return res.json(); })
                    .then(function(resp) {
                        if (resp.success) {
                            window.location.reload();
                        } else {
                            alert(resp.data ? resp.data.message : '<?php echo esc_js( __( 'Error deactivating.', 'yetustream' ) ); ?>');
                            deactivateBtn.disabled = false;
                        }
                    });
                });
            }

            // 3. Toggle do Bloco de Configuração S3 / Cloudflare R2
            var driverSelect = document.getElementById('ssl_vod_storage_driver');
            var s3ConfigRow = document.getElementById('ssl-s3-config-row');
            if (driverSelect && s3ConfigRow) {
                driverSelect.addEventListener('change', function() {
                    s3ConfigRow.style.display = (this.value === 's3') ? '' : 'none';
                });
            }
        })();
        </script>
        <?php
    }
}
