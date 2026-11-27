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

        // Garante que as metaboxes essenciais do YetuStream nunca sejam ocultadas nas Opções de Tela
        add_filter( 'hidden_meta_boxes', array( $this, 'ensure_essential_metaboxes_visible' ), 10, 2 );
        add_filter( 'default_hidden_meta_boxes', array( $this, 'ensure_essential_metaboxes_visible' ), 10, 2 );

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
     * Garante que as metaboxes vitais do YetuStream fiquem sempre visíveis
     * no ecrã de edição de sport_event, mesmo se o utilizador as tiver ocultado
     * inadvertidamente nas Opções de Tela do WordPress.
     *
     * @param array                 $hidden Lista de IDs de metaboxes ocultas.
     * @param WP_Screen|string|null $screen Ecrã atual do WordPress.
     * @return array
     */
    public function ensure_essential_metaboxes_visible( $hidden, $screen ): array {
        if ( ! is_array( $hidden ) ) {
            $hidden = array();
        }

        $is_sport_event = false;
        if ( is_object( $screen ) && isset( $screen->post_type ) && 'sport_event' === $screen->post_type ) {
            $is_sport_event = true;
        } elseif ( is_string( $screen ) && 'sport_event' === $screen ) {
            $is_sport_event = true;
        }

        if ( $is_sport_event ) {
            $essential = array(
                'ssl_match_details',
                'ssl_broadcaster_box',
                'ssl_player_customizer_box',
                'ssl_access_box',
            );
            $hidden = array_values( array_diff( $hidden, $essential ) );
        }

        return $hidden;
    }

    /**
     * Regista o CPT 'sport_event'
     */
    public function register_post_type(): void {
        $labels = array(
            'name'                  => _x( 'Sports Events', 'Post type general name', 'yetustream' ),
            'singular_name'         => _x( 'Sports Event', 'Post type singular name', 'yetustream' ),
            'menu_name'             => _x( 'YetuStream', 'Admin Menu text', 'yetustream' ),
            'name_admin_bar'        => _x( 'YetuStream Event', 'Add New on Toolbar', 'yetustream' ),
            'add_new'               => __( 'Add New Match / Event', 'yetustream' ),
            'add_new_item'          => __( 'Add New Sports Event', 'yetustream' ),
            'new_item'              => __( 'New Sports Event', 'yetustream' ),
            'edit_item'             => __( 'Edit Sports Event', 'yetustream' ),
            'view_item'             => __( 'View Sports Event', 'yetustream' ),
            'all_items'             => __( 'All Events', 'yetustream' ),
            'search_items'          => __( 'Search Events', 'yetustream' ),
            'not_found'             => __( 'No sports events found.', 'yetustream' ),
            'not_found_in_trash'    => __( 'No events found in Trash.', 'yetustream' ),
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
                    'i18n'    => array(
                        'mediaLibraryError'   => __( 'WordPress media library is not loaded.', 'yetustream' ),
                        'confirmRegenKey'     => __( 'Warning: Regenerating the stream key will immediately stop any active broadcast in OBS. Do you want to continue?', 'yetustream' ),
                        'newKeyGenerated'     => __( 'New key generated! Save or update this post to activate the key on the server.', 'yetustream' ),
                        'confirmCreateTicket' => __( 'Do you want to create a WooCommerce virtual ticket product with price %price% for this match?', 'yetustream' ),
                        'creatingTicket'      => __( '⏳ Creating ticket...', 'yetustream' ),
                        'createTicketBtn'     => __( '🎟️ Create Ticket', 'yetustream' ),
                        'ticketCreated'       => __( 'Digital ticket created successfully!', 'yetustream' ),
                        'ticketFailed'        => __( 'Failed to create ticket.', 'yetustream' ),
                        'commError'           => __( 'Communication error while creating ticket.', 'yetustream' ),
                        'restNotConfigured'   => __( 'Error: REST endpoint not configured.', 'yetustream' ),
                        'syncing'             => __( 'Syncing with stream...', 'yetustream' ),
                        'scoreUpdated'        => __( '✅ Score updated in real time!', 'yetustream' ),
                        'syncFailed'          => __( '❌ Update failed. Please check your session.', 'yetustream' ),
                        'copied'              => __( 'Copied to clipboard!', 'yetustream' ),
                    ),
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
            __( '⚽ Live Match Details & Scoreboard', 'yetustream' ),
            array( $this, 'render_match_details_metabox' ),
            'sport_event',
            'normal',
            'high'
        );

        add_meta_box(
            'ssl_broadcaster_box',
            __( '📡 Broadcast Parameters for Operator (OBS Studio / vMix / Browser)', 'yetustream' ),
            array( $this, 'render_broadcaster_metabox' ),
            'sport_event',
            'normal',
            'high'
        );

        add_meta_box(
            'ssl_access_box',
            __( '🔒 Access Control & Pay-Per-View', 'yetustream' ),
            array( $this, 'render_access_metabox' ),
            'sport_event',
            'side',
            'default'
        );

        add_meta_box(
            'ssl_player_customizer_box',
            __( '🎨 Player, Scoreboard & Pre-Live Spot Customizer', 'yetustream' ),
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

        $team_home       = get_post_meta( $post->ID, '_ssl_team_home', true ) ?: '';
        $team_away       = get_post_meta( $post->ID, '_ssl_team_away', true ) ?: '';
        $team_home_short = get_post_meta( $post->ID, '_ssl_team_home_short', true ) ?: '';
        $team_away_short = get_post_meta( $post->ID, '_ssl_team_away_short', true ) ?: '';
        $team_home_logo  = get_post_meta( $post->ID, '_ssl_team_home_logo', true ) ?: '';
        $team_away_logo  = get_post_meta( $post->ID, '_ssl_team_away_logo', true ) ?: '';
        $score_home   = (int) get_post_meta( $post->ID, '_ssl_score_home', true );
        $score_away   = (int) get_post_meta( $post->ID, '_ssl_score_away', true );
        $match_period = get_post_meta( $post->ID, '_ssl_match_period', true ) ?: __( '1st Half', 'yetustream' );
        $event_status = get_post_meta( $post->ID, '_ssl_event_status', true ) ?: 'scheduled';
        $competition  = get_post_meta( $post->ID, '_ssl_competition', true ) ?: '';
        $match_date   = get_post_meta( $post->ID, '_ssl_match_date', true ) ?: '';
        $stadium      = get_post_meta( $post->ID, '_ssl_stadium', true ) ?: '';
        $sport_type   = get_post_meta( $post->ID, '_ssl_sport_type', true ) ?: 'football';
        $vod_url      = get_post_meta( $post->ID, '_ssl_vod_replay_url', true ) ?: '';
        $vod_duration = (int) get_post_meta( $post->ID, '_ssl_vod_duration', true );
        $vod_duration_str = '';
        if ( $vod_duration > 0 ) {
            $hours = floor( $vod_duration / 3600 );
            $mins  = floor( ( $vod_duration % 3600 ) / 60 );
            $secs  = $vod_duration % 60;
            $vod_duration_str = ( $hours > 0 ) ? sprintf( '%02d:%02d:%02d', $hours, $mins, $secs ) : sprintf( '%02d:%02d', $mins, $secs );
        }

        $sports = array(
            'football'   => '⚽ ' . __( 'Football / Soccer', 'yetustream' ),
            'basketball' => '🏀 ' . __( 'Basketball', 'yetustream' ),
            'futsal'     => '⚽ ' . __( 'Futsal', 'yetustream' ),
            'handball'   => '🤾 ' . __( 'Handball', 'yetustream' ),
            'volleyball' => '🏐 ' . __( 'Volleyball', 'yetustream' ),
        );

        $periods = array( __( '1st Half', 'yetustream' ), __( 'Halftime', 'yetustream' ), __( '2nd Half', 'yetustream' ), __( 'Extra Time', 'yetustream' ), __( 'Penalties', 'yetustream' ), __( 'Ended', 'yetustream' ) );
        if ( 'basketball' === $sport_type ) {
            $periods = array( __( '1st Quarter', 'yetustream' ), __( '2nd Quarter', 'yetustream' ), __( 'Halftime', 'yetustream' ), __( '3rd Quarter', 'yetustream' ), __( '4th Quarter', 'yetustream' ), __( 'Overtime', 'yetustream' ), __( 'Ended', 'yetustream' ) );
        }
        $is_pro = SSL_License::is_pro();
        ?>
        <div class="ssl-admin-scoreboard-box">

            <!-- BANNER DE IDENTIFICAÇÃO DO PLANO (PRO vs LITE) -->
            <?php if ( $is_pro ) : ?>
                <div class="ssl-plan-banner ssl-plan-banner-pro" style="background: linear-gradient(135deg, #064e3b 0%, #065f46 100%); color: #fff; padding: 12px 18px; border-radius: 8px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="background: #10b981; color: #fff; font-size: 11px; font-weight: 800; padding: 3px 8px; border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px;">YetuStream PRO 🏆</span>
                        <span style="font-size: 13px; color: #ecfdf5; font-weight: 600;"><?php esc_html_e( 'PRO active — all 5 scoreboard themes, 5 sports, Pre-Live Video Spot, and WooCommerce Pay-Per-View are unlocked.', 'yetustream' ); ?></span>
                    </div>
                </div>
            <?php else : ?>
                <div class="ssl-plan-banner ssl-plan-banner-lite" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff; padding: 14px 18px; border-radius: 8px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; border: 1px solid #334155;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span style="background: #0284c7; color: #fff; font-size: 11px; font-weight: 800; padding: 3px 8px; border-radius: 20px; text-transform: uppercase;">YetuStream LITE</span>
                        <div>
                            <strong style="color: #f8fafc; font-size: 13.5px;"><?php esc_html_e( 'Lite Plan Active (1 Concurrent Match)', 'yetustream' ); ?></strong>
                            <p style="margin: 2px 0 0; color: #94a3b8; font-size: 12px;"><?php esc_html_e( 'Options marked [⭐ PRO] (extra sports, TV themes, Pre-Live Video Spot, and WooCommerce PPV) require YetuStream PRO.', 'yetustream' ); ?></p>
                        </div>
                    </div>
                    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-upgrade' ) ); ?>" class="button button-primary" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #000; border: none; font-weight: 800; font-size: 12px; padding: 4px 14px;">
                        ⭐ <?php esc_html_e( 'Unlock PRO', 'yetustream' ); ?> ➔
                    </a>
                </div>
            <?php endif; ?>

            <!-- Dica Rápida para o Operador OBS -->
            <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 22px;">⚡</span>
                    <span style="font-size: 13px; color: #1e40af;">
                        <strong><?php esc_html_e( 'Ready for OBS?', 'yetustream' ); ?></strong>
                        <?php esc_html_e( 'The RTMP Server and Stream Key for this match are ready below in', 'yetustream' ); ?>
                        <strong style="color: #0f172a;"><?php esc_html_e( 'Broadcast Parameters for Operator', 'yetustream' ); ?></strong>.
                    </span>
                </div>
                <a href="#ssl_broadcaster_box" class="button button-secondary" style="font-weight: 700; white-space: nowrap;">
                    ⬇️ <?php esc_html_e( 'Copy OBS Stream Key', 'yetustream' ); ?>
                </a>
            </div>

            <!-- Linha 1: Desporto, Torneio, Data e Estádio -->
            <div style="display: grid; grid-template-columns: 180px 1fr 1fr 1fr; gap: 14px; margin-bottom: 18px; background: #fff; padding: 14px; border: 1px solid #cbd5e1; border-radius: 8px;">
                <div>
                    <label for="ssl_sport_type"><strong>🏅 <?php esc_html_e( 'Sport / Discipline:', 'yetustream' ); ?></strong></label>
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
                    <label for="ssl_competition"><strong>🏆 <?php esc_html_e( 'Competition / Tournament:', 'yetustream' ); ?></strong></label>
                    <input type="text" id="ssl_competition" name="_ssl_competition" value="<?php echo esc_attr( $competition ); ?>" placeholder="Ex: Premier League / Champions Cup" class="widefat" style="margin-top: 4px;" />
                </div>
                <div>
                    <label for="ssl_match_date"><strong>📅 <?php esc_html_e( 'Date & Time (Kickoff):', 'yetustream' ); ?></strong></label>
                    <input type="datetime-local" id="ssl_match_date" name="_ssl_match_date" value="<?php echo esc_attr( $match_date ); ?>" class="widefat" style="margin-top: 4px;" />
                </div>
                <div>
                    <label for="ssl_stadium"><strong>🏟️ <?php esc_html_e( 'Stadium / Venue:', 'yetustream' ); ?></strong></label>
                    <input type="text" id="ssl_stadium" name="_ssl_stadium" value="<?php echo esc_attr( $stadium ); ?>" placeholder="Ex: Wembley Stadium" class="widefat" style="margin-top: 4px;" />
                </div>
            </div>

            <!-- Linha 2: Equipas, Emblemas e Placar Gigante -->
            <div class="ssl-score-row">
                <div class="ssl-team-control">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                        <label for="ssl_team_home"><strong>🏠 <?php esc_html_e( 'Home Team', 'yetustream' ); ?></strong></label>
                        <div class="ssl-logo-wrap" style="display: flex; align-items: center; gap: 6px;">
                            <input type="hidden" id="ssl_team_home_logo" name="_ssl_team_home_logo" value="<?php echo esc_url( $team_home_logo ); ?>" />
                            <img id="ssl-home-logo-preview" src="<?php echo esc_url( $team_home_logo ); ?>" alt="Home Crest" style="<?php echo empty( $team_home_logo ) ? 'display: none;' : ''; ?> width: 28px; height: 28px; object-fit: contain; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff;" />
                            <button type="button" class="button button-small ssl-media-upload-btn" data-target="ssl_team_home_logo" data-preview="ssl-home-logo-preview">🛡️ <?php esc_html_e( 'Crest', 'yetustream' ); ?></button>
                            <button type="button" class="button button-small ssl-media-remove-btn" data-target="ssl_team_home_logo" data-preview="ssl-home-logo-preview" style="<?php echo empty( $team_home_logo ) ? 'display: none;' : ''; ?> color: #b91c1c;">✕</button>
                        </div>
                    </div>
                    <input type="text" id="ssl_team_home" name="_ssl_team_home" value="<?php echo esc_attr( $team_home ); ?>" placeholder="Ex: Manchester City" class="widefat ssl-team-input" style="font-weight: 700; font-size: 15px;" />
                    <div style="margin-top: 6px; display: flex; align-items: center; gap: 6px;">
                        <label for="ssl_team_home_short" style="font-size: 11px; color: #64748b; font-weight: 600; white-space: nowrap;"><?php esc_html_e( 'Short name / Sigla:', 'yetustream' ); ?></label>
                        <input type="text" id="ssl_team_home_short" name="_ssl_team_home_short" value="<?php echo esc_attr( $team_home_short ); ?>" placeholder="Ex: MCI" maxlength="6" style="width: 80px; font-size: 11px; text-transform: uppercase; font-weight: 700; padding: 2px 6px; text-align: center;" />
                    </div>
                    <div class="ssl-score-counter">
                        <button type="button" class="button ssl-score-btn" data-target="ssl_score_home" data-change="-1">-</button>
                        <input type="number" id="ssl_score_home" name="_ssl_score_home" value="<?php echo esc_attr( $score_home ); ?>" min="0" class="ssl-score-input" />
                        <button type="button" class="button button-primary ssl-score-btn" data-target="ssl_score_home" data-change="1">+</button>
                    </div>
                </div>

                <div class="ssl-vs-badge" style="font-size: 16px; font-weight: 900; background: #0f172a; color: #38bdf8;">VS</div>

                <div class="ssl-team-control">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                        <label for="ssl_team_away"><strong>✈️ <?php esc_html_e( 'Away Team', 'yetustream' ); ?></strong></label>
                        <div class="ssl-logo-wrap" style="display: flex; align-items: center; gap: 6px;">
                            <input type="hidden" id="ssl_team_away_logo" name="_ssl_team_away_logo" value="<?php echo esc_url( $team_away_logo ); ?>" />
                            <img id="ssl-away-logo-preview" src="<?php echo esc_url( $team_away_logo ); ?>" alt="Away Crest" style="<?php echo empty( $team_away_logo ) ? 'display: none;' : ''; ?> width: 28px; height: 28px; object-fit: contain; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff;" />
                            <button type="button" class="button button-small ssl-media-upload-btn" data-target="ssl_team_away_logo" data-preview="ssl-away-logo-preview">🛡️ <?php esc_html_e( 'Crest', 'yetustream' ); ?></button>
                            <button type="button" class="button button-small ssl-media-remove-btn" data-target="ssl_team_away_logo" data-preview="ssl-away-logo-preview" style="<?php echo empty( $team_away_logo ) ? 'display: none;' : ''; ?> color: #b91c1c;">✕</button>
                        </div>
                    </div>
                    <input type="text" id="ssl_team_away" name="_ssl_team_away" value="<?php echo esc_attr( $team_away ); ?>" placeholder="Ex: Real Madrid" class="widefat ssl-team-input" style="font-weight: 700; font-size: 15px;" />
                    <div style="margin-top: 6px; display: flex; align-items: center; gap: 6px;">
                        <label for="ssl_team_away_short" style="font-size: 11px; color: #64748b; font-weight: 600; white-space: nowrap;"><?php esc_html_e( 'Short name / Sigla:', 'yetustream' ); ?></label>
                        <input type="text" id="ssl_team_away_short" name="_ssl_team_away_short" value="<?php echo esc_attr( $team_away_short ); ?>" placeholder="Ex: RMA" maxlength="6" style="width: 80px; font-size: 11px; text-transform: uppercase; font-weight: 700; padding: 2px 6px; text-align: center;" />
                    </div>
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
                    <label for="ssl_match_period"><strong>⏱️ <?php esc_html_e( 'Match Period:', 'yetustream' ); ?></strong></label>
                    <select id="ssl_match_period" name="_ssl_match_period" class="widefat" style="margin-top: 4px;">
                        <?php foreach ( $periods as $p ) : ?>
                            <option value="<?php echo esc_attr( $p ); ?>" <?php selected( $match_period, $p ); ?>><?php echo esc_html( $p ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="ssl_event_status"><strong>📡 <?php esc_html_e( 'Broadcast Status:', 'yetustream' ); ?></strong></label>
                    <select id="ssl_event_status" name="_ssl_event_status" class="widefat" style="margin-top: 4px;">
                        <option value="scheduled" <?php selected( $event_status, 'scheduled' ); ?>>⏳ <?php esc_html_e( 'Scheduled (Waiting for Signal)', 'yetustream' ); ?></option>
                        <option value="live" <?php selected( $event_status, 'live' ); ?>>🔴 <?php esc_html_e( 'LIVE / On Air', 'yetustream' ); ?></option>
                        <option value="ended" <?php selected( $event_status, 'ended' ); ?>>🏁 <?php esc_html_e( 'Ended', 'yetustream' ); ?></option>
                    </select>
                </div>
            </div>

            <!-- Linha 4: Gravação / Repetição VoD Pós-Jogo (PRO) -->
            <div style="margin-top: 18px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 14px;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                    <label for="ssl_vod_replay_url"><strong>📹 <?php esc_html_e( 'Full Recording / VoD Replay URL:', 'yetustream' ); ?></strong></label>
                    <?php if ( ! empty( $vod_url ) ) : ?>
                        <span style="background: #10b981; color: #fff; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 12px;">
                            ✅ <?php esc_html_e( 'VoD Ready', 'yetustream' ); ?><?php echo ! empty( $vod_duration_str ) ? ' (' . esc_html( $vod_duration_str ) . ')' : ''; ?>
                        </span>
                    <?php elseif ( 'live' === $event_status ) : ?>
                        <span style="background: #ef4444; color: #fff; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 12px;">
                            ⏺️ <?php esc_html_e( 'Auto-Recording Active on Media Plane', 'yetustream' ); ?>
                        </span>
                    <?php else : ?>
                        <span style="background: #64748b; color: #fff; font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 12px;">
                            ⏳ <?php esc_html_e( 'Auto-populated when live ends', 'yetustream' ); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 8px; margin-top: 6px;">
                    <input type="url" id="ssl_vod_replay_url" name="_ssl_vod_replay_url" value="<?php echo esc_url( $vod_url ); ?>" placeholder="Ex: https://live.bolayetu.com/recordings/match_423.mp4" class="widefat" />
                    <?php if ( ! empty( $vod_url ) ) : ?>
                        <a href="<?php echo esc_url( $vod_url ); ?>" target="_blank" rel="noopener" class="button button-secondary" style="white-space: nowrap;">
                            ▶ <?php esc_html_e( 'Preview Video', 'yetustream' ); ?>
                        </a>
                    <?php endif; ?>
                </div>
                <p class="description" style="margin-top: 4px; font-size: 12px; color: #64748b;">
                    <?php esc_html_e( 'When the match status changes to "Ended", the player automatically plays this recording. MediaMTX populates this automatically via webhook.', 'yetustream' ); ?>
                </p>
            </div>

            <!-- Linha 5: Escalações das Equipas (Lineups - Titulares & Suplentes) -->
            <?php
            $lineups_home = get_post_meta( $post->ID, '_ssl_lineups_home', true );
            $lineups_away = get_post_meta( $post->ID, '_ssl_lineups_away', true );
            ?>
            <div style="margin-top: 18px; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 8px; padding: 14px;">
                <label><strong>👥 <?php esc_html_e( 'Match Lineups / Rosters (Starting XI & Bench):', 'yetustream' ); ?></strong></label>
                <p class="description" style="margin: 2px 0 8px; font-size: 12px; color: #64748b;">
                    <?php esc_html_e( 'Enter one player per line (e.g., "1 - Hugo Marques (GK)" or "10 - Gilberto"). Display on frontend with [yetustream_lineups].', 'yetustream' ); ?>
                </p>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 6px;">
                    <div>
                        <span style="font-weight: 700; font-size: 12px; color: #0f172a;"><?php esc_html_e( 'Home Team Squad:', 'yetustream' ); ?></span>
                        <textarea name="_ssl_lineups_home" rows="5" class="widefat" style="font-family: monospace; font-size: 12px; margin-top: 4px;" placeholder="1 - Player 1 (GK)&#10;4 - Player 2&#10;10 - Player 3"><?php echo esc_textarea( $lineups_home ); ?></textarea>
                    </div>
                    <div>
                        <span style="font-weight: 700; font-size: 12px; color: #0f172a;"><?php esc_html_e( 'Away Team Squad:', 'yetustream' ); ?></span>
                        <textarea name="_ssl_lineups_away" rows="5" class="widefat" style="font-family: monospace; font-size: 12px; margin-top: 4px;" placeholder="1 - Player 1 (GK)&#10;5 - Player 2&#10;9 - Player 3"><?php echo esc_textarea( $lineups_away ); ?></textarea>
                    </div>
                </div>
            </div>

            <div class="ssl-fast-sync-notice" style="margin-top: 14px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <button type="button" id="ssl-sync-score-now" class="button button-secondary">
                        ⚡ <?php esc_html_e( 'Sync Score Now (Without Page Reload)', 'yetustream' ); ?>
                    </button>
                    <span id="ssl-sync-status" style="margin-left: 10px; font-size: 13px; font-weight: 600;"></span>
                </div>
                <small style="color: #64748b;"><?php esc_html_e( 'Public players check for score and clock updates every 3.5 seconds.', 'yetustream' ); ?></small>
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

        // Configurações de Fonte Externa & Fallback Imediato
        $global_mode         = get_option( 'ssl_stream_mode', 'mediamtx' );
        $stream_source       = get_post_meta( $post->ID, '_ssl_stream_source', true ) ?: 'global';
        $external_provider   = get_post_meta( $post->ID, '_ssl_external_provider', true ) ?: 'auto';
        $external_url        = get_post_meta( $post->ID, '_ssl_external_stream_url', true ) ?: '';
        $fallback_url        = get_post_meta( $post->ID, '_ssl_fallback_stream_url', true ) ?: '';
        $external_rtmp_url   = get_post_meta( $post->ID, '_ssl_external_rtmp_url', true ) ?: '';
        $external_rtmp_key   = get_post_meta( $post->ID, '_ssl_external_rtmp_key', true ) ?: '';
        $play_when_scheduled = get_post_meta( $post->ID, '_ssl_play_when_scheduled', true );
        $event_status        = get_post_meta( $post->ID, '_ssl_event_status', true ) ?: 'scheduled';
        $access_type         = get_post_meta( $post->ID, '_ssl_access_type', true ) ?: 'public';
        $effective_mode      = ( 'global' === $stream_source ) ? $global_mode : $stream_source;
        $is_external_active  = ( 'external' === $effective_mode );
        $parsed_ext          = ! empty( $external_url ) ? SSL_Stream_Resolver::parse_source( $external_url, $external_provider ) : array();
        $rtmp_presets        = SSL_Stream_Resolver::get_rtmp_presets();
        ?>
        <div class="ssl-broadcaster-box-wrapper" data-global-mode="<?php echo esc_attr( $global_mode ); ?>">
            <input type="hidden" name="_ssl_channel_slug" id="ssl_channel_slug" value="<?php echo esc_attr( $channel_slug ); ?>" />
            <input type="hidden" name="_ssl_stream_key" id="ssl_stream_key" value="<?php echo esc_attr( $stream_key ); ?>" />

            <!-- SELETOR DE FONTE DE STREAM (MEDIAMTX VPS vs STREAM EXTERNO) -->
            <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px; margin-bottom: 18px;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <strong style="font-size: 14.5px; color: #0f172a;">🔀 <?php esc_html_e( 'Stream Source & Quick Test Mode', 'yetustream' ); ?></strong>
                        <p style="margin: 3px 0 0; font-size: 12px; color: #64748b;">
                            <?php esc_html_e( 'Use your own MediaMTX VPS or paste an external URL (HLS .m3u8, Mux, Cloudflare Stream, YouTube Live, Vimeo) to test in 5 minutes without a VPS.', 'yetustream' ); ?>
                        </p>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" id="ssl-quick-go-live-btn" class="button <?php echo ( 'live' === $event_status ) ? 'button-secondary' : 'button-primary'; ?>" style="font-weight: 700;">
                            <?php echo ( 'live' === $event_status ) ? '🔴 ' . esc_html__( 'Currently LIVE', 'yetustream' ) : '🔴 ' . esc_html__( 'Mark LIVE Now', 'yetustream' ); ?>
                        </button>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: center;">
                    <div>
                        <label for="ssl_stream_source" style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 4px;">
                            <?php esc_html_e( 'Primary Video Source:', 'yetustream' ); ?>
                        </label>
                        <select id="ssl_stream_source" name="_ssl_stream_source" class="widefat">
                            <option value="global" <?php selected( $stream_source, 'global' ); ?>>
                                <?php
                                echo esc_html(
                                    sprintf(
                                        __( '⚙️ Global Default (%s)', 'yetustream' ),
                                        ( 'external' === $global_mode ) ? __( 'External Stream / No VPS', 'yetustream' ) : __( 'MediaMTX VPS', 'yetustream' )
                                    )
                                );
                                ?>
                            </option>
                            <option value="external" <?php selected( $stream_source, 'external' ); ?>>
                                🌐 <?php esc_html_e( 'External Stream URL (YouTube Live, Mux, Cloudflare, Vimeo, HLS .m3u8)', 'yetustream' ); ?>
                            </option>
                            <option value="mediamtx" <?php selected( $stream_source, 'mediamtx' ); ?>>
                                🖥️ <?php esc_html_e( 'Own MediaMTX VPS (RTMP / WebRTC / LL-HLS)', 'yetustream' ); ?>
                            </option>
                        </select>
                    </div>
                    <div style="padding-top: 18px;">
                        <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; color: #1e293b; font-weight: 600;">
                            <input type="checkbox" name="_ssl_play_when_scheduled" value="1" <?php checked( $play_when_scheduled, '1' ); ?> />
                            <span><?php esc_html_e( 'Auto-play even when Scheduled (Preview)', 'yetustream' ); ?></span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- PAINEL DE STREAM EXTERNO (NO-VPS / YOUTUBE / MUX / CLOUDFLARE / VIMEO / HLS) -->
            <div id="ssl-external-stream-panel" style="<?php echo $is_external_active ? '' : 'display: none;'; ?> background: #ffffff; border: 2px solid #0284c7; border-radius: 8px; padding: 18px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 20px;">🌐</span>
                        <strong style="font-size: 15px; color: #0f172a;"><?php esc_html_e( 'External Stream Source (No VPS Required)', 'yetustream' ); ?></strong>
                        <span id="ssl-ext-provider-badge" style="background: #e0f2fe; color: #0369a1; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 12px;">
                            <?php echo ! empty( $parsed_ext['provider'] ) && 'none' !== $parsed_ext['provider'] ? esc_html( strtoupper( $parsed_ext['provider'] ) ) : esc_html__( 'AUTO-DETECT', 'yetustream' ); ?>
                        </span>
                    </div>
                    <button type="button" id="ssl-load-demo-hls-btn" class="button button-secondary" data-demo-url="<?php echo esc_attr( SSL_Stream_Resolver::DEMO_HLS_URL ); ?>" style="font-size: 12px; font-weight: 700;">
                        🧪 <?php esc_html_e( 'Load Sample HLS Test Stream', 'yetustream' ); ?>
                    </button>
                </div>

                <div style="display: grid; grid-template-columns: 200px 1fr; gap: 12px; margin-bottom: 12px;">
                    <div>
                        <label for="ssl_external_provider" style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 4px;">
                            <?php esc_html_e( 'Provider / Format:', 'yetustream' ); ?>
                        </label>
                        <select id="ssl_external_provider" name="_ssl_external_provider" class="widefat">
                            <option value="auto" <?php selected( $external_provider, 'auto' ); ?>><?php esc_html_e( '✨ Auto-Detect URL', 'yetustream' ); ?></option>
                            <option value="hls" <?php selected( $external_provider, 'hls' ); ?>><?php esc_html_e( '📡 HLS Direct (.m3u8)', 'yetustream' ); ?></option>
                            <option value="mux" <?php selected( $external_provider, 'mux' ); ?>><?php esc_html_e( '🟣 Mux (URL or Playback ID)', 'yetustream' ); ?></option>
                            <option value="cloudflare" <?php selected( $external_provider, 'cloudflare' ); ?>><?php esc_html_e( '🟠 Cloudflare Stream', 'yetustream' ); ?></option>
                            <option value="youtube" <?php selected( $external_provider, 'youtube' ); ?>><?php esc_html_e( '🟥 YouTube Live', 'yetustream' ); ?></option>
                            <option value="vimeo" <?php selected( $external_provider, 'vimeo' ); ?>><?php esc_html_e( '🟦 Vimeo Live / Video', 'yetustream' ); ?></option>
                            <option value="mp4" <?php selected( $external_provider, 'mp4' ); ?>><?php esc_html_e( '🎞️ MP4 / WebM Direct', 'yetustream' ); ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="ssl_external_stream_url" style="font-size: 12px; font-weight: 700; color: #334155; display: block; margin-bottom: 4px;">
                            <?php esc_html_e( 'Playback URL or Mux Playback ID:', 'yetustream' ); ?>
                        </label>
                        <input type="text" id="ssl_external_stream_url" name="_ssl_external_stream_url" value="<?php echo esc_attr( $external_url ); ?>" placeholder="https://stream.mux.com/PLAYBACK_ID.m3u8 | https://youtube.com/live/... | https://vimeo.com/..." class="widefat code" />
                    </div>
                </div>

                <div id="ssl-ext-url-feedback" style="font-size: 12px; margin-bottom: 10px; <?php echo empty( $parsed_ext['warnings'] ) ? 'display: none;' : ''; ?>">
                    <?php if ( ! empty( $parsed_ext['warnings'] ) ) : ?>
                        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 8px 12px; border-radius: 6px; font-weight: 600;">
                            ⚠️ <?php echo esc_html( implode( ' ', $parsed_ext['warnings'] ) ); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="ssl-ppv-embed-warning" style="<?php echo ( 'ppv_woocommerce' === $access_type && in_array( $parsed_ext['type'] ?? '', array( 'youtube', 'vimeo' ), true ) ) ? '' : 'display: none;'; ?> background: #fffbeb; border: 1px solid #fcd34d; color: #92400e; padding: 8px 12px; border-radius: 6px; font-size: 12px; margin-bottom: 12px;">
                    ⚠️ <strong><?php esc_html_e( 'Pay-Per-View Note:', 'yetustream' ); ?></strong>
                    <?php esc_html_e( 'WordPress blocks the player for unpaid users, but YouTube/Vimeo embeds do not verify per-user HMAC tokens on their servers. For strict anti-piracy PPV, prefer MediaMTX VPS, Mux Signed Playback, or Vimeo domain-level privacy.', 'yetustream' ); ?>
                </div>

                <p class="description" style="margin: 0 0 12px; font-size: 12px; color: #64748b;">
                    <?php esc_html_e( 'Supported: Mux (.m3u8 or Playback ID), Cloudflare Stream (customer-*.cloudflarestream.com/.../manifest/video.m3u8), YouTube Live links, Vimeo links, or any CORS-enabled .m3u8 / .mp4. Tip: check "Auto-play even when Scheduled" or click "Mark LIVE Now" to test immediately.', 'yetustream' ); ?>
                </p>

                <!-- Credenciais RTMP Externas para o Operador OBS (Opcional) -->
                <details style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px 14px;" <?php echo ( ! empty( $external_rtmp_url ) || ! empty( $external_rtmp_key ) ) ? 'open' : ''; ?>>
                    <summary style="cursor: pointer; font-weight: 700; font-size: 12.5px; color: #1e293b;">
                        📡 <?php esc_html_e( 'External RTMP Ingest Credentials for OBS / vMix Operator (Optional)', 'yetustream' ); ?>
                    </summary>
                    <div style="margin-top: 10px;">
                        <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px;">
                            <span style="font-size: 11.5px; color: #64748b; align-self: center;"><?php esc_html_e( 'Presets:', 'yetustream' ); ?></span>
                            <?php foreach ( $rtmp_presets as $p_key => $preset ) : ?>
                                <button type="button" class="button button-small ssl-rtmp-preset-btn" data-rtmp="<?php echo esc_attr( $preset['rtmp'] ); ?>">
                                    <?php echo esc_html( $preset['label'] ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div>
                                <label for="ssl_external_rtmp_url" style="font-size: 11.5px; font-weight: 700; color: #475569; display: block; margin-bottom: 3px;">
                                    <?php esc_html_e( 'External RTMP Server URL:', 'yetustream' ); ?>
                                </label>
                                <div class="ssl-copy-input-group">
                                    <input type="text" id="ssl_external_rtmp_url" name="_ssl_external_rtmp_url" value="<?php echo esc_attr( $external_rtmp_url ); ?>" placeholder="rtmp://a.rtmp.youtube.com/live2" class="widefat code" />
                                    <button type="button" class="button ssl-copy-btn" data-copy-target="ssl_external_rtmp_url">📋</button>
                                </div>
                            </div>
                            <div>
                                <label for="ssl_external_rtmp_key" style="font-size: 11.5px; font-weight: 700; color: #475569; display: block; margin-bottom: 3px;">
                                    <?php esc_html_e( 'External Stream Key:', 'yetustream' ); ?>
                                </label>
                                <div class="ssl-copy-input-group">
                                    <input type="text" id="ssl_external_rtmp_key" name="_ssl_external_rtmp_key" value="<?php echo esc_attr( $external_rtmp_key ); ?>" placeholder="xxxx-xxxx-xxxx-xxxx" class="widefat code" />
                                    <button type="button" class="button ssl-copy-btn" data-copy-target="ssl_external_rtmp_key">📋</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </details>
            </div>

            <!-- FALLBACK IMEDIATO (SEMPRE DISPONÍVEL COMO BACKUP DE EMERGÊNCIA) -->
            <div style="background: #fefce8; border: 1px solid #fde047; border-radius: 8px; padding: 14px 16px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 6px;">
                    <label for="ssl_fallback_stream_url" style="font-size: 13.5px; color: #854d0e;">
                        <strong>🛡️ <?php esc_html_e( 'Immediate Fallback Stream URL (Anti-Drop Backup):', 'yetustream' ); ?></strong>
                    </label>
                    <span id="ssl-fallback-provider-badge" style="background: #fef08a; color: #854d0e; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 12px;">
                        <?php esc_html_e( 'INSTANT FAILOVER', 'yetustream' ); ?>
                    </span>
                </div>
                <input type="text" id="ssl_fallback_stream_url" name="_ssl_fallback_stream_url" value="<?php echo esc_attr( $fallback_url ); ?>" placeholder="https://youtube.com/live/... ou https://stream.mux.com/...m3u8" class="widefat code" />
                <p class="description" style="margin: 5px 0 0; font-size: 12px; color: #713f12;">
                    <?php esc_html_e( 'If the primary stream (VPS MediaMTX or primary HLS) is offline, returns 404, or times out, the player switches immediately to this URL without reloading the page. Leave blank to use Global Fallback.', 'yetustream' ); ?>
                </p>
            </div>

            <div id="ssl-mediamtx-obs-panel" style="<?php echo $is_external_active ? 'display: none;' : ''; ?>">
            <!-- BANNER DE STATUS DO CANAL -->
            <div style="background: #f0fdf4; border: 1px solid #86efac; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 24px;">🟢</span>
                    <div>
                        <strong style="color: #166534; font-size: 14px;"><?php esc_html_e( 'Channel Ready for Streaming', 'yetustream' ); ?></strong>
                        <p style="margin: 2px 0 0; font-size: 12px; color: #15803d;">
                            <?php esc_html_e( 'Your VPS MediaMTX server will accept your OBS or vMix stream as soon as you click Start Streaming.', 'yetustream' ); ?>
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
                        <strong style="font-size: 16px; color: #38bdf8;"><?php esc_html_e( 'Configuration in OBS Studio (or vMix):', 'yetustream' ); ?></strong>
                    </div>
                    <span style="font-size: 11px; background: #1e293b; color: #94a3b8; padding: 4px 8px; border-radius: 4px; border: 1px solid #334155;">
                        Settings &gt; Stream
                    </span>
                </div>

                <!-- Mockup Visual da Janela do OBS -->
                <div style="background: #182234; border: 1px solid #334155; border-radius: 6px; padding: 16px; margin-bottom: 16px;">
                    <div style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
                        <span style="color: #94a3b8; font-size: 13px;"><strong><?php esc_html_e( 'Service:', 'yetustream' ); ?></strong></span>
                        <span style="background: #0f172a; color: #e2e8f0; font-family: monospace; font-size: 12px; padding: 4px 10px; border-radius: 4px; border: 1px solid #334155;">
                            <?php esc_html_e( 'Custom...', 'yetustream' ); ?>
                        </span>
                    </div>

                    <div class="ssl-field-group" style="margin-bottom: 14px;">
                        <label style="color: #cbd5e1; font-size: 13px; margin-bottom: 5px; display: block;">
                            <strong>1. <?php esc_html_e( 'Server:', 'yetustream' ); ?></strong>
                        </label>
                        <div class="ssl-copy-input-group">
                            <input type="text" readonly value="<?php echo esc_attr( $rtmp_url ); ?>" class="widefat code" style="background: #0f172a; color: #38bdf8; border: 1px solid #334155; font-size: 13px; font-family: monospace;" onclick="this.select();" />
                            <button type="button" class="button button-primary ssl-copy-btn" data-clipboard="<?php echo esc_attr( $rtmp_url ); ?>" style="white-space: nowrap; font-weight: 600;">📋 <?php esc_html_e( 'Copy Server', 'yetustream' ); ?></button>
                        </div>
                    </div>

                    <div class="ssl-field-group">
                        <label style="color: #cbd5e1; font-size: 13px; margin-bottom: 5px; display: block;">
                            <strong>2. <?php esc_html_e( 'Stream Key:', 'yetustream' ); ?></strong>
                        </label>
                        <div class="ssl-copy-input-group">
                            <input type="text" readonly value="<?php echo esc_attr( $obs_stream_key ); ?>" class="widefat code" style="background: #0f172a; color: #4ade80; border: 1px solid #334155; font-size: 13px; font-weight: 700; font-family: monospace;" onclick="this.select();" />
                            <button type="button" class="button button-primary ssl-copy-btn" data-clipboard="<?php echo esc_attr( $obs_stream_key ); ?>" style="white-space: nowrap; background: #16a34a; border-color: #15803d; font-weight: 700;">📋 <?php esc_html_e( 'Copy OBS Key', 'yetustream' ); ?></button>
                        </div>
                    </div>
                </div>

                <div style="background: #0b1329; border-radius: 6px; padding: 12px 14px; font-size: 12px; color: #94a3b8; line-height: 1.6;">
                    <strong style="color: #38bdf8;"><?php esc_html_e( 'How to start streaming:', 'yetustream' ); ?></strong><br>
                    <?php echo wp_kses_post( __( '1. In OBS Studio, open <strong>Settings &gt; Stream</strong>.<br>2. Under <strong>Service</strong>, select <strong>Custom...</strong><br>3. Paste the <strong>Server</strong> and <strong>Stream Key</strong> from above.<br>4. Click <strong>Start Streaming</strong> in OBS. YetuStream will detect the feed and switch the match status to 🔴 <strong>LIVE</strong>.', 'yetustream' ) ); ?>
                </div>
            </div>
            </div><!-- /#ssl-mediamtx-obs-panel -->

            <!-- PASSO 3: SHORTCODE PARA EXIBIR O PLAYER NO SITE -->
            <div style="background: #fff; padding: 16px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 20px;">
                <label style="color: #0f172a; font-size: 14px;"><strong>🌐 <?php esc_html_e( 'Shortcode to Display the Match on Any Page / Elementor / Post:', 'yetustream' ); ?></strong></label>
                <p style="margin: 4px 0 10px; font-size: 12px; color: #64748b;">
                    <?php esc_html_e( 'Paste this shortcode anywhere on your site to display the player with live scoreboard and match clock:', 'yetustream' ); ?>
                </p>
                <div class="ssl-copy-input-group">
                    <input type="text" readonly value="<?php echo esc_attr( $shortcode_code ); ?>" class="widefat code" style="background: #f8fafc; font-size: 13px;" onclick="this.select();" />
                    <button type="button" class="button ssl-copy-btn" data-clipboard="<?php echo esc_attr( $shortcode_code ); ?>">📋 <?php esc_html_e( 'Copy Shortcode', 'yetustream' ); ?></button>
                </div>
            </div>

            <!-- PASSO 4: CONSOLA DO OPERADOR (CONTROLO NO ESTÁDIO / WHATSAPP) -->
            <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px;">
                <label style="color: #0f172a; font-size: 14px;"><strong>📱 <?php esc_html_e( 'Live Match Operator Console (Mobile Scoreboard & Clock):', 'yetustream' ); ?></strong></label>
                <p style="margin: 4px 0 10px; font-size: 12px; color: #475569;">
                    <?php esc_html_e( 'Send this secure link via WhatsApp or email so stadium operators can update scores and the match clock on mobile without WordPress login:', 'yetustream' ); ?>
                </p>
                <div class="ssl-copy-input-group" style="margin-bottom: 10px;">
                    <input type="text" readonly value="<?php echo esc_attr( $operator_url ); ?>" class="widefat code" onclick="this.select();" />
                    <button type="button" class="button button-primary ssl-copy-btn" data-clipboard="<?php echo esc_attr( $operator_url ); ?>">📋 <?php esc_html_e( 'Copy Operator Link', 'yetustream' ); ?></button>
                </div>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <a href="<?php echo esc_url( $admin_op_url ); ?>" target="_blank" class="button">🖥️ <?php esc_html_e( 'Open Admin Console', 'yetustream' ); ?></a>
                    <a href="<?php echo esc_url( $operator_url ); ?>" target="_blank" class="button button-secondary">📱 <?php esc_html_e( 'Test Mobile Console', 'yetustream' ); ?></a>
                    <a href="<?php echo esc_url( $webrtc_pub_url ); ?>" target="_blank" class="button button-link" style="margin-left: auto;">🌐 <?php esc_html_e( 'Broadcast via Browser (WebRTC WHIP)', 'yetustream' ); ?></a>
                </div>
            </div>

            <!-- PASSO 5: OBS STUDIO / VMIX TRANSPARENT OVERLAY (BROWSER SOURCE) -->
            <div style="background: #090d16; color: #fff; padding: 16px; border: 1px solid #1e293b; border-radius: 8px; margin-top: 20px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                    <label style="color: #38bdf8; font-size: 14px;"><strong>🎬 <?php esc_html_e( 'OBS Studio / vMix Browser Source HUD Overlay (100% Transparent):', 'yetustream' ); ?></strong></label>
                    <span style="font-size: 11px; background: #0284c7; color: #fff; font-weight: 700; padding: 2px 8px; border-radius: 4px;">PRO HUD</span>
                </div>
                <p style="margin: 4px 0 10px; font-size: 12px; color: #94a3b8;">
                    <?php esc_html_e( 'Add this URL as a Browser Source in OBS Studio (1920x1080) to burn the live scoreboard and goal celebrations directly onto your live camera broadcast feed with a fully transparent background:', 'yetustream' ); ?>
                </p>
                <div class="ssl-copy-input-group">
                    <input type="text" readonly value="<?php echo esc_url( add_query_arg( 'yetustream_obs_hud', $post->ID, home_url( '/' ) ) ); ?>" class="widefat code" style="background: #111827; color: #38bdf8; font-size: 13px;" onclick="this.select();" />
                    <button type="button" class="button button-primary ssl-copy-btn" data-clipboard="<?php echo esc_url( add_query_arg( 'yetustream_obs_hud', $post->ID, home_url( '/' ) ) ); ?>" style="white-space: nowrap;">📋 <?php esc_html_e( 'Copy OBS Overlay URL', 'yetustream' ); ?></button>
                </div>
            </div>

            <!-- REGENERAÇÃO DE CHAVE -->
            <div style="margin-top: 15px; padding-top: 12px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: flex-end;">
                <button type="button" id="ssl-regenerate-key" class="button button-link-delete">
                    🔄 <?php esc_html_e( 'Regenerate Stream Key', 'yetustream' ); ?>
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
                <label for="ssl_access_type"><strong><?php esc_html_e( 'Match Access Control:', 'yetustream' ); ?></strong></label>
                <select id="ssl_access_type" name="_ssl_access_type" class="widefat" style="margin-top: 5px;">
                    <option value="public" <?php selected( $access_type, 'public' ); ?>><?php esc_html_e( '🌍 Public (Free for all)', 'yetustream' ); ?></option>
                    <option value="logged_in" <?php selected( $access_type, 'logged_in' ); ?>><?php esc_html_e( '👤 Registered Users Only', 'yetustream' ); ?></option>
                    <option value="ppv_woocommerce" <?php selected( $access_type, 'ppv_woocommerce' ); ?>>
                        <?php echo esc_html__( '🎟️ Pay-Per-View (WooCommerce)', 'yetustream' ) . ( ! $is_pro ? ' [⭐ PRO]' : '' ); ?>
                    </option>
                </select>
            </p>

            <div id="ssl-wc-product-wrapper" style="<?php echo ( 'ppv_woocommerce' === $access_type ) ? '' : 'display:none;'; ?> margin-top: 14px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px; border-radius: 8px;">
                <label for="ssl_wc_product_id"><strong><?php esc_html_e( 'Linked Ticket Product:', 'yetustream' ); ?></strong></label>
                <?php
                if ( class_exists( 'WooCommerce' ) ) {
                    $currency_sym = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '€';
                    $linked_prod  = $product_id ? wc_get_product( $product_id ) : null;

                    if ( $linked_prod ) :
                        ?>
                        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 10px; border-radius: 6px; margin: 8px 0;">
                            <span style="color: #166534; font-size: 13px; font-weight: 700;">✅ <?php esc_html_e( 'Active Ticket:', 'yetustream' ); ?></span><br>
                            <span style="font-size: 13px;"><?php echo esc_html( $linked_prod->get_name() ); ?> (<strong><?php echo wp_kses_post( $linked_prod->get_price_html() ); ?></strong>)</span>
                            <div style="margin-top: 6px;">
                                <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $product_id . '&action=edit' ) ); ?>" target="_blank" class="button button-small">✏️ <?php esc_html_e( 'Edit Product', 'yetustream' ); ?></a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
                        <span style="font-size: 12px; font-weight: 700; color: #1e293b;"><?php esc_html_e( '⚡ 1-Click Auto-Create Ticket Product:', 'yetustream' ); ?></span>
                        <div style="display: flex; gap: 6px; margin-top: 6px;">
                            <input type="number" step="0.01" id="ssl_quick_ticket_price" value="5000" placeholder="<?php esc_attr_e( 'Price', 'yetustream' ); ?>" style="width: 90px;" />
                            <button type="button" id="ssl-btn-auto-create-ticket" class="button button-primary" style="flex: 1; font-size: 12px;">
                                🎟️ <?php esc_html_e( 'Create Ticket', 'yetustream' ); ?>
                            </button>
                        </div>
                        <small style="color: #64748b; font-size: 11px;"><?php esc_html_e( 'Creates a virtual WooCommerce ticket product linked to this match.', 'yetustream' ); ?></small>
                    </div>

                    <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid #e2e8f0;">
                        <span style="font-size: 12px; color: #64748b;"><?php esc_html_e( 'Or select an existing product:', 'yetustream' ); ?></span>
                        <?php
                        $products = wc_get_products( array( 'limit' => -1, 'status' => 'publish' ) );
                        if ( ! empty( $products ) ) {
                            ?>
                            <select id="ssl_wc_product_id" name="_ssl_wc_product_id" class="widefat" style="margin-top: 5px;">
                                <option value=""><?php esc_html_e( '— Select Product / Ticket —', 'yetustream' ); ?></option>
                                <?php foreach ( $products as $prod ) : ?>
                                    <option value="<?php echo esc_attr( $prod->get_id() ); ?>" <?php selected( $product_id, $prod->get_id() ); ?>>
                                        <?php echo esc_html( $prod->get_name() . ' (' . wc_price( $prod->get_price() ) . ')' ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php
                        } else {
                            echo '<p style="color: #b91c1c; font-size: 12px;">' . esc_html__( 'No published products found.', 'yetustream' ) . '</p>';
                        }
                        ?>
                    </div>

                    <!-- PASSE DE TEMPORADA / TORNEIO (SEASON PASS) -->
                    <div style="margin-top: 14px; padding-top: 12px; border-top: 1px dashed #cbd5e1;">
                        <label for="ssl_wc_season_pass_id"><strong>🏆 <?php esc_html_e( 'Season / Tournament Pass (Optional):', 'yetustream' ); ?></strong></label>
                        <p style="margin: 2px 0 6px; font-size: 11px; color: #64748b;">
                            <?php esc_html_e( 'Customers who purchase this Season Pass will automatically have access to this match without needing an individual ticket.', 'yetustream' ); ?>
                        </p>
                        <?php if ( ! empty( $products ) ) : ?>
                            <select id="ssl_wc_season_pass_id" name="_ssl_wc_season_pass_id" class="widefat">
                                <option value=""><?php esc_html_e( '— No Season Pass Linked —', 'yetustream' ); ?></option>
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
                    echo '<p style="color: #64748b; font-size: 12px;">' . esc_html__( 'WooCommerce is not active. Install and activate WooCommerce to enable Pay-Per-View ticketing.', 'yetustream' ) . '</p>';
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
            'default'       => __( '⚙️ Default (Plugin Settings)', 'yetustream' ),
            'glassmorphism' => __( '🔮 Glassmorphism (Translucent)', 'yetustream' ),
            'tv_broadcast'  => ( $is_pro ? '' : '🔒 ' ) . __( '📺 TV Broadcast (Solid Bar)', 'yetustream' ) . ( $is_pro ? '' : ' [⭐ PRO]' ),
            'minimal'       => ( $is_pro ? '' : '🔒 ' ) . __( '✨ Minimal Clean (Transparent)', 'yetustream' ) . ( $is_pro ? '' : ' [⭐ PRO]' ),
            'digital_led'   => ( $is_pro ? '' : '🔒 ' ) . __( '📟 Digital LED (Arena Display)', 'yetustream' ) . ( $is_pro ? '' : ' [⭐ PRO]' ),
            'ticker_bar'    => ( $is_pro ? '' : '🔒 ' ) . __( '📰 Ticker Bar (Top Strip)', 'yetustream' ) . ( $is_pro ? '' : ' [⭐ PRO]' ),
        );

        $positions = array(
            'top-left'     => __( '↖️ Top Left (Default)', 'yetustream' ),
            'top-center'   => __( '⬆️ Top Center (Broadcast Style)', 'yetustream' ),
            'top-right'    => __( '↗️ Top Right', 'yetustream' ),
            'bottom-left'  => __( '↙️ Bottom Left', 'yetustream' ),
            'bottom-right' => __( '↘️ Bottom Right', 'yetustream' ),
        );

        $sizes = array(
            'compact' => __( 'Compact (Mobile Friendly)', 'yetustream' ),
            'normal'  => __( 'Normal (Default)', 'yetustream' ),
            'large'   => __( 'Large (TV / Desktop)', 'yetustream' ),
        );
        ?>
        <div class="ssl-customizer-wrap" style="background: #fff; padding: 6px;">
            
            <!-- SECÇÃO 1: SCOREBOARD ESTILO, POSIÇÃO E TAMANHO -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                <h4 style="margin: 0 0 12px; font-size: 15px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                    <span>📊</span>
                    <span><?php esc_html_e( 'Scoreboard Theme, Position & Scale', 'yetustream' ); ?></span>
                </h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
                    <div>
                        <label for="ssl_scoreboard_enabled"><strong><?php esc_html_e( 'Display Scoreboard on Screen:', 'yetustream' ); ?></strong></label>
                        <select id="ssl_scoreboard_enabled" name="_ssl_scoreboard_enabled" class="widefat" style="margin-top: 4px;">
                            <option value="1" <?php selected( $scoreboard_enabled, '1' ); ?>>✅ <?php esc_html_e( 'Enabled (Visible)', 'yetustream' ); ?></option>
                            <option value="0" <?php selected( $scoreboard_enabled, '0' ); ?>>❌ <?php esc_html_e( 'Disabled / Hidden by default', 'yetustream' ); ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="ssl_scoreboard_theme"><strong><?php esc_html_e( 'Visual Theme / Style:', 'yetustream' ); ?></strong></label>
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
                        <label for="ssl_scoreboard_position"><strong><?php esc_html_e( 'Screen Position:', 'yetustream' ); ?></strong></label>
                        <select id="ssl_scoreboard_position" name="_ssl_scoreboard_position" class="widefat" style="margin-top: 4px;">
                            <?php foreach ( $positions as $p_key => $p_label ) : ?>
                                <option value="<?php echo esc_attr( $p_key ); ?>" <?php selected( $scoreboard_position, $p_key ); ?>><?php echo esc_html( $p_label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="ssl_scoreboard_size"><strong><?php esc_html_e( 'Size / Scale:', 'yetustream' ); ?></strong></label>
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
                    <span><?php esc_html_e( 'Visible Elements', 'yetustream' ); ?></span>
                </h4>
                <p style="margin: 0 0 12px; font-size: 12.5px; color: #64748b;">
                    <?php esc_html_e( 'Choose which details appear inside the live scoreboard overlay:', 'yetustream' ); ?>
                </p>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_logos" value="1" <?php checked( $show_logos, '1' ); ?> />
                        <span>🛡️ <?php esc_html_e( 'Club Logos / Crests', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_team_names" value="1" <?php checked( $show_team_names, '1' ); ?> />
                        <span>🏷️ <?php esc_html_e( 'Team Names', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_period" value="1" <?php checked( $show_period, '1' ); ?> />
                        <span>⏱️ <?php esc_html_e( 'Match Period Badge (1st Half, etc.)', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_clock" value="1" <?php checked( $show_clock, '1' ); ?> />
                        <span>🕒 <?php esc_html_e( 'Live Match Clock', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_viewers" value="1" <?php checked( $show_viewers, '1' ); ?> />
                        <span>👁️ <?php esc_html_e( 'Live Viewer Counter', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_show_live_badge" value="1" <?php checked( $show_live_badge, '1' ); ?> />
                        <span>🔴 <?php esc_html_e( 'LIVE Status Badge', 'yetustream' ); ?></span>
                    </label>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px;">
                        <input type="checkbox" name="_ssl_allow_viewer_toggle" value="1" <?php checked( $allow_toggle, '1' ); ?> />
                        <span>🔘 <?php esc_html_e( 'Viewer Toggle Scoreboard Button', 'yetustream' ); ?></span>
                    </label>
                </div>
            </div>

            <!-- SECÇÃO 3: SPOT DE VÍDEO PRÉ-LIVE (WORDPRESS MEDIA) -->
            <?php if ( ! $is_pro ) : ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 18px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                <span style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #000; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 12px;">⭐ PRO</span>
                                <h4 style="margin: 0; font-size: 15px; color: #0f172a;">🎬 <?php esc_html_e( 'Pre-Live Video Spot (MP4 Loop)', 'yetustream' ); ?></h4>
                            </div>
                            <p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.5; max-width: 780px;">
                                <?php esc_html_e( 'Play a promotional MP4 teaser video from the WordPress Media Library before kickoff. When OBS starts streaming, the player switches directly to live HLS with no page refresh.', 'yetustream' ); ?>
                            </p>
                        </div>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-upgrade' ) ); ?>" class="button button-secondary" style="font-weight: 700; white-space: nowrap;">
                            ⭐ <?php esc_html_e( 'Upgrade to PRO', 'yetustream' ); ?>
                        </a>
                    </div>
                </div>
            <?php else : ?>
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                        <div>
                            <h4 style="margin: 0 0 6px; font-size: 15px; color: #166534; display: flex; align-items: center; gap: 8px;">
                                <span>🎬</span>
                                <span><?php esc_html_e( 'Pre-Live Video Spot (WordPress Media Library)', 'yetustream' ); ?></span>
                            </h4>
                            <p style="margin: 0 0 10px; font-size: 12.5px; color: #15803d; line-height: 1.45; max-width: 780px;">
                                <?php esc_html_e( 'Pick an MP4 promo or teaser video from the WordPress Media Library. It loops muted with an Unmute button while the match is scheduled. As soon as OBS connects and status turns LIVE, the player switches directly to the live stream.', 'yetustream' ); ?>
                            </p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-top: 8px;">
                        <input type="text" id="ssl_prelive_video_url" name="_ssl_prelive_video_url" value="<?php echo esc_url( $prelive_video_url ); ?>" placeholder="https://yoursite.com/wp-content/uploads/promo-teaser.mp4" class="regular-text" style="flex: 1; min-width: 300px;" />
                        <button type="button" class="button ssl-media-upload-btn" data-target="ssl_prelive_video_url" data-type="video" data-frame-title="<?php esc_attr_e( 'Select Pre-Live Video Spot (MP4)', 'yetustream' ); ?>" data-frame-btn="<?php esc_attr_e( 'Use this Video', 'yetustream' ); ?>">
                            📁 <?php esc_html_e( 'Select from Media Library', 'yetustream' ); ?>
                        </button>
                        <button type="button" class="button ssl-media-remove-btn" data-target="ssl_prelive_video_url" style="<?php echo empty( $prelive_video_url ) ? 'display: none;' : ''; ?> color: #b91c1c;">
                            ✕ <?php esc_html_e( 'Remove', 'yetustream' ); ?>
                        </button>
                    </div>

                    <div style="margin-top: 10px; display: flex; align-items: center; gap: 16px; font-size: 12.5px; color: #166534;">
                        <label style="display: flex; align-items: center; gap: 6px;">
                            <input type="checkbox" name="_ssl_prelive_loop" value="1" <?php checked( $prelive_loop, '1' ); ?> />
                            <span>🔁 <?php esc_html_e( 'Loop promo video continuously', 'yetustream' ); ?></span>
                        </label>
                        <span style="color: #64748b;">|</span>
                        <span>🔇 <?php esc_html_e( 'Starts muted so autoplay works on desktop and mobile browsers (with an Unmute button).', 'yetustream' ); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SECÇÃO 4: MARCA D'ÁGUA DA EMISSORA & BANNER DE PATROCINADOR -->
            <?php if ( ! $is_pro ) : ?>
                <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 18px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
                        <div>
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                <span style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: #000; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 12px;">⭐ PRO</span>
                                <h4 style="margin: 0; font-size: 15px; color: #0f172a;">🏷️ <?php esc_html_e( 'Station Watermark & Sponsor Banners', 'yetustream' ); ?></h4>
                            </div>
                            <p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.5; max-width: 780px;">
                                <?php esc_html_e( 'Add your channel logo watermark to a player corner and display clickable sponsor banners during live matches.', 'yetustream' ); ?>
                            </p>
                        </div>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=yetustream-upgrade' ) ); ?>" class="button button-secondary" style="font-weight: 700; white-space: nowrap;">
                            ⭐ <?php esc_html_e( 'Upgrade to PRO', 'yetustream' ); ?>
                        </a>
                    </div>
                </div>
            <?php else : ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
                
                <!-- MARCA D'ÁGUA -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
                    <h4 style="margin: 0 0 10px; font-size: 14px; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                        <span>🏷️</span>
                        <span><?php esc_html_e( 'Station Logo / Watermark', 'yetustream' ); ?></span>
                    </h4>
                    <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 8px;">
                        <input type="text" id="ssl_watermark_url" name="_ssl_watermark_url" value="<?php echo esc_url( $watermark_url ); ?>" placeholder="<?php esc_attr_e( 'Logo URL (Transparent PNG)', 'yetustream' ); ?>" class="widefat" />
                        <button type="button" class="button ssl-media-upload-btn" data-target="ssl_watermark_url" data-type="image" data-frame-title="<?php esc_attr_e( 'Select Watermark Logo', 'yetustream' ); ?>" data-frame-btn="<?php esc_attr_e( 'Use Image', 'yetustream' ); ?>">📁</button>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div>
                            <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Position:', 'yetustream' ); ?></label>
                            <select name="_ssl_watermark_position" class="widefat" style="margin-top: 2px;">
                                <option value="top-right" <?php selected( $watermark_position, 'top-right' ); ?>><?php esc_html_e( 'Top Right', 'yetustream' ); ?></option>
                                <option value="top-left" <?php selected( $watermark_position, 'top-left' ); ?>><?php esc_html_e( 'Top Left', 'yetustream' ); ?></option>
                                <option value="bottom-right" <?php selected( $watermark_position, 'bottom-right' ); ?>><?php esc_html_e( 'Bottom Right', 'yetustream' ); ?></option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Opacity (%):', 'yetustream' ); ?></label>
                            <input type="number" min="20" max="100" name="_ssl_watermark_opacity" value="<?php echo esc_attr( $watermark_opacity ); ?>" class="widefat" style="margin-top: 2px;" />
                        </div>
                    </div>
                    <div style="margin-top: 8px;">
                        <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Click Link (Optional):', 'yetustream' ); ?></label>
                        <input type="url" name="_ssl_watermark_link" value="<?php echo esc_url( $watermark_link ); ?>" placeholder="https://broadcaster.com" class="widefat" style="margin-top: 2px;" />
                    </div>
                </div>

                <!-- BANNER DE PATROCINADOR -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px;">
                    <h4 style="margin: 0 0 10px; font-size: 14px; color: #0f172a; display: flex; align-items: center; gap: 6px;">
                        <span>⭐</span>
                        <span><?php esc_html_e( 'Sponsor Banner', 'yetustream' ); ?></span>
                    </h4>
                    <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 8px;">
                        <input type="text" id="ssl_sponsor_banner_url" name="_ssl_sponsor_banner_url" value="<?php echo esc_url( $sponsor_banner_url ); ?>" placeholder="<?php esc_attr_e( 'Banner URL (728x90 or responsive image)', 'yetustream' ); ?>" class="widefat" />
                        <button type="button" class="button ssl-media-upload-btn" data-target="ssl_sponsor_banner_url" data-type="image" data-frame-title="<?php esc_attr_e( 'Select Sponsor Banner', 'yetustream' ); ?>" data-frame-btn="<?php esc_attr_e( 'Use Banner', 'yetustream' ); ?>">📁</button>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                        <div>
                            <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Sponsor Link:', 'yetustream' ); ?></label>
                            <input type="url" name="_ssl_sponsor_link" value="<?php echo esc_url( $sponsor_link ); ?>" placeholder="https://sponsor.com" class="widefat" style="margin-top: 2px;" />
                        </div>
                        <div>
                            <label style="font-size: 11.5px; color: #475569;"><?php esc_html_e( 'Display Duration:', 'yetustream' ); ?></label>
                            <select name="_ssl_sponsor_duration" class="widefat" style="margin-top: 2px;">
                                <option value="0" <?php selected( $sponsor_duration, '0' ); ?>><?php esc_html_e( 'Permanent (with ✕ close button)', 'yetustream' ); ?></option>
                                <option value="15" <?php selected( $sponsor_duration, '15' ); ?>><?php esc_html_e( 'Hide after 15 seconds', 'yetustream' ); ?></option>
                                <option value="30" <?php selected( $sponsor_duration, '30' ); ?>><?php esc_html_e( 'Hide after 30 seconds', 'yetustream' ); ?></option>
                                <option value="60" <?php selected( $sponsor_duration, '60' ); ?>><?php esc_html_e( 'Hide after 60 seconds', 'yetustream' ); ?></option>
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

        if ( isset( $_POST['_ssl_team_home_short'] ) ) {
            update_post_meta( $post_id, '_ssl_team_home_short', sanitize_text_field( wp_unslash( $_POST['_ssl_team_home_short'] ) ) );
        }
        if ( isset( $_POST['_ssl_team_away_short'] ) ) {
            update_post_meta( $post_id, '_ssl_team_away_short', sanitize_text_field( wp_unslash( $_POST['_ssl_team_away_short'] ) ) );
        }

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
        if ( isset( $_POST['_ssl_lineups_home'] ) ) {
            update_post_meta( $post_id, '_ssl_lineups_home', sanitize_textarea_field( wp_unslash( $_POST['_ssl_lineups_home'] ) ) );
        }
        if ( isset( $_POST['_ssl_lineups_away'] ) ) {
            update_post_meta( $post_id, '_ssl_lineups_away', sanitize_textarea_field( wp_unslash( $_POST['_ssl_lineups_away'] ) ) );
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
            $valid_themes = array( 'default', 'glassmorphism', 'tv_broadcast', 'minimal', 'digital_led', 'ticker_bar' );
            if ( ! in_array( $theme, $valid_themes, true ) ) {
                $theme = 'glassmorphism';
            }
            update_post_meta( $post_id, '_ssl_scoreboard_theme', $theme );
        }
        if ( isset( $_POST['_ssl_scoreboard_position'] ) ) {
            $pos = sanitize_key( wp_unslash( $_POST['_ssl_scoreboard_position'] ) );
            $valid_positions = array( 'top-left', 'top-center', 'top-right', 'bottom-left', 'bottom-right' );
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

        // Configurações de Fonte Externa & Fallback Imediato (Disponível em Lite & PRO)
        if ( isset( $_POST['_ssl_stream_source'] ) ) {
            $source_mode = sanitize_key( wp_unslash( $_POST['_ssl_stream_source'] ) );
            if ( ! in_array( $source_mode, array( 'global', 'mediamtx', 'external' ), true ) ) {
                $source_mode = 'global';
            }
            update_post_meta( $post_id, '_ssl_stream_source', $source_mode );
        }
        if ( isset( $_POST['_ssl_external_provider'] ) ) {
            $ext_prov = sanitize_key( wp_unslash( $_POST['_ssl_external_provider'] ) );
            if ( ! in_array( $ext_prov, array( 'auto', 'hls', 'mux', 'cloudflare', 'youtube', 'vimeo', 'mp4' ), true ) ) {
                $ext_prov = 'auto';
            }
            update_post_meta( $post_id, '_ssl_external_provider', $ext_prov );
        }
        if ( isset( $_POST['_ssl_external_stream_url'] ) ) {
            $raw_ext = trim( sanitize_text_field( wp_unslash( $_POST['_ssl_external_stream_url'] ) ) );
            if ( '' === $raw_ext ) {
                update_post_meta( $post_id, '_ssl_external_stream_url', '' );
            } elseif ( preg_match( '/^[A-Za-z0-9_-]{6,64}$/', $raw_ext ) ) {
                update_post_meta( $post_id, '_ssl_external_stream_url', $raw_ext );
            } else {
                update_post_meta( $post_id, '_ssl_external_stream_url', esc_url_raw( $raw_ext, array( 'http', 'https', 'rtmp', 'rtmps' ) ) );
            }
        }
        if ( isset( $_POST['_ssl_fallback_stream_url'] ) ) {
            $raw_fb = trim( sanitize_text_field( wp_unslash( $_POST['_ssl_fallback_stream_url'] ) ) );
            if ( '' === $raw_fb ) {
                update_post_meta( $post_id, '_ssl_fallback_stream_url', '' );
            } elseif ( preg_match( '/^[A-Za-z0-9_-]{6,64}$/', $raw_fb ) ) {
                update_post_meta( $post_id, '_ssl_fallback_stream_url', $raw_fb );
            } else {
                update_post_meta( $post_id, '_ssl_fallback_stream_url', esc_url_raw( $raw_fb, array( 'http', 'https' ) ) );
            }
        }
        if ( isset( $_POST['_ssl_external_rtmp_url'] ) ) {
            update_post_meta( $post_id, '_ssl_external_rtmp_url', esc_url_raw( wp_unslash( $_POST['_ssl_external_rtmp_url'] ), array( 'http', 'https', 'rtmp', 'rtmps' ) ) );
        }
        if ( isset( $_POST['_ssl_external_rtmp_key'] ) ) {
            update_post_meta( $post_id, '_ssl_external_rtmp_key', sanitize_text_field( wp_unslash( $_POST['_ssl_external_rtmp_key'] ) ) );
        }
        if ( isset( $_POST['_ssl_stream_source'] ) ) {
            update_post_meta( $post_id, '_ssl_play_when_scheduled', ! empty( $_POST['_ssl_play_when_scheduled'] ) ? '1' : '0' );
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
        $new_columns['title']          = __( 'Match / Title', 'yetustream' );
        $new_columns['competition']    = __( 'Competition', 'yetustream' );
        $new_columns['score']          = __( 'Score', 'yetustream' );
        $new_columns['status']         = __( 'Status', 'yetustream' );
        $new_columns['obs_key']        = __( 'OBS Stream Key', 'yetustream' );
        $new_columns['access']         = __( 'Access', 'yetustream' );
        $new_columns['quick_actions']  = __( 'Quick Actions', 'yetustream' );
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
                $per  = get_post_meta( $post_id, '_ssl_match_period', true ) ?: __( '1st Half', 'yetustream' );
                echo '<strong style="font-size: 15px;">' . esc_html( "$home - $away" ) . '</strong><br><small style="color: #64748b;">' . esc_html( $per ) . '</small>';
                break;

            case 'status':
                $status = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
                if ( 'live' === $status ) {
                    echo '<span style="background: #dc2626; color: #fff; padding: 3px 8px; border-radius: 12px; font-weight: 700; font-size: 11px;">🔴 ' . esc_html__( 'LIVE', 'yetustream' ) . '</span>';
                } elseif ( 'ended' === $status ) {
                    echo '<span style="background: #64748b; color: #fff; padding: 3px 8px; border-radius: 12px; font-weight: 700; font-size: 11px;">🏁 ' . esc_html__( 'Ended', 'yetustream' ) . '</span>';
                } else {
                    echo '<span style="background: #f1f5f9; color: #475569; padding: 3px 8px; border-radius: 12px; font-weight: 700; font-size: 11px;">⏳ ' . esc_html__( 'Scheduled', 'yetustream' ) . '</span>';
                }
                break;

            case 'obs_key':
                $slug = get_post_meta( $post_id, '_ssl_channel_slug', true );
                $key  = get_post_meta( $post_id, '_ssl_stream_key', true );

                if ( empty( $slug ) || empty( $key ) ) {
                    echo '<span style="color: #94a3b8; font-size: 11px;">' . esc_html__( 'Generated on publish', 'yetustream' ) . '</span>';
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
                    <input type="password" readonly value="<?php echo esc_attr( $obs_val ); ?>" style="width: 140px; font-size: 11px; font-family: monospace; background: #f8fafc; padding: 2px 4px;" onclick="this.type='text'; this.select();" onblur="this.type='password';" title="<?php esc_attr_e( 'Click to view or copy', 'yetustream' ); ?>" />
                    <button type="button" class="button button-small ssl-copy-btn" data-clipboard="<?php echo esc_attr( $obs_val ); ?>" title="<?php esc_attr_e( 'Copy Key for OBS', 'yetustream' ); ?>">📋</button>
                </div>
                <?php
                break;

            case 'access':
                $access = get_post_meta( $post_id, '_ssl_access_type', true ) ?: 'public';
                if ( 'ppv_woocommerce' === $access ) {
                    echo '<span style="color: #0284c7; font-weight: 700;">🎟️ Pay-Per-View</span>';
                } elseif ( 'logged_in' === $access ) {
                    echo '<span>👤 ' . esc_html__( 'Registered', 'yetustream' ) . '</span>';
                } else {
                    echo '<span style="color: #16a34a;">🌍 ' . esc_html__( 'Public', 'yetustream' ) . '</span>';
                }
                break;

            case 'quick_actions':
                $admin_op = admin_url( 'edit.php?post_type=sport_event&page=ssl-operator&event_id=' . $post_id );
                $mob_op   = SSL_Operator::get_public_operator_url( $post_id );
                $view_url = get_permalink( $post_id );
                ?>
                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                    <a href="<?php echo esc_url( $admin_op ); ?>" class="button button-small" title="<?php esc_attr_e( 'Open Operator Console', 'yetustream' ); ?>">⚽ <?php esc_html_e( 'Score', 'yetustream' ); ?></a>
                    <button type="button" class="button button-small ssl-copy-btn" data-clipboard="<?php echo esc_attr( $mob_op ); ?>" title="<?php esc_attr_e( 'Copy mobile operator link for WhatsApp', 'yetustream' ); ?>">📱 WhatsApp</button>
                    <a href="<?php echo esc_url( $view_url ); ?>" target="_blank" class="button button-small" title="<?php esc_attr_e( 'View Match on Site', 'yetustream' ); ?>">👁️ <?php esc_html_e( 'View', 'yetustream' ); ?></a>
                </div>
                <?php
                break;
        }
    }
}
