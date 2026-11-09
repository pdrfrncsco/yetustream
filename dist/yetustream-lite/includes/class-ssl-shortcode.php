<?php
/**
 * Shortcodes para o Player Desportivo, Grade de Partidas, Scoreboard e Linha do Tempo do YetuStream
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_Shortcode {

    /**
     * Construtor
     */
    public function __construct() {
        // Player de Transmissão ao Vivo
        add_shortcode( 'yetustream_player', array( $this, 'render_player' ) );
        add_shortcode( 'yetustream', array( $this, 'render_player' ) );

        // Aliases de Retrocompatibilidade
        add_shortcode( 'sportstream_player', array( $this, 'render_player' ) );
        add_shortcode( 'sport_stream', array( $this, 'render_player' ) );

        // Grade de Partidas e Calendário de Jogos
        add_shortcode( 'yetustream_matches', array( $this, 'render_matches_grid' ) );
        add_shortcode( 'yetustream_grid', array( $this, 'render_matches_grid' ) );
        add_shortcode( 'yetustream_fixtures', array( $this, 'render_matches_grid' ) );
        add_shortcode( 'sportstream_matches', array( $this, 'render_matches_grid' ) );

        // Linha do Tempo / Acontecimentos do Jogo
        add_shortcode( 'yetustream_timeline', array( $this, 'render_timeline' ) );
        add_shortcode( 'yetustream_events', array( $this, 'render_timeline' ) );

        // Placar Desportivo Isolado (Live Blogging & Sidebar Widgets)
        add_shortcode( 'yetustream_scoreboard', array( $this, 'render_standalone_scoreboard' ) );
    }

    /**
     * Renderiza o Player HLS com Placar ao Vivo, Emblemas, Unmute e PiP
     *
     * @param array|string $atts
     * @return string
     */
    public function render_player( $atts ): string {
        $atts = shortcode_atts( array(
            'id'              => 0,
            'theme'           => '',
            'position'        => '',
            'size'            => '',
            'scoreboard'      => '',
            'show_logos'      => '',
            'show_names'      => '',
            'show_period'     => '',
            'show_clock'      => '',
            'show_viewers'    => '',
            'show_live_badge' => '',
            'allow_toggle'    => '',
        ), $atts, 'yetustream_player' );

        $post_id = (int) $atts['id'];

        if ( ! $post_id ) {
            $post_id = get_the_ID();
        }

        if ( ! $post_id || 'sport_event' !== get_post_type( $post_id ) ) {
            return '<div class="ssl-notice">' . esc_html__( 'Evento desportivo não especificado ou inválido.', 'yetustream' ) . '</div>';
        }

        // Validação de Acesso / Paywall
        if ( ! ssl_user_can_watch_event( $post_id ) ) {
            $this->enqueue_styles();
            return ssl_render_paywall_card( $post_id );
        }

        // Enfileirar scripts e folhas de estilo
        $this->enqueue_player_assets();

        $team_home      = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Equipa Casa', 'yetustream' );
        $team_away      = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Equipa Visitante', 'yetustream' );
        $team_home_logo = get_post_meta( $post_id, '_ssl_team_home_logo', true ) ?: '';
        $team_away_logo = get_post_meta( $post_id, '_ssl_team_away_logo', true ) ?: '';
        $score_home     = (int) get_post_meta( $post_id, '_ssl_score_home', true );
        $score_away     = (int) get_post_meta( $post_id, '_ssl_score_away', true );
        $match_period   = get_post_meta( $post_id, '_ssl_match_period', true ) ?: '1ª Parte';
        $event_status   = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
        $channel_slug   = get_post_meta( $post_id, '_ssl_channel_slug', true );

        $is_pro = SSL_License::is_pro();

        // 1. Resolução das Definições do Scoreboard Customizer (Shortcode vs Meta vs Global)
        $meta_sc_enabled = get_post_meta( $post_id, '_ssl_scoreboard_enabled', true );
        $scoreboard_enabled = ( '' !== $meta_sc_enabled ) ? ( '1' === $meta_sc_enabled ) : true;
        if ( '' !== $atts['scoreboard'] ) {
            $scoreboard_enabled = ! in_array( strtolower( (string) $atts['scoreboard'] ), array( 'false', '0', 'no', 'off' ), true );
        }

        $meta_theme = get_post_meta( $post_id, '_ssl_scoreboard_theme', true );
        if ( ! empty( $atts['theme'] ) ) {
            $scoreboard_theme = sanitize_key( $atts['theme'] );
        } elseif ( ! empty( $meta_theme ) && 'default' !== $meta_theme ) {
            $scoreboard_theme = $meta_theme;
        } else {
            $scoreboard_theme = get_option( 'ssl_default_scoreboard_theme', 'glassmorphism' );
        }

        $meta_pos = get_post_meta( $post_id, '_ssl_scoreboard_position', true );
        if ( ! empty( $atts['position'] ) ) {
            $scoreboard_pos = sanitize_key( $atts['position'] );
        } elseif ( ! empty( $meta_pos ) ) {
            $scoreboard_pos = $meta_pos;
        } else {
            $scoreboard_pos = get_option( 'ssl_default_scoreboard_position', 'top-left' );
        }

        $meta_size = get_post_meta( $post_id, '_ssl_scoreboard_size', true );
        if ( ! empty( $atts['size'] ) ) {
            $scoreboard_size = sanitize_key( $atts['size'] );
        } elseif ( ! empty( $meta_size ) ) {
            $scoreboard_size = $meta_size;
        } else {
            $scoreboard_size = get_option( 'ssl_default_scoreboard_size', 'normal' );
        }

        // Flags de Visibilidade
        $show_logos = ( '' !== $atts['show_logos'] ) ? ( '1' === $atts['show_logos'] ) : ( '0' !== get_post_meta( $post_id, '_ssl_show_logos', true ) );
        $show_names = ( '' !== $atts['show_names'] ) ? ( '1' === $atts['show_names'] ) : ( '0' !== get_post_meta( $post_id, '_ssl_show_team_names', true ) );
        $show_period = ( '' !== $atts['show_period'] ) ? ( '1' === $atts['show_period'] ) : ( '0' !== get_post_meta( $post_id, '_ssl_show_period', true ) );
        $show_clock = ( '' !== $atts['show_clock'] ) ? ( '1' === $atts['show_clock'] ) : ( '0' !== get_post_meta( $post_id, '_ssl_show_clock', true ) );
        $show_viewers = ( '' !== $atts['show_viewers'] ) ? ( '1' === $atts['show_viewers'] ) : ( '0' !== get_post_meta( $post_id, '_ssl_show_viewers', true ) );
        $show_live_badge = ( '' !== $atts['show_live_badge'] ) ? ( '1' === $atts['show_live_badge'] ) : ( '0' !== get_post_meta( $post_id, '_ssl_show_live_badge', true ) );
        $allow_toggle = ( '' !== $atts['allow_toggle'] ) ? ( '1' === $atts['allow_toggle'] ) : ( '0' !== get_post_meta( $post_id, '_ssl_allow_viewer_toggle', true ) );

        // Se for versão Lite: Força tema padrão Glassmorphism e desativa marcas d'água / banners comerciais
        if ( ! $is_pro ) {
            $scoreboard_theme   = 'glassmorphism';
            $prelive_video_url  = '';
            $watermark_url      = '';
            $sponsor_banner_url = '';
        }

        // 2. Spot de Vídeo Pré-Live do WordPress Media
        $prelive_video_url = get_post_meta( $post_id, '_ssl_prelive_video_url', true ) ?: '';
        $prelive_loop      = ( '0' !== get_post_meta( $post_id, '_ssl_prelive_loop', true ) );

        // 3. Marca d\'Água da Emissora
        $watermark_url = get_post_meta( $post_id, '_ssl_watermark_url', true );
        if ( empty( $watermark_url ) ) {
            $watermark_url = get_option( 'ssl_global_watermark_url', '' );
        }
        $watermark_pos     = get_post_meta( $post_id, '_ssl_watermark_position', true ) ?: 'top-right';
        $watermark_opacity = (int) ( get_post_meta( $post_id, '_ssl_watermark_opacity', true ) ?: 85 );
        $watermark_link    = get_post_meta( $post_id, '_ssl_watermark_link', true );
        if ( empty( $watermark_link ) ) {
            $watermark_link = get_option( 'ssl_global_watermark_link', '' );
        }

        // 4. Banner de Patrocinador
        $sponsor_banner_url = get_post_meta( $post_id, '_ssl_sponsor_banner_url', true ) ?: '';
        $sponsor_link       = get_post_meta( $post_id, '_ssl_sponsor_link', true ) ?: '';
        $sponsor_duration   = (int) ( get_post_meta( $post_id, '_ssl_sponsor_duration', true ) ?: 0 );

        $hls_base_url = get_option( 'ssl_hls_url', 'https://live.bolayetu.com/hls' );

        // Proteção contra Mixed Content: se o site corre em HTTPS, garante que o stream também é HTTPS
        if ( is_ssl() && 0 === strpos( $hls_base_url, 'http://' ) ) {
            $hls_base_url = 'https://' . substr( $hls_base_url, 7 );
        }

        // Se o utilizador configurou a porta interna :8888 nas definições, substitui pelo caminho do proxy /hls
        if ( false !== strpos( $hls_base_url, ':8888' ) ) {
            $hls_base_url = str_replace( ':8888', '/hls', $hls_base_url );
        }

        // Garante que o caminho base possui o prefixo /hls obrigatório para o proxy reverso Nginx
        if ( false === strpos( $hls_base_url, '/hls' ) ) {
            $hls_base_url = rtrim( $hls_base_url, '/' ) . '/hls';
        }

        $stream_url = rtrim( $hls_base_url, '/' ) . '/' . $channel_slug . '/index.m3u8';
        $score_url  = rest_url( 'yetustream/v1/score/' . $post_id );

        // Se for Pay-Per-View, injeta o token criptográfico assinado para reprodução autorizada
        $access_type = get_post_meta( $post_id, '_ssl_access_type', true );
        if ( 'ppv_woocommerce' === $access_type ) {
            $token_data = SSL_PPV::generate_playback_token( $post_id, get_current_user_id() );
            $stream_url .= '?' . $token_data['query_string'];
        }

        // Bypassa o redirect 302 do MediaMTX v1.18+ (cookieCheck=1), garantindo resposta instantânea 200 OK
        $stream_url = add_query_arg( 'cookieCheck', '1', $stream_url );

        // Suporte VoD: se a partida estiver terminada e houver gravação sob demanda configurada, substitui o stream ao vivo
        $vod_url = get_post_meta( $post_id, '_ssl_vod_replay_url', true );
        if ( ! empty( $vod_url ) && 'ended' === $event_status ) {
            $stream_url = $vod_url;
        }

        $is_live = ( 'live' === $event_status );

        ob_start();
        ?>
        <div class="ssl-player-wrapper" id="ssl-player-box-<?php echo esc_attr( $post_id ); ?>"
             data-event-id="<?php echo esc_attr( $post_id ); ?>"
             data-stream-url="<?php echo esc_url( $stream_url ); ?>"
             data-score-url="<?php echo esc_url( $score_url ); ?>"
             data-vod-url="<?php echo esc_url( $vod_url ); ?>"
             data-event-status="<?php echo esc_attr( $event_status ); ?>"
             data-prelive-url="<?php echo esc_url( $prelive_video_url ); ?>"
             data-prelive-loop="<?php echo esc_attr( $prelive_loop ? '1' : '0' ); ?>"
             data-sponsor-duration="<?php echo esc_attr( $sponsor_duration ); ?>">

            <div class="ssl-video-container" id="ssl-video-container-<?php echo esc_attr( $post_id ); ?>">
                
                <!-- MARCA D'ÁGUA DA EMISSORA (WATERMARK BUG) -->
                <?php if ( ! empty( $watermark_url ) ) : ?>
                    <div class="ssl-watermark-overlay ssl-wtm-pos-<?php echo esc_attr( $watermark_pos ); ?>" style="opacity: <?php echo esc_attr( $watermark_opacity / 100 ); ?>;">
                        <?php if ( ! empty( $watermark_link ) ) : ?>
                            <a href="<?php echo esc_url( $watermark_link ); ?>" target="_blank" rel="noopener">
                                <img src="<?php echo esc_url( $watermark_url ); ?>" alt="Watermark" />
                            </a>
                        <?php else : ?>
                            <img src="<?php echo esc_url( $watermark_url ); ?>" alt="Watermark" />
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- SCOREBOARD OVERLAY FLUTUANTE CUSTOMIZÁVEL -->
                <div class="ssl-scoreboard-overlay ssl-theme-<?php echo esc_attr( $scoreboard_theme ); ?> ssl-pos-<?php echo esc_attr( $scoreboard_pos ); ?> ssl-size-<?php echo esc_attr( $scoreboard_size ); ?><?php echo ! $scoreboard_enabled ? ' is-hidden-default' : ''; ?>" id="ssl-scoreboard-<?php echo esc_attr( $post_id ); ?>">
                    <div class="ssl-scoreboard-inner">
                        
                        <!-- Crachá AO VIVO -->
                        <?php if ( $show_live_badge ) : ?>
                            <div class="ssl-live-indicator <?php echo $is_live ? 'is-live' : ''; ?>" id="ssl-badge-<?php echo esc_attr( $post_id ); ?>">
                                <span class="ssl-live-dot"></span>
                                <span class="ssl-live-text"><?php echo $is_live ? esc_html__( 'AO VIVO', 'yetustream' ) : ( 'ended' === $event_status ? esc_html__( 'TERMINADO', 'yetustream' ) : esc_html__( 'EM BREVE', 'yetustream' ) ); ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Cronómetro ao Vivo -->
                        <?php if ( $show_clock ) : ?>
                            <div class="ssl-clock-badge" id="ssl-clock-box-<?php echo esc_attr( $post_id ); ?>">
                                <span class="ssl-clock-time" id="ssl-clock-<?php echo esc_attr( $post_id ); ?>">00:00</span>
                                <span class="ssl-clock-stop" id="ssl-clock-stop-<?php echo esc_attr( $post_id ); ?>" style="display:none;"></span>
                            </div>
                        <?php endif; ?>

                        <!-- Placar com Emblemas e Nomes -->
                        <div class="ssl-match-board">
                            <div class="ssl-team-entry ssl-team-home-entry">
                                <?php if ( $show_logos && ! empty( $team_home_logo ) ) : ?>
                                    <img class="ssl-team-crest" src="<?php echo esc_url( $team_home_logo ); ?>" alt="<?php echo esc_attr( $team_home ); ?>" />
                                <?php endif; ?>
                                <?php if ( $show_names ) : ?>
                                    <span class="ssl-team-name ssl-team-home"><?php echo esc_html( $team_home ); ?></span>
                                <?php endif; ?>
                            </div>

                            <span class="ssl-score-box">
                                <span class="ssl-score-num" id="ssl-score-home-<?php echo esc_attr( $post_id ); ?>"><?php echo esc_html( $score_home ); ?></span>
                                <span class="ssl-score-divider">-</span>
                                <span class="ssl-score-num" id="ssl-score-away-<?php echo esc_attr( $post_id ); ?>"><?php echo esc_html( $score_away ); ?></span>
                            </span>

                            <div class="ssl-team-entry ssl-team-away-entry">
                                <?php if ( $show_names ) : ?>
                                    <span class="ssl-team-name ssl-team-away"><?php echo esc_html( $team_away ); ?></span>
                                <?php endif; ?>
                                <?php if ( $show_logos && ! empty( $team_away_logo ) ) : ?>
                                    <img class="ssl-team-crest" src="<?php echo esc_url( $team_away_logo ); ?>" alt="<?php echo esc_attr( $team_away ); ?>" />
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Período do Jogo -->
                        <?php if ( $show_period ) : ?>
                            <div class="ssl-period-badge" id="ssl-period-<?php echo esc_attr( $post_id ); ?>">
                                <?php echo esc_html( $match_period ); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Contador de Espectadores ao Vivo -->
                        <?php if ( $show_viewers ) : ?>
                            <div class="ssl-viewers-badge" id="ssl-viewers-<?php echo esc_attr( $post_id ); ?>" style="display: none;">
                                <span class="ssl-viewers-dot"></span>
                                <span class="ssl-viewers-icon">👁️</span>
                                <span class="ssl-viewers-count" id="ssl-viewers-count-<?php echo esc_attr( $post_id ); ?>">0</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CRACHÁ DE SPOT PRÉ-LIVE -->
                <div class="ssl-prelive-badge" id="ssl-prelive-badge-<?php echo esc_attr( $post_id ); ?>" style="display: none;">
                    <span class="ssl-prelive-dot"></span>
                    <span class="ssl-prelive-text"><?php esc_html_e( '🎬 Spot Promocional • Em Breve Ao Vivo', 'yetustream' ); ?></span>
                </div>

                <!-- BANNER DE PATROCINADOR RENTABILIZÁVEL -->
                <?php if ( ! empty( $sponsor_banner_url ) ) : ?>
                    <div class="ssl-sponsor-banner" id="ssl-sponsor-<?php echo esc_attr( $post_id ); ?>">
                        <div class="ssl-sponsor-inner">
                            <?php if ( ! empty( $sponsor_link ) ) : ?>
                                <a href="<?php echo esc_url( $sponsor_link ); ?>" target="_blank" rel="noopener">
                                    <img src="<?php echo esc_url( $sponsor_banner_url ); ?>" alt="Patrocinador Oficial" />
                                </a>
                            <?php else : ?>
                                <img src="<?php echo esc_url( $sponsor_banner_url ); ?>" alt="Patrocinador Oficial" />
                            <?php endif; ?>
                            <button type="button" class="ssl-sponsor-close-btn" id="ssl-sponsor-close-<?php echo esc_attr( $post_id ); ?>" aria-label="<?php esc_attr_e( 'Fechar Banner', 'yetustream' ); ?>">✕</button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- BOTÃO "IR PARA DIRETO" (LIVE EDGE DVR SYNC) -->
                <button type="button" class="ssl-live-edge-btn" id="ssl-live-edge-<?php echo esc_attr( $post_id ); ?>" style="display: none;" title="<?php esc_attr_e( 'Voltar à transmissão em tempo real', 'yetustream' ); ?>">
                    <span class="ssl-live-edge-dot"></span>
                    <span><?php esc_html_e( 'IR PARA DIRETO', 'yetustream' ); ?></span>
                </button>

                <!-- Toast de Celebração de Golos / Eventos em Tempo Real -->
                <div class="ssl-goal-toast" id="ssl-goal-toast-<?php echo esc_attr( $post_id ); ?>" style="display: none;">
                    <div class="ssl-goal-toast-inner">
                        <span class="ssl-goal-toast-icon" id="ssl-goal-toast-icon-<?php echo esc_attr( $post_id ); ?>">⚽</span>
                        <div class="ssl-goal-toast-body">
                            <span class="ssl-goal-toast-tag" id="ssl-goal-toast-tag-<?php echo esc_attr( $post_id ); ?>">GOLO!</span>
                            <span class="ssl-goal-toast-desc" id="ssl-goal-toast-desc-<?php echo esc_attr( $post_id ); ?>"></span>
                        </div>
                    </div>
                </div>

                <!-- CONTROLES FLUTUANTES DA TRANSMISSÃO -->
                <div class="ssl-floating-controls" id="ssl-controls-<?php echo esc_attr( $post_id ); ?>">
                    <!-- Botão de Desmutar (Unmute) -->
                    <button type="button" class="ssl-unmute-btn" id="ssl-unmute-<?php echo esc_attr( $post_id ); ?>" aria-label="<?php esc_attr_e( 'Ativar Som', 'yetustream' ); ?>">
                        <span class="ssl-unmute-icon">🔊</span>
                        <span class="ssl-unmute-text"><?php esc_html_e( 'Ativar Som', 'yetustream' ); ?></span>
                    </button>

                    <!-- Botão de Ligar / Desligar Placar no Ecrã (Viewer Toggle) -->
                    <?php if ( $allow_toggle ) : ?>
                        <button type="button" class="ssl-scoreboard-toggle-btn" id="ssl-toggle-board-<?php echo esc_attr( $post_id ); ?>" title="<?php esc_attr_e( 'Ligar / Desligar Placar na Tela (Atalho: S)', 'yetustream' ); ?>" aria-label="<?php esc_attr_e( 'Alternar Placar', 'yetustream' ); ?>">
                            <span>📊</span>
                        </button>
                    <?php endif; ?>

                    <!-- Botão de Modo Cinema / Web Fullscreen (Proteção Anti-stripping iOS) -->
                    <button type="button" class="ssl-theatre-btn" id="ssl-theatre-<?php echo esc_attr( $post_id ); ?>" title="<?php esc_attr_e( 'Modo Cinema / Ecrã Total com Placar (Atalho: T)', 'yetustream' ); ?>" aria-label="<?php esc_attr_e( 'Modo Cinema', 'yetustream' ); ?>">
                        <span>⛶</span>
                    </button>

                    <!-- Botão Picture-in-Picture (PiP) -->
                    <button type="button" class="ssl-pip-btn" id="ssl-pip-<?php echo esc_attr( $post_id ); ?>" title="<?php esc_attr_e( 'Mini-Player Picture-in-Picture (Atalho: P)', 'yetustream' ); ?>" aria-label="<?php esc_attr_e( 'Picture-in-Picture', 'yetustream' ); ?>">
                        <span>⧉</span>
                    </button>
                </div>

                <!-- Ecrã de Espera (Aguardando Sinal da Transmissão) -->
                <div class="ssl-waiting-overlay" id="ssl-waiting-<?php echo esc_attr( $post_id ); ?>" style="<?php echo ( $is_live || ! empty( $prelive_video_url ) ) ? 'display: none;' : 'display: flex;'; ?>">
                    <div class="ssl-waiting-content">
                        <div class="ssl-radar-pulse"></div>
                        <h4 class="ssl-waiting-title"><?php echo esc_html( "$team_home vs $team_away" ); ?></h4>
                        <p class="ssl-waiting-desc" id="ssl-waiting-msg-<?php echo esc_attr( $post_id ); ?>">
                            <?php
                            if ( 'ended' === $event_status ) {
                                esc_html_e( 'Transmissão finalizada. Obrigado por assistir!', 'yetustream' );
                            } else {
                                esc_html_e( 'A aguardar o início da transmissão ao vivo...', 'yetustream' );
                            }
                            ?>
                        </p>
                        <?php if ( 'ended' !== $event_status ) : ?>
                            <span class="ssl-reconnect-notice"><?php esc_html_e( 'Auto-reconexão ativa.', 'yetustream' ); ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Elemento de Vídeo HTML5 -->
                <video id="ssl-video-<?php echo esc_attr( $post_id ); ?>"
                       class="ssl-video-element"
                       playsinline
                       webkit-playsinline
                       controls
                       autoplay
                       muted></video>
            </div>

            <!-- BRANDING DE ATRIBUIÇÃO YETUSTREAM LITE (100% REMOVIDO NO PRO) -->
            <?php if ( ! $is_pro ) : ?>
                <div class="ssl-lite-branding">
                    <span class="ssl-lite-tag">⚡ <?php esc_html_e( 'Transmissão desportiva via', 'yetustream' ); ?> <strong>YetuStream Lite</strong></span>
                    <span class="ssl-lite-sep">•</span>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-upgrade' ) ); ?>" class="ssl-pro-link" target="_blank" rel="noopener">
                        <?php esc_html_e( 'Obter PRO (White-Label & Temas de TV) ➔', 'yetustream' ); ?>
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Renderiza a Grade de Partidas Desportivas [yetustream_matches]
     *
     * @param array|string $atts
     * @return string
     */
    public function render_matches_grid( $atts ): string {
        $atts = shortcode_atts( array(
            'status'      => 'all', // all, live, scheduled, ended
            'sport'       => '',    // football, basketball, etc.
            'competition' => '',
            'limit'       => 12,
            'columns'     => 3,     // 1, 2, 3, 4
            'show_tabs'   => 'true',
        ), $atts, 'yetustream_matches' );

        $this->enqueue_styles();

        $meta_query = array();

        if ( ! empty( $atts['status'] ) && 'all' !== $atts['status'] ) {
            $meta_query[] = array(
                'key'     => '_ssl_event_status',
                'value'   => sanitize_text_field( $atts['status'] ),
                'compare' => '=',
            );
        }

        if ( ! empty( $atts['sport'] ) ) {
            $meta_query[] = array(
                'key'     => '_ssl_sport_type',
                'value'   => sanitize_text_field( $atts['sport'] ),
                'compare' => '=',
            );
        }

        if ( ! empty( $atts['competition'] ) ) {
            $meta_query[] = array(
                'key'     => '_ssl_competition',
                'value'   => sanitize_text_field( $atts['competition'] ),
                'compare' => 'LIKE',
            );
        }

        $args = array(
            'post_type'      => 'sport_event',
            'post_status'    => 'publish',
            'posts_per_page' => (int) $atts['limit'],
            'meta_key'       => '_ssl_match_date',
            'orderby'        => 'meta_value',
            'order'          => 'DESC',
        );

        if ( ! empty( $meta_query ) ) {
            $args['meta_query'] = $meta_query;
        }

        $query = new WP_Query( $args );

        $show_tabs = filter_var( $atts['show_tabs'], FILTER_VALIDATE_BOOLEAN );
        $cols      = max( 1, min( 4, (int) $atts['columns'] ) );

        ob_start();
        ?>
        <div class="ssl-matches-container">
            <?php if ( $show_tabs ) : ?>
                <div class="ssl-tabs-nav">
                    <button type="button" class="ssl-tab-btn active" data-filter="all">
                        <?php esc_html_e( 'Todos os Jogos', 'yetustream' ); ?>
                    </button>
                    <button type="button" class="ssl-tab-btn" data-filter="live">
                        <span class="ssl-tab-dot red"></span> <?php esc_html_e( 'Em Direto', 'yetustream' ); ?>
                    </button>
                    <button type="button" class="ssl-tab-btn" data-filter="scheduled">
                        📅 <?php esc_html_e( 'Próximos', 'yetustream' ); ?>
                    </button>
                    <button type="button" class="ssl-tab-btn" data-filter="ended">
                        🏁 <?php esc_html_e( 'Resultados', 'yetustream' ); ?>
                    </button>
                </div>
            <?php endif; ?>

            <div class="ssl-matches-grid ssl-cols-<?php echo esc_attr( $cols ); ?>">
                <?php
                if ( $query->have_posts() ) :
                    while ( $query->have_posts() ) :
                        $query->the_post();
                        $match_id    = get_the_ID();
                        $home_name   = get_post_meta( $match_id, '_ssl_team_home', true ) ?: __( 'Equipa Casa', 'yetustream' );
                        $away_name   = get_post_meta( $match_id, '_ssl_team_away', true ) ?: __( 'Equipa Visitante', 'yetustream' );
                        $home_logo   = get_post_meta( $match_id, '_ssl_team_home_logo', true );
                        $away_logo   = get_post_meta( $match_id, '_ssl_team_away_logo', true );
                        $score_home  = (int) get_post_meta( $match_id, '_ssl_score_home', true );
                        $score_away  = (int) get_post_meta( $match_id, '_ssl_score_away', true );
                        $period      = get_post_meta( $match_id, '_ssl_match_period', true ) ?: '1ª Parte';
                        $status      = get_post_meta( $match_id, '_ssl_event_status', true ) ?: 'scheduled';
                        $match_date  = get_post_meta( $match_id, '_ssl_match_date', true );
                        $competition = get_post_meta( $match_id, '_ssl_competition', true );
                        $sport       = get_post_meta( $match_id, '_ssl_sport_type', true ) ?: 'football';
                        $access_type = get_post_meta( $match_id, '_ssl_access_type', true ) ?: 'public';
                        $permalink   = get_permalink( $match_id );

                        $sport_icons = array(
                            'football'   => '⚽',
                            'basketball' => '🏀',
                            'futsal'     => '⚽',
                            'handball'   => '🤾',
                            'volleyball' => '🏐',
                        );
                        $sport_icon = $sport_icons[ $sport ] ?? '🏆';
                        ?>
                        <div class="ssl-match-card" data-status="<?php echo esc_attr( $status ); ?>">
                            <div class="ssl-card-header">
                                <span class="ssl-card-comp">
                                    <?php echo esc_html( $sport_icon . ' ' . ( $competition ?: __( 'Partida Oficial', 'yetustream' ) ) ); ?>
                                </span>
                                <?php if ( 'live' === $status ) : ?>
                                    <span class="ssl-badge-live">
                                        <span class="ssl-live-dot"></span> <?php esc_html_e( 'AO VIVO', 'yetustream' ); ?>
                                    </span>
                                <?php elseif ( 'ended' === $status ) : ?>
                                    <span class="ssl-badge-ended"><?php esc_html_e( 'TERMINADO', 'yetustream' ); ?></span>
                                <?php else : ?>
                                    <span class="ssl-badge-scheduled">
                                        <?php echo ! empty( $match_date ) ? esc_html( date_i18n( 'd M • H:i', strtotime( $match_date ) ) ) : esc_html__( 'EM BREVE', 'yetustream' ); ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <a href="<?php echo esc_url( $permalink ); ?>" class="ssl-card-body">
                                <div class="ssl-card-team ssl-card-home">
                                    <?php if ( ! empty( $home_logo ) ) : ?>
                                        <img class="ssl-card-crest" src="<?php echo esc_url( $home_logo ); ?>" alt="<?php echo esc_attr( $home_name ); ?>" />
                                    <?php else : ?>
                                        <div class="ssl-card-crest-placeholder">🛡️</div>
                                    <?php endif; ?>
                                    <span class="ssl-card-team-title"><?php echo esc_html( $home_name ); ?></span>
                                </div>

                                <div class="ssl-card-score-box">
                                    <?php if ( 'live' === $status || 'ended' === $status ) : ?>
                                        <span class="ssl-card-score-digits"><?php echo esc_html( $score_home . ' - ' . $score_away ); ?></span>
                                        <span class="ssl-card-period"><?php echo esc_html( $period ); ?></span>
                                    <?php else : ?>
                                        <span class="ssl-card-vs">VS</span>
                                        <?php if ( ! empty( $match_date ) ) : ?>
                                            <span class="ssl-card-time"><?php echo esc_html( date_i18n( 'H:i', strtotime( $match_date ) ) ); ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <div class="ssl-card-team ssl-card-away">
                                    <?php if ( ! empty( $away_logo ) ) : ?>
                                        <img class="ssl-card-crest" src="<?php echo esc_url( $away_logo ); ?>" alt="<?php echo esc_attr( $away_name ); ?>" />
                                    <?php else : ?>
                                        <div class="ssl-card-crest-placeholder">🛡️</div>
                                    <?php endif; ?>
                                    <span class="ssl-card-team-title"><?php echo esc_html( $away_name ); ?></span>
                                </div>
                            </a>

                            <div class="ssl-card-footer">
                                <?php if ( 'ppv_woocommerce' === $access_type && ! ssl_user_can_watch_event( $match_id ) ) : ?>
                                    <a href="<?php echo esc_url( $permalink ); ?>" class="ssl-card-action-btn ssl-btn-ticket">
                                        🎟️ <?php esc_html_e( 'Comprar Bilhete PPV', 'yetustream' ); ?>
                                    </a>
                                <?php elseif ( 'live' === $status ) : ?>
                                    <a href="<?php echo esc_url( $permalink ); ?>" class="ssl-card-action-btn ssl-btn-live">
                                        🔴 <?php esc_html_e( 'Assistir em Direto', 'yetustream' ); ?>
                                    </a>
                                <?php elseif ( 'ended' === $status ) : ?>
                                    <a href="<?php echo esc_url( $permalink ); ?>" class="ssl-card-action-btn ssl-btn-replay">
                                        ▶️ <?php esc_html_e( 'Ver Resultados / Resumo', 'yetustream' ); ?>
                                    </a>
                                <?php else : ?>
                                    <a href="<?php echo esc_url( $permalink ); ?>" class="ssl-card-action-btn ssl-btn-details">
                                        📅 <?php esc_html_e( 'Detalhes & Lembrete', 'yetustream' ); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php
                    endwhile;
                    wp_reset_postdata();
                else :
                    ?>
                    <div class="ssl-empty-matches" style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #64748b; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1;">
                        <span style="font-size: 32px; display: block; margin-bottom: 8px;">⚽</span>
                        <strong><?php esc_html_e( 'Nenhuma partida encontrada.', 'yetustream' ); ?></strong>
                        <p style="margin: 4px 0 0; font-size: 13px;"><?php esc_html_e( 'Volte mais tarde para novas transmissões.', 'yetustream' ); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var tabBtns = document.querySelectorAll('.ssl-tab-btn');
            if (!tabBtns.length) return;

            tabBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    tabBtns.forEach(function(b) { b.classList.remove('active'); });
                    this.classList.add('active');

                    var filter = this.getAttribute('data-filter');
                    var cards = document.querySelectorAll('.ssl-match-card');

                    cards.forEach(function(card) {
                        if (filter === 'all' || card.getAttribute('data-status') === filter) {
                            card.style.display = 'flex';
                        } else {
                            card.style.display = 'none';
                        }
                    });
                });
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }

    /**
     * Renderiza Linha do Tempo / Acontecimentos do Jogo [yetustream_timeline]
     *
     * @param array|string $atts
     * @return string
     */
    public function render_timeline( $atts ): string {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'yetustream_timeline' );

        $post_id = (int) $atts['id'];
        if ( ! $post_id ) {
            $post_id = get_the_ID();
        }

        if ( ! $post_id || 'sport_event' !== get_post_type( $post_id ) ) {
            return '';
        }

        $this->enqueue_styles();

        $events_json = get_post_meta( $post_id, '_ssl_events_log', true ) ?: '[]';
        $events_list = json_decode( $events_json, true ) ?: array();
        $team_home   = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Casa', 'yetustream' );
        $team_away   = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Visitante', 'yetustream' );

        ob_start();
        ?>
        <div class="ssl-timeline-box" id="ssl-timeline-box-<?php echo esc_attr( $post_id ); ?>">
            <div class="ssl-timeline-header">
                <h4>⏱️ <?php esc_html_e( 'Linha do Tempo da Partida', 'yetustream' ); ?></h4>
                <span class="ssl-timeline-live-tag"><?php esc_html_e( 'Tempo Real', 'yetustream' ); ?></span>
            </div>

            <?php if ( empty( $events_list ) ) : ?>
                <p class="ssl-timeline-empty" style="text-align: center; color: #64748b; font-size: 13px; padding: 20px 0;">
                    <?php esc_html_e( 'Ainda sem acontecimentos registados na partida.', 'yetustream' ); ?>
                </p>
            <?php else : ?>
                <div class="ssl-timeline-items">
                    <?php
                    // Ordem cronológica invertida (mais recente primeiro)
                    $reversed_events = array_reverse( $events_list );
                    foreach ( $reversed_events as $ev ) :
                        $is_home   = ( ( $ev['team'] ?? '' ) === 'home' );
                        $team_name = $is_home ? $team_home : $team_away;
                        $ev_type   = $ev['type'] ?? 'goal';
                        $min       = $ev['minute'] ?? '0';
                        $player    = $ev['player'] ?? '';

                        $icon = '⚽';
                        $label = __( 'Golo', 'yetustream' );
                        if ( 'yellow_card' === $ev_type ) {
                            $icon  = '🟨';
                            $label = __( 'Cartão Amarelo', 'yetustream' );
                        } elseif ( 'red_card' === $ev_type ) {
                            $icon  = '🟥';
                            $label = __( 'Cartão Vermelho', 'yetustream' );
                        } elseif ( 'sub' === $ev_type ) {
                            $icon  = '🔄';
                            $label = __( 'Substituição', 'yetustream' );
                        }
                        ?>
                        <div class="ssl-timeline-item <?php echo $is_home ? 'ssl-side-home' : 'ssl-side-away'; ?>">
                            <span class="ssl-timeline-minute"><?php echo esc_html( $min . "'" ); ?></span>
                            <span class="ssl-timeline-icon"><?php echo esc_html( $icon ); ?></span>
                            <div class="ssl-timeline-details">
                                <strong class="ssl-timeline-team"><?php echo esc_html( $team_name ); ?></strong>
                                <span class="ssl-timeline-desc"><?php echo esc_html( $label . ( $player ? ': ' . $player : '' ) ); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Renderiza o Placar Isolado [yetustream_scoreboard] para Live Blogging & Widgets
     *
     * @param array|string $atts
     * @return string
     */
    public function render_standalone_scoreboard( $atts ): string {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'yetustream_scoreboard' );

        $post_id = (int) $atts['id'];
        if ( ! $post_id ) {
            $post_id = get_the_ID();
        }

        if ( ! $post_id || 'sport_event' !== get_post_type( $post_id ) ) {
            return '';
        }

        $this->enqueue_player_assets();

        $team_home    = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Casa', 'yetustream' );
        $team_away    = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Visitante', 'yetustream' );
        $home_logo    = get_post_meta( $post_id, '_ssl_team_home_logo', true );
        $away_logo    = get_post_meta( $post_id, '_ssl_team_away_logo', true );
        $score_home   = (int) get_post_meta( $post_id, '_ssl_score_home', true );
        $score_away   = (int) get_post_meta( $post_id, '_ssl_score_away', true );
        $period       = get_post_meta( $post_id, '_ssl_match_period', true ) ?: '1ª Parte';
        $event_status = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
        $score_url    = rest_url( 'yetustream/v1/score/' . $post_id );
        $is_live      = ( 'live' === $event_status );

        ob_start();
        ?>
        <div class="ssl-standalone-scoreboard" data-score-url="<?php echo esc_url( $score_url ); ?>" data-event-id="<?php echo esc_attr( $post_id ); ?>">
            <div class="ssl-board-top">
                <span class="ssl-live-indicator <?php echo $is_live ? 'is-live' : ''; ?>">
                    <span class="ssl-live-dot"></span>
                    <span class="ssl-live-text"><?php echo $is_live ? esc_html__( 'AO VIVO', 'yetustream' ) : ( 'ended' === $event_status ? esc_html__( 'TERMINADO', 'yetustream' ) : esc_html__( 'EM BREVE', 'yetustream' ) ); ?></span>
                </span>
                <span class="ssl-period-badge" id="ssl-period-<?php echo esc_attr( $post_id ); ?>"><?php echo esc_html( $period ); ?></span>
            </div>

            <div class="ssl-board-main">
                <div class="ssl-board-team">
                    <?php if ( ! empty( $home_logo ) ) : ?>
                        <img class="ssl-team-crest" src="<?php echo esc_url( $home_logo ); ?>" alt="<?php echo esc_attr( $team_home ); ?>" />
                    <?php endif; ?>
                    <strong><?php echo esc_html( $team_home ); ?></strong>
                </div>

                <div class="ssl-score-box">
                    <span class="ssl-score-num" id="ssl-score-home-<?php echo esc_attr( $post_id ); ?>"><?php echo esc_html( $score_home ); ?></span>
                    <span class="ssl-score-divider">-</span>
                    <span class="ssl-score-num" id="ssl-score-away-<?php echo esc_attr( $post_id ); ?>"><?php echo esc_html( $score_away ); ?></span>
                </div>

                <div class="ssl-board-team">
                    <strong><?php echo esc_html( $team_away ); ?></strong>
                    <?php if ( ! empty( $away_logo ) ) : ?>
                        <img class="ssl-team-crest" src="<?php echo esc_url( $away_logo ); ?>" alt="<?php echo esc_attr( $team_away ); ?>" />
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Enfileira estilos básicos
     */
    public function enqueue_styles(): void {
        $css_file = YETUSTREAM_DIR . 'assets/css/player.css';
        $ver_css  = file_exists( $css_file ) ? YETUSTREAM_VERSION . '.' . filemtime( $css_file ) : YETUSTREAM_VERSION;

        wp_enqueue_style(
            'ssl-player-css',
            YETUSTREAM_URL . 'assets/css/player.css',
            array(),
            $ver_css
        );

        $accent_color = get_option( 'yetustream_accent_color', '#0284c7' );
        if ( ! empty( $accent_color ) ) {
            $custom_css = ":root { --ssl-primary: " . esc_attr( $accent_color ) . "; --ssl-accent: " . esc_attr( $accent_color ) . "; }";
            wp_add_inline_style( 'ssl-player-css', $custom_css );
        }

        $style_file = YETUSTREAM_DIR . 'assets/css/style.css';
        $ver_style  = file_exists( $style_file ) ? YETUSTREAM_VERSION . '.' . filemtime( $style_file ) : YETUSTREAM_VERSION;

        wp_enqueue_style(
            'ssl-style-css',
            YETUSTREAM_URL . 'assets/css/style.css',
            array( 'ssl-player-css' ),
            $ver_style
        );
    }

    /**
     * Enfileira assets completos do Player e Hls.js
     */
    public function enqueue_player_assets(): void {
        $this->enqueue_styles();

        // Biblioteca HLS.js oficial via CDN
        wp_enqueue_script(
            'hls-js',
            'https://cdn.jsdelivr.net/npm/hls.js@1.5.8/dist/hls.min.js',
            array(),
            '1.5.8',
            true
        );

        // Script de Controlo do Player YetuStream com cache-busting dinâmico via filemtime
        $js_file = YETUSTREAM_DIR . 'assets/js/player.js';
        $ver_js  = file_exists( $js_file ) ? YETUSTREAM_VERSION . '.' . filemtime( $js_file ) : YETUSTREAM_VERSION;

        wp_enqueue_script(
            'ssl-player-js',
            YETUSTREAM_URL . 'assets/js/player.js',
            array( 'hls-js' ),
            $ver_js,
            true
        );
    }
}
