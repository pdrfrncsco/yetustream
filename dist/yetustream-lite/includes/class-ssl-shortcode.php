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

        // Escalações das Equipas (Starting XI & Bench)
        add_shortcode( 'yetustream_lineups', array( $this, 'render_lineups' ) );
        add_shortcode( 'yetustream_roster', array( $this, 'render_lineups' ) );

        // Estatísticas Comparativas da Partida
        add_shortcode( 'yetustream_stats', array( $this, 'render_stats' ) );
        add_shortcode( 'yetustream_statistics', array( $this, 'render_stats' ) );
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
            return '<div class="ssl-notice">' . esc_html__( 'Sport event not specified or invalid.', 'yetustream' ) . '</div>';
        }

        // Validação de Acesso / Paywall
        if ( ! ssl_user_can_watch_event( $post_id ) ) {
            $this->enqueue_styles();
            return ssl_render_paywall_card( $post_id );
        }

        // Enfileirar scripts e folhas de estilo
        $this->enqueue_player_assets();

        $team_home       = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home Team', 'yetustream' );
        $team_away       = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away Team', 'yetustream' );
        $team_home_short = get_post_meta( $post_id, '_ssl_team_home_short', true ) ?: '';
        $team_away_short = get_post_meta( $post_id, '_ssl_team_away_short', true ) ?: '';
        $team_home_short = function_exists( 'ssl_get_team_abbr' ) ? ssl_get_team_abbr( $team_home, $team_home_short ) : ( $team_home_short ?: strtoupper( mb_substr( preg_replace( '/[^A-Za-z0-9]/', '', $team_home ), 0, 3 ) ) );
        $team_away_short = function_exists( 'ssl_get_team_abbr' ) ? ssl_get_team_abbr( $team_away, $team_away_short ) : ( $team_away_short ?: strtoupper( mb_substr( preg_replace( '/[^A-Za-z0-9]/', '', $team_away ), 0, 3 ) ) );
        $team_home_logo  = get_post_meta( $post_id, '_ssl_team_home_logo', true ) ?: '';
        $team_away_logo  = get_post_meta( $post_id, '_ssl_team_away_logo', true ) ?: '';
        $score_home     = (int) get_post_meta( $post_id, '_ssl_score_home', true );
        $score_away     = (int) get_post_meta( $post_id, '_ssl_score_away', true );
        $match_period   = get_post_meta( $post_id, '_ssl_match_period', true ) ?: __( '1st Half', 'yetustream' );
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

        // 2. Spot de Vídeo Pré-Live do WordPress Media
        $prelive_video_url = get_post_meta( $post_id, '_ssl_prelive_video_url', true ) ?: '';
        $prelive_loop      = ( '0' !== get_post_meta( $post_id, '_ssl_prelive_loop', true ) );

        // 3. Marca d'Água da Emissora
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

        // Se for versão Lite: Força tema padrão Glassmorphism e desativa spots / marcas d'água / banners comerciais
        if ( ! $is_pro ) {
            $scoreboard_theme   = 'glassmorphism';
            $prelive_video_url  = '';
            $prelive_loop       = false;
            $watermark_url      = '';
            $watermark_link     = '';
            $sponsor_banner_url = '';
            $sponsor_link       = '';
            $sponsor_duration   = 0;
        }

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

        // Se for Pay-Per-View ou restrito a utilizadores autenticados, injeta o token criptográfico assinado para reprodução autorizada
        $access_type = get_post_meta( $post_id, '_ssl_access_type', true );
        if ( in_array( $access_type, array( 'ppv_woocommerce', 'logged_in' ), true ) ) {
            $token_data  = SSL_PPV::generate_playback_token( $post_id, get_current_user_id() );
            $stream_url .= '?' . $token_data['query_string'];
        }

        // Bypassa o redirect 302 do MediaMTX v1.18+ (cookieCheck=1), garantindo resposta instantânea 200 OK
        $stream_url = add_query_arg( 'cookieCheck', '1', $stream_url );

        // Suporte VoD: se a partida estiver terminada e houver gravação sob demanda configurada, substitui o stream ao vivo
        $vod_url = get_post_meta( $post_id, '_ssl_vod_replay_url', true );
        if ( ! empty( $vod_url ) && 'ended' === $event_status ) {
            $stream_url = $vod_url;
        }

        $is_live          = ( 'live' === $event_status );
        $has_vod          = ( 'ended' === $event_status && ! empty( $vod_url ) );
        $has_prelive_spot = ( 'scheduled' === $event_status && ! empty( $prelive_video_url ) );

        $wrapper_classes = array(
            'ssl-player-wrapper',
            'ssl-status-' . sanitize_html_class( $event_status ),
        );
        if ( $has_prelive_spot ) {
            $wrapper_classes[] = 'is-prelive';
        }

        ob_start();
        ?>
        <div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>" id="ssl-player-box-<?php echo esc_attr( $post_id ); ?>"
             data-event-id="<?php echo esc_attr( $post_id ); ?>"
             data-stream-url="<?php echo esc_url( $stream_url ); ?>"
             data-score-url="<?php echo esc_url( $score_url ); ?>"
             data-vod-url="<?php echo esc_url( $vod_url ); ?>"
             data-event-status="<?php echo esc_attr( $event_status ); ?>"
             data-prelive-url="<?php echo esc_url( $prelive_video_url ); ?>"
             data-prelive-loop="<?php echo esc_attr( $prelive_loop ? '1' : '0' ); ?>"
             data-sponsor-duration="<?php echo esc_attr( $sponsor_duration ); ?>">

            <div class="ssl-video-container" id="ssl-video-container-<?php echo esc_attr( $post_id ); ?>">
                
                <!-- MARCA D'ÁGUA DA EMISSORA (Posições Top-Left e Bottom-Right) -->
                <?php if ( ! empty( $watermark_url ) && 'top-right' !== $watermark_pos ) : ?>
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

                <!-- HUD SUPERIOR DIREITO (Spot Pré-Live + Marca d'Água Top-Right empilhados sem sobreposição) -->
                <div class="ssl-top-right-hud" id="ssl-top-right-hud-<?php echo esc_attr( $post_id ); ?>">
                    <div class="ssl-prelive-badge" id="ssl-prelive-badge-<?php echo esc_attr( $post_id ); ?>" style="<?php echo $has_prelive_spot ? 'display: inline-flex;' : 'display: none;'; ?>">
                        <span class="ssl-prelive-dot" aria-hidden="true"></span>
                        <span class="ssl-prelive-text"><?php esc_html_e( 'Spot • Coming Soon', 'yetustream' ); ?></span>
                    </div>

                    <?php if ( ! empty( $watermark_url ) && 'top-right' === $watermark_pos ) : ?>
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
                </div>

                <!-- SCOREBOARD OVERLAY FLUTUANTE CUSTOMIZÁVEL -->
                <div class="ssl-scoreboard-overlay ssl-theme-<?php echo esc_attr( $scoreboard_theme ); ?> ssl-pos-<?php echo esc_attr( $scoreboard_pos ); ?> ssl-size-<?php echo esc_attr( $scoreboard_size ); ?><?php echo ! $scoreboard_enabled ? ' is-hidden-default' : ''; ?>" id="ssl-scoreboard-<?php echo esc_attr( $post_id ); ?>">
                    <div class="ssl-scoreboard-inner">
                        
                        <!-- Crachá AO VIVO -->
                        <?php if ( $show_live_badge ) : ?>
                            <div class="ssl-live-indicator <?php echo $is_live ? 'is-live' : ''; ?>" id="ssl-badge-<?php echo esc_attr( $post_id ); ?>">
                                <span class="ssl-live-dot"></span>
                                <span class="ssl-live-text"><?php echo $is_live ? esc_html__( 'LIVE', 'yetustream' ) : ( 'ended' === $event_status ? esc_html__( 'ENDED', 'yetustream' ) : esc_html__( 'UPCOMING', 'yetustream' ) ); ?></span>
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

                <!-- BANNER DE PATROCINADOR RENTABILIZÁVEL -->
                <?php if ( ! empty( $sponsor_banner_url ) ) : ?>
                    <div class="ssl-sponsor-banner" id="ssl-sponsor-<?php echo esc_attr( $post_id ); ?>">
                        <div class="ssl-sponsor-inner">
                            <?php if ( ! empty( $sponsor_link ) ) : ?>
                                <a href="<?php echo esc_url( $sponsor_link ); ?>" target="_blank" rel="noopener">
                                    <img src="<?php echo esc_url( $sponsor_banner_url ); ?>" alt="<?php esc_attr_e( 'Official Sponsor', 'yetustream' ); ?>" />
                                </a>
                            <?php else : ?>
                                <img src="<?php echo esc_url( $sponsor_banner_url ); ?>" alt="<?php esc_attr_e( 'Official Sponsor', 'yetustream' ); ?>" />
                            <?php endif; ?>
                            <button type="button" class="ssl-sponsor-close-btn" id="ssl-sponsor-close-<?php echo esc_attr( $post_id ); ?>" aria-label="<?php esc_attr_e( 'Close Banner', 'yetustream' ); ?>">✕</button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Toast de Celebração de Golos / Eventos em Tempo Real -->
                <div class="ssl-goal-toast" id="ssl-goal-toast-<?php echo esc_attr( $post_id ); ?>" style="display: none;">
                    <div class="ssl-goal-toast-inner">
                        <span class="ssl-goal-toast-icon" id="ssl-goal-toast-icon-<?php echo esc_attr( $post_id ); ?>">⚽</span>
                        <div class="ssl-goal-toast-body">
                            <span class="ssl-goal-toast-tag" id="ssl-goal-toast-tag-<?php echo esc_attr( $post_id ); ?>"><?php esc_html_e( 'GOAL!', 'yetustream' ); ?></span>
                            <span class="ssl-goal-toast-desc" id="ssl-goal-toast-desc-<?php echo esc_attr( $post_id ); ?>"></span>
                        </div>
                    </div>
                </div>

                <!-- BARRA INFERIOR DE CONTROLES DO PLAYER (Posicionado acima dos controles nativos do vídeo) -->
                <div class="ssl-player-bottom-hud" id="ssl-bottom-hud-<?php echo esc_attr( $post_id ); ?>">
                    <div class="ssl-hud-left">
                        <!-- Botão de Desmutar (Unmute) -->
                        <button type="button" class="ssl-unmute-btn" id="ssl-unmute-<?php echo esc_attr( $post_id ); ?>" style="display: none;" aria-label="<?php esc_attr_e( 'Unmute', 'yetustream' ); ?>">
                            <span class="ssl-unmute-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                                    <line x1="23" y1="9" x2="17" y2="15"></line>
                                    <line x1="17" y1="9" x2="23" y2="15"></line>
                                </svg>
                            </span>
                            <span class="ssl-unmute-text"><?php esc_html_e( 'Unmute', 'yetustream' ); ?></span>
                        </button>

                        <!-- Botão "Ir para Direto" (Live Edge DVR Sync) -->
                        <button type="button" class="ssl-live-edge-btn" id="ssl-live-edge-<?php echo esc_attr( $post_id ); ?>" style="display: none;" title="<?php esc_attr_e( 'Back to live broadcast', 'yetustream' ); ?>">
                            <span class="ssl-live-edge-dot" aria-hidden="true"></span>
                            <span><?php esc_html_e( 'GO TO LIVE', 'yetustream' ); ?></span>
                        </button>
                    </div>

                    <!-- Controles Flutuantes da Transmissão -->
                    <div class="ssl-floating-controls" id="ssl-controls-<?php echo esc_attr( $post_id ); ?>">
                        <!-- Botão de Ligar / Desligar Placar no Ecrã (Viewer Toggle) -->
                        <?php if ( $allow_toggle ) : ?>
                            <button type="button" class="ssl-scoreboard-toggle-btn" id="ssl-toggle-board-<?php echo esc_attr( $post_id ); ?>" title="<?php esc_attr_e( 'Toggle Scoreboard on Screen (Shortcut: S)', 'yetustream' ); ?>" aria-label="<?php esc_attr_e( 'Toggle Scoreboard', 'yetustream' ); ?>" aria-pressed="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <path d="M7 10h2v4H7z"></path>
                                    <path d="M15 10h2v4h-2z"></path>
                                </svg>
                            </button>
                        <?php endif; ?>

                        <!-- Botão de Modo Cinema / Web Fullscreen (Proteção Anti-stripping iOS) -->
                        <button type="button" class="ssl-theatre-btn" id="ssl-theatre-<?php echo esc_attr( $post_id ); ?>" title="<?php esc_attr_e( 'Theater Mode (Shortcut: T)', 'yetustream' ); ?>" aria-label="<?php esc_attr_e( 'Theater Mode', 'yetustream' ); ?>" aria-pressed="false">
                            <span class="ssl-icon-cinema" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                    <path d="M7 9l-2 3 2 3"></path>
                                    <path d="M17 9l2 3-2 3"></path>
                                </svg>
                            </span>
                            <span class="ssl-icon-close" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                            </span>
                        </button>

                        <!-- Botão Picture-in-Picture (PiP — Desktop) -->
                        <button type="button" class="ssl-pip-btn" id="ssl-pip-<?php echo esc_attr( $post_id ); ?>" title="<?php esc_attr_e( 'Picture-in-Picture (Shortcut: P)', 'yetustream' ); ?>" aria-label="<?php esc_attr_e( 'Picture-in-Picture', 'yetustream' ); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                <rect x="12" y="11" width="8" height="6" rx="1" fill="currentColor" fill-opacity="0.35"></rect>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Ecrã de Espera Desportivo Profissional (Aguardando Sinal ou Queda de Transmissão) -->
                <div class="ssl-waiting-overlay" id="ssl-waiting-<?php echo esc_attr( $post_id ); ?>" style="<?php echo ( $is_live || $has_prelive_spot || $has_vod ) ? 'display: none;' : 'display: flex;'; ?>">
                    <div class="ssl-waiting-card">
                        
                        <!-- Badge de Estado Amigável -->
                        <div class="ssl-waiting-badge-wrap">
                            <span class="ssl-waiting-badge <?php echo 'ended' === $event_status ? 'ssl-badge-ended' : ( 'live' === $event_status ? 'ssl-badge-live' : 'ssl-badge-scheduled' ); ?>" id="ssl-waiting-badge-<?php echo esc_attr( $post_id ); ?>">
                                <span class="ssl-waiting-dot"></span>
                                <span class="ssl-waiting-badge-text" id="ssl-waiting-badge-text-<?php echo esc_attr( $post_id ); ?>">
                                    <?php
                                    if ( 'ended' === $event_status ) {
                                        esc_html_e( 'Broadcast Ended', 'yetustream' );
                                    } elseif ( 'live' === $event_status ) {
                                        esc_html_e( 'Signal Interrupted', 'yetustream' );
                                    } else {
                                        esc_html_e( 'Broadcast Starting Soon', 'yetustream' );
                                    }
                                    ?>
                                </span>
                            </span>
                        </div>

                        <!-- Animação de Ondas de Sinal de Transmissão -->
                        <div class="ssl-waiting-icon-wrap" aria-hidden="true">
                            <div class="ssl-broadcast-waves">
                                <span class="ssl-wave-ring r1"></span>
                                <span class="ssl-wave-ring r2"></span>
                                <div class="ssl-broadcast-center-icon">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"></path>
                                        <path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"></path>
                                        <circle cx="12" cy="12" r="2"></circle>
                                        <path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"></path>
                                        <path d="M19.1 4.9C23 8.8 23 15.2 19.1 19.1"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Confronto das Equipas (Apenas Emblemas ou Sigla/Short Name se não existir emblema) -->
                        <div class="ssl-waiting-matchup">
                            <div class="ssl-waiting-team is-home">
                                <?php if ( ! empty( $team_home_logo ) ) : ?>
                                    <img class="ssl-waiting-crest" src="<?php echo esc_url( $team_home_logo ); ?>" alt="<?php echo esc_attr( $team_home ); ?>" />
                                <?php else : ?>
                                    <span class="ssl-waiting-shortname"><?php echo esc_html( $team_home_short ); ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="ssl-waiting-vs">VS</span>
                            <div class="ssl-waiting-team is-away">
                                <?php if ( ! empty( $team_away_logo ) ) : ?>
                                    <img class="ssl-waiting-crest" src="<?php echo esc_url( $team_away_logo ); ?>" alt="<?php echo esc_attr( $team_away ); ?>" />
                                <?php else : ?>
                                    <span class="ssl-waiting-shortname"><?php echo esc_html( $team_away_short ); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Mensagem Amigável Principal Simplificada -->
                        <p class="ssl-waiting-desc" id="ssl-waiting-msg-<?php echo esc_attr( $post_id ); ?>">
                            <?php
                            if ( 'ended' === $event_status ) {
                                esc_html_e( 'Broadcast ended.', 'yetustream' );
                            } elseif ( 'live' === $event_status ) {
                                esc_html_e( 'Restoring live broadcast signal...', 'yetustream' );
                            } else {
                                esc_html_e( 'Broadcast starting soon...', 'yetustream' );
                            }
                            ?>
                        </p>

                        <!-- Dica Tranquilizadora (Oculta para interface limpa e minimalista) -->
                        <p class="ssl-waiting-hint" id="ssl-waiting-hint-<?php echo esc_attr( $post_id ); ?>" style="display: none;">
                            💡 <?php esc_html_e( 'No need to refresh the page — playback will resume automatically.', 'yetustream' ); ?>
                        </p>

                        <!-- Ações e Indicador de Reconexão -->
                        <div class="ssl-waiting-actions" id="ssl-waiting-actions-<?php echo esc_attr( $post_id ); ?>">
                            <?php if ( 'ended' !== $event_status ) : ?>
                                <span class="ssl-reconnect-notice" id="ssl-reconnect-notice-<?php echo esc_attr( $post_id ); ?>">
                                    <span class="ssl-reconnect-dot"></span>
                                    <span class="ssl-reconnect-text" id="ssl-reconnect-text-<?php echo esc_attr( $post_id ); ?>"><?php esc_html_e( 'Auto-reconnecting live stream...', 'yetustream' ); ?></span>
                                </span>
                                <button type="button" class="ssl-retry-btn" id="ssl-retry-btn-<?php echo esc_attr( $post_id ); ?>" title="<?php esc_attr_e( 'Retry now', 'yetustream' ); ?>">
                                    <span class="ssl-retry-icon">⚡</span>
                                    <span><?php esc_html_e( 'Retry Now', 'yetustream' ); ?></span>
                                </button>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>

                <!-- Indicador de Carregamento / Buffering (Ativo apenas em stalls de rede durante reprodução) -->
                <div class="ssl-buffering-spinner" id="ssl-buffering-<?php echo esc_attr( $post_id ); ?>" aria-hidden="true">
                    <span class="ssl-spinner-ring"></span>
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
                <?php
                $upgrade_url = current_user_can( 'manage_options' )
                    ? admin_url( 'edit.php?post_type=sport_event&page=yetustream-upgrade' )
                    : 'https://yetustream.bolayetu.com';
                ?>
                <div class="ssl-lite-branding">
                    <span class="ssl-lite-tag">⚡ <?php esc_html_e( 'Live sports streaming via', 'yetustream' ); ?> <strong>YetuStream Lite</strong></span>
                    <span class="ssl-lite-sep">•</span>
                    <a href="<?php echo esc_url( $upgrade_url ); ?>" class="ssl-pro-link" target="_blank" rel="noopener">
                        <?php esc_html_e( 'Upgrade to PRO ➔', 'yetustream' ); ?>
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
            'limit'       => 24,
            'columns'     => 3,     // 1, 2, 3, 4
            'show_tabs'   => 'true',
            'group_by'    => 'day', // day, none
        ), $atts, 'yetustream_matches' );

        $this->enqueue_styles();

        // ── 1. Build meta_query filters ──
        $meta_query = array( 'relation' => 'AND' );

        $requested_status = sanitize_text_field( $atts['status'] );

        if ( ! empty( $requested_status ) && 'all' !== $requested_status ) {
            $meta_query[] = array(
                'key'     => '_ssl_event_status',
                'value'   => $requested_status,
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

        // ── 2. Professional Sort: LIVE first → Scheduled ASC (earliest game first) → Ended DESC (most recent first) ──
        //    We fetch all posts and sort in PHP for a truly professional tri-state ordering.
        $args = array(
            'post_type'      => 'sport_event',
            'post_status'    => 'publish',
            'posts_per_page' => (int) $atts['limit'],
            'meta_query'     => $meta_query,
        );

        // If requesting a single status, optimise with direct DB ordering
        if ( 'all' !== $requested_status && ! empty( $requested_status ) ) {
            $args['meta_key'] = '_ssl_match_date';
            $args['orderby']  = 'meta_value';
            $args['order']    = ( 'ended' === $requested_status ) ? 'DESC' : 'ASC';
        } else {
            // For "all", fetch liberally and sort in PHP
            $args['posts_per_page'] = max( (int) $atts['limit'], 50 );
        }

        $query = new WP_Query( $args );
        $posts = $query->posts;

        // ── 3. PHP-side professional sort ──
        $status_priority = array( 'live' => 0, 'scheduled' => 1, 'ended' => 2 );
        $now_ts = current_time( 'timestamp' );

        usort( $posts, function( $a, $b ) use ( $status_priority, $now_ts ) {
            $sa = get_post_meta( $a->ID, '_ssl_event_status', true ) ?: 'scheduled';
            $sb = get_post_meta( $b->ID, '_ssl_event_status', true ) ?: 'scheduled';
            $pa = $status_priority[ $sa ] ?? 1;
            $pb = $status_priority[ $sb ] ?? 1;

            // Different status groups: LIVE first, then Scheduled, then Ended
            if ( $pa !== $pb ) {
                return $pa - $pb;
            }

            $da = strtotime( get_post_meta( $a->ID, '_ssl_match_date', true ) ?: '2000-01-01' );
            $db = strtotime( get_post_meta( $b->ID, '_ssl_match_date', true ) ?: '2000-01-01' );

            if ( 'ended' === $sa ) {
                // Ended: most recent first (DESC)
                return $db - $da;
            }
            // Live & Scheduled: earliest first (ASC) — first game of the day comes first
            return $da - $db;
        });

        // Trim to requested limit
        $posts = array_slice( $posts, 0, (int) $atts['limit'] );

        $show_tabs = filter_var( $atts['show_tabs'], FILTER_VALIDATE_BOOLEAN );
        $group_by  = sanitize_key( $atts['group_by'] );
        $cols      = max( 1, min( 4, (int) $atts['columns'] ) );

        // ── 4. Count statuses for tab badges ──
        $counts = array( 'live' => 0, 'scheduled' => 0, 'ended' => 0 );
        foreach ( $posts as $p ) {
            $st = get_post_meta( $p->ID, '_ssl_event_status', true ) ?: 'scheduled';
            if ( isset( $counts[ $st ] ) ) {
                $counts[ $st ]++;
            }
        }

        // Unique ID for multi-instance support
        $instance_id = 'ssl-mg-' . wp_unique_id();

        ob_start();
        ?>
        <div class="ssl-matches-container" id="<?php echo esc_attr( $instance_id ); ?>">
            <?php if ( $show_tabs ) : ?>
                <div class="ssl-tabs-nav">
                    <button type="button" class="ssl-tab-btn active" data-filter="all" data-instance="<?php echo esc_attr( $instance_id ); ?>">
                        <?php esc_html_e( 'All Matches', 'yetustream' ); ?>
                        <span class="ssl-tab-count"><?php echo esc_html( count( $posts ) ); ?></span>
                    </button>
                    <button type="button" class="ssl-tab-btn" data-filter="live" data-instance="<?php echo esc_attr( $instance_id ); ?>">
                        <span class="ssl-tab-dot red"></span> <?php esc_html_e( 'Live', 'yetustream' ); ?>
                        <?php if ( $counts['live'] > 0 ) : ?>
                            <span class="ssl-tab-count ssl-tab-count-live"><?php echo esc_html( $counts['live'] ); ?></span>
                        <?php endif; ?>
                    </button>
                    <button type="button" class="ssl-tab-btn" data-filter="scheduled" data-instance="<?php echo esc_attr( $instance_id ); ?>">
                        📅 <?php esc_html_e( 'Upcoming', 'yetustream' ); ?>
                        <?php if ( $counts['scheduled'] > 0 ) : ?>
                            <span class="ssl-tab-count"><?php echo esc_html( $counts['scheduled'] ); ?></span>
                        <?php endif; ?>
                    </button>
                    <button type="button" class="ssl-tab-btn" data-filter="ended" data-instance="<?php echo esc_attr( $instance_id ); ?>">
                        🏁 <?php esc_html_e( 'Results', 'yetustream' ); ?>
                        <?php if ( $counts['ended'] > 0 ) : ?>
                            <span class="ssl-tab-count"><?php echo esc_html( $counts['ended'] ); ?></span>
                        <?php endif; ?>
                    </button>
                </div>
            <?php endif; ?>

            <?php if ( ! empty( $posts ) ) : ?>
                <?php
                $current_day_label = '';
                $today_date  = wp_date( 'Y-m-d' );
                $tmrw_date   = wp_date( 'Y-m-d', strtotime( '+1 day' ) );
                $yest_date   = wp_date( 'Y-m-d', strtotime( '-1 day' ) );

                foreach ( $posts as $p ) :
                    setup_postdata( $p );
                    $match_id    = $p->ID;
                    $home_name   = get_post_meta( $match_id, '_ssl_team_home', true ) ?: __( 'Home Team', 'yetustream' );
                    $away_name   = get_post_meta( $match_id, '_ssl_team_away', true ) ?: __( 'Away Team', 'yetustream' );
                    $home_logo   = get_post_meta( $match_id, '_ssl_team_home_logo', true );
                    $away_logo   = get_post_meta( $match_id, '_ssl_team_away_logo', true );
                    $score_home  = (int) get_post_meta( $match_id, '_ssl_score_home', true );
                    $score_away  = (int) get_post_meta( $match_id, '_ssl_score_away', true );
                    $period      = get_post_meta( $match_id, '_ssl_match_period', true ) ?: __( '1st Half', 'yetustream' );
                    $status      = get_post_meta( $match_id, '_ssl_event_status', true ) ?: 'scheduled';
                    $match_date  = get_post_meta( $match_id, '_ssl_match_date', true );
                    $competition = get_post_meta( $match_id, '_ssl_competition', true );
                    $sport       = get_post_meta( $match_id, '_ssl_sport_type', true ) ?: 'football';
                    $access_type = get_post_meta( $match_id, '_ssl_access_type', true ) ?: 'public';
                    $permalink   = get_permalink( $match_id );

                    // ── Day header (grouping by day) ──
                    if ( 'day' === $group_by && ! empty( $match_date ) ) {
                        $this_day = wp_date( 'Y-m-d', strtotime( $match_date ) );
                        if ( $this_day !== $current_day_label ) {
                            // Close previous grid if not the first group
                            if ( '' !== $current_day_label ) {
                                echo '</div>'; // close ssl-matches-grid
                            }

                            $current_day_label = $this_day;

                            // Human-friendly day label
                            if ( $this_day === $today_date ) {
                                $day_label = '📅 ' . __( 'Today', 'yetustream' ) . ' — ' . wp_date( 'l, d F', strtotime( $match_date ) );
                            } elseif ( $this_day === $tmrw_date ) {
                                $day_label = '📅 ' . __( 'Tomorrow', 'yetustream' ) . ' — ' . wp_date( 'l, d F', strtotime( $match_date ) );
                            } elseif ( $this_day === $yest_date ) {
                                $day_label = '📅 ' . __( 'Yesterday', 'yetustream' ) . ' — ' . wp_date( 'l, d F', strtotime( $match_date ) );
                            } else {
                                $day_label = '📅 ' . wp_date( 'l, d F Y', strtotime( $match_date ) );
                            }
                            ?>
                            <div class="ssl-day-header" data-day="<?php echo esc_attr( $this_day ); ?>">
                                <span class="ssl-day-label"><?php echo esc_html( $day_label ); ?></span>
                            </div>
                            <div class="ssl-matches-grid ssl-cols-<?php echo esc_attr( $cols ); ?>">
                            <?php
                        }
                    } elseif ( '' === $current_day_label ) {
                        // First card without day grouping — open the grid
                        $current_day_label = '__no_group__';
                        ?>
                        <div class="ssl-matches-grid ssl-cols-<?php echo esc_attr( $cols ); ?>">
                        <?php
                    }

                    $sport_icons = array(
                        'football'   => '⚽',
                        'basketball' => '🏀',
                        'futsal'     => '⚽',
                        'handball'   => '🤾',
                        'volleyball' => '🏐',
                    );
                    $sport_icon = $sport_icons[ $sport ] ?? '🏆';
                    ?>
                    <div class="ssl-match-card" data-status="<?php echo esc_attr( $status ); ?>" data-match-date="<?php echo esc_attr( $match_date ); ?>">
                        <div class="ssl-card-header">
                            <span class="ssl-card-comp">
                                <?php echo esc_html( $sport_icon . ' ' . ( $competition ?: __( 'Official Match', 'yetustream' ) ) ); ?>
                            </span>
                            <?php if ( 'live' === $status ) : ?>
                                <span class="ssl-badge-live">
                                    <span class="ssl-live-dot"></span> <?php esc_html_e( 'LIVE', 'yetustream' ); ?>
                                </span>
                            <?php elseif ( 'ended' === $status ) : ?>
                                <span class="ssl-badge-ended"><?php esc_html_e( 'ENDED', 'yetustream' ); ?></span>
                            <?php else : ?>
                                <span class="ssl-badge-scheduled">
                                    <?php echo ! empty( $match_date ) ? esc_html( date_i18n( 'd M • H:i', strtotime( $match_date ) ) ) : esc_html__( 'UPCOMING', 'yetustream' ); ?>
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
                                    🎟️ <?php esc_html_e( 'Buy PPV Ticket', 'yetustream' ); ?>
                                </a>
                            <?php elseif ( 'live' === $status ) : ?>
                                <a href="<?php echo esc_url( $permalink ); ?>" class="ssl-card-action-btn ssl-btn-live">
                                    🔴 <?php esc_html_e( 'Watch Live', 'yetustream' ); ?>
                                </a>
                            <?php elseif ( 'ended' === $status ) : ?>
                                <a href="<?php echo esc_url( $permalink ); ?>" class="ssl-card-action-btn ssl-btn-replay">
                                    ▶️ <?php esc_html_e( 'View Results / Replay', 'yetustream' ); ?>
                                </a>
                            <?php else : ?>
                                <a href="<?php echo esc_url( $permalink ); ?>" class="ssl-card-action-btn ssl-btn-details">
                                    📅 <?php esc_html_e( 'Details & Reminder', 'yetustream' ); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php
                endforeach;
                wp_reset_postdata();

                // Close the last grid
                if ( '' !== $current_day_label ) {
                    echo '</div>'; // close ssl-matches-grid
                }
                ?>
            <?php else : ?>
                <div class="ssl-matches-grid ssl-cols-<?php echo esc_attr( $cols ); ?>">
                    <div class="ssl-empty-matches" style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #64748b; background: #f8fafc; border-radius: 12px; border: 1px dashed #cbd5e1;">
                        <span style="font-size: 32px; display: block; margin-bottom: 8px;">⚽</span>
                        <strong><?php esc_html_e( 'No matches found.', 'yetustream' ); ?></strong>
                        <p style="margin: 4px 0 0; font-size: 13px;"><?php esc_html_e( 'Please check back later for new broadcasts.', 'yetustream' ); ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var container = document.getElementById('<?php echo esc_js( $instance_id ); ?>');
            if (!container) return;

            var tabBtns = container.querySelectorAll('.ssl-tab-btn');
            if (!tabBtns.length) return;

            tabBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    tabBtns.forEach(function(b) { b.classList.remove('active'); });
                    this.classList.add('active');

                    var filter   = this.getAttribute('data-filter');
                    var cards    = container.querySelectorAll('.ssl-match-card');
                    var dayHeads = container.querySelectorAll('.ssl-day-header');

                    // Track visible days for day-header toggle
                    var visibleDays = {};

                    cards.forEach(function(card) {
                        var show = (filter === 'all' || card.getAttribute('data-status') === filter);
                        card.style.display = show ? 'flex' : 'none';
                        if (show) {
                            var md = card.getAttribute('data-match-date') || '';
                            if (md) visibleDays[md.substring(0, 10)] = true;
                        }
                    });

                    // Show/hide day headers based on visible cards
                    dayHeads.forEach(function(dh) {
                        var dayKey = dh.getAttribute('data-day');
                        if (filter === 'all' || visibleDays[dayKey]) {
                            dh.style.display = '';
                        } else {
                            dh.style.display = 'none';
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
        $this->enqueue_player_assets();

        $events_json = get_post_meta( $post_id, '_ssl_events_log', true ) ?: '[]';
        $events_list = json_decode( $events_json, true ) ?: array();
        $team_home   = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home', 'yetustream' );
        $team_away   = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away', 'yetustream' );
        $sport_type  = get_post_meta( $post_id, '_ssl_sport_type', true ) ?: 'football';
        $sport_cfg   = class_exists( 'SSL_Operator' ) ? SSL_Operator::get_sport_config( $sport_type ) : array();

        $score_url   = rest_url( 'yetustream/v1/score/' . $post_id );

        ob_start();
        ?>
        <div class="ssl-timeline-box" 
             id="ssl-timeline-box-<?php echo esc_attr( $post_id ); ?>"
             data-event-id="<?php echo esc_attr( $post_id ); ?>"
             data-score-url="<?php echo esc_url( $score_url ); ?>"
             data-sport-type="<?php echo esc_attr( $sport_type ); ?>"
             data-team-home="<?php echo esc_attr( $team_home ); ?>"
             data-team-away="<?php echo esc_attr( $team_away ); ?>">
            <div class="ssl-timeline-header">
                <h4>⏱️ <?php esc_html_e( 'Match Events Timeline', 'yetustream' ); ?></h4>
                <span class="ssl-timeline-live-tag"><?php esc_html_e( 'Real-Time', 'yetustream' ); ?></span>
            </div>

            <p class="ssl-timeline-empty" style="<?php echo empty( $events_list ) ? '' : 'display:none;'; ?> text-align: center; color: #64748b; font-size: 13px; padding: 20px 0;">
                <?php esc_html_e( 'No match events recorded yet.', 'yetustream' ); ?>
            </p>

            <div class="ssl-timeline-items" style="<?php echo empty( $events_list ) ? 'display:none;' : ''; ?>">
                <?php
                if ( ! empty( $events_list ) ) {
                    // Ordem cronológica invertida (mais recente primeiro)
                    $reversed_events = array_reverse( $events_list );
                    foreach ( $reversed_events as $ev ) :
                        $is_home   = ( ( $ev['team'] ?? '' ) === 'home' );
                        $team_name = $is_home ? $team_home : $team_away;
                        $ev_type   = $ev['type'] ?? 'goal';
                        $min       = $ev['minute'] ?? '0';
                        $player    = $ev['player'] ?? '';
                        $extra     = $ev['extra_info'] ?? '';

                        $ev_info   = $sport_cfg['event_types'][ $ev_type ] ?? null;
                        $icon      = ( 'vod_ready' === $ev_type ) ? '🎬' : ( $ev_info['emoji'] ?? '⚡' );
                        $label     = ( 'vod_ready' === $ev_type ) ? __( 'Full HD Replay Available', 'yetustream' ) : ( $ev_info['label'] ?? ucfirst( str_replace( '_', ' ', $ev_type ) ) );
                        ?>
                        <div class="ssl-timeline-item <?php echo $is_home ? 'ssl-side-home' : 'ssl-side-away'; ?>" data-event-id="<?php echo esc_attr( $ev['id'] ?? '' ); ?>">
                            <span class="ssl-timeline-minute"><?php echo esc_html( $min . "'" ); ?></span>
                            <span class="ssl-timeline-icon"><?php echo esc_html( $icon ); ?></span>
                            <div class="ssl-timeline-details">
                                <strong class="ssl-timeline-team"><?php echo esc_html( $team_name ); ?></strong>
                                <span class="ssl-timeline-desc">
                                    <?php echo esc_html( $label . ( $player ? ': ' . $player : '' ) ); ?>
                                    <?php if ( ! empty( $extra ) ) : ?>
                                        <small>(<?php echo esc_html( $extra ); ?>)</small>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach;
                }
                ?>
            </div>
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

        $team_home    = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home', 'yetustream' );
        $team_away    = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away', 'yetustream' );
        $home_logo    = get_post_meta( $post_id, '_ssl_team_home_logo', true );
        $away_logo    = get_post_meta( $post_id, '_ssl_team_away_logo', true );
        $score_home   = (int) get_post_meta( $post_id, '_ssl_score_home', true );
        $score_away   = (int) get_post_meta( $post_id, '_ssl_score_away', true );
        $period       = get_post_meta( $post_id, '_ssl_match_period', true ) ?: __( '1st Half', 'yetustream' );
        $event_status = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
        $score_url    = rest_url( 'yetustream/v1/score/' . $post_id );
        $is_live      = ( 'live' === $event_status );

        ob_start();
        ?>
        <div class="ssl-standalone-scoreboard" data-score-url="<?php echo esc_url( $score_url ); ?>" data-event-id="<?php echo esc_attr( $post_id ); ?>">
            <div class="ssl-board-top">
                <span class="ssl-live-indicator <?php echo $is_live ? 'is-live' : ''; ?>">
                    <span class="ssl-live-dot"></span>
                    <span class="ssl-live-text"><?php echo $is_live ? esc_html__( 'LIVE', 'yetustream' ) : ( 'ended' === $event_status ? esc_html__( 'ENDED', 'yetustream' ) : esc_html__( 'UPCOMING', 'yetustream' ) ); ?></span>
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

        wp_localize_script(
            'ssl-player-js',
            'YetuStreamPlayerI18n',
            array(
                'live'                 => __( 'LIVE', 'yetustream' ),
                'ended'                => __( 'ENDED', 'yetustream' ),
                'upcoming'             => __( 'UPCOMING', 'yetustream' ),
                'unmute'               => __( 'Unmute', 'yetustream' ),
                'home'                 => __( 'Home', 'yetustream' ),
                'away'                 => __( 'Away', 'yetustream' ),
                'broadcastEnded'       => __( 'Broadcast ended.', 'yetustream' ),
                'waitingLiveSignal'    => __( 'Broadcast starting soon...', 'yetustream' ),
                'waitingEncoderSignal' => __( 'Restoring live broadcast signal...', 'yetustream' ),
                'interruptedBadge'     => __( 'Signal Interrupted', 'yetustream' ),
                'upcomingBadge'        => __( 'Broadcast Starting Soon', 'yetustream' ),
                'endedBadge'           => __( 'Broadcast Ended', 'yetustream' ),
                'reconnecting'         => __( 'Auto-reconnecting live stream...', 'yetustream' ),
                'reconnectNotice'      => '',
                'waitingSignalNotice'  => __( 'Waiting for live signal...', 'yetustream' ),
                'retryNow'             => __( 'Retry Now', 'yetustream' ),
                'checkingSignal'       => __( 'Checking signal...', 'yetustream' ),
                'goalToast'            => __( 'GOAL!', 'yetustream' ),
                'yellowCardToast'      => __( 'YELLOW CARD', 'yetustream' ),
                'redCardToast'         => __( 'RED CARD', 'yetustream' ),
                'subToast'             => __( 'SUBSTITUTION', 'yetustream' ),
                'eventLabels'          => array(
                    'goal'             => __( 'Goal', 'yetustream' ),
                    'yellow_card'      => __( 'Yellow Card', 'yetustream' ),
                    'red_card'         => __( 'Red Card', 'yetustream' ),
                    'sub'              => __( 'Substitution', 'yetustream' ),
                    'penalty_miss'     => __( 'Penalty Missed', 'yetustream' ),
                    'var_decision'     => __( 'VAR Decision', 'yetustream' ),
                    'foul_accumulated' => __( 'Accumulated Foul', 'yetustream' ),
                    'penalty_6m'       => __( '6m/10m Penalty', 'yetustream' ),
                    'timeout'          => __( 'Timeout', 'yetustream' ),
                    '2pt'              => __( '2 Points', 'yetustream' ),
                    '3pt'              => __( '3 Points', 'yetustream' ),
                    'free_throw'       => __( 'Free Throw (+1)', 'yetustream' ),
                    'foul'             => __( 'Personal Foul', 'yetustream' ),
                    'foul_tech'        => __( 'Technical Foul', 'yetustream' ),
                    'block'            => __( 'Block', 'yetustream' ),
                    '7m_penalty'       => __( '7m Penalty Throw', 'yetustream' ),
                    '7m_miss'          => __( '7m Missed', 'yetustream' ),
                    '2min_suspension'  => __( '2-Minute Suspension', 'yetustream' ),
                    'blue_card'        => __( 'Blue Card (Report)', 'yetustream' ),
                    'point'            => __( 'Point', 'yetustream' ),
                    'ace'              => __( 'Service Ace', 'yetustream' ),
                    'attack_error'     => __( 'Attack Error / Out', 'yetustream' ),
                    'set_won'          => __( 'Set Won', 'yetustream' ),
                    'challenge'        => __( 'Video Challenge', 'yetustream' ),
                    'vod_ready'        => __( 'Full HD Replay Available', 'yetustream' ),
                ),
            )
        );
    }

    /**
     * Renderiza as Escalações das Equipas [yetustream_lineups id="123"]
     *
     * @param array|string $atts
     * @return string
     */
    public function render_lineups( $atts ): string {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'yetustream_lineups' );

        $post_id = (int) $atts['id'];
        if ( ! $post_id ) {
            $post_id = get_the_ID();
        }

        if ( ! $post_id || 'sport_event' !== get_post_type( $post_id ) ) {
            return '';
        }

        $team_home      = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home', 'yetustream' );
        $team_away      = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away', 'yetustream' );
        $team_home_logo = get_post_meta( $post_id, '_ssl_team_home_logo', true );
        $team_away_logo = get_post_meta( $post_id, '_ssl_team_away_logo', true );
        $lineups_home   = get_post_meta( $post_id, '_ssl_lineups_home', true );
        $lineups_away   = get_post_meta( $post_id, '_ssl_lineups_away', true );

        $home_players = ! empty( $lineups_home ) ? array_filter( array_map( 'trim', explode( "\n", $lineups_home ) ) ) : array();
        $away_players = ! empty( $lineups_away ) ? array_filter( array_map( 'trim', explode( "\n", $lineups_away ) ) ) : array();

        if ( empty( $home_players ) && empty( $away_players ) ) {
            return '<div class="ssl-lineups-empty" style="text-align: center; color: #94a3b8; font-size: 13px; padding: 24px; background: rgba(15,23,42,0.6); border-radius: 8px;">' . esc_html__( 'Escalações oficiais ainda não disponíveis para esta partida.', 'yetustream' ) . '</div>';
        }

        ob_start();
        ?>
        <div class="ssl-lineups-wrapper" style="background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 20px; color: #f8fafc; margin-top: 20px;">
            <div style="text-align: center; margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 12px;">
                <h4 style="margin: 0; font-size: 16px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #38bdf8;">
                    📋 <?php esc_html_e( 'Escalações Oficiais & Convocados', 'yetustream' ); ?>
                </h4>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                <!-- Equipa Casa -->
                <div class="ssl-lineup-col">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 14px; padding-bottom: 8px; border-bottom: 2px solid #0284c7;">
                        <?php if ( ! empty( $team_home_logo ) ) : ?>
                            <img src="<?php echo esc_url( $team_home_logo ); ?>" alt="" style="width: 26px; height: 26px; object-fit: contain;">
                        <?php endif; ?>
                        <strong style="font-size: 14px; text-transform: uppercase; color: #fff;"><?php echo esc_html( $team_home ); ?></strong>
                    </div>
                    <ul style="list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ( $home_players as $player ) : ?>
                            <li style="display: flex; align-items: center; gap: 8px; font-size: 13px; background: rgba(30, 41, 59, 0.5); padding: 8px 12px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.05);">
                                <span style="color: #38bdf8; font-weight: 800;">👤</span>
                                <span><?php echo esc_html( $player ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Equipa Fora -->
                <div class="ssl-lineup-col">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 14px; padding-bottom: 8px; border-bottom: 2px solid #10b981;">
                        <?php if ( ! empty( $team_away_logo ) ) : ?>
                            <img src="<?php echo esc_url( $team_away_logo ); ?>" alt="" style="width: 26px; height: 26px; object-fit: contain;">
                        <?php endif; ?>
                        <strong style="font-size: 14px; text-transform: uppercase; color: #fff;"><?php echo esc_html( $team_away ); ?></strong>
                    </div>
                    <ul style="list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px;">
                        <?php foreach ( $away_players as $player ) : ?>
                            <li style="display: flex; align-items: center; gap: 8px; font-size: 13px; background: rgba(30, 41, 59, 0.5); padding: 8px 12px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.05);">
                                <span style="color: #10b981; font-weight: 800;">👤</span>
                                <span><?php echo esc_html( $player ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Renderiza Estatísticas Comparativas da Partida [yetustream_stats id="123"]
     *
     * @param array|string $atts
     * @return string
     */
    public function render_stats( $atts ): string {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'yetustream_stats' );

        $post_id = (int) $atts['id'];
        if ( ! $post_id ) {
            $post_id = get_the_ID();
        }

        if ( ! $post_id || 'sport_event' !== get_post_type( $post_id ) ) {
            return '';
        }

        $team_home   = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home', 'yetustream' );
        $team_away   = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away', 'yetustream' );
        $stats_raw   = get_post_meta( $post_id, '_ssl_match_stats', true ) ?: '{}';
        $stats       = json_decode( $stats_raw, true ) ?: array();

        $defaults = array(
            'possession_home'      => 50,
            'possession_away'      => 50,
            'shots_home'           => 0,
            'shots_away'           => 0,
            'shots_on_target_home' => 0,
            'shots_on_target_away' => 0,
            'corners_home'         => 0,
            'corners_away'         => 0,
            'fouls_home'           => 0,
            'fouls_away'           => 0,
        );
        $s = wp_parse_args( $stats, $defaults );

        $items = array(
            array( 'label' => __( 'Posse de Bola', 'yetustream' ), 'home' => $s['possession_home'] . '%', 'away' => $s['possession_away'] . '%', 'bar_home' => $s['possession_home'], 'bar_away' => $s['possession_away'] ),
            array( 'label' => __( 'Total de Remates', 'yetustream' ), 'home' => $s['shots_home'], 'away' => $s['shots_away'], 'bar_home' => $s['shots_home'], 'bar_away' => $s['shots_away'] ),
            array( 'label' => __( 'Remates à Baliza', 'yetustream' ), 'home' => $s['shots_on_target_home'], 'away' => $s['shots_on_target_away'], 'bar_home' => $s['shots_on_target_home'], 'bar_away' => $s['shots_on_target_away'] ),
            array( 'label' => __( 'Pontapés de Canto', 'yetustream' ), 'home' => $s['corners_home'], 'away' => $s['corners_away'], 'bar_home' => $s['corners_home'], 'bar_away' => $s['corners_away'] ),
            array( 'label' => __( 'Faltas Cometidas', 'yetustream' ), 'home' => $s['fouls_home'], 'away' => $s['fouls_away'], 'bar_home' => $s['fouls_home'], 'bar_away' => $s['fouls_away'] ),
        );

        ob_start();
        ?>
        <div class="ssl-stats-wrapper" style="background: rgba(15, 23, 42, 0.8); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; padding: 20px; color: #f8fafc; margin-top: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 12px;">
                <span style="font-weight: 800; color: #38bdf8; text-transform: uppercase; font-size: 13px;"><?php echo esc_html( $team_home ); ?></span>
                <strong style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">📊 <?php esc_html_e( 'Estatísticas do Jogo', 'yetustream' ); ?></strong>
                <span style="font-weight: 800; color: #10b981; text-transform: uppercase; font-size: 13px;"><?php echo esc_html( $team_away ); ?></span>
            </div>

            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach ( $items as $it ) : ?>
                    <?php
                    $tot = floatval( $it['bar_home'] ) + floatval( $it['bar_away'] );
                    $pct_home = ( $tot > 0 ) ? round( ( floatval( $it['bar_home'] ) / $tot ) * 100 ) : 50;
                    $pct_away = 100 - $pct_home;
                    ?>
                    <div class="ssl-stat-row">
                        <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px; font-weight: 700;">
                            <span style="color: #38bdf8;"><?php echo esc_html( $it['home'] ); ?></span>
                            <span style="color: #94a3b8;"><?php echo esc_html( $it['label'] ); ?></span>
                            <span style="color: #10b981;"><?php echo esc_html( $it['away'] ); ?></span>
                        </div>
                        <div style="height: 8px; background: rgba(30, 41, 59, 0.8); border-radius: 9999px; overflow: hidden; display: flex;">
                            <div style="width: <?php echo esc_attr( $pct_home ); ?>%; background: #0284c7; transition: width 0.4s ease;"></div>
                            <div style="width: <?php echo esc_attr( $pct_away ); ?>%; background: #10b981; transition: width 0.4s ease;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
