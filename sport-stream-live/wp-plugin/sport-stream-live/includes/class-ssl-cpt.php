<?php
/**
 * Registo do Custom Post Type 'sport_event', Metaboxes e Colunas do YetuStream
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_CPT {

    /**
     * Construtor
     */
    public function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_sport_event', array( $this, 'save_meta_boxes' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // Desativa o editor de blocos (Gutenberg) para sport_event proporcionando um painel desportivo profissional e direto
        add_filter( 'use_block_editor_for_post_type', array( $this, 'disable_block_editor' ), 10, 2 );

        // Colunas personalizadas na lista de Eventos Desportivos
        add_filter( 'manage_sport_event_posts_columns', array( $this, 'register_custom_columns' ) );
        add_action( 'manage_sport_event_posts_custom_column', array( $this, 'render_custom_columns' ), 10, 2 );
    }

    /**
     * Desativa o editor de blocos para manter a interface dedicada de partidas desportivas
     */
    public function disable_block_editor( bool $use_block_editor, string $post_type ): bool {
        if ( 'sport_event' === $post_type ) {
            return false;
        }
        return $use_block_editor;
    }

    /**
     * Regista o CPT 'sport_event'
     */
    public function register_post_type(): void {
        $labels = array(
            'name'                  => _x( 'Eventos Desportivos', 'Post type general name', 'yetustream' ),
            'singular_name'         => _x( 'Evento Desportivo', 'Post type singular name', 'yetustream' ),
            'menu_name'             => _x( 'YetuStream', 'Admin Menu text', 'yetustream' ),
            'name_admin_bar'        => _x( 'Evento YetuStream', 'Add New on Toolbar', 'yetustream' ),
            'add_new'               => __( 'Criar Novo Jogo / Evento', 'yetustream' ),
            'add_new_item'          => __( 'Adicionar Novo Evento Desportivo', 'yetustream' ),
            'new_item'              => __( 'Novo Evento Desportivo', 'yetustream' ),
            'edit_item'             => __( 'Editar Evento Desportivo', 'yetustream' ),
            'view_item'             => __( 'Ver Evento Desportivo', 'yetustream' ),
            'all_items'             => __( 'Todos os Eventos', 'yetustream' ),
            'search_items'          => __( 'Pesquisar Eventos', 'yetustream' ),
            'not_found'             => __( 'Nenhum evento desportivo encontrado.', 'yetustream' ),
            'not_found_in_trash'    => __( 'Nenhum evento encontrado no lixo.', 'yetustream' ),
        );

        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'query_var'          => true,
            'rewrite'            => array( 'slug' => 'live' ),
            'capability_type'    => 'post',
            'has_archive'        => true,
            'hierarchical'       => false,
            'menu_position'      => 5,
            'menu_icon'          => 'dashicons-video-alt3',
            'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
            'show_in_rest'       => true,
        );

        register_post_type( 'sport_event', $args );
    }

    /**
     * Enfileira assets do painel de administração
     */
    public function enqueue_admin_assets( string $hook ): void {
        global $post;
        $is_event_screen = ( ( 'post.php' === $hook || 'post-new.php' === $hook ) && isset( $post->post_type ) && 'sport_event' === $post->post_type );
        $is_list_screen  = ( 'edit.php' === $hook && isset( $_GET['post_type'] ) && 'sport_event' === $_GET['post_type'] );

        if ( $is_event_screen || $is_list_screen ) {
            if ( $is_event_screen ) {
                wp_enqueue_media();
            }

            $admin_css_file = YETUSTREAM_DIR . 'assets/css/admin.css';
            $admin_css_ver  = file_exists( $admin_css_file ) ? (string) filemtime( $admin_css_file ) : YETUSTREAM_VERSION;

            wp_enqueue_style(
                'ssl-admin-style',
                YETUSTREAM_URL . 'assets/css/admin.css',
                array(),
                $admin_css_ver
            );

            $admin_js_file = YETUSTREAM_DIR . 'assets/js/admin-live-score.js';
            $admin_js_ver  = file_exists( $admin_js_file ) ? (string) filemtime( $admin_js_file ) : YETUSTREAM_VERSION;

            wp_enqueue_script(
                'ssl-admin-score',
                YETUSTREAM_URL . 'assets/js/admin-live-score.js',
                array( 'jquery' ),
                $admin_js_ver,
                true
            );

            if ( $is_event_screen && isset( $post->ID ) ) {
                wp_localize_script( 'ssl-admin-score', 'sslAdminData', array(
                    'restUrl' => rest_url( 'yetustream/v1/score/' . $post->ID ),
                    'nonce'   => wp_create_nonce( 'wp_rest' ),
                    'postId'  => $post->ID,
                ) );
            }
        }
    }

    /**
     * Adiciona Metaboxes ao Evento Desportivo
     */
    public function add_meta_boxes(): void {
        add_meta_box(
            'ssl_match_details',
            __( '⚽ Placar e Detalhes da Partida ao Vivo', 'yetustream' ),
            array( $this, 'render_match_details_metabox' ),
            'sport_event',
            'normal',
            'high'
        );

        add_meta_box(
            'ssl_broadcaster_box',
            __( '📡 Dados de Transmissão para o Operador (OBS Studio / vMix / Browser)', 'yetustream' ),
            array( $this, 'render_broadcaster_metabox' ),
            'sport_event',
            'normal',
            'high'
        );

        add_meta_box(
            'ssl_access_box',
            __( '🔒 Controlo de Acesso & Pay-Per-View', 'yetustream' ),
            array( $this, 'render_access_metabox' ),
            'sport_event',
            'side',
            'default'
        );

        add_meta_box(
            'ssl_player_customizer_box',
            __( '🎨 Personalização do Player, Scoreboard & Spot Pré-Live', 'yetustream' ),
            array( $this, 'render_player_customizer_metabox' ),
            'sport_event',
            'normal',
            'default'
        );
    }

    /**
     * Metabox: Detalhes da Partida e Placar
     */
    public function render_match_details_metabox( WP_Post $post ): void {
        wp_nonce_field( 'ssl_save_event_meta', 'ssl_event_nonce' );

        $team_home    = get_post_meta( $post->ID, '_ssl_team_home', true ) ?: '';
        $team_away    = get_post_meta( $post->ID, '_ssl_team_away', true ) ?: '';
        $team_home_logo = get_post_meta( $post->ID, '_ssl_team_home_logo', true ) ?: '';
        $team_away_logo = get_post_meta( $post->ID, '_ssl_team_away_logo', true ) ?: '';
        $score_home   = (int) get_post_meta( $post->ID, '_ssl_score_home', true );
        $score_away   = (int) get_post_meta( $post->ID, '_ssl_score_away', true );
        $match_period = get_post_meta( $post->ID, '_ssl_match_period', true ) ?: '1ª Parte';
        $event_status = get_post_meta( $post->ID, '_ssl_event_status', true ) ?: 'scheduled';
        $competition  = get_post_meta( $post->ID, '_ssl_competition', true ) ?: '';
        $match_date   = get_post_meta( $post->ID, '_ssl_match_date', true ) ?: '';
        $stadium      = get_post_meta( $post->ID, '_ssl_stadium', true ) ?: '';
        $sport_type   = get_post_meta( $post->ID, '_ssl_sport_type', true ) ?: 'football';
        $vod_url      = get_post_meta( $post->ID, '_ssl_vod_replay_url', true ) ?: '';

        $sports = array(
            'football'   => '⚽ ' . __( 'Futebol', 'yetustream' ),
            'basketball' => '🏀 ' . __( 'Basquetebol', 'yetustream' ),
            'futsal'     => '⚽ ' . __( 'Futsal', 'yetustream' ),
            'handball'   => '🤾 ' . __( 'Andebol', 'yetustream' ),
            'volleyball' => '🏐 ' . __( 'Voleibol', 'yetustream' ),
        );

        $periods = array( '1ª Parte', 'Intervalo', '2ª Parte', 'Prolongamento', 'Penáltis', 'Terminado' );
        if ( 'basketball' === $sport_type ) {
            $periods = array( '1º Quarto', '2º Quarto', 'Intervalo', '3º Quarto', '4º Quarto', 'Overtime', 'Terminado' );
        }
        $is_pro = SSL_License::is_pro();
        ?>
        <div class="ssl-admin-scoreboard-box">

            <!-- BANNER DE IDENTIFICAÇÃO DO PLANO (PRO vs LITE) -->
            <?php if ( $is_pro ) : ?>
                <div class="ssl-plan-banner ssl-plan-banner-pro" style="background: linear-gradient(135deg, #064e3b 0%, #065f46 100%); color: #fff; padding: 12px 18px; border-radius: 8px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="background: #10b981; color: #fff; font-size: 11px; font-weight: 800; padding: 3px 8px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px;">YetuStream PRO 🏆</span>
                        <span style="font-size: 13px; color: #ecfdf5; font-weight: 600;"><?php esc_html_e( 'Licença Ativa • Todos os 5 Temas de TV, Canais Ilimitados, Spot Pré-Live e Pay-Per-View Desbloqueados.', 'yetustream' ); ?></span>
                    </div>
                </div>
            <?php else : ?>
                <div class="ssl-plan-banner ssl-plan-banner-lite" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff; padding: 14px 18px; border-radius: 8px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; border: 1px solid #334155;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span style="background: #0284c7; color: #fff; font-size: 11px; font-weight: 800; padding: 3px 8px; border-radius: 20px; text-transform: uppercase;">YetuStream LITE</span>
                        <div>
                            <strong style="color: #f8fafc; font-size: 13.5px;"><?php esc_html_e( 'Modo Gratuito Ativo (1 Canal Simultâneo)', 'yetustream' ); ?></strong>
                            <p style="margin: 2px 0 0; color: #94a3b8; font-size: 12px;"><?php esc_html_e( 'Os recursos com etiqueta [⭐ PRO] (Temas de TV, Spot de Vídeo Pré-Live sem OBS e PPV) requerem o YetuStream PRO.', 'yetustream' ); ?></p>
                        </div>
                    </div>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-upgrade' ) ); ?>" class="button button-primary" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #000; border: none; font-weight: 800; font-size: 12px; padding: 4px 14px;">
                        ⭐ <?php esc_html_e( 'Desbloquear PRO', 'yetustream' ); ?> ➔
                    </a>
                </div>
            <?php endif; ?>

            <!-- Dica Rápida para o Operador OBS -->
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 22px;">⚡</span>
                    <span style="font-size: 13px; color: #1e40af;">
                        <strong><?php esc_html_e( 'Pronto para Transmitir no OBS?', 'yetustream' ); ?></strong>
                        <?php esc_html_e( 'O Servidor e a Chave de Transmissão exclusivos desta partida já foram gerados na caixa abaixo:', 'yetustream' ); ?>
                        <strong style="color: #0f172a;"><?php esc_html_e( 'Dados de Transmissão para o Operador', 'yetustream' ); ?></strong>.
                    </span>
                </div>
                <a href="#ssl_broadcaster_box" class="button button-secondary" style="font-weight: 700; white-space: nowrap;">
                    ⬇️ <?php esc_html_e( 'Copiar Chave do OBS', 'yetustream' ); ?>
                </a>
            </div>

            <!-- Linha 1: Desporto, Torneio, Data e Estádio -->
            <div style="display: grid; grid-template-columns: 180px 1fr 1fr 1fr; gap: 14px; margin-bottom: 18px; background: #fff; padding: 14px; border: 1px solid #cbd5e1; border-radius: 8px;">
                <div>
                    <label for="ssl_sport_type"><strong>🏅 <?php esc_html_e( 'Modalidade:', 'yetustream' ); ?></strong></label>
                    <select id="ssl_sport_type" name="_ssl_sport_type" class="widefat" style="margin-top: 4px;">
                        <?php foreach ( $sports as $key => $name ) : ?>
                            <?php $is_pro_sport = ( 'football' !== $key ); ?>
                            <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $sport_type, $key ); ?> <?php echo ( ! $is_pro && $is_pro_sport ) ? 'disabled style="color:#94a3b8;"' : ''; ?>>
                                <?php echo esc_html( $name . ( ( ! $is_pro && $is_pro_sport ) ? ' [⭐ PRO]' : '' ) ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="ssl_competition"><strong>🏆 <?php esc_html_e( 'Competição / Torneio:', 'yetustream' ); ?></strong></label>
                    <input type="text" id="ssl_competition" name="_ssl_competition" value="<?php echo esc_attr( $competition ); ?>" placeholder="Ex: Girabola / Torneio Feminino TV Belas" class="widefat" style="margin-top: 4px;" />
                </div>
                <div>
                    <label for="ssl_match_date"><strong>📅 <?php esc_html_e( 'Data e Hora (Kickoff):', 'yetustream' ); ?></strong></label>
                    <input type="datetime-local" id="ssl_match_date" name="_ssl_match_date" value="<?php echo esc_attr( $match_date ); ?>" class="widefat" style="margin-top: 4px;" />
                </div>
                <div>
                    <label for="ssl_stadium"><strong>🏟️ <?php esc_html_e( 'Estádio / Localização:', 'yetustream' ); ?></strong></label>
                    <input type="text" id="ssl_stadium" name="_ssl_stadium" value="<?php echo esc_attr( $stadium ); ?>" placeholder="Ex: Estádio 11 de Novembro" class="widefat" style="margin-top: 4px;" />
                </div>
            </div>

            <!-- Linha 2: Equipas, Emblemas e Placar Gigante -->
            <div class="ssl-score-row">
                <div class="ssl-team-control">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                        <label for="ssl_team_home"><strong>🏠 <?php esc_html_e( 'Equipa Mandante', 'yetustream' ); ?></strong></label>
                        <div class="ssl-logo-wrap" style="display: flex; align-items: center; gap: 6px;">
                            <input type="hidden" id="ssl_team_home_logo" name="_ssl_team_home_logo" value="<?php echo esc_url( $team_home_logo ); ?>" />
                            <img id="ssl-home-logo-preview" src="<?php echo esc_url( $team_home_logo ); ?>" alt="Home Crest" style="<?php echo empty( $team_home_logo ) ? 'display: none;' : ''; ?> width: 28px; height: 28px; object-fit: contain; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff;" />
                            <button type="button" class="button button-small ssl-media-upload-btn" data-target="ssl_team_home_logo" data-preview="ssl-home-logo-preview">🛡️ <?php esc_html_e( 'Emblema', 'yetustream' ); ?></button>
                            <button type="button" class="button button-small ssl-media-remove-btn" data-target="ssl_team_home_logo" data-preview="ssl-home-logo-preview" style="<?php echo empty( $team_home_logo ) ? 'display: none;' : ''; ?> color: #b91c1c;">✕</button>
                        </div>
                    </div>
                    <input type="text" id="ssl_team_home" name="_ssl_team_home" value="<?php echo esc_attr( $team_home ); ?>" placeholder="Ex: Petro de Luanda" class="widefat ssl-team-input" style="font-weight: 700; font-size: 15px;" />
                    <div class="ssl-score-counter">
                        <button type="button" class="button ssl-score-btn" data-target="ssl_score_home" data-change="-1">-</button>
                        <input type="number" id="ssl_score_home" name="_ssl_score_home" value="<?php echo esc_attr( $score_home ); ?>" min="0" class="ssl-score-input" />
                        <button type="button" class="button button-primary ssl-score-btn" data-target="ssl_score_home" data-change="1">+</button>
                    </div>
                </div>

                <div class="ssl-vs-badge" style="font-size: 16px; font-weight: 900; background: #0f172a; color: #38bdf8;">VS</div>

                <div class="ssl-team-control">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                        <label for="ssl_team_away"><strong>✈️ <?php esc_html_e( 'Equipa Visitante', 'yetustream' ); ?></strong></label>
                        <div class="ssl-logo-wrap" style="display: flex; align-items: center; gap: 6px;">
                            <input type="hidden" id="ssl_team_away_logo" name="_ssl_team_away_logo" value="<?php echo esc_url( $team_away_logo ); ?>" />
                            <img id="ssl-away-logo-preview" src="<?php echo esc_url( $team_away_logo ); ?>" alt="Away Crest" style="<?php echo empty( $team_away_logo ) ? 'display: none;' : ''; ?> width: 28px; height: 28px; object-fit: contain; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff;" />
                            <button type="button" class="button button-small ssl-media-upload-btn" data-target="ssl_team_away_logo" data-preview="ssl-away-logo-preview">🛡️ <?php esc_html_e( 'Emblema', 'yetustream' ); ?></button>
                            <button type="button" class="button button-small ssl-media-remove-btn" data-target="ssl_team_away_logo" data-preview="ssl-away-logo-preview" style="<?php echo empty( $team_away_logo ) ? 'display: none;' : ''; ?> color: #b91c1c;">✕</button>
                        </div>
                    </div>
                    <input type="text" id="ssl_team_away" name="_ssl_team_away" value="<?php echo esc_attr( $team_away ); ?>" placeholder="Ex: 1º de Agosto" class="widefat ssl-team-input" style="font-weight: 700; font-size: 15px;" />
                    <div class="ssl-score-counter">
                        <button type="button" class="button ssl-score-btn" data-target="ssl_score_away" data-change="-1">-</button>
                        <input type="number" id="ssl_score_away" name="_ssl_score_away" value="<?php echo esc_attr( $score_away ); ?>" min="0" class="ssl-score-input" />
                        <button type="button" class="button button-primary ssl-score-btn" data-target="ssl_score_away" data-change="1">+</button>
                    </div>
                </div>
            </div>

            <!-- Linha 3: Período e Estado -->
            <div class="ssl-meta-grid" style="margin-top: 18px; display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div>
                    <label for="ssl_match_period"><strong>⏱️ <?php esc_html_e( 'Período do Jogo:', 'yetustream' ); ?></strong></label>
                    <select id="ssl_match_period" name="_ssl_match_period" class="widefat" style="margin-top: 4px;">
                        <?php foreach ( $periods as $p ) : ?>
                            <option value="<?php echo esc_attr( $p ); ?>" <?php selected( $match_period, $p ); ?>><?php echo esc_html( $p ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="ssl_event_status"><strong>📡 <?php esc_html_e( 'Estado da Transmissão:', 'yetustream' ); ?></strong></label>
                    <select id="ssl_event_status" name="_ssl_event_status" class="widefat" style="margin-top: 4px;">
                        <option value="scheduled" <?php selected( $event_status, 'scheduled' ); ?>>⏳ <?php esc_html_e( 'Agendado (Aguardando Sinal)', 'yetustream' ); ?></option>
                        <option value="live" <?php selected( $event_status, 'live' ); ?>>🔴 <?php esc_html_e( 'AO VIVO / Em Direto', 'yetustream' ); ?></option>
                        <option value="ended" <?php selected( $event_status, 'ended' ); ?>>🏁 <?php esc_html_e( 'Terminado (Finalizado)', 'yetustream' ); ?></option>
                    </select>
                </div>
            </div>

            <!-- Linha 4: Gravação / Repetição VoD Pós-Jogo (PRO) -->
            <div style="margin-top: 18px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 14px;">
                <label for="ssl_vod_replay_url"><strong>📹 <?php esc_html_e( 'URL da Gravação Completa / Repetição VoD (Opcional):', 'yetustream' ); ?></strong></label>
                <input type="url" id="ssl_vod_replay_url" name="_ssl_vod_replay_url" value="<?php echo esc_url( $vod_url ); ?>" placeholder="Ex: https://live.bolayetu.com/recordings/jogo_423.mp4" class="widefat" style="margin-top: 6px;" />
                <p class="description" style="margin-top: 4px; font-size: 12px; color: #64748b;">
                    <?php esc_html_e( 'Quando o jogo for marcado como "Terminado", o leitor pode reproduzir automaticamente esta gravação sob demanda.', 'yetustream' ); ?>
                </p>
            </div>

            <div class="ssl-fast-sync-notice" style="margin-top: 14px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <button type="button" id="ssl-sync-score-now" class="button button-secondary">
                        ⚡ <?php esc_html_e( 'Sincronizar Placar Agora (Sem Recarregar a Página)', 'yetustream' ); ?>
                    </button>
                    <span id="ssl-sync-status" style="margin-left: 10px; font-size: 13px; font-weight: 600;"></span>
                </div>
                <small style="color: #64748b;"><?php esc_html_e( 'O player dos espetadores atualiza o placar e relógio automaticamente a cada 3,5s.', 'yetustream' ); ?></small>
            </div>
        </div>
        <?php
    }

    /**
     * Metabox: Instruções de Transmissão para Operador (OBS / vMix / WebRTC)
     */
    public function render_broadcaster_metabox( WP_Post $post ): void {
        $channel_slug = get_post_meta( $post->ID, '_ssl_channel_slug', true );
        $stream_key   = get_post_meta( $post->ID, '_ssl_stream_key', true );
        $op_token     = get_post_meta( $post->ID, '_ssl_operator_token', true );

        // GARANTIA DE PERSISTÊNCIA IMEDIATA NA BASE DE DADOS
        // Ao abrir a página de Adicionar Evento, gravamos logo o slug e a stream key na DB
        // para que funcionem de imediato no OBS mesmo antes de o utilizador clicar em 'Publicar'
        $needs_update = false;
        if ( empty( $channel_slug ) ) {
            $channel_slug = 'jogo_' . $post->ID . '_' . substr( wp_hash( (string) $post->ID . time() ), 0, 6 );
            update_post_meta( $post->ID, '_ssl_channel_slug', $channel_slug );
            $needs_update = true;
        }
        if ( empty( $stream_key ) ) {
            $stream_key = wp_generate_password( 32, false );
            update_post_meta( $post->ID, '_ssl_stream_key', $stream_key );
            $needs_update = true;
        }
        if ( empty( $op_token ) ) {
            $op_token = wp_generate_password( 32, false );
            update_post_meta( $post->ID, '_ssl_operator_token', $op_token );
            $needs_update = true;
        }

        // Recupera as opções configuradas ou valores padrão
        $rtmp_url = get_option( 'ssl_rtmp_url' );
        if ( empty( $rtmp_url ) ) {
            $rtmp_url = 'rtmp://live.bolayetu.com:1935';
        }

        $hls_url = get_option( 'ssl_hls_url' );
        if ( empty( $hls_url ) ) {
            $hls_url = 'https://live.bolayetu.com/hls';
        }

        $webrtc_url = get_option( 'ssl_webrtc_url' );
        if ( empty( $webrtc_url ) ) {
            $webrtc_url = 'https://live.bolayetu.com/webrtc';
        }

        $obs_stream_key = $channel_slug . '?key=' . $stream_key;
        $webrtc_pub_url = rtrim( $webrtc_url, '/' ) . '/' . $channel_slug . '/publish?key=' . $stream_key;
        $hls_player_url = rtrim( $hls_url, '/' ) . '/' . $channel_slug . '/index.m3u8';
        $shortcode_code = '[yetustream_player id="' . $post->ID . '"]';
        $operator_url   = SSL_Operator::get_public_operator_url( $post->ID );
        $admin_op_url   = admin_url( 'edit.php?post_type=sport_event&page=ssl-operator&event_id=' . $post->ID );
        ?>
        <div class="ssl-broadcaster-box-wrapper">
            <input type="hidden" name="_ssl_channel_slug" id="ssl_channel_slug" value="<?php echo esc_attr( $channel_slug ); ?>" />
            <input type="hidden" name="_ssl_stream_key" id="ssl_stream_key" value="<?php echo esc_attr( $stream_key ); ?>" />

            <!-- BANNER DE STATUS DO CANAL -->
            <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 24px;">🟢</span>
                    <div>
                        <strong style="color: #166534; font-size: 14px;"><?php esc_html_e( 'Canal Pronto e Autorizado para Transmissão', 'yetustream' ); ?></strong>
                        <p style="margin: 2px 0 0; font-size: 12px; color: #15803d;">
                            <?php esc_html_e( 'O MediaMTX na VPS aceitará a conexão do OBS assim que clicar em Iniciar Transmissão.', 'yetustream' ); ?>
                        </p>
                    </div>
                </div>
                <span style="background: #dcfce7; color: #166534; font-weight: 700; font-size: 12px; padding: 4px 10px; border-radius: 20px;">
                    SLUG: <code><?php echo esc_html( $channel_slug ); ?></code>
                </span>
            </div>

            <!-- PASSO 1 & 2: DADOS PARA O OBS STUDIO -->
            <div style="background: #0f172a; color: #fff; padding: 22px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 4px 14px rgba(0,0,0,0.2); border: 1px solid #1e293b;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; border-bottom: 1px solid #1e293b; padding-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 22px;">🎥</span>
                        <strong style="font-size: 16px; color: #38bdf8;"><?php esc_html_e( 'Configuração no OBS Studio (ou vMix):', 'yetustream' ); ?></strong>
                    </div>
                    <span style="font-size: 11px; background: #1e293b; color: #94a3b8; padding: 4px 8px; border-radius: 4px; border: 1px solid #334155;">
                        Definições &gt; Transmissão
                    </span>
                </div>

                <!-- Mockup Visual da Janela do OBS -->
                <div style="background: #182234; border: 1px solid #334155; border-radius: 6px; padding: 16px; margin-bottom: 16px;">
                    <div style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
                        <span style="color: #94a3b8; font-size: 13px;"><strong>Serviço:</strong></span>
                        <span style="background: #0f172a; color: #e2e8f0; font-family: monospace; font-size: 12px; padding: 4px 10px; border-radius: 4px; border: 1px solid #334155;">
                            Personalizado...
                        </span>
                    </div>

                    <div class="ssl-field-group" style="margin-bottom: 14px;">
                        <label style="color: #cbd5e1; font-size: 13px; margin-bottom: 5px; display: block;">
                            <strong>1. <?php esc_html_e( 'Servidor:', 'yetustream' ); ?></strong>
                        </label>
                        <div class="ssl-copy-input-group">
                            <input type="text" readonly value="<?php echo esc_attr( $rtmp_url ); ?>" class="widefat code" style="background: #0f172a; color: #38bdf8; border: 1px solid #334155; font-size: 13px; font-family: monospace;" onclick="this.select();" />
                            <button type="button" class="button button-primary ssl-copy-btn" data-clipboard="<?php echo esc_attr( $rtmp_url ); ?>" style="white-space: nowrap; font-weight: 600;">📋 <?php esc_html_e( 'Copiar Servidor', 'yetustream' ); ?></button>
                        </div>
                    </div>

                    <div class="ssl-field-group">
                        <label style="color: #cbd5e1; font-size: 13px; margin-bottom: 5px; display: block;">
                            <strong>2. <?php esc_html_e( 'Chave de Transmissão:', 'yetustream' ); ?></strong>
                        </label>
                        <div class="ssl-copy-input-group">
                            <input type="text" readonly value="<?php echo esc_attr( $obs_stream_key ); ?>" class="widefat code" style="background: #0f172a; color: #4ade80; border: 1px solid #334155; font-size: 13px; font-weight: 700; font-family: monospace;" onclick="this.select();" />
                            <button type="button" class="button button-primary ssl-copy-btn" data-clipboard="<?php echo esc_attr( $obs_stream_key ); ?>" style="white-space: nowrap; background: #16a34a; border-color: #15803d; font-weight: 700;">📋 <?php esc_html_e( 'Copiar Chave OBS', 'yetustream' ); ?></button>
                        </div>
                    </div>
                </div>

                <div style="background: #0b1329; border-radius: 6px; padding: 12px 14px; font-size: 12px; color: #94a3b8; line-height: 1.6;">
                    <strong style="color: #38bdf8;">Como iniciar a emissão:</strong><br>
                    1. No OBS Studio, abra <strong>Definições &gt; Transmissão</strong>.<br>
                    2. Em <strong>Serviço</strong>, selecione <strong>Personalizado...</strong><br>
                    3. Cole o <strong>Servidor</strong> e a <strong>Chave de Transmissão</strong> acima.<br>
                    4. Clique em <strong>Iniciar Transmissão</strong> no OBS. O YetuStream reconhecerá o sinal e atualizará o jogo para 🔴 <strong>AO VIVO</strong> automaticamente!
                </div>
            </div>

            <!-- PASSO 3: SHORTCODE PARA EXIBIR O PLAYER NO SITE -->
            <div style="background: #fff; padding: 16px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 20px;">
                <label style="color: #0f172a; font-size: 14px;"><strong>🌐 <?php esc_html_e( 'Shortcode para Exibir o Jogo em Qualquer Página / Elementor / Post:', 'yetustream' ); ?></strong></label>
                <p style="margin: 4px 0 10px; font-size: 12px; color: #64748b;">
                    <?php esc_html_e( 'Cole este código em qualquer página do seu site para exibir o player com placar e cronómetro ao vivo:', 'yetustream' ); ?>
                </p>
                <div class="ssl-copy-input-group">
                    <input type="text" readonly value="<?php echo esc_attr( $shortcode_code ); ?>" class="widefat code" style="background: #f8fafc; font-size: 13px;" onclick="this.select();" />
                    <button type="button" class="button ssl-copy-btn" data-clipboard="<?php echo esc_attr( $shortcode_code ); ?>">📋 <?php esc_html_e( 'Copiar Shortcode', 'yetustream' ); ?></button>
                </div>
            </div>

            <!-- PASSO 4: CONSOLA DO OPERADOR (CONTROLO NO ESTÁDIO / WHATSAPP) -->
            <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px;">
                <label style="color: #0f172a; font-size: 14px;"><strong>📱 <?php esc_html_e( 'Consola do Operador de Partida (Placar & Cronómetro ao Vivo no Telemóvel):', 'yetustream' ); ?></strong></label>
                <p style="margin: 4px 0 10px; font-size: 12px; color: #475569;">
                    <?php esc_html_e( 'Envie este link por WhatsApp para quem estiver no estádio atualizar os golos e o relógio pelo telemóvel (sem precisar de entrar no painel do WordPress):', 'yetustream' ); ?>
                </p>
                <div class="ssl-copy-input-group" style="margin-bottom: 10px;">
                    <input type="text" readonly value="<?php echo esc_attr( $operator_url ); ?>" class="widefat code" onclick="this.select();" />
                    <button type="button" class="button button-primary ssl-copy-btn" data-clipboard="<?php echo esc_attr( $operator_url ); ?>">📋 <?php esc_html_e( 'Copiar Link WhatsApp', 'yetustream' ); ?></button>
                </div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <a href="<?php echo esc_url( $admin_op_url ); ?>" target="_blank" class="button">🖥️ <?php esc_html_e( 'Abrir Consola no Painel Admin', 'yetustream' ); ?></a>
                    <a href="<?php echo esc_url( $operator_url ); ?>" target="_blank" class="button button-secondary">📱 <?php esc_html_e( 'Testar Consola Mobile', 'yetustream' ); ?></a>
                    <a href="<?php echo esc_url( $webrtc_pub_url ); ?>" target="_blank" class="button button-link" style="margin-left: auto;">🌐 <?php esc_html_e( 'Transmitir via Browser (WebRTC WHIP)', 'yetustream' ); ?></a>
                </div>
            </div>

            <!-- REGENERAÇÃO DE CHAVE -->
            <div style="margin-top: 15px; padding-top: 12px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: flex-end;">
                <button type="button" id="ssl-regenerate-key" class="button button-link-delete">
                    🔄 <?php esc_html_e( 'Regenerar Chave de Stream', 'yetustream' ); ?>
                </button>
            </div>
        </div>
        <?php
    }

    /**
     * Metabox: Controlo de Acesso & Pay-Per-View
     */
    public function render_access_metabox( WP_Post $post ): void {
        $access_type    = get_post_meta( $post->ID, '_ssl_access_type', true ) ?: 'public';
        $product_id     = (int) get_post_meta( $post->ID, '_ssl_wc_product_id', true );
        $season_pass_id = (int) get_post_meta( $post->ID, '_ssl_wc_season_pass_id', true );
        $is_pro         = SSL_License::is_pro();

        ?>
        <div class="ssl-access-box-inner">
            <p>
                <label for="ssl_access_type"><strong><?php esc_html_e( 'Tipo de Acesso ao Jogo:', 'yetustream' ); ?></strong></label>
                <select id="ssl_access_type" name="_ssl_access_type" class="widefat" style="margin-top: 5px;">
                    <option value="public" <?php selected( $access_type, 'public' ); ?>><?php esc_html_e( '🌍 Público (Livre para todos)', 'yetustream' ); ?></option>
                    <option value="logged_in" <?php selected( $access_type, 'logged_in' ); ?>><?php esc_html_e( '👤 Apenas Utilizadores Registados', 'yetustream' ); ?></option>
                    <option value="ppv_woocommerce" <?php selected( $access_type, 'ppv_woocommerce' ); ?>>
                        <?php echo esc_html__( '🎟️ Pay-Per-View (WooCommerce)', 'yetustream' ) . ( ! $is_pro ? ' [⭐ PRO]' : '' ); ?>
                    </option>
                </select>
            </p>

            <div id="ssl-wc-product-wrapper" style="<?php echo ( 'ppv_woocommerce' === $access_type ) ? '' : 'display:none;'; ?> margin-top: 14px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px; border-radius: 8px;">
                <label for="ssl_wc_product_id"><strong><?php esc_html_e( 'Produto Bilhete Associado:', 'yetustream' ); ?></strong></label>
                <?php
                if ( class_exists( 'WooCommerce' ) ) {
                    $currency_sym = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '€';
                    $linked_prod  = $product_id ? wc_get_product( $product_id ) : null;

                    if ( $linked_prod ) :
                        ?>
                        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 10px; border-radius: 6px; margin: 8px 0;">
                            <span style="color: #166534; font-size: 13px; font-weight: 700;">✅ Bilhete Ativo:</span><br>
                            <span style="font-size: 13px;"><?php echo esc_html( $linked_prod->get_name() ); ?> (<strong><?php echo wp_kses_post( $linked_prod->get_price_html() ); ?></strong>)</span>
                            <div style="margin-top: 6px;">
                                <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $product_id . '&action=edit' ) ); ?>" target="_blank" class="button button-small">✏️ Editar Produto</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
                        <span style="font-size: 12px; font-weight: 700; color: #1e293b;"><?php esc_html_e( '⚡ Criar Bilhete Automático (1-Clique):', 'yetustream' ); ?></span>
                        <div style="display: flex; gap: 6px; margin-top: 6px;">
                            <input type="number" step="0.01" id="ssl_quick_ticket_price" value="5000" placeholder="Preço" style="width: 90px;" />
                            <button type="button" id="ssl-btn-auto-create-ticket" class="button button-primary" style="flex: 1; font-size: 12px;">
                                🎟️ <?php esc_html_e( 'Criar Bilhete', 'yetustream' ); ?>
                            </button>
                        </div>
                        <small style="color: #64748b; font-size: 11px;"><?php esc_html_e( 'Gera um produto virtual pronto a vender.', 'yetustream' ); ?></small>
                    </div>

                    <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
                        <span style="font-size: 12px; color: #64748b;"><?php esc_html_e( 'Ou selecione um produto existente:', 'yetustream' ); ?></span>
                        <?php
                        $products = wc_get_products( array( 'limit' => -1, 'status' => 'publish' ) );
                        if ( ! empty( $products ) ) {
                            ?>
                            <select id="ssl_wc_product_id" name="_ssl_wc_product_id" class="widefat" style="margin-top: 5px;">
                                <option value=""><?php esc_html_e( '— Selecione o Produto / Bilhete —', 'yetustream' ); ?></option>
                                <?php foreach ( $products as $prod ) : ?>
                                    <option value="<?php echo esc_attr( $prod->get_id() ); ?>" <?php selected( $product_id, $prod->get_id() ); ?>>
                                        <?php echo esc_html( $prod->get_name() . ' (' . wc_price( $prod->get_price() ) . ')' ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php
                        } else {
                            echo '<p style="color: #b91c1c; font-size: 12px;">' . esc_html__( 'Nenhum outro produto publicado encontrado.', 'yetustream' ) . '</p>';
                        }
                        ?>
                    </div>

                    <!-- PASSE DE TEMPORADA / TORNEIO (SEASON PASS) -->
                    <div style="margin-top: 14px; padding-top: 12px; border-top: 1px dashed #cbd5e1;">
                        <label for="ssl_wc_season_pass_id"><strong>🏆 <?php esc_html_e( 'Passe de Temporada / Torneio (Opcional):', 'yetustream' ); ?></strong></label>
                        <p style="margin: 2px 0 6px; font-size: 11px; color: #64748b;">
                            <?php esc_html_e( 'Clientes que comprarem este Passe da Época terão acesso automático a este jogo sem precisar comprar bilhete individual.', 'yetustream' ); ?>
                        </p>
                        <?php if ( ! empty( $products ) ) : ?>
                            <select id="ssl_wc_season_pass_id" name="_ssl_wc_season_pass_id" class="widefat">
                                <option value=""><?php esc_html_e( '— Sem Passe de Temporada Associado —', 'yetustream' ); ?></option>
                                <?php foreach ( $products as $prod ) : ?>
                                    <option value="<?php echo esc_attr( $prod->get_id() ); ?>" <?php selected( $season_pass_id, $prod->get_id() ); ?>>
                                        <?php echo esc_html( $prod->get_name() . ' (' . wc_price( $prod->get_price() ) . ')' ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <?php
                } else {
                    echo '<p style="color: #64748b; font-size: 12px;">' . esc_html__( 'O plugin WooCommerce não está ativo. Instale e ative o WooCommerce para habilitar Pay-Per-View.', 'yetustream' ) . '</p>';
                }
                ?>
            </div>
        </div>
        <?php
    }

    /**
     * Metabox: Personalização do Player, Scoreboard, Mobile UX e Spot Pré-Live
     */
    public function render_player_customizer_metabox( WP_Post $post ): void {
        $scoreboard_enabled = get_post_meta( $post->ID, '_ssl_scoreboard_enabled', true );
        if ( '' === $scoreboard_enabled ) {
            $scoreboard_enabled = '1';
        }
        $scoreboard_theme    = get_post_meta( $post->ID, '_ssl_scoreboard_theme', true ) ?: 'default';
        $scoreboard_position = get_post_meta( $post->ID, '_ssl_scoreboard_position', true ) ?: 'top-left';
        $scoreboard_size     = get_post_meta( $post->ID, '_ssl_scoreboard_size', true ) ?: 'normal';

        $show_logos        = get_post_meta( $post->ID, '_ssl_show_logos', true );
        $show_logos        = ( '' === $show_logos ) ? '1' : $show_logos;
        $show_team_names   = get_post_meta( $post->ID, '_ssl_show_team_names', true );
        $show_team_names   = ( '' === $show_team_names ) ? '1' : $show_team_names;
        $show_period       = get_post_meta( $post->ID, '_ssl_show_period', true );
        $show_period       = ( '' === $show_period ) ? '1' : $show_period;
        $show_clock        = get_post_meta( $post->ID, '_ssl_show_clock', true );
        $show_clock        = ( '' === $show_clock ) ? '1' : $show_clock;
        $show_viewers      = get_post_meta( $post->ID, '_ssl_show_viewers', true );
        $show_viewers      = ( '' === $show_viewers ) ? '1' : $show_viewers;
        $show_live_badge   = get_post_meta( $post->ID, '_ssl_show_live_badge', true );
        $show_live_badge   = ( '' === $show_live_badge ) ? '1' : $show_live_badge;
        $allow_toggle      = get_post_meta( $post->ID, '_ssl_allow_viewer_toggle', true );
        $allow_toggle      = ( '' === $allow_toggle ) ? '1' : $allow_toggle;

        $prelive_video_url = get_post_meta( $post->ID, '_ssl_prelive_video_url', true ) ?: '';
        $prelive_loop      = get_post_meta( $post->ID, '_ssl_prelive_loop', true );
        $prelive_loop      = ( '' === $prelive_loop ) ? '1' : $prelive_loop;

        $watermark_url      = get_post_meta( $post->ID, '_ssl_watermark_url', true ) ?: '';
        $watermark_position = get_post_meta( $post->ID, '_ssl_watermark_position', true ) ?: 'top-right';
        $watermark_opacity  = get_post_meta( $post->ID, '_ssl_watermark_opacity', true ) ?: '85';
        $watermark_link     = get_post_meta( $post->ID, '_ssl_watermark_link', true ) ?: '';

        $sponsor_banner_url = get_post_meta( $post->ID, '_ssl_sponsor_banner_url', true ) ?: '';
        $sponsor_link       = get_post_meta( $post->ID, '_ssl_sponsor_link', true ) ?: '';
        $sponsor_duration   = get_post_meta( $post->ID, '_ssl_sponsor_duration', true ) ?: '0';

        $is_pro = SSL_License::is_pro();
        $themes = array(
            'default'       => __( '⚙️ Herdar Padrão Global das Definições', 'yetustream' ),
            'glassmorphism' => __( '🔮 Glassmorphism (Translúcido Padrão)', 'yetustream' ),
            'tv_broadcast'  => ( $is_pro ? '' : '🔒 ' ) . __( '📺 TV Broadcast (Faixa de Televisão)', 'yetustream' ) . ( $is_pro ? '' : ' [⭐ PRO]' ),
            'minimal'       => ( $is_pro ? '' : '🔒 ' ) . __( '✨ Minimal (Ultra Discreto / Transparente)', 'yetustream' ) . ( $is_pro ? '' : ' [⭐ PRO]' ),
            'digital_led'   => ( $is_pro ? '' : '🔒 ' ) . __( '📟 Digital LED (Painel de Pavilhão)', 'yetustream' ) . ( $is_pro ? '' : ' [⭐ PRO]' ),
            'ticker_bar'    => ( $is_pro ? '' : '🔒 ' ) . __( '📰 Ticker Bar (Faixa Corrida Superior)', 'yetustream' ) . ( $is_pro ? '' : ' [⭐ PRO]' ),
        );

        $positions = array(
            'top-left'     => __( '↖️ Canto Superior Esquerdo (Padrão)', 'yetustream' ),
            'top-center'   => __( '⬆️ Superior Centro (Estilo TV Internacional / FIFA)', 'yetustream' ),
            'top-right'    => __( '↗️ Canto Superior Direito', 'yetustream' ),
            'bottom-left'  => __( '↙️ Canto Inferior Esquerdo', 'yetustream' ),
            'bottom-right' => __( '↘️ Canto Inferior Direito', 'yetustream' ),
        );

        $sizes = array(
            'compact' => __( 'Compacto (Discreto / Otimizado para Mobile)', 'yetustream' ),
            'normal'  => __( 'Normal (Equilibrado / Padrão)', 'yetustream' ),
            'large'   => __( 'Grande (Alta Visibilidade / Ecrãs Grandes)', 'yetustream' ),
        );
        ?>
        <div class="ssl-customizer-wrap" style="background: #fff; padding: 6px;">
            
            <!-- SECÇÃO 1: SCOREBOARD ESTILO, POSIÇÃO E TAMANHO -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                <h4 style="margin: 0 0 12px; font-size: 15px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                    <span>📊</span>
                    <span><?php esc_html_e( 'Modelo, Posição & Escala do Scoreboard', 'yetustream' ); ?></span>
                </h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                    <div>
                        <label for="ssl_scoreboard_enabled"><strong><?php esc_html_e( 'Exibir Placar na Tela:', 'yetustream' ); ?></strong></label>
                        <select id="ssl_scoreboard_enabled" name="_ssl_scoreboard_enabled" class="widefat" style="margin-top: 4px;">
                            <option value="1" <?php selected( $scoreboard_enabled, '1' ); ?>>✅ <?php esc_html_e( 'Ativado (Visível)', 'yetustream' ); ?></option>
                            <option value="0" <?php selected( $scoreboard_enabled, '0' ); ?>>❌ <?php esc_html_e( 'Desativado / Oculto por padrão', 'yetustream' ); ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="ssl_scoreboard_theme"><strong><?php esc_html_e( 'Tema / Modelo Visual:', 'yetustream' ); ?></strong></label>
                        <select id="ssl_scoreboard_theme" name="_ssl_scoreboard_theme" class="widefat" style="margin-top: 4px;">
                            <?php foreach ( $themes as $t_key => $t_label ) : ?>
                                <?php $is_locked_theme = ( ! $is_pro && ! in_array( $t_key, array( 'default', 'glassmorphism' ), true ) ); ?>
                                <option value="<?php echo esc_attr( $t_key ); ?>" <?php selected( $scoreboard_theme, $t_key ); ?> <?php echo $is_locked_theme ? 'disabled style="color:#94a3b8;"' : ''; ?>>
                                    <?php echo esc_html( $t_label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="ssl_scoreboard_position"><strong><?php esc_html_e( 'Posição no Ecrã:', 'yetustream' ); ?></strong></label>
                        <select id="ssl_scoreboard_position" name="_ssl_scoreboard_position" class="widefat" style="margin-top: 4px;">
                            <?php foreach ( $positions as $p_key => $p_label ) : ?>
                                <option value="<?php echo esc_attr( $p_key ); ?>" <?php selected( $scoreboard_position, $p_key ); ?>><?php echo esc_html( $p_label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="ssl_scoreboard_size"><strong><?php esc_html_e( 'Tamanho / Escala:', 'yetustream' ); ?></strong></label>
                        <select id="ssl_scoreboard_size" name="_ssl_scoreboard_size" class="widefat" style="margin-top: 4px;">
                            <?php foreach ( $sizes as $s_key => $s_label ) : ?>
                                <option value="<?php echo esc_attr( $s_key ); ?>" <?php selected( $scoreboard_size, $s_key ); ?>><?php echo esc_html( $s_label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- SECÇÃO 2: CONTROLO GRANULAR DE VISIBILIDADE -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                <h4 style="margin: 0 0 10px; font-size: 15px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                    <span>👁️</span>
                    <span><?php esc_html_e( 'Visibilidade Granular de Informações no Placar', 'yetustream' ); ?></span>
                </h4>
                <p style="margin: 0 0 12px; font-size: 12.5px; color: #64748b;">
                    <?php esc_html_e( 'Personalize exatamente que elementos deseja mostrar ou ocultar na transmissão desta partida:', 'yetustream' ); ?>
                </p>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_logos" value="1" <?php checked( $show_logos, '1' ); ?> />
                        <span>🛡️ <?php esc_html_e( 'Emblemas dos Clubes', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_team_names" value="1" <?php checked( $show_team_names, '1' ); ?> />
                        <span>🏷️ <?php esc_html_e( 'Nomes das Equipas', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_period" value="1" <?php checked( $show_period, '1' ); ?> />
                        <span>⏱️ <?php esc_html_e( 'Crachá de Período (1ª Parte, etc.)', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_clock" value="1" <?php checked( $show_clock, '1' ); ?> />
                        <span>🕒 <?php esc_html_e( 'Cronómetro ao Vivo', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_viewers" value="1" <?php checked( $show_viewers, '1' ); ?> />
                        <span>👁️ <?php esc_html_e( 'Contador de Espetadores', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_live_badge" value="1" <?php checked( $show_live_badge, '1' ); ?> />
                        <span>🔴 <?php esc_html_e( 'Crachá Pulsante AO VIVO', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_allow_viewer_toggle" value="1" <?php checked( $allow_toggle, '1' ); ?> />
                        <span>🔘 <?php esc_html_e( 'Botão On/Off para o Espetador', 'yetustream' ); ?></span>
                    </label>
                </div>
            </div>

            <!-- SECÇÃO 3: SPOT DE VÍDEO PRÉ-LIVE (WORDPRESS MEDIA) -->
            <?php if ( ! $is_pro ) : ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 18px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                <span style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #000; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 12px;">⭐ EXCLUSIVO PRO</span>
                                <h4 style="margin: 0; font-size: 15px; color: #0f172a;">🎬 <?php esc_html_e( 'Spot de Vídeo Pré-Live (Automação Sem OBS)', 'yetustream' ); ?></h4>
                            </div>
                            <p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.5; max-width: 780px;">
                                <?php esc_html_e( 'No YetuStream PRO, carregue ficheiros MP4 promocionais diretamente da Biblioteca de Media do WordPress para rodar em loop antes da partida, com comutação instantânea para o HLS ao vivo sem precisar de manter o OBS ligado.', 'yetustream' ); ?>
                            </p>
                        </div>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-upgrade' ) ); ?>" class="button button-secondary" style="font-weight: 700; white-space: nowrap;">
                            ⭐ <?php esc_html_e( 'Conhecer YetuStream PRO', 'yetustream' ); ?>
                        </a>
                    </div>
                </div>
            <?php else : ?>
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                        <div>
                            <h4 style="margin: 0 0 6px; font-size: 15px; color: #166534; display: flex; align-items: center; gap: 8px;">
                                <span>🎬</span>
                                <span><?php esc_html_e( 'Spot de Vídeo Pré-Live (Biblioteca de Media WordPress)', 'yetustream' ); ?></span>
                            </h4>
                            <p style="margin: 0 0 10px; font-size: 12.5px; color: #15803d; line-height: 1.45; max-width: 780px;">
                                <?php esc_html_e( 'Carregue um vídeo promocional / teaser (MP4) diretamente do WordPress. Ele passará em loop no player em mudo com botão de som enquanto a transmissão estiver agendada ou à espera de sinal. Assim que o OBS iniciar e o status passar para AO VIVO, o player comuta automaticamente para a transmissão ao vivo sem que o espetador precise de recarregar a página!', 'yetustream' ); ?>
                            </p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-top: 8px;">
                        <input type="text" id="ssl_prelive_video_url" name="_ssl_prelive_video_url" value="<?php echo esc_url( $prelive_video_url ); ?>" placeholder="https://seusite.com/wp-content/uploads/spot-promocional.mp4" class="regular-text" style="flex: 1; min-width: 300px;" />
                        <button type="button" class="button ssl-media-upload-btn" data-target="ssl_prelive_video_url" data-type="video" data-frame-title="Selecionar Vídeo Spot Pré-Live (MP4)" data-frame-btn="Usar este Vídeo">
                            📁 <?php esc_html_e( 'Escolher da Biblioteca', 'yetustream' ); ?>
                        </button>
                        <button type="button" class="button ssl-media-remove-btn" data-target="ssl_prelive_video_url" style="<?php echo empty( $prelive_video_url ) ? 'display: none;' : ''; ?> color: #b91c1c;">
                            ✕ <?php esc_html_e( 'Remover', 'yetustream' ); ?>
                        </button>
                    </div>

                    <div style="margin-top: 10px; display: flex; align-items: center; gap: 16px; font-size: 12.5px; color: #166534;">
                        <label style="display: flex; align-items: center; gap: 6px;">
                            <input type="checkbox" name="_ssl_prelive_loop" value="1" <?php checked( $prelive_loop, '1' ); ?> />
                            <span>🔁 <?php esc_html_e( 'Reproduzir spot em loop contínuo', 'yetustream' ); ?></span>
                        </label>
                        <span style="color: #64748b;">|</span>
                        <span>🔇 <?php esc_html_e( 'Inicia mutado (com botão pulsante "🔊 Ativar Som" para conformidade com navegadores móveis)', 'yetustream' ); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SECÇÃO 4: MARCA D'ÁGUA DA EMISSORA & BANNER DE PATROCINADOR -->
            <?php if ( ! $is_pro ) : ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 18px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                <span style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #000; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 12px;">⭐ EXCLUSIVO PRO</span>
                                <h4 style="margin: 0; font-size: 15px; color: #0f172a;">🏷️ <?php esc_html_e( 'Marca d\'Água da Emissora & Banners de Patrocinador', 'yetustream' ); ?></h4>
                            </div>
                            <p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.5; max-width: 780px;">
                                <?php esc_html_e( 'No YetuStream PRO, pode sobrepor o logótipo da sua emissora no canto do player e rentabilizar a transmissão com banners de patrocinador personalizáveis.', 'yetustream' ); ?>
                            </p>
                        </div>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-upgrade' ) ); ?>" class="button button-secondary" style="font-weight: 700; white-space: nowrap;">
                            ⭐ <?php esc_html_e( 'Conhecer YetuStream PRO', 'yetustream' ); ?>
                        </a>
                    </div>
                </div>
            <?php else : ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
                
                <!-- MARCA D'ÁGUA -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
                    <h4 style="margin: 0 0 10px; font-size: 14px; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                        <span>🏷️</span>
                        <span><?php esc_html_e( 'Logótipo da Emissora / Marca d\'Água (Bug)', 'yetustream' ); ?></span>
                    </h4>
                    <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 8px;">
                        <input type="text" id="ssl_watermark_url" name="_ssl_watermark_url" value="<?php echo esc_url( $watermark_url ); ?>" placeholder="URL do Logótipo (PNG Transparente)" class="widefat" />
                        <button type="button" class="button ssl-media-upload-btn" data-target="ssl_watermark_url" data-type="image" data-frame-title="Selecionar Marca d\'Água" data-frame-btn="Usar Imagem">📁</button>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div>
                            <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Posição:', 'yetustream' ); ?></label>
                            <select name="_ssl_watermark_position" class="widefat" style="margin-top: 2px;">
                                <option value="top-right" <?php selected( $watermark_position, 'top-right' ); ?>>Superior Direito</option>
                                <option value="top-left" <?php selected( $watermark_position, 'top-left' ); ?>>Superior Esquerdo</option>
                                <option value="bottom-right" <?php selected( $watermark_position, 'bottom-right' ); ?>>Inferior Direito</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Opacidade (%):', 'yetustream' ); ?></label>
                            <input type="number" min="20" max="100" name="_ssl_watermark_opacity" value="<?php echo esc_attr( $watermark_opacity ); ?>" class="widefat" style="margin-top: 2px;" />
                        </div>
                    </div>
                    <div style="margin-top: 8px;">
                        <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Link ao Clicar (Opcional):', 'yetustream' ); ?></label>
                        <input type="url" name="_ssl_watermark_link" value="<?php echo esc_url( $watermark_link ); ?>" placeholder="https://emissora.com" class="widefat" style="margin-top: 2px;" />
                    </div>
                </div>

                <!-- BANNER DE PATROCINADOR -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
                    <h4 style="margin: 0 0 10px; font-size: 14px; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                        <span>⭐</span>
                        <span><?php esc_html_e( 'Banner de Patrocinador Rentabilizável', 'yetustream' ); ?></span>
                    </h4>
                    <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 8px;">
                        <input type="text" id="ssl_sponsor_banner_url" name="_ssl_sponsor_banner_url" value="<?php echo esc_url( $sponsor_banner_url ); ?>" placeholder="URL do Banner (728x90 ou responsivo)" class="widefat" />
                        <button type="button" class="button ssl-media-upload-btn" data-target="ssl_sponsor_banner_url" data-type="image" data-frame-title="Selecionar Banner do Patrocinador" data-frame-btn="Usar Banner">📁</button>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div>
                            <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Link do Patrocinador:', 'yetustream' ); ?></label>
                            <input type="url" name="_ssl_sponsor_link" value="<?php echo esc_url( $sponsor_link ); ?>" placeholder="https://patrocinador.com" class="widefat" style="margin-top: 2px;" />
                        </div>
                        <div>
                            <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Duração da Exibição:', 'yetustream' ); ?></label>
                            <select name="_ssl_sponsor_duration" class="widefat" style="margin-top: 2px;">
                                <option value="0" <?php selected( $sponsor_duration, '0' ); ?>>Permanente (com botão fechar ✕)</option>
                                <option value="15" <?php selected( $sponsor_duration, '15' ); ?>>Auto-ocultar após 15 segundos</option>
                                <option value="30" <?php selected( $sponsor_duration, '30' ); ?>>Auto-ocultar após 30 segundos</option>
                                <option value="60" <?php selected( $sponsor_duration, '60' ); ?>>Auto-ocultar após 60 segundos</option>
                            </select>
                        </div>
                    </div>
                </div>

            </div>
            <?php endif; ?>

        </div>
        <?php
    }

    /**
     * Guarda os dados dos Metaboxes
     */
    public function save_meta_boxes( int $post_id, WP_Post $post ): void {
        // Verificação do Nonce
        if ( ! isset( $_POST['ssl_event_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ssl_event_nonce'] ), 'ssl_save_event_meta' ) ) {
            return;
        }

        // Evita gravação durante autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Verificação de permissões do utilizador
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Sanitização e validação estrita de plano PRO vs Lite
        if ( ! SSL_License::is_pro() ) {
            // Em Lite, bloqueia injeção de recursos comerciais
            $_POST['_ssl_scoreboard_theme'] = 'glassmorphism';
            $_POST['_ssl_prelive_video_url'] = '';
            $_POST['_ssl_watermark_url'] = '';
            $_POST['_ssl_sponsor_banner_url'] = '';
            if ( isset( $_POST['_ssl_access_type'] ) && 'ppv_woocommerce' === $_POST['_ssl_access_type'] ) {
                $_POST['_ssl_access_type'] = 'public';
            }
            $_POST['_ssl_sport_type'] = 'football';
        }

        // Sanitização e gravação dos campos
        $team_home = isset( $_POST['_ssl_team_home'] ) ? sanitize_text_field( wp_unslash( $_POST['_ssl_team_home'] ) ) : '';
        $team_away = isset( $_POST['_ssl_team_away'] ) ? sanitize_text_field( wp_unslash( $_POST['_ssl_team_away'] ) ) : '';

        update_post_meta( $post_id, '_ssl_team_home', $team_home );
        update_post_meta( $post_id, '_ssl_team_away', $team_away );

        if ( isset( $_POST['_ssl_team_home_logo'] ) ) {
            update_post_meta( $post_id, '_ssl_team_home_logo', esc_url_raw( wp_unslash( $_POST['_ssl_team_home_logo'] ) ) );
        }
        if ( isset( $_POST['_ssl_team_away_logo'] ) ) {
            update_post_meta( $post_id, '_ssl_team_away_logo', esc_url_raw( wp_unslash( $_POST['_ssl_team_away_logo'] ) ) );
        }

        if ( isset( $_POST['_ssl_score_home'] ) ) {
            update_post_meta( $post_id, '_ssl_score_home', absint( $_POST['_ssl_score_home'] ) );
        }
        if ( isset( $_POST['_ssl_score_away'] ) ) {
            update_post_meta( $post_id, '_ssl_score_away', absint( $_POST['_ssl_score_away'] ) );
        }
        if ( isset( $_POST['_ssl_match_period'] ) ) {
            update_post_meta( $post_id, '_ssl_match_period', sanitize_text_field( wp_unslash( $_POST['_ssl_match_period'] ) ) );
        }
        if ( isset( $_POST['_ssl_event_status'] ) ) {
            $status = sanitize_text_field( wp_unslash( $_POST['_ssl_event_status'] ) );
            if ( ! in_array( $status, array( 'scheduled', 'live', 'ended' ), true ) ) {
                $status = 'scheduled';
            }
            update_post_meta( $post_id, '_ssl_event_status', $status );
        }
        if ( isset( $_POST['_ssl_competition'] ) ) {
            update_post_meta( $post_id, '_ssl_competition', sanitize_text_field( wp_unslash( $_POST['_ssl_competition'] ) ) );
        }
        if ( isset( $_POST['_ssl_match_date'] ) ) {
            update_post_meta( $post_id, '_ssl_match_date', sanitize_text_field( wp_unslash( $_POST['_ssl_match_date'] ) ) );
        }
        if ( isset( $_POST['_ssl_stadium'] ) ) {
            update_post_meta( $post_id, '_ssl_stadium', sanitize_text_field( wp_unslash( $_POST['_ssl_stadium'] ) ) );
        }
        if ( isset( $_POST['_ssl_sport_type'] ) ) {
            $sport = sanitize_key( wp_unslash( $_POST['_ssl_sport_type'] ) );
            $valid_sports = array( 'football', 'futsal', 'basketball', 'handball', 'volleyball' );
            if ( ! in_array( $sport, $valid_sports, true ) ) {
                $sport = 'football';
            }
            update_post_meta( $post_id, '_ssl_sport_type', $sport );
        }
        if ( isset( $_POST['_ssl_vod_replay_url'] ) ) {
            update_post_meta( $post_id, '_ssl_vod_replay_url', esc_url_raw( wp_unslash( $_POST['_ssl_vod_replay_url'] ) ) );
        }
        if ( isset( $_POST['_ssl_access_type'] ) ) {
            $access = sanitize_text_field( wp_unslash( $_POST['_ssl_access_type'] ) );
            if ( ! in_array( $access, array( 'public', 'logged_in', 'ppv_woocommerce' ), true ) ) {
                $access = 'public';
            }
            update_post_meta( $post_id, '_ssl_access_type', $access );
        }
        if ( isset( $_POST['_ssl_wc_product_id'] ) ) {
            update_post_meta( $post_id, '_ssl_wc_product_id', absint( $_POST['_ssl_wc_product_id'] ) );
        }
        if ( isset( $_POST['_ssl_wc_season_pass_id'] ) ) {
            update_post_meta( $post_id, '_ssl_wc_season_pass_id', absint( $_POST['_ssl_wc_season_pass_id'] ) );
        }

        // Configurações do Customizador do Player, Scoreboard e Spot Pré-Live
        if ( isset( $_POST['_ssl_scoreboard_enabled'] ) ) {
            update_post_meta( $post_id, '_ssl_scoreboard_enabled', sanitize_text_field( wp_unslash( $_POST['_ssl_scoreboard_enabled'] ) ) );
        }
        if ( isset( $_POST['_ssl_scoreboard_theme'] ) ) {
            $theme = sanitize_key( wp_unslash( $_POST['_ssl_scoreboard_theme'] ) );
            $valid_themes = array( 'default', 'glassmorphism', 'broadcast-dark', 'minimal-clean', 'neon-cyber', 'retro-vintage', 'stadium-bold' );
            if ( ! in_array( $theme, $valid_themes, true ) ) {
                $theme = 'glassmorphism';
            }
            update_post_meta( $post_id, '_ssl_scoreboard_theme', $theme );
        }
        if ( isset( $_POST['_ssl_scoreboard_position'] ) ) {
            $pos = sanitize_key( wp_unslash( $_POST['_ssl_scoreboard_position'] ) );
            $valid_positions = array( 'top-left', 'top-right', 'bottom-left', 'bottom-right' );
            if ( ! in_array( $pos, $valid_positions, true ) ) {
                $pos = 'top-left';
            }
            update_post_meta( $post_id, '_ssl_scoreboard_position', $pos );
        }
        if ( isset( $_POST['_ssl_scoreboard_size'] ) ) {
            $size = sanitize_key( wp_unslash( $_POST['_ssl_scoreboard_size'] ) );
            $valid_sizes = array( 'compact', 'normal', 'large' );
            if ( ! in_array( $size, $valid_sizes, true ) ) {
                $size = 'normal';
            }
            update_post_meta( $post_id, '_ssl_scoreboard_size', $size );
        }

        // Flags de visibilidade (checkboxes: se não vier no $_POST, grava '0')
        update_post_meta( $post_id, '_ssl_show_logos', ! empty( $_POST['_ssl_show_logos'] ) ? '1' : '0' );
        update_post_meta( $post_id, '_ssl_show_team_names', ! empty( $_POST['_ssl_show_team_names'] ) ? '1' : '0' );
        update_post_meta( $post_id, '_ssl_show_period', ! empty( $_POST['_ssl_show_period'] ) ? '1' : '0' );
        update_post_meta( $post_id, '_ssl_show_clock', ! empty( $_POST['_ssl_show_clock'] ) ? '1' : '0' );
        update_post_meta( $post_id, '_ssl_show_viewers', ! empty( $_POST['_ssl_show_viewers'] ) ? '1' : '0' );
        update_post_meta( $post_id, '_ssl_show_live_badge', ! empty( $_POST['_ssl_show_live_badge'] ) ? '1' : '0' );
        update_post_meta( $post_id, '_ssl_allow_viewer_toggle', ! empty( $_POST['_ssl_allow_viewer_toggle'] ) ? '1' : '0' );

        // Spot de Vídeo Pré-Live
        if ( isset( $_POST['_ssl_prelive_video_url'] ) ) {
            update_post_meta( $post_id, '_ssl_prelive_video_url', esc_url_raw( wp_unslash( $_POST['_ssl_prelive_video_url'] ) ) );
        }
        update_post_meta( $post_id, '_ssl_prelive_loop', ! empty( $_POST['_ssl_prelive_loop'] ) ? '1' : '0' );

        // Marca d'água da Emissora
        if ( isset( $_POST['_ssl_watermark_url'] ) ) {
            update_post_meta( $post_id, '_ssl_watermark_url', esc_url_raw( wp_unslash( $_POST['_ssl_watermark_url'] ) ) );
        }
        if ( isset( $_POST['_ssl_watermark_position'] ) ) {
            update_post_meta( $post_id, '_ssl_watermark_position', sanitize_text_field( wp_unslash( $_POST['_ssl_watermark_position'] ) ) );
        }
        if ( isset( $_POST['_ssl_watermark_opacity'] ) ) {
            update_post_meta( $post_id, '_ssl_watermark_opacity', absint( $_POST['_ssl_watermark_opacity'] ) );
        }
        if ( isset( $_POST['_ssl_watermark_link'] ) ) {
            update_post_meta( $post_id, '_ssl_watermark_link', esc_url_raw( wp_unslash( $_POST['_ssl_watermark_link'] ) ) );
        }

        // Banner de Patrocinador
        if ( isset( $_POST['_ssl_sponsor_banner_url'] ) ) {
            update_post_meta( $post_id, '_ssl_sponsor_banner_url', esc_url_raw( wp_unslash( $_POST['_ssl_sponsor_banner_url'] ) ) );
        }
        if ( isset( $_POST['_ssl_sponsor_link'] ) ) {
            update_post_meta( $post_id, '_ssl_sponsor_link', esc_url_raw( wp_unslash( $_POST['_ssl_sponsor_link'] ) ) );
        }
        if ( isset( $_POST['_ssl_sponsor_duration'] ) ) {
            update_post_meta( $post_id, '_ssl_sponsor_duration', absint( $_POST['_ssl_sponsor_duration'] ) );
        }

        // Garantir slug e stream key únicos caso ainda não existam
        $slug = get_post_meta( $post_id, '_ssl_channel_slug', true );
        if ( empty( $slug ) ) {
            $slug = ! empty( $_POST['_ssl_channel_slug'] )
                ? sanitize_title( wp_unslash( $_POST['_ssl_channel_slug'] ) )
                : 'jogo_' . $post_id . '_' . substr( wp_hash( (string) $post_id . time() ), 0, 6 );
            update_post_meta( $post_id, '_ssl_channel_slug', $slug );
        }

        $key = get_post_meta( $post_id, '_ssl_stream_key', true );
        if ( empty( $key ) || ! empty( $_POST['ssl_regenerate_key_flag'] ) ) {
            $key = wp_generate_password( 32, false );
            update_post_meta( $post_id, '_ssl_stream_key', $key );
        }

        $op_token = get_post_meta( $post_id, '_ssl_operator_token', true );
        if ( empty( $op_token ) ) {
            $op_token = wp_generate_password( 32, false );
            update_post_meta( $post_id, '_ssl_operator_token', $op_token );
        }

        // Auto-Preenchimento do Título se estiver vazio
        if ( empty( $post->post_title ) && ( ! empty( $team_home ) || ! empty( $team_away ) ) ) {
            $auto_title = trim( "$team_home vs $team_away" );
            remove_action( 'save_post_sport_event', array( $this, 'save_meta_boxes' ), 10 );
            wp_update_post( array(
                'ID'         => $post_id,
                'post_title' => $auto_title,
            ) );
            add_action( 'save_post_sport_event', array( $this, 'save_meta_boxes' ), 10, 2 );
        }
    }

    /**
     * Regista colunas personalizadas na listagem de Eventos Desportivos
     */
    public function register_custom_columns( array $columns ): array {
        $new_columns = array();
        $new_columns['cb']             = $columns['cb'];
        $new_columns['title']          = __( 'Título / Jogo', 'yetustream' );
        $new_columns['competition']    = __( 'Competição', 'yetustream' );
        $new_columns['score']          = __( 'Placar', 'yetustream' );
        $new_columns['status']         = __( 'Estado', 'yetustream' );
        $new_columns['obs_key']        = __( 'Chave OBS Studio', 'yetustream' );
        $new_columns['access']         = __( 'Acesso', 'yetustream' );
        $new_columns['quick_actions']  = __( 'Ações Rápidas', 'yetustream' );
        $new_columns['date']           = $columns['date'];
        return $new_columns;
    }

    /**
     * Renderiza o conteúdo das colunas personalizadas
     */
    public function render_custom_columns( string $column, int $post_id ): void {
        switch ( $column ) {
            case 'competition':
                $comp = get_post_meta( $post_id, '_ssl_competition', true );
                echo esc_html( $comp ?: '—' );
                break;

            case 'score':
                $home = (int) get_post_meta( $post_id, '_ssl_score_home', true );
                $away = (int) get_post_meta( $post_id, '_ssl_score_away', true );
                $per  = get_post_meta( $post_id, '_ssl_match_period', true ) ?: '1ª Parte';
                echo '<strong style="font-size: 15px;">' . esc_html( "$home - $away" ) . '</strong><br><small style="color: #64748b;">' . esc_html( $per ) . '</small>';
                break;

            case 'status':
                $status = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
                if ( 'live' === $status ) {
                    echo '<span style="background: #dc2626; color: #fff; padding: 3px 8px; border-radius: 12px; font-weight: 700; font-size: 11px;">🔴 AO VIVO</span>';
                } elseif ( 'ended' === $status ) {
                    echo '<span style="background: #64748b; color: #fff; padding: 3px 8px; border-radius: 12px; font-weight: 700; font-size: 11px;">🏁 Terminado</span>';
                } else {
                    echo '<span style="background: #f1f5f9; color: #475569; padding: 3px 8px; border-radius: 12px; font-weight: 700; font-size: 11px;">⏳ Agendado</span>';
                }
                break;

            case 'obs_key':
                $slug = get_post_meta( $post_id, '_ssl_channel_slug', true );
                $key  = get_post_meta( $post_id, '_ssl_stream_key', true );

                if ( empty( $slug ) || empty( $key ) ) {
                    echo '<span style="color: #94a3b8; font-size: 11px;">' . esc_html__( 'Gerada ao publicar', 'yetustream' ) . '</span>';
                    break;
                }

                // Apenas utilizadores autorizados a editar este evento podem copiar a chave
                if ( ! current_user_can( 'edit_post', $post_id ) ) {
                    echo '<code style="font-size: 11px;">' . esc_html( $slug ) . '?key=••••••••</code>';
                    break;
                }

                $obs_val = $slug . '?key=' . $key;
                ?>
                <div style="display: flex; gap: 4px; align-items: center;">
                    <input type="password" readonly value="<?php echo esc_attr( $obs_val ); ?>" style="width: 140px; font-size: 11px; font-family: monospace; background: #f8fafc; padding: 2px 4px;" onclick="this.type='text'; this.select();" onblur="this.type='password';" title="<?php esc_attr_e( 'Clique para visualizar ou copiar', 'yetustream' ); ?>" />
                    <button type="button" class="button button-small ssl-copy-btn" data-clipboard="<?php echo esc_attr( $obs_val ); ?>" title="<?php esc_attr_e( 'Copiar Chave para o OBS', 'yetustream' ); ?>">📋</button>
                </div>
                <?php
                break;

            case 'access':
                $access = get_post_meta( $post_id, '_ssl_access_type', true ) ?: 'public';
                if ( 'ppv_woocommerce' === $access ) {
                    echo '<span style="color: #0284c7; font-weight: 700;">🎟️ Pay-Per-View</span>';
                } elseif ( 'logged_in' === $access ) {
                    echo '<span>👤 Registados</span>';
                } else {
                    echo '<span style="color: #16a34a;">🌍 Livre</span>';
                }
                break;

            case 'quick_actions':
                $admin_op = admin_url( 'edit.php?post_type=sport_event&page=ssl-operator&event_id=' . $post_id );
                $mob_op   = SSL_Operator::get_public_operator_url( $post_id );
                $view_url = get_permalink( $post_id );
                ?>
                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                    <a href="<?php echo esc_url( $admin_op ); ?>" class="button button-small" title="Abrir Consola do Operador">⚽ Placar</a>
                    <button type="button" class="button button-small ssl-copy-btn" data-clipboard="<?php echo esc_attr( $mob_op ); ?>" title="Copiar link do telemóvel para WhatsApp">📱 WhatsApp</button>
                    <a href="<?php echo esc_url( $view_url ); ?>" target="_blank" class="button button-small" title="Ver Jogo no Site">👁️ Ver</a>
                </div>
                <?php
                break;
        }
    }
}
