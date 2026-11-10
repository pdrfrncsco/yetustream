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
            __( 'Definições do Servidor de Streaming', 'yetustream' ),
            __( 'Definições do Servidor', 'yetustream' ),
            'manage_options',
            'yetustream-settings',
            array( $this, 'render_settings_page' )
        );

        // Acesso rápido em Configurações do WordPress
        add_options_page(
            __( 'YetuStream — Configurações', 'yetustream' ),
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
            wp_send_json_error( array( 'message' => __( 'Acesso não autorizado.', 'yetustream' ) ) );
        }

        $hls_url = ! empty( $_POST['hls_url'] ) ? sanitize_text_field( wp_unslash( $_POST['hls_url'] ) ) : get_option( 'ssl_hls_url', 'https://live.bolayetu.com/hls' );
        if ( false === strpos( $hls_url, '/hls' ) ) {
            $hls_url = rtrim( $hls_url, '/' ) . '/hls';
        }

        // Prevenção de SSRF contra serviços internos de metadados de Cloud
        $parsed_host = (string) wp_parse_url( $hls_url, PHP_URL_HOST );
        if ( in_array( $parsed_host, array( '169.254.169.254', 'metadata.google.internal', 'instance-data' ), true ) ) {
            wp_send_json_error( array( 'message' => __( 'Endereço de diagnóstico rejeitado por motivos de segurança.', 'yetustream' ) ) );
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
                'message' => __( 'Falha ao conectar à VPS HLS: ', 'yetustream' ) . $response->get_error_message(),
            ) );
        }

        $code = wp_remote_retrieve_response_code( $response );

        // Códigos válidos de serviço ativo no MediaMTX / Nginx
        if ( in_array( $code, array( 200, 301, 302, 401, 404 ), true ) ) {
            wp_send_json_success( array(
                'status'    => 'success',
                'http_code' => $code,
                'latency'   => $duration,
                'message'   => sprintf( __( 'Conectado com sucesso ao Media Plane! Resposta HTTP %d em %d ms.', 'yetustream' ), $code, $duration ),
            ) );
        } else {
            wp_send_json_error( array(
                'status'    => 'warning',
                'http_code' => $code,
                'latency'   => $duration,
                'message'   => sprintf( __( 'O servidor respondeu com status HTTP inesperado: %d (%d ms).', 'yetustream' ), $code, $duration ),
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
                <span><?php esc_html_e( 'YetuStream — Definições do Servidor de Streaming', 'yetustream' ); ?></span>
                <?php if ( $is_pro ) : ?>
                    <span style="background: #10b981; color: #fff; font-size: 12px; font-weight: 800; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.05em;">PRO ATIVO</span>
                <?php else : ?>
                    <span style="background: #64748b; color: #fff; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 20px; text-transform: uppercase;">LITE</span>
                <?php endif; ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=yetustream-wizard' ) ); ?>" class="button button-secondary" style="margin-left: auto; font-weight: 700;">🚀 <?php esc_html_e( 'Assistente de Configuração', 'yetustream' ); ?></a>
            </h1>
            <p class="description" style="font-size: 14px; margin-top: 4px;">
                <?php esc_html_e( 'Configure os endereços do Media Plane (MediaMTX em Docker na VPS) para transmissão desportiva de baixa latência e autenticação de streams.', 'yetustream' ); ?>
            </p>

            <!-- CARD DE LICENCIAMENTO CODECANYON PRO -->
            <div style="background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px 24px; margin: 20px 0; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                    <div>
                        <h2 style="margin: 0 0 6px 0; font-size: 16px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                            <span>🏆</span>
                            <span><?php esc_html_e( 'Licenciamento CodeCanyon / Envato Market', 'yetustream' ); ?></span>
                        </h2>
                        <p style="margin: 0; font-size: 13.5px; color: #64748b;">
                            <?php if ( $is_pro ) : ?>
                                <?php esc_html_e( 'A sua licença YetuStream PRO está ativa. Todos os recursos de múltiplos canais, Pay-Per-View e cronómetro avançado estão desbloqueados.', 'yetustream' ); ?>
                            <?php else : ?>
                                <?php esc_html_e( 'Insira o seu Código de Compra (Purchase Code) do CodeCanyon para desbloquear canais ilimitados, WooCommerce PPV e suporte oficial.', 'yetustream' ); ?>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px;">
                        <?php if ( $is_pro ) : ?>
                            <button type="button" id="ssl-deactivate-license-btn" class="button button-secondary" style="color: #ef4444; border-color: #fca5a5;">
                                <?php esc_html_e( 'Desativar Licença', 'yetustream' ); ?>
                            </button>
                        <?php else : ?>
                            <input type="text" id="ssl-purchase-code-input" placeholder="Ex: 8c49e2c5-511a-4293-8b43-..." value="<?php echo esc_attr( $purchase_code ); ?>" class="regular-text code" style="width: 320px;" />
                            <button type="button" id="ssl-activate-license-btn" class="button button-primary" style="font-weight: 700;">
                                <?php esc_html_e( 'Ativar Licença PRO', 'yetustream' ); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div id="ssl-license-feedback" style="margin-top: 14px; font-size: 13px; display: none;"></div>

                <?php if ( ! $is_pro ) : ?>
                    <div style="margin-top: 14px; background: #f0fdf4; border: 1px dashed #86efac; border-radius: 6px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                        <div style="font-size: 13px; color: #166534;">
                            🔑 <strong>Ambiente de Homologação / VPS de Teste:</strong> Pode utilizar a chave oficial de testes <code>YETUSTREAM-PRO-MASTER-DEMO-KEY</code> para desbloquear 100% dos recursos PRO nesta VPS antes da publicação no CodeCanyon.
                        </div>
                        <button type="button" id="ssl-fill-test-code-btn" class="button button-secondary" style="font-size: 11px; padding: 2px 10px; font-weight: 700; color: #166534; border-color: #86efac;">
                            ⚡ Inserir Chave de Teste
                        </button>
                    </div>
                <?php endif; ?>

                <?php if ( $is_pro && ! empty( $license_data ) ) : ?>
                    <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid #f1f5f9; display: flex; gap: 24px; font-size: 12.5px; color: #475569; flex-wrap: wrap;">
                        <div><strong>Comprador:</strong> <?php echo esc_html( $license_data['buyer'] ?? 'N/A' ); ?></div>
                        <div><strong>Tipo de Licença:</strong> <?php echo esc_html( $license_data['license_type'] ?? 'Regular License' ); ?></div>
                        <div><strong>Suporte Ativo:</strong> <?php echo esc_html( ! empty( $license_data['supported_until'] ) ? date_i18n( get_option( 'date_format' ), strtotime( $license_data['supported_until'] ) ) : 'Vitalício' ); ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- BANNER INFORMATIVO OBS STUDIO -->
            <div style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #fff; padding: 18px 22px; border-radius: 8px; margin: 20px 0; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.2);">
                <div style="display: flex; align-items: flex-start; gap: 16px;">
                    <span style="font-size: 32px; line-height: 1;">🎬</span>
                    <div>
                        <h2 style="margin: 0 0 6px 0; color: #fff; font-size: 16px; font-weight: 700;">
                            <?php esc_html_e( 'Onde obter a Chave de Transmissão para o OBS Studio?', 'yetustream' ); ?>
                        </h2>
                        <p style="margin: 0 0 8px 0; font-size: 13.5px; line-height: 1.5; color: #f0f9ff;">
                            <?php esc_html_e( 'Cada jogo ou evento tem a sua própria chave secreta de transmissão.', 'yetustream' ); ?>
                            <?php esc_html_e( 'Para começar a transmitir, vá a', 'yetustream' ); ?>
                            <strong><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event' ) ); ?>" style="color: #fff; text-decoration: underline;"><?php esc_html_e( 'YetuStream > Todos os Eventos', 'yetustream' ); ?></a></strong>,
                            <?php esc_html_e( 'clique em "Editar" na partida desejada e copie os dados da caixa "Dados de Transmissão para o Operador".', 'yetustream' ); ?>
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
                                    <label for="ssl_rtmp_url"><strong><?php esc_html_e( 'URL de Ingestão RTMP', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_rtmp_url" name="ssl_rtmp_url" value="<?php echo esc_attr( $rtmp_url ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Endereço sem proxy para o OBS Studio. Exemplo: rtmp://stream.bolayetu.com:1935', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 2. URL HLS -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_hls_url"><strong><?php esc_html_e( 'URL de Saída HLS / LL-HLS', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_hls_url" name="ssl_hls_url" value="<?php echo esc_attr( $hls_url ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Obrigatório terminar com /hls. Exemplo: https://live.bolayetu.com/hls', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 3. URL WebRTC -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_webrtc_url"><strong><?php esc_html_e( 'URL WebRTC (WHEP / WHIP)', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_webrtc_url" name="ssl_webrtc_url" value="<?php echo esc_attr( $webrtc_url ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Exemplo em Produção na VPS: https://live.bolayetu.com/webrtc (streaming ultra rápido sub-segundo).', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 4. Chave Secreta Global -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_webhook_secret"><strong><?php esc_html_e( 'Chave Secreta do Webhook (Uso Interno do Servidor)', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_webhook_secret" name="ssl_webhook_secret" value="<?php echo esc_attr( $webhook_secret ); ?>" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="color: #b91c1c; font-weight: 600; margin-top: 6px;">
                                        ⚠️ <?php esc_html_e( 'Atenção: Esta chave é de uso interno entre o MediaMTX e o WordPress. NÃO COPIE ESTA CHAVE PARA O OBS STUDIO! Cada jogo tem a sua própria chave no menu Adicionar Evento.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 5. API Interna do MediaMTX (Métricas de Espectadores) -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_mediamtx_api_url"><strong><?php esc_html_e( 'URL da API MediaMTX (Opcional):', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <input type="text" id="ssl_mediamtx_api_url" name="ssl_mediamtx_api_url" value="<?php echo esc_attr( $mediamtx_api ); ?>" placeholder="Ex: http://127.0.0.1:9997" class="regular-text code" style="width: 100%; max-width: 460px;" />
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Permite consultar o número real de leitores HLS/WebRTC conectados diretamente na porta :9997 da VPS.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 6. Contador de Espectadores & Prova Social -->
                            <tr>
                                <th scope="row">
                                    <label><strong><?php esc_html_e( 'Contador de Audiência & Prova Social:', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                                        <div>
                                            <label for="ssl_viewers_base" style="font-size: 12px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Audiência Base (Offset Inicial):', 'yetustream' ); ?>
                                            </label>
                                            <input type="number" id="ssl_viewers_base" name="ssl_viewers_base" value="<?php echo esc_attr( $viewers_base ); ?>" min="0" step="1" style="width: 110px;" />
                                        </div>
                                        <div>
                                            <label for="ssl_viewers_multiplier" style="font-size: 12px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Multiplicador:', 'yetustream' ); ?>
                                            </label>
                                            <input type="number" id="ssl_viewers_multiplier" name="ssl_viewers_multiplier" value="<?php echo esc_attr( $viewers_mult ); ?>" min="1.0" step="0.1" style="width: 110px;" />
                                        </div>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Exibe aos visitantes o crachá de espectadores ao vivo (👁️ 1.250). Fórmula: (Espectadores Reais × Multiplicador) + Base.', 'yetustream' ); ?>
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
                                        <label for="ssl_global_season_pass_id"><strong><?php esc_html_e( 'Passe Global de Temporada (All-Access Pass):', 'yetustream' ); ?></strong></label>
                                    </th>
                                    <td>
                                        <select id="ssl_global_season_pass_id" name="ssl_global_season_pass_id" class="widefat" style="max-width: 460px;">
                                            <option value="0"><?php esc_html_e( '— Nenhum Passe Global Ativo —', 'yetustream' ); ?></option>
                                            <?php foreach ( $wc_all_prods as $prod ) : ?>
                                                <option value="<?php echo esc_attr( $prod->get_id() ); ?>" <?php selected( $season_pass_id, $prod->get_id() ); ?>>
                                                    <?php echo esc_html( $prod->get_name() . ' (' . wc_price( $prod->get_price() ) . ')' ); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <p class="description" style="margin-top: 6px;">
                                            <?php esc_html_e( 'Clientes que possuam este produto na sua conta terão acesso ilimitado a todas as partidas transmitidas no site.', 'yetustream' ); ?>
                                        </p>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <!-- 8. Configurações Padrão do Player e Scoreboard -->
                            <tr>
                                <th scope="row">
                                    <label><strong><?php esc_html_e( 'Padrões Visuais do Player & Scoreboard:', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; background: #f8fafc; padding: 12px; border: 1px solid #e2e8f0; border-radius: 6px;">
                                        <div>
                                            <label style="font-size: 11.5px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Tema Padrão:', 'yetustream' ); ?>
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
                                                <?php esc_html_e( 'Posição Padrão:', 'yetustream' ); ?>
                                            </label>
                                            <select name="ssl_default_scoreboard_position" class="widefat">
                                                <option value="top-left" <?php selected( $def_pos, 'top-left' ); ?>>Superior Esquerdo</option>
                                                <option value="top-center" <?php selected( $def_pos, 'top-center' ); ?>>Superior Centro</option>
                                                <option value="top-right" <?php selected( $def_pos, 'top-right' ); ?>>Superior Direito</option>
                                                <option value="bottom-left" <?php selected( $def_pos, 'bottom-left' ); ?>>Inferior Esquerdo</option>
                                                <option value="bottom-right" <?php selected( $def_pos, 'bottom-right' ); ?>>Inferior Direito</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label style="font-size: 11.5px; color: #475569; display: block; margin-bottom: 2px;">
                                                <?php esc_html_e( 'Escala Padrão:', 'yetustream' ); ?>
                                            </label>
                                            <select name="ssl_default_scoreboard_size" class="widefat">
                                                <option value="compact" <?php selected( $def_size, 'compact' ); ?>>Compacto</option>
                                                <option value="normal" <?php selected( $def_size, 'normal' ); ?>>Normal</option>
                                                <option value="large" <?php selected( $def_size, 'large' ); ?>>Grande</option>
                                            </select>
                                        </div>
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Estes estilos serão aplicados a todos os eventos desportivos que utilizem a opção "Herdar Padrão Global".', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>

                            <!-- 9. Marca d\'Água Global da Emissora -->
                            <tr>
                                <th scope="row">
                                    <label for="ssl_global_watermark_url"><strong><?php esc_html_e( 'Marca d\'Água Global (Logótipo da TV / Emissora):', 'yetustream' ); ?></strong></label>
                                </th>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <input type="text" id="ssl_global_watermark_url" name="ssl_global_watermark_url" value="<?php echo esc_attr( $global_wtm_url ); ?>" placeholder="https://seusite.com/logo-tv.png" class="regular-text" style="width: 100%; max-width: 460px;" />
                                    </div>
                                    <p class="description" style="margin-top: 6px;">
                                        <?php esc_html_e( 'Logótipo institucional a exibir no canto do player em todas as transmissões.', 'yetustream' ); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>

                        <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 24px; padding-top: 18px; border-top: 1px solid #e2e8f0;">
                            <?php submit_button( __( 'Guardar Definições', 'yetustream' ), 'primary', 'submit', false ); ?>

                            <!-- BOTÃO DE DIAGNÓSTICO EM TEMPO REAL -->
                            <button type="button" id="ssl-test-vps-btn" class="button button-secondary" style="font-weight: 700;">
                                🧪 <?php esc_html_e( 'Testar Conexão com a VPS', 'yetustream' ); ?>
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
                            🔗 <?php esc_html_e( 'Webhook de Autenticação para a VPS', 'yetustream' ); ?>
                        </h3>
                        <p style="font-size: 13px; color: #475569; line-height: 1.5;">
                            <?php esc_html_e( 'Copie este URL e coloque-o na diretiva authHTTPAddress no ficheiro mediamtx.yml da sua VPS:', 'yetustream' ); ?>
                        </p>
                        <div style="background: #0f172a; color: #38bdf8; padding: 12px 14px; border-radius: 6px; font-family: monospace; font-size: 12px; word-break: break-all; margin-bottom: 16px; border-left: 4px solid #38bdf8;">
                            <?php echo esc_html( $auth_webhook ); ?>
                        </div>

                        <h4 style="margin-bottom: 8px; color: #0f172a; font-size: 14px;">🧪 <?php esc_html_e( 'Teste de Conectividade cURL', 'yetustream' ); ?></h4>
                        <p style="font-size: 12px; color: #64748b; margin-bottom: 10px;">
                            <?php esc_html_e( 'Execute no terminal da VPS para validar se o WordPress responde 200 OK:', 'yetustream' ); ?>
                        </p>
                        <textarea readonly rows="6" style="width: 100%; font-family: monospace; font-size: 11px; background: #1e293b; color: #e2e8f0; border: none; border-radius: 6px; padding: 10px; resize: vertical;" onclick="this.select();">curl -i -X POST <?php echo esc_attr( $auth_webhook ); ?> \
  -H "Content-Type: application/json" \
  -d '{
    "action": "publish",
    "path": "demo_canal",
    "query": "key=SUA_CHAVE_AQUI"
  }'</textarea>
                    </div>

                    <!-- Card Arquitetura Hospedagem Partilhada + VPS -->
                    <div style="background: #eff6ff; padding: 20px; border: 1px solid #bfdbfe; border-radius: 8px;">
                        <h4 style="margin: 0 0 10px 0; color: #1e40af; font-size: 14px;">
                            💡 <?php esc_html_e( 'Como Funciona com Hospedagem Partilhada', 'yetustream' ); ?>
                        </h4>
                        <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: #1e3a8a; line-height: 1.6;">
                            <li><strong>WordPress (Alojamento Atual):</strong> gere jogos, placares, bilhética WooCommerce e autoriza quem pode transmitir ou assistir.</li>
                            <li><strong>VPS MediaMTX:</strong> recebe o vídeo pesado via RTMP e distribui os blocos de vídeo HLS/WebRTC aos visitantes.</li>
                            <li><strong>Nenhum peso no servidor partilhado:</strong> zero consumo de CPU com transcodificação ou conexões massivas de vídeo.</li>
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
                    testBtn.textContent = '⏳ A testar conectividade...';
                    resultDiv.style.display = 'block';
                    resultDiv.innerHTML = '<div style="padding: 10px 14px; background: #f1f5f9; border-radius: 6px; color: #475569;">A enviar ping HTTP para a VPS...</div>';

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
                        testBtn.textContent = '🧪 Testar Novamente';
                        if (resp.success) {
                            resultDiv.innerHTML = '<div style="padding: 12px 16px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; color: #065f46; font-weight: 600;">' +
                                '✅ ' + resp.data.message + '</div>';
                        } else {
                            resultDiv.innerHTML = '<div style="padding: 12px 16px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #991b1b; font-weight: 600;">' +
                                '❌ ' + (resp.data ? resp.data.message : 'Erro ao conectar à VPS.') + '</div>';
                        }
                    })
                    .catch(function(err) {
                        testBtn.disabled = false;
                        testBtn.textContent = '🧪 Testar Novamente';
                        resultDiv.innerHTML = '<div style="padding: 12px 16px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #991b1b;">Erro de rede local no WordPress.</div>';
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
                        alert('Por favor, insira o seu Código de Compra do CodeCanyon.');
                        return;
                    }

                    activateBtn.disabled = true;
                    activateBtn.textContent = 'A validar com a Envato...';
                    licenseFeedback.style.display = 'block';
                    licenseFeedback.innerHTML = '<span style="color: #64748b;">A verificar licença...</span>';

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
                        activateBtn.textContent = 'Ativar Licença PRO';
                        if (resp.success) {
                            licenseFeedback.innerHTML = '<span style="color: #10b981; font-weight: 700;">' + resp.data.message + '</span>';
                            setTimeout(function() { window.location.reload(); }, 1200);
                        } else {
                            licenseFeedback.innerHTML = '<span style="color: #ef4444; font-weight: 600;">' + resp.data.message + '</span>';
                        }
                    })
                    .catch(function() {
                        activateBtn.disabled = false;
                        activateBtn.textContent = 'Ativar Licença PRO';
                        licenseFeedback.innerHTML = '<span style="color: #ef4444;">Erro ao contactar o servidor.</span>';
                    });
                });
            }

            if (deactivateBtn) {
                deactivateBtn.addEventListener('click', function() {
                    if (!confirm('Tem a certeza de que deseja desativar a licença PRO deste site?')) {
                        return;
                    }

                    deactivateBtn.disabled = true;
                    deactivateBtn.textContent = 'A desativar...';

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
                            alert(resp.data ? resp.data.message : 'Erro ao desativar.');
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
