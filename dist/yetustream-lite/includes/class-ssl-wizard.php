<?php
/**
 * Assistente de Instalação e Onboarding do YetuStream (Setup Wizard)
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_Wizard {

    /**
     * Construtor
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_wizard_menu' ) );
        add_action( 'admin_init', array( $this, 'handle_activation_redirect' ) );
        add_action( 'admin_init', array( $this, 'handle_wizard_submissions' ) );
        add_action( 'wp_ajax_yetustream_wizard_test_vps', array( $this, 'ajax_test_vps' ) );
    }

    /**
     * Regista a página do assistente no menu do WordPress
     */
    public function register_wizard_menu(): void {
        add_submenu_page(
            'edit.php?post_type=sport_event',
            __( 'Setup Wizard — YetuStream', 'yetustream' ),
            __( '🚀 Setup Wizard', 'yetustream' ),
            'manage_options',
            'yetustream-wizard',
            array( $this, 'render_wizard_page' )
        );
    }

    /**
     * Redireciona para o assistente logo após a primeira ativação do plugin
     */
    public function handle_activation_redirect(): void {
        if ( get_transient( 'yetustream_activation_redirect' ) ) {
            delete_transient( 'yetustream_activation_redirect' );

            // Evita redirecionamento em ativações em massa ou requisições AJAX
            if ( ! isset( $_GET['activate-multi'] ) && ! wp_doing_ajax() && current_user_can( 'manage_options' ) ) {
                wp_safe_redirect( admin_url( 'edit.php?post_type=sport_event&page=yetustream-wizard' ) );
                exit;
            }
        }
    }

    /**
     * Processa a submissão dos passos do assistente
     */
    public function handle_wizard_submissions(): void {
        if ( ! isset( $_POST['yetustream_wizard_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['yetustream_wizard_nonce'] ) ), 'yetustream_wizard_action' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $step = isset( $_POST['wizard_step'] ) ? (int) $_POST['wizard_step'] : 1;

        if ( 1 === $step ) {
            // Passo 1: Modo de Stream (Sem VPS vs VPS MediaMTX)
            $stream_mode = isset( $_POST['ssl_stream_mode'] ) ? sanitize_key( wp_unslash( $_POST['ssl_stream_mode'] ) ) : 'mediamtx';
            if ( ! in_array( $stream_mode, array( 'mediamtx', 'external' ), true ) ) {
                $stream_mode = 'mediamtx';
            }
            update_option( 'ssl_stream_mode', $stream_mode );

            $global_fb = isset( $_POST['ssl_global_fallback_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ssl_global_fallback_url'] ) ) ) : '';
            update_option( 'ssl_global_fallback_url', $global_fb ? esc_url_raw( $global_fb, array( 'http', 'https' ) ) : '' );

            if ( 'external' === $stream_mode ) {
                $ext_url = isset( $_POST['ssl_global_external_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['ssl_global_external_url'] ) ) ) : '';
                if ( empty( $ext_url ) ) {
                    $ext_url = SSL_Stream_Resolver::DEMO_HLS_URL;
                } elseif ( ! preg_match( '/^[A-Za-z0-9_-]{6,64}$/', $ext_url ) ) {
                    $ext_url = esc_url_raw( $ext_url, array( 'http', 'https' ) );
                }
                update_option( 'ssl_global_external_url', $ext_url );
                if ( false === get_option( 'ssl_fallback_timeout' ) ) {
                    update_option( 'ssl_fallback_timeout', 4 );
                }
            } else {
                $hls_url        = isset( $_POST['ssl_hls_url'] ) ? sanitize_text_field( wp_unslash( $_POST['ssl_hls_url'] ) ) : '';
                $rtmp_url       = isset( $_POST['ssl_rtmp_url'] ) ? sanitize_text_field( wp_unslash( $_POST['ssl_rtmp_url'] ) ) : '';
                $webhook_secret = isset( $_POST['ssl_webhook_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['ssl_webhook_secret'] ) ) : '';

                if ( ! empty( $hls_url ) ) {
                    if ( false === strpos( $hls_url, '/hls' ) && false === stripos( $hls_url, '.m3u8' ) ) {
                        $hls_url = rtrim( $hls_url, '/' ) . '/hls';
                    }
                    update_option( 'ssl_hls_url', $hls_url );
                }

                if ( ! empty( $rtmp_url ) ) {
                    update_option( 'ssl_rtmp_url', $rtmp_url );
                }

                if ( ! empty( $webhook_secret ) ) {
                    update_option( 'ssl_webhook_secret', $webhook_secret );
                }
            }

            wp_safe_redirect( admin_url( 'edit.php?post_type=sport_event&page=yetustream-wizard&step=2' ) );
            exit;
        } elseif ( 2 === $step ) {
            // Passo 2: Estilo & Desporto
            $default_sport = isset( $_POST['yetustream_default_sport'] ) ? sanitize_text_field( wp_unslash( $_POST['yetustream_default_sport'] ) ) : 'football';
            $accent_color  = isset( $_POST['yetustream_accent_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['yetustream_accent_color'] ) ) : '#0284c7';
            $channel_name  = isset( $_POST['yetustream_channel_name'] ) ? sanitize_text_field( wp_unslash( $_POST['yetustream_channel_name'] ) ) : '';

            update_option( 'yetustream_default_sport', $default_sport );
            if ( $accent_color ) {
                update_option( 'yetustream_accent_color', $accent_color );
            }
            if ( ! empty( $channel_name ) ) {
                update_option( 'yetustream_channel_name', $channel_name );
            }

            wp_safe_redirect( admin_url( 'edit.php?post_type=sport_event&page=yetustream-wizard&step=3' ) );
            exit;
        } elseif ( 3 === $step ) {
            // Passo 3: Criação de Jogo de Demonstração
            $create_demo = ! empty( $_POST['create_demo_match'] );

            if ( $create_demo ) {
                $team_home = isset( $_POST['team_home'] ) ? sanitize_text_field( wp_unslash( $_POST['team_home'] ) ) : __( 'Home Team', 'yetustream' );
                $team_away = isset( $_POST['team_away'] ) ? sanitize_text_field( wp_unslash( $_POST['team_away'] ) ) : __( 'Away Team', 'yetustream' );
                $sport     = get_option( 'yetustream_default_sport', 'football' );

                $post_id = wp_insert_post( array(
                    'post_title'   => "$team_home vs $team_away",
                    'post_type'    => 'sport_event',
                    'post_status'  => 'publish',
                    'post_content' => __( 'Sample match configured for low-latency live streaming with YetuStream.', 'yetustream' ),
                ) );

                if ( $post_id && ! is_wp_error( $post_id ) ) {
                    $slug       = 'match_' . $post_id . '_' . substr( md5( wp_generate_password( 12, false ) ), 0, 6 );
                    $stream_key = 'live_' . wp_generate_password( 24, false );

                    $stream_mode = get_option( 'ssl_stream_mode', 'mediamtx' );
                    $ext_url     = get_option( 'ssl_global_external_url', SSL_Stream_Resolver::DEMO_HLS_URL );
                    $fb_url      = get_option( 'ssl_global_fallback_url', '' );

                    update_post_meta( $post_id, '_ssl_team_home', $team_home );
                    update_post_meta( $post_id, '_ssl_team_away', $team_away );
                    update_post_meta( $post_id, '_ssl_score_home', 0 );
                    update_post_meta( $post_id, '_ssl_score_away', 0 );
                    update_post_meta( $post_id, '_ssl_match_period', __( '1st Half', 'yetustream' ) );
                    update_post_meta( $post_id, '_ssl_event_status', ( 'external' === $stream_mode ) ? 'live' : 'scheduled' );
                    update_post_meta( $post_id, '_ssl_sport_type', $sport );
                    update_post_meta( $post_id, '_ssl_channel_slug', $slug );
                    update_post_meta( $post_id, '_ssl_stream_key', $stream_key );
                    update_post_meta( $post_id, '_ssl_stream_source', ( 'external' === $stream_mode ) ? 'external' : 'global' );
                    if ( 'external' === $stream_mode ) {
                        update_post_meta( $post_id, '_ssl_external_stream_url', $ext_url ?: SSL_Stream_Resolver::DEMO_HLS_URL );
                        update_post_meta( $post_id, '_ssl_play_when_scheduled', '1' );
                    }
                    if ( ! empty( $fb_url ) ) {
                        update_post_meta( $post_id, '_ssl_fallback_stream_url', $fb_url );
                    }

                    wp_safe_redirect( admin_url( 'edit.php?post_type=sport_event&page=yetustream-wizard&step=done&demo_id=' . $post_id ) );
                    exit;
                }
            }

            wp_safe_redirect( admin_url( 'edit.php?post_type=sport_event&page=yetustream-wizard&step=done' ) );
            exit;
        }
    }

    /**
     * Teste AJAX de conexão direta com a VPS
     */
    public function ajax_test_vps(): void {
        check_ajax_referer( 'yetustream_wizard_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'yetustream' ) ) );
        }

        $hls_url = isset( $_POST['hls_url'] ) ? sanitize_text_field( wp_unslash( $_POST['hls_url'] ) ) : get_option( 'ssl_hls_url', 'https://live.bolayetu.com/hls' );
        if ( false === strpos( $hls_url, '/hls' ) ) {
            $hls_url = rtrim( $hls_url, '/' ) . '/hls';
        }

        $start_time = microtime( true );
        $response   = wp_remote_get( $hls_url, array(
            'timeout'   => 7,
            'sslverify' => false,
        ) );
        $duration   = round( ( microtime( true ) - $start_time ) * 1000 );

        if ( is_wp_error( $response ) ) {
            wp_send_json_error( array(
                'status'  => 'error',
                'latency' => $duration,
                'message' => __( 'Failed to connect: ', 'yetustream' ) . $response->get_error_message() . __( ' (Make sure Cloudflare proxy is set to DNS Only / Grey Cloud).', 'yetustream' ),
            ) );
        }

        $code = wp_remote_retrieve_response_code( $response );

        if ( in_array( $code, array( 200, 301, 302, 401, 404 ), true ) ) {
            wp_send_json_success( array(
                'status'    => 'success',
                'http_code' => $code,
                'latency'   => $duration,
                'message'   => sprintf( __( 'Successfully connected to Media Plane! HTTP %1$d response in %2$d ms.', 'yetustream' ), $code, $duration ),
            ) );
        } else {
            wp_send_json_error( array(
                'status'    => 'warning',
                'http_code' => $code,
                'latency'   => $duration,
                'message'   => sprintf( __( 'Server responded with unexpected status code: %1$d (%2$d ms).', 'yetustream' ), $code, $duration ),
            ) );
        }
    }

    /**
     * Renderiza o layout do Assistente de Configuração
     */
    public function render_wizard_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to access this page.', 'yetustream' ) );
        }

        $current_step = isset( $_GET['step'] ) ? sanitize_text_field( wp_unslash( $_GET['step'] ) ) : '1';
        $nonce        = wp_create_nonce( 'yetustream_wizard_action' );
        $ajax_nonce   = wp_create_nonce( 'yetustream_wizard_nonce' );

        $hls_url         = get_option( 'ssl_hls_url', 'https://live.bolayetu.com/hls' );
        $rtmp_url        = get_option( 'ssl_rtmp_url', 'rtmp://stream.bolayetu.com:1935' );
        $stream_mode     = get_option( 'ssl_stream_mode', 'mediamtx' );
        $global_ext_url  = get_option( 'ssl_global_external_url', '' );
        $global_fb_url   = get_option( 'ssl_global_fallback_url', '' );
        $webhook_secret  = get_option( 'ssl_webhook_secret', '' );
        if ( empty( $webhook_secret ) ) {
            $webhook_secret = wp_generate_password( 32, false );
        }

        $default_sport = get_option( 'yetustream_default_sport', 'football' );
        $accent_color  = get_option( 'yetustream_accent_color', '#0284c7' );
        $channel_name  = get_option( 'yetustream_channel_name', get_bloginfo( 'name' ) );

        $demo_id = isset( $_GET['demo_id'] ) ? (int) $_GET['demo_id'] : 0;
        ?>
        <style>
            .yetustream-wizard-wrapper {
                max-width: 820px;
                margin: 30px auto;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                color: #1e293b;
            }
            .yetustream-wizard-header {
                text-align: center;
                margin-bottom: 30px;
            }
            .yetustream-wizard-logo {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
                color: #ffffff;
                padding: 10px 24px;
                border-radius: 9999px;
                font-size: 18px;
                font-weight: 800;
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            }
            .yetustream-wizard-logo span { color: #38bdf8; }
            .yetustream-wizard-title {
                font-size: 26px;
                font-weight: 800;
                color: #0f172a;
                margin: 16px 0 6px 0;
            }
            .yetustream-wizard-subtitle {
                font-size: 15px;
                color: #64748b;
                margin: 0;
            }
            /* Stepper */
            .yetustream-steps-bar {
                display: flex;
                justify-content: space-between;
                position: relative;
                margin: 30px 0 40px 0;
            }
            .yetustream-steps-bar::before {
                content: '';
                position: absolute;
                top: 20px;
                left: 40px;
                right: 40px;
                height: 3px;
                background: #e2e8f0;
                z-index: 1;
            }
            .yetustream-step-item {
                position: relative;
                z-index: 2;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 8px;
                flex: 1;
            }
            .yetustream-step-bubble {
                width: 42px;
                height: 42px;
                border-radius: 50%;
                background: #ffffff;
                border: 3px solid #cbd5e1;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 800;
                font-size: 15px;
                color: #64748b;
                transition: all 0.2s ease;
            }
            .yetustream-step-label {
                font-size: 13px;
                font-weight: 700;
                color: #64748b;
                text-transform: uppercase;
                letter-spacing: 0.05em;
            }
            .yetustream-step-item.is-active .yetustream-step-bubble {
                border-color: #0284c7;
                background: #0284c7;
                color: #ffffff;
                box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.2);
            }
            .yetustream-step-item.is-active .yetustream-step-label {
                color: #0284c7;
            }
            .yetustream-step-item.is-done .yetustream-step-bubble {
                border-color: #10b981;
                background: #10b981;
                color: #ffffff;
            }
            .yetustream-step-item.is-done .yetustream-step-label {
                color: #10b981;
            }

            /* Card Content */
            .yetustream-wizard-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                padding: 34px;
                box-shadow: 0 10px 30px rgba(0,0,0,0.04);
            }
            .yetustream-card-title {
                margin: 0 0 8px 0;
                font-size: 20px;
                font-weight: 800;
                color: #0f172a;
            }
            .yetustream-card-desc {
                margin: 0 0 24px 0;
                color: #64748b;
                font-size: 14px;
                line-height: 1.6;
            }
            .yetustream-form-row {
                margin-bottom: 20px;
            }
            .yetustream-form-row label {
                display: block;
                font-weight: 700;
                font-size: 14px;
                margin-bottom: 6px;
                color: #334155;
            }
            .yetustream-form-row .description {
                font-size: 12px;
                color: #64748b;
                margin-top: 4px;
            }
            .yetustream-input {
                width: 100%;
                padding: 10px 14px;
                font-size: 14px;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                background: #f8fafc;
                box-sizing: border-box;
                transition: border-color 0.2s;
            }
            .yetustream-input:focus {
                border-color: #0284c7;
                background: #ffffff;
                outline: none;
                box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
            }
            .yetustream-code-banner {
                background: #0f172a;
                color: #e2e8f0;
                padding: 14px 18px;
                border-radius: 8px;
                font-family: monospace;
                font-size: 13px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 24px;
            }
            .yetustream-code-banner code {
                color: #38bdf8;
                background: transparent;
            }
            .yetustream-btn-copy {
                background: #1e293b;
                color: #ffffff;
                border: 1px solid #334155;
                padding: 6px 12px;
                border-radius: 6px;
                cursor: pointer;
                font-size: 12px;
                font-weight: 600;
                transition: background 0.2s;
            }
            .yetustream-btn-copy:hover {
                background: #334155;
            }
            /* Botões de Ação */
            .yetustream-actions-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #f1f5f9;
            }
            .yetustream-btn-primary {
                background: #0284c7;
                color: #ffffff;
                border: none;
                padding: 12px 24px;
                border-radius: 8px;
                font-weight: 700;
                font-size: 15px;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                text-decoration: none;
                transition: background 0.2s, transform 0.1s;
            }
            .yetustream-btn-primary:hover {
                background: #0369a1;
                color: #ffffff;
            }
            .yetustream-btn-secondary {
                background: #f1f5f9;
                color: #475569;
                border: 1px solid #cbd5e1;
                padding: 12px 20px;
                border-radius: 8px;
                font-weight: 700;
                font-size: 14px;
                cursor: pointer;
                text-decoration: none;
                transition: background 0.2s;
            }
            .yetustream-btn-secondary:hover {
                background: #e2e8f0;
                color: #1e293b;
            }
            /* Grid de Desportos */
            .yetustream-sports-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
                gap: 12px;
                margin-bottom: 24px;
            }
            .yetustream-sport-choice {
                border: 2px solid #e2e8f0;
                border-radius: 10px;
                padding: 16px 10px;
                text-align: center;
                cursor: pointer;
                transition: all 0.2s;
            }
            .yetustream-sport-choice:hover {
                border-color: #94a3b8;
            }
            .yetustream-sport-choice.is-selected {
                border-color: #0284c7;
                background: #f0f9ff;
            }
            .yetustream-sport-icon {
                font-size: 32px;
                display: block;
                margin-bottom: 6px;
            }
            .yetustream-sport-name {
                font-size: 13px;
                font-weight: 700;
                color: #1e293b;
            }
            /* Diagnóstico VPS */
            .yetustream-vps-test-box {
                margin: 20px 0;
                padding: 16px;
                border-radius: 8px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
            }
            .yetustream-test-result {
                margin-top: 10px;
                padding: 10px 14px;
                border-radius: 6px;
                font-size: 13px;
                font-weight: 600;
                display: none;
            }
            .yetustream-test-result.success {
                display: block;
                background: #ecfdf5;
                color: #065f46;
                border: 1px solid #a7f3d0;
            }
            .yetustream-test-result.error {
                display: block;
                background: #fef2f2;
                color: #991b1b;
                border: 1px solid #fecaca;
            }
            .yetustream-mode-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 14px;
                margin-bottom: 24px;
            }
            @media (max-width: 640px) {
                .yetustream-mode-grid { grid-template-columns: 1fr; }
            }
            .yetustream-mode-card {
                border: 2px solid #e2e8f0;
                border-radius: 12px;
                padding: 18px;
                cursor: pointer;
                background: #f8fafc;
                transition: all 0.2s ease;
                text-align: left;
            }
            .yetustream-mode-card:hover { border-color: #94a3b8; }
            .yetustream-mode-card.is-selected {
                border-color: #0284c7;
                background: #f0f9ff;
                box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
            }
            .yetustream-mode-badge {
                display: inline-block;
                font-size: 10.5px;
                font-weight: 800;
                padding: 2px 8px;
                border-radius: 12px;
                text-transform: uppercase;
                margin-bottom: 8px;
            }
        </style>

        <div class="yetustream-wizard-wrapper">
            <!-- Header do Assistente -->
            <div class="yetustream-wizard-header">
                <div class="yetustream-wizard-logo">
                    <span>📡</span> YetuStream <span><?php echo SSL_License::is_pro() ? 'PRO' : 'LITE'; ?></span>
                </div>
                <h1 class="yetustream-wizard-title"><?php esc_html_e( 'Quick Setup Wizard', 'yetustream' ); ?></h1>
                <p class="yetustream-wizard-subtitle"><?php esc_html_e( 'Set up your video server and broadcast defaults in a few steps.', 'yetustream' ); ?></p>
            </div>

            <!-- Barra de Progresso / Stepper -->
            <div class="yetustream-steps-bar">
                <div class="yetustream-step-item <?php echo '1' === $current_step ? 'is-active' : ( in_array( $current_step, array( '2', '3', 'done' ), true ) ? 'is-done' : '' ); ?>">
                    <div class="yetustream-step-bubble">1</div>
                    <div class="yetustream-step-label"><?php esc_html_e( 'VPS Server', 'yetustream' ); ?></div>
                </div>
                <div class="yetustream-step-item <?php echo '2' === $current_step ? 'is-active' : ( in_array( $current_step, array( '3', 'done' ), true ) ? 'is-done' : '' ); ?>">
                    <div class="yetustream-step-bubble">2</div>
                    <div class="yetustream-step-label"><?php esc_html_e( 'Brand & Sport', 'yetustream' ); ?></div>
                </div>
                <div class="yetustream-step-item <?php echo '3' === $current_step ? 'is-active' : ( 'done' === $current_step ? 'is-done' : '' ); ?>">
                    <div class="yetustream-step-bubble">3</div>
                    <div class="yetustream-step-label"><?php esc_html_e( 'Match & OBS', 'yetustream' ); ?></div>
                </div>
            </div>

            <!-- Conteúdo dos Passos -->
            <div class="yetustream-wizard-card">
                <?php if ( '1' === $current_step ) : ?>
                    <!-- PASSO 1: ESCOLHA DE ARQUITETURA (5 MIN SEM VPS vs VPS MEDIAMTX) -->
                    <h2 class="yetustream-card-title"><?php esc_html_e( 'Step 1: Choose How You Want to Stream', 'yetustream' ); ?></h2>
                    <p class="yetustream-card-desc"><?php esc_html_e( 'Test YetuStream in 5 minutes with any external stream (YouTube Live, Mux, Cloudflare, Vimeo, or HLS .m3u8), or connect your dedicated MediaMTX VPS for low-latency WebRTC & RTMP.', 'yetustream' ); ?></p>

                    <form method="post" action="" id="yetustream-wizard-step1-form">
                        <input type="hidden" name="yetustream_wizard_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
                        <input type="hidden" name="wizard_step" value="1" />
                        <input type="hidden" id="wizard-stream-mode-input" name="ssl_stream_mode" value="<?php echo esc_attr( $stream_mode ); ?>" />

                        <div class="yetustream-mode-grid">
                            <div class="yetustream-mode-card <?php echo ( 'external' === $stream_mode ) ? 'is-selected' : ''; ?>" data-mode="external">
                                <span class="yetustream-mode-badge" style="background: #dcfce7; color: #166534;">⚡ <?php esc_html_e( '5-Min Quick Start • No VPS', 'yetustream' ); ?></span>
                                <div style="font-size: 16px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">🌐 <?php esc_html_e( 'External Stream URL', 'yetustream' ); ?></div>
                                <div style="font-size: 12.5px; color: #475569; line-height: 1.45;">
                                    <?php esc_html_e( 'Paste YouTube Live, Vimeo, Mux, Cloudflare Stream, or any .m3u8 HLS feed. Ideal for instant testing without a VPS.', 'yetustream' ); ?>
                                </div>
                            </div>
                            <div class="yetustream-mode-card <?php echo ( 'external' !== $stream_mode ) ? 'is-selected' : ''; ?>" data-mode="mediamtx">
                                <span class="yetustream-mode-badge" style="background: #e0f2fe; color: #0369a1;">🖥️ <?php esc_html_e( 'Full Media Plane', 'yetustream' ); ?></span>
                                <div style="font-size: 16px; font-weight: 800; color: #0f172a; margin-bottom: 4px;">📡 <?php esc_html_e( 'Own MediaMTX VPS', 'yetustream' ); ?></div>
                                <div style="font-size: 12.5px; color: #475569; line-height: 1.45;">
                                    <?php esc_html_e( 'Self-hosted Docker MediaMTX server for OBS RTMP ingest, Low-Latency HLS, WebRTC, and automatic VoD recording.', 'yetustream' ); ?>
                                </div>
                            </div>
                        </div>

                        <!-- MODO EXPRESSO (SEM VPS) -->
                        <div id="wizard-external-fields" style="<?php echo ( 'external' === $stream_mode ) ? '' : 'display: none;'; ?>">
                            <div class="yetustream-form-row">
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 6px;">
                                    <label for="ssl_global_external_url" style="margin-bottom: 0;"><?php esc_html_e( 'External Stream URL or Mux Playback ID', 'yetustream' ); ?></label>
                                    <button type="button" id="btn-wizard-load-demo" class="yetustream-btn-copy" style="background: #0284c7; border-color: #0284c7;" data-demo-url="<?php echo esc_attr( SSL_Stream_Resolver::DEMO_HLS_URL ); ?>">
                                        🧪 <?php esc_html_e( 'Load Sample HLS Test Stream', 'yetustream' ); ?>
                                    </button>
                                </div>
                                <input type="text" id="ssl_global_external_url" name="ssl_global_external_url" class="yetustream-input" value="<?php echo esc_attr( $global_ext_url ); ?>" placeholder="https://stream.mux.com/PLAYBACK_ID.m3u8 | https://youtube.com/live/..." />
                                <div class="description"><?php esc_html_e( 'Leave blank or click "Load Sample HLS Test Stream" to test immediately with a public Mux HLS feed.', 'yetustream' ); ?></div>
                            </div>
                        </div>

                        <!-- MODO DEDICATED VPS (MEDIAMTX) -->
                        <div id="wizard-vps-fields" style="<?php echo ( 'external' !== $stream_mode ) ? '' : 'display: none;'; ?>">
                            <div class="yetustream-code-banner">
                                <div>
                                    <span style="color:#94a3b8;"><?php esc_html_e( 'One-command VPS installation:', 'yetustream' ); ?></span><br>
                                    <code>curl -fsSL https://yetustream.bolayetu.com/install.sh | bash</code>
                                </div>
                                <button type="button" class="yetustream-btn-copy" onclick="navigator.clipboard.writeText('curl -fsSL https://yetustream.bolayetu.com/install.sh | bash'); this.textContent='<?php echo esc_js( __( 'Copied!', 'yetustream' ) ); ?>'; setTimeout(()=>this.textContent='<?php echo esc_js( __( 'Copy', 'yetustream' ) ); ?>', 2000);"><?php esc_html_e( 'Copy', 'yetustream' ); ?></button>
                            </div>

                            <div class="yetustream-form-row">
                                <label for="ssl_hls_url"><?php esc_html_e( 'VPS HLS / LL-HLS Output URL (with /hls)', 'yetustream' ); ?></label>
                                <input type="url" id="ssl_hls_url" name="ssl_hls_url" class="yetustream-input" value="<?php echo esc_attr( $hls_url ); ?>" <?php echo ( 'external' !== $stream_mode ) ? 'required' : ''; ?> placeholder="https://live.yourdomain.com/hls" />
                                <div class="description"><?php esc_html_e( 'Public HTTPS URL where Nginx delivers live streams to viewers.', 'yetustream' ); ?></div>
                            </div>

                            <div class="yetustream-form-row">
                                <label for="ssl_rtmp_url"><?php esc_html_e( 'RTMP Ingest URL (OBS Studio / Encoders)', 'yetustream' ); ?></label>
                                <input type="text" id="ssl_rtmp_url" name="ssl_rtmp_url" class="yetustream-input" value="<?php echo esc_attr( $rtmp_url ); ?>" <?php echo ( 'external' !== $stream_mode ) ? 'required' : ''; ?> placeholder="rtmp://stream.yourdomain.com:1935" />
                                <div class="description"><?php esc_html_e( 'Port 1935 ingest address (use DNS Only / Grey Cloud on Cloudflare).', 'yetustream' ); ?></div>
                            </div>

                            <div class="yetustream-form-row">
                                <label for="ssl_webhook_secret"><?php esc_html_e( 'Webhook Secret Key (Internal Usage)', 'yetustream' ); ?></label>
                                <div style="display:flex; gap:10px;">
                                    <input type="text" id="ssl_webhook_secret" name="ssl_webhook_secret" class="yetustream-input" value="<?php echo esc_attr( $webhook_secret ); ?>" <?php echo ( 'external' !== $stream_mode ) ? 'required' : ''; ?> />
                                    <button type="button" class="yetustream-btn-secondary" onclick="document.getElementById('ssl_webhook_secret').value=Array.from(crypto.getRandomValues(new Uint8Array(24))).map(b=>b.toString(16).padStart(2,'0')).join('');"><?php esc_html_e( 'Generate', 'yetustream' ); ?></button>
                                </div>
                            </div>

                            <!-- Teste AJAX VPS -->
                            <div class="yetustream-vps-test-box">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <div>
                                        <strong style="color: #0f172a;"><?php esc_html_e( 'Connection Check', 'yetustream' ); ?></strong>
                                        <div style="font-size: 13px; color: #64748b;"><?php esc_html_e( 'Test whether your VPS responds before continuing.', 'yetustream' ); ?></div>
                                    </div>
                                    <button type="button" id="btn-test-vps" class="yetustream-btn-secondary" style="border-color:#0284c7; color:#0284c7;">⚡ <?php esc_html_e( 'Test VPS Connection', 'yetustream' ); ?></button>
                                </div>
                                <div id="vps-test-feedback" class="yetustream-test-result"></div>
                            </div>
                        </div>

                        <!-- Fallback Imediato Global (Opcional em ambos os modos) -->
                        <div class="yetustream-form-row" style="background: #fefce8; border: 1px solid #fde047; border-radius: 8px; padding: 14px;">
                            <label for="ssl_global_fallback_url" style="color: #854d0e;">🛡️ <?php esc_html_e( 'Immediate Fallback Stream URL (Optional Anti-Drop Backup)', 'yetustream' ); ?></label>
                            <input type="text" id="ssl_global_fallback_url" name="ssl_global_fallback_url" class="yetustream-input" value="<?php echo esc_attr( $global_fb_url ); ?>" placeholder="https://youtube.com/live/... ou https://stream.mux.com/...m3u8" />
                            <div class="description" style="color: #713f12;"><?php esc_html_e( 'If your primary VPS or external stream fails/times out, the player immediately switches to this backup URL.', 'yetustream' ); ?></div>
                        </div>

                        <div class="yetustream-actions-bar">
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event' ) ); ?>" class="yetustream-btn-secondary"><?php esc_html_e( 'Configure Later', 'yetustream' ); ?></a>
                            <button type="submit" class="yetustream-btn-primary"><?php esc_html_e( 'Save and Continue ➔', 'yetustream' ); ?></button>
                        </div>
                    </form>

                <?php elseif ( '2' === $current_step ) : ?>
                    <!-- PASSO 2: MARCA & DESPORTO -->
                    <h2 class="yetustream-card-title"><?php esc_html_e( 'Step 2: Primary Sport & Visual Branding', 'yetustream' ); ?></h2>
                    <p class="yetustream-card-desc"><?php esc_html_e( 'Customize player colors to match your club or channel, and set default sports rules.', 'yetustream' ); ?></p>

                    <form method="post" action="">
                        <input type="hidden" name="yetustream_wizard_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
                        <input type="hidden" name="wizard_step" value="2" />
                        <input type="hidden" id="selected-sport" name="yetustream_default_sport" value="<?php echo esc_attr( $default_sport ); ?>" />

                        <div class="yetustream-form-row">
                            <label><?php esc_html_e( 'Select Default Sport', 'yetustream' ); ?></label>
                            <div class="yetustream-sports-grid">
                                <div class="yetustream-sport-choice <?php echo 'football' === $default_sport ? 'is-selected' : ''; ?>" data-sport="football">
                                    <span class="yetustream-sport-icon">⚽</span>
                                    <span class="yetustream-sport-name"><?php esc_html_e( 'Football / Soccer', 'yetustream' ); ?></span>
                                </div>
                                <div class="yetustream-sport-choice <?php echo 'basketball' === $default_sport ? 'is-selected' : ''; ?>" data-sport="basketball">
                                    <span class="yetustream-sport-icon">🏀</span>
                                    <span class="yetustream-sport-name"><?php esc_html_e( 'Basketball', 'yetustream' ); ?></span>
                                </div>
                                <div class="yetustream-sport-choice <?php echo 'futsal' === $default_sport ? 'is-selected' : ''; ?>" data-sport="futsal">
                                    <span class="yetustream-sport-icon">🥅</span>
                                    <span class="yetustream-sport-name"><?php esc_html_e( 'Futsal', 'yetustream' ); ?></span>
                                </div>
                                <div class="yetustream-sport-choice <?php echo 'handball' === $default_sport ? 'is-selected' : ''; ?>" data-sport="handball">
                                    <span class="yetustream-sport-icon">🤾</span>
                                    <span class="yetustream-sport-name"><?php esc_html_e( 'Handball', 'yetustream' ); ?></span>
                                </div>
                                <div class="yetustream-sport-choice <?php echo 'volleyball' === $default_sport ? 'is-selected' : ''; ?>" data-sport="volleyball">
                                    <span class="yetustream-sport-icon">🏐</span>
                                    <span class="yetustream-sport-name"><?php esc_html_e( 'Volleyball', 'yetustream' ); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="yetustream-form-row">
                            <label for="yetustream_channel_name"><?php esc_html_e( 'Channel / Platform Name', 'yetustream' ); ?></label>
                            <input type="text" id="yetustream_channel_name" name="yetustream_channel_name" class="yetustream-input" value="<?php echo esc_attr( $channel_name ); ?>" />
                        </div>

                        <div class="yetustream-form-row">
                            <label for="yetustream_accent_color"><?php esc_html_e( 'Scoreboard and Player Accent Color', 'yetustream' ); ?></label>
                            <div style="display:flex; align-items:center; gap:12px;">
                                <input type="color" id="yetustream_accent_color" name="yetustream_accent_color" value="<?php echo esc_attr( $accent_color ); ?>" style="width: 44px; height: 44px; border: none; border-radius: 8px; cursor: pointer; padding: 2px;" />
                                <span style="font-family: monospace; font-size: 15px; color: #475569;" id="color-hex-val"><?php echo esc_html( $accent_color ); ?></span>
                            </div>
                        </div>

                        <div class="yetustream-actions-bar">
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-wizard&step=1' ) ); ?>" class="yetustream-btn-secondary"><?php esc_html_e( '⬅ Back', 'yetustream' ); ?></a>
                            <button type="submit" class="yetustream-btn-primary"><?php esc_html_e( 'Save and Continue ➔', 'yetustream' ); ?></button>
                        </div>
                    </form>

                <?php elseif ( '3' === $current_step ) : ?>
                    <!-- PASSO 3: PARTIDA DE TESTE & OBS -->
                    <h2 class="yetustream-card-title"><?php esc_html_e( 'Step 3: Create First Test Match', 'yetustream' ); ?></h2>
                    <p class="yetustream-card-desc"><?php esc_html_e( 'Create a sample match with OBS Studio or vMix credentials already generated.', 'yetustream' ); ?></p>

                    <form method="post" action="">
                        <input type="hidden" name="yetustream_wizard_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
                        <input type="hidden" name="wizard_step" value="3" />

                        <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 20px; margin-bottom: 24px;">
                            <label style="display:flex; align-items:center; gap:10px; font-weight:700; cursor:pointer;">
                                <input type="checkbox" name="create_demo_match" value="1" checked="checked" style="width:18px; height:18px;" />
                                <?php esc_html_e( 'Yes, create a sample match now', 'yetustream' ); ?>
                            </label>

                            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-top:16px;">
                                <div>
                                    <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Home Team', 'yetustream' ); ?></label>
                                    <input type="text" name="team_home" value="<?php esc_attr_e( 'Home Team', 'yetustream' ); ?>" class="yetustream-input" />
                                </div>
                                <div>
                                    <label style="font-size:13px; color:#475569; display:block; margin-bottom:4px;"><?php esc_html_e( 'Away Team', 'yetustream' ); ?></label>
                                    <input type="text" name="team_away" value="<?php esc_attr_e( 'Away Team', 'yetustream' ); ?>" class="yetustream-input" />
                                </div>
                            </div>
                        </div>

                        <div class="yetustream-actions-bar">
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-wizard&step=2' ) ); ?>" class="yetustream-btn-secondary"><?php esc_html_e( '⬅ Back', 'yetustream' ); ?></a>
                            <button type="submit" class="yetustream-btn-primary"><?php esc_html_e( 'Finish Setup 🎉', 'yetustream' ); ?></button>
                        </div>
                    </form>

                <?php elseif ( 'done' === $current_step ) : ?>
                    <!-- PASSO FINAL: SUCESSO & CREDENCIAIS OBS -->
                    <div style="text-align: center; margin-bottom: 24px;">
                        <span style="font-size: 54px;">🎉</span>
                        <h2 class="yetustream-card-title" style="font-size: 24px; margin-top: 10px;"><?php esc_html_e( 'Setup Complete — Ready to Stream', 'yetustream' ); ?></h2>
                        <p class="yetustream-card-desc"><?php esc_html_e( 'Your streaming server and match player settings are saved.', 'yetustream' ); ?></p>
                    </div>

                    <?php if ( $demo_id ) :
                        $demo_key  = get_post_meta( $demo_id, '_ssl_stream_key', true );
                        $demo_slug = get_post_meta( $demo_id, '_ssl_channel_slug', true );
                        $demo_url  = get_permalink( $demo_id );
                        $demo_ext  = get_post_meta( $demo_id, '_ssl_external_stream_url', true );
                        $is_ext_mode = ( 'external' === $stream_mode || ! empty( $demo_ext ) );
                    ?>
                        <?php if ( $is_ext_mode ) : ?>
                            <div style="background: #0f172a; color: #f8fafc; border-radius: 12px; padding: 24px; margin-bottom: 24px;">
                                <h3 style="color: #4ade80; margin: 0 0 10px 0; font-size: 16px;">⚡ <?php esc_html_e( 'Express Mode Active — No VPS Required!', 'yetustream' ); ?></h3>
                                <p style="color: #cbd5e1; font-size: 13px; margin: 0 0 12px 0;"><?php esc_html_e( 'Your demo match is already LIVE and pointing to your external stream:', 'yetustream' ); ?></p>
                                <input type="text" readonly value="<?php echo esc_attr( $demo_ext ?: SSL_Stream_Resolver::DEMO_HLS_URL ); ?>" class="yetustream-input" style="background:#1e293b; color:#38bdf8; font-family:monospace;" />
                            </div>
                        <?php else : ?>
                        <div style="background: #0f172a; color: #f8fafc; border-radius: 12px; padding: 24px; margin-bottom: 24px;">
                            <h3 style="color: #38bdf8; margin: 0 0 16px 0; font-size: 16px;">📹 <?php esc_html_e( 'Credentials to paste into OBS Studio / vMix:', 'yetustream' ); ?></h3>

                            <div style="margin-bottom: 14px;">
                                <span style="font-size: 12px; color: #94a3b8; display: block; margin-bottom: 4px;"><?php esc_html_e( 'Server (RTMP URL):', 'yetustream' ); ?></span>
                                <div style="display:flex; gap:10px;">
                                    <input type="text" readonly value="<?php echo esc_attr( $rtmp_url ); ?>" class="yetustream-input" style="background:#1e293b; color:#38bdf8; font-family:monospace;" />
                                    <button type="button" class="yetustream-btn-copy" onclick="navigator.clipboard.writeText('<?php echo esc_js( $rtmp_url ); ?>'); this.textContent='<?php echo esc_js( __( 'Copied!', 'yetustream' ) ); ?>'; setTimeout(()=>this.textContent='<?php echo esc_js( __( 'Copy', 'yetustream' ) ); ?>', 2000);"><?php esc_html_e( 'Copy', 'yetustream' ); ?></button>
                                </div>
                            </div>

                            <div>
                                <span style="font-size: 12px; color: #94a3b8; display: block; margin-bottom: 4px;"><?php esc_html_e( 'Stream Key:', 'yetustream' ); ?></span>
                                <div style="display:flex; gap:10px;">
                                    <input type="text" readonly value="<?php echo esc_attr( $demo_slug . '?key=' . $demo_key ); ?>" class="yetustream-input" style="background:#1e293b; color:#4ade80; font-family:monospace;" />
                                    <button type="button" class="yetustream-btn-copy" onclick="navigator.clipboard.writeText('<?php echo esc_js( $demo_slug . '?key=' . $demo_key ); ?>'); this.textContent='<?php echo esc_js( __( 'Copied!', 'yetustream' ) ); ?>'; setTimeout(()=>this.textContent='<?php echo esc_js( __( 'Copy', 'yetustream' ) ); ?>', 2000);"><?php esc_html_e( 'Copy', 'yetustream' ); ?></button>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap; margin-bottom: 20px;">
                            <a href="<?php echo esc_url( $demo_url ); ?>" target="_blank" class="yetustream-btn-primary">▶ <?php esc_html_e( 'Watch Live Match in Browser', 'yetustream' ); ?></a>
                            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=ssl-operator&event_id=' . $demo_id ) ); ?>" target="_blank" class="yetustream-btn-secondary">🎛️ <?php esc_html_e( 'Open Operator Panel', 'yetustream' ); ?></a>
                        </div>
                    <?php endif; ?>

                    <div class="yetustream-actions-bar" style="justify-content: center;">
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event' ) ); ?>" class="yetustream-btn-secondary"><?php esc_html_e( 'Go to YetuStream Dashboard', 'yetustream' ); ?></a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Alternância entre Modo Sem VPS e VPS Própria no Passo 1
                const modeCards = document.querySelectorAll('.yetustream-mode-card');
                const modeInput = document.getElementById('wizard-stream-mode-input');
                const extFields = document.getElementById('wizard-external-fields');
                const vpsFields = document.getElementById('wizard-vps-fields');
                const vpsRequiredIds = ['ssl_hls_url', 'ssl_rtmp_url', 'ssl_webhook_secret'];

                function applyWizardMode(mode) {
                    if (!modeInput) return;
                    modeInput.value = mode;
                    modeCards.forEach(c => c.classList.toggle('is-selected', c.getAttribute('data-mode') === mode));
                    const isExt = (mode === 'external');
                    if (extFields) extFields.style.display = isExt ? '' : 'none';
                    if (vpsFields) vpsFields.style.display = isExt ? 'none' : '';
                    vpsRequiredIds.forEach(function(id) {
                        const el = document.getElementById(id);
                        if (el) el.required = !isExt;
                    });
                }

                if (modeCards.length && modeInput) {
                    modeCards.forEach(function(card) {
                        card.addEventListener('click', function() {
                            applyWizardMode(this.getAttribute('data-mode'));
                        });
                    });
                    applyWizardMode(modeInput.value || 'mediamtx');
                }

                const demoHlsBtn = document.getElementById('btn-wizard-load-demo');
                const extUrlInput = document.getElementById('ssl_global_external_url');
                if (demoHlsBtn && extUrlInput) {
                    demoHlsBtn.addEventListener('click', function() {
                        extUrlInput.value = this.getAttribute('data-demo-url') || '';
                        extUrlInput.focus();
                    });
                }

                // Seleção de Desportos
                const sportChoices = document.querySelectorAll('.yetustream-sport-choice');
                const selectedSportInput = document.getElementById('selected-sport');
                if (sportChoices.length && selectedSportInput) {
                    sportChoices.forEach(function(choice) {
                        choice.addEventListener('click', function() {
                            sportChoices.forEach(c => c.classList.remove('is-selected'));
                            this.classList.add('is-selected');
                            selectedSportInput.value = this.getAttribute('data-sport');
                        });
                    });
                }

                // Sincronização do Color Picker com o Hex
                const colorInput = document.getElementById('yetustream_accent_color');
                const hexVal = document.getElementById('color-hex-val');
                if (colorInput && hexVal) {
                    colorInput.addEventListener('input', function() {
                        hexVal.textContent = this.value;
                    });
                }

                // Teste AJAX de Conexão VPS
                const btnTestVps = document.getElementById('btn-test-vps');
                const feedbackBox = document.getElementById('vps-test-feedback');
                const hlsInput = document.getElementById('ssl_hls_url');

                if (btnTestVps && feedbackBox && hlsInput) {
                    btnTestVps.addEventListener('click', function() {
                        btnTestVps.disabled = true;
                        btnTestVps.textContent = '⏳ ' + <?php echo wp_json_encode( __( 'Testing...', 'yetustream' ) ); ?>;
                        feedbackBox.className = 'yetustream-test-result';
                        feedbackBox.style.display = 'none';

                        const formData = new FormData();
                        formData.append('action', 'yetustream_wizard_test_vps');
                        formData.append('nonce', '<?php echo esc_js( $ajax_nonce ); ?>');
                        formData.append('hls_url', hlsInput.value);

                        fetch(ajaxurl, {
                            method: 'POST',
                            body: formData
                        })
                        .then(res => res.json())
                        .then(data => {
                            btnTestVps.disabled = false;
                            btnTestVps.textContent = '⚡ ' + <?php echo wp_json_encode( __( 'Test VPS Connection', 'yetustream' ) ); ?>;
                            if (data.success) {
                                feedbackBox.className = 'yetustream-test-result success';
                                feedbackBox.innerHTML = '🟢 ' + data.data.message;
                            } else {
                                feedbackBox.className = 'yetustream-test-result error';
                                feedbackBox.innerHTML = '🔴 ' + (data.data.message || <?php echo wp_json_encode( __( 'Connection error.', 'yetustream' ) ); ?>);
                            }
                            feedbackBox.style.display = 'block';
                        })
                        .catch(err => {
                            btnTestVps.disabled = false;
                            btnTestVps.textContent = '⚡ ' + <?php echo wp_json_encode( __( 'Test VPS Connection', 'yetustream' ) ); ?>;
                            feedbackBox.className = 'yetustream-test-result error';
                            feedbackBox.innerHTML = '🔴 ' + <?php echo wp_json_encode( __( 'AJAX request failed: ', 'yetustream' ) ); ?> + err.message;
                            feedbackBox.style.display = 'block';
                        });
                    });
                }
            });
        </script>
        <?php
    }
}
