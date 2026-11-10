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
        $season_pass_id = (int) get_option( 'ssl_global_season_pass_id', 0 );
        $def_theme      = get_option( 'ssl_default_scoreboard_theme', 'glassmorphism' );
        $def_pos        = get_option( 'ssl_default_scoreboard_position', 'top-left' );
        $def_size       = get_option( 'ssl_default_scoreboard_size', 'normal' );
        $global_wtm_url = get_option( 'ssl_global_watermark_url', '' );
        $global_wtm_lnk = get_option( 'ssl_global_watermark_link', '' );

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
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=yetustream-wizard' ) ); ?>" class="button button-secondary" style="margin-left: auto; font-weight: 700;">🚀 <?php esc_html_e( 'Quick Setup Wizard', 'yetustream' ); ?></a>
            </h1>
            <p class="description" style="font-size: 14px; margin-top: 4px;">
                <?php esc_html_e( 'Configure Media Plane addresses (MediaMTX in Docker on VPS) for low-latency live sports streaming and stream authentication.', 'yetustream' ); ?>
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
                                <?php esc_html_e( 'Your YetuStream PRO license is active. All multi-channel, Pay-Per-View, and advanced match clock features are unlocked.', 'yetustream' ); ?>
                            <?php else : ?>
                                <?php esc_html_e( 'Enter your CodeCanyon Purchase Code to unlock unlimited channels, WooCommerce PPV, and official updates.', 'yetustream' ); ?>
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
                            🔑 <strong><?php esc_html_e( 'Staging / Test VPS Environment:', 'yetustream' ); ?></strong> <?php esc_html_e( 'You can use the official demo testing key', 'yetustream' ); ?> <code>YETUSTREAM-PRO-MASTER-DEMO-KEY</code> <?php esc_html_e( 'to unlock 100% of PRO features on this VPS prior to CodeCanyon release.', 'yetustream' ); ?>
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
                            <?php esc_html_e( 'Each match or event has its own dedicated stream key.', 'yetustream' ); ?>
                            <?php esc_html_e( 'To start streaming, go to', 'yetustream' ); ?>
                            <strong><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event' ) ); ?>" style="color: #fff; text-decoration: underline;"><?php esc_html_e( 'YetuStream > All Events', 'yetustream' ); ?></a></strong>,
                            <?php esc_html_e( 'click "Edit" on your match and copy the credentials from the "Broadcast Parameters for Operator" box.', 'yetustream' ); ?>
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
                            <!-- 1. URL RTMP -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_rtmp_url"><strong><?php esc_html_e( 'RTMP Ingest URL', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_rtmp_url" name="ssl_rtmp_url" value="<?php echo esc_attr( $rtmp_url ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Direct address for OBS Studio without proxy. Example: rtmp://stream.bolayetu.com:1935', 'yetustream' ); ?>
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
                                        <?php esc_html_e( 'Production VPS Example: https://live.bolayetu.com/webrtc (sub-second ultra low latency streaming).', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 4. Chave Secreta Global -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_webhook_secret"><strong><?php esc_html_e( 'Global Webhook Secret (Internal Server Handshake)', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_webhook_secret" name="ssl_webhook_secret" value="<?php echo esc_attr( $webhook_secret ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="color: #b91c1c; font-weight: 600; margin-top: 6px;">
                                        ⚠️ <?php esc_html_e( 'Warning: This secret is for internal handshake between MediaMTX and WordPress. DO NOT PASTE THIS INTO OBS STUDIO! Each match generates its own stream key in the Add New Event menu.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 5. API Interna do MediaMTX (Métricas de Espectadores) -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_mediamtx_api_url"><strong><?php esc_html_e( 'MediaMTX API URL (Optional):', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_mediamtx_api_url" name="ssl_mediamtx_api_url" value="<?php echo esc_attr( $mediamtx_api ); ?>" placeholder="Ex: http://127.0.0.1:9997" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Allows querying real concurrent viewer connections directly on VPS port :9997.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 6. Contador de Espectadores & Prova Social -->
                            <tr>
                                <th scope="row">
                                    <label><strong><?php esc_html_e( 'Live Audience Counter & Social Proof:', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                                        <div>
                                            <label for="ssl_viewers_base" style="font-size: 12px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Base Audience (Initial Offset):', 'yetustream' ); ?>
                                            </label>
                                            <input type="number" id="ssl_viewers_base" name="ssl_viewers_base" value="<?php echo esc_attr( $viewers_base ); ?>" min="0" step="1" style="width: 110px;" />
                                        </div>
                                        <div>
                                            <label for="ssl_viewers_multiplier" style="font-size: 12px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Multiplier:', 'yetustream' ); ?>
                                            </label>
                                            <input type="number" id="ssl_viewers_multiplier" name="ssl_viewers_multiplier" value="<?php echo esc_attr( $viewers_mult ); ?>" min="1.0" step="0.1" style="width: 110px;" />
                                        </div>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Displays live viewer count badge to visitors (👁️ 1,250). Formula: (Real Viewers × Multiplier) + Base.', 'yetustream' ); ?>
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
                                        <label for="ssl_global_season_pass_id"><strong><?php esc_html_e( 'Global Season Pass (All-Access Pass):', 'yetustream' ); ?></strong></label>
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
                                            <?php esc_html_e( 'Customers with this product in their account will have unlimited access to all live matches on the site.', 'yetustream' ); ?>
                                        </p>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <!-- 8. Configurações Padrão do Player e Scoreboard -->
                            <tr>
                                <th scope="row">
                                    <label><strong><?php esc_html_e( 'Player & Scoreboard Visual Defaults:', 'yetustream' ); ?></strong></label>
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
                                        <?php esc_html_e( 'These styles will be applied to all sports events configured to "Inherit Global Plugin Settings Default".', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 9. Marca d\'Água Global da Emissora -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_global_watermark_url"><strong><?php esc_html_e( 'Global Station Watermark Logo (TV / Broadcaster):', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <input type="text" id="ssl_global_watermark_url" name="ssl_global_watermark_url" value="<?php echo esc_attr( $global_wtm_url ); ?>" placeholder="https://yoursite.com/logo-tv.png" class="regular-text" style="width: 100%; max-width: 460px;" />
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Institutional station logo overlay displayed on the corner of the player across all broadcasts.', 'yetustream' ); ?>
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
                            🔗 <?php esc_html_e( 'VPS Authentication Webhook', 'yetustream' ); ?>
                        </h3>
                        <p style="font-size: 13px; color: #475569; line-height: 1.5;">
                            <?php esc_html_e( 'Copy this URL and set it in the authHTTPAddress directive within your VPS mediamtx.yml:', 'yetustream' ); ?>
                        </p>
                        <div style="background: #0f172a; color: #38bdf8; padding: 12px 14px; border-radius: 6px; font-family: monospace; font-size: 12px; word-break: break-all; margin-bottom: 16px; border-left: 4px solid #38bdf8;">
                            <?php echo esc_html( $auth_webhook ); ?>
                        </div>

                        <h4 style="margin-bottom: 8px; color: #0f172a; font-size: 14px;">🧪 <?php esc_html_e( 'cURL Connectivity Test', 'yetustream' ); ?></h4>
                        <p style="font-size: 12px; color: #64748b; margin-bottom: 10px;">
                            <?php esc_html_e( 'Run in your VPS terminal to verify that WordPress responds with 200 OK:', 'yetustream' ); ?>
                        </p>
                        <textarea readonly rows="6" style="width: 100%; font-family: monospace; font-size: 11px; background: #1e293b; color: #e2e8f0; border: none; border-radius: 6px; padding: 10px; resize: vertical;" onclick="this.select();">curl -i -X POST <?php echo esc_attr( $auth_webhook ); ?> \
  -H "Content-Type: application/json" \
  -d '{
    "action": "publish",
    "path": "demo_channel",
    "query": "key=YOUR_STREAM_KEY_HERE"
  }'</textarea>
                    </div>

                    <!-- Card Arquitetura Hospedagem Partilhada + VPS -->
                    <div style="background: #eff6ff; padding: 20px; border: 1px solid #bfdbfe; border-radius: 8px;">
                        <h4 style="margin: 0 0 10px 0; color: #1e40af; font-size: 14px;">
                            💡 <?php esc_html_e( 'How it Works with Shared Hosting + VPS', 'yetustream' ); ?>
                        </h4>
                        <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #1e3a8a; line-height: 1.6;">
                            <li><strong><?php esc_html_e( 'WordPress (Current Web Host):', 'yetustream' ); ?></strong> <?php esc_html_e( 'Manages matches, scoreboards, WooCommerce ticketing, and authorizes who can stream or watch.', 'yetustream' ); ?></li>
                            <li><strong><?php esc_html_e( 'VPS MediaMTX:', 'yetustream' ); ?></strong> <?php esc_html_e( 'Ingests heavy video streams via RTMP and distributes HLS/WebRTC segments to spectators.', 'yetustream' ); ?></li>
                            <li><strong><?php esc_html_e( 'Zero load on shared hosting:', 'yetustream' ); ?></strong> <?php esc_html_e( 'Zero CPU consumption from video transcoding or massive concurrent streaming connections.', 'yetustream' ); ?></li>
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
        })();
        </script>
        <?php
    }
}
