<?php
/**
 * Consola do Operador de Jogo / Live Match Operator do YetuStream
 * (Suporte a WP-Admin e Link Público com Token Seguro)
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_Operator {

    /**
     * Construtor
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        add_action( 'init', array( $this, 'add_rewrite_rules' ) );
        add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
        add_action( 'template_redirect', array( $this, 'handle_standalone_operator_view' ) );
    }

    /**
     * Regista página no menu do WordPress Admin sob YetuStream
     */
    public function register_admin_menu(): void {
        add_submenu_page(
            'edit.php?post_type=sport_event',
            __( 'Consola do Operador', 'yetustream' ),
            __( 'Consola do Operador', 'yetustream' ),
            'edit_posts',
            'ssl-operator',
            array( $this, 'render_admin_operator_view' )
        );
    }

    /**
     * Regista regras de reescrita para o endpoint standalone do operador
     */
    public function add_rewrite_rules(): void {
        add_rewrite_rule(
            '^yetustream-operator/([0-9]+)/?$',
            'index.php?ssl_operator=1&event_id=$matches[1]',
            'top'
        );
        add_rewrite_rule(
            '^ssl-operator/([0-9]+)/?$',
            'index.php?ssl_operator=1&event_id=$matches[1]',
            'top'
        );
    }

    /**
     * Regista query vars personalizadas
     *
     * @param array $vars
     * @return array
     */
    public function register_query_vars( array $vars ): array {
        $vars[] = 'ssl_operator';
        $vars[] = 'event_id';
        return $vars;
    }

    /**
     * Interceta a rota standalone e renderiza a consola mobile do operador
     */
    public function handle_standalone_operator_view(): void {
        $is_operator = get_query_var( 'ssl_operator' ) || isset( $_GET['ssl_operator'] );
        $event_id    = (int) ( get_query_var( 'event_id' ) ?: ( $_GET['event_id'] ?? 0 ) );

        if ( ! $is_operator || ! $event_id ) {
            return;
        }

        $post = get_post( $event_id );
        if ( ! $post || 'sport_event' !== $post->post_type ) {
            wp_die( esc_html__( 'Evento desportivo inválido.', 'yetustream' ), 404 );
        }

        // Validação de Acesso: Utilizador Logado com permissão OU Token Secreto
        $token       = sanitize_text_field( $_GET['token'] ?? '' );
        $saved_token = get_post_meta( $event_id, '_ssl_operator_token', true );

        $is_authorized = false;
        if ( current_user_can( 'edit_post', $event_id ) ) {
            $is_authorized = true;
        } elseif ( ! empty( $token ) && ! empty( $saved_token ) && hash_equals( $saved_token, $token ) ) {
            $is_authorized = true;
        }

        if ( ! $is_authorized ) {
            wp_die(
                esc_html__( 'Acesso não autorizado. Chave do operador inválida ou expirada.', 'yetustream' ),
                esc_html__( 'Acesso Restrito ao Operador', 'yetustream' ),
                array( 'response' => 403 )
            );
        }

        $this->render_operator_screen( $event_id, $token, false );
        exit;
    }

    /**
     * Renderiza a consola dentro do painel WP-Admin
     */
    public function render_admin_operator_view(): void {
        $event_id = isset( $_GET['event_id'] ) ? (int) $_GET['event_id'] : 0;

        if ( ! $event_id ) {
            // Se nenhum ID for passado, lista os eventos desportivos recentes
            $this->render_admin_event_selector();
            return;
        }

        $token = get_post_meta( $event_id, '_ssl_operator_token', true );
        ?>
        <div class="wrap ssl-admin-operator-wrap">
            <p>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=ssl-operator' ) ); ?>" class="button">
                    &larr; <?php esc_html_e( 'Voltar à Lista de Jogos', 'yetustream' ); ?>
                </a>
            </p>
            <?php $this->render_operator_screen( $event_id, $token, true ); ?>
        </div>
        <?php
    }

    /**
     * Renderiza o seletor de jogos caso não seja passado o ID no WP-Admin
     */
    private function render_admin_event_selector(): void {
        $events = get_posts( array(
            'post_type'      => 'sport_event',
            'posts_per_page' => 20,
            'post_status'    => array( 'publish', 'future', 'draft' ),
        ) );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Consola do Operador de Partida ao Vivo', 'yetustream' ); ?></h1>
            <p class="description">
                <?php esc_html_e( 'Selecione o jogo que pretende gerir em tempo real (placar, cronómetro e eventos):', 'yetustream' ); ?>
            </p>

            <div style="margin-top: 20px; display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px;">
                <?php if ( ! empty( $events ) ) : ?>
                    <?php foreach ( $events as $ev ) :
                        $team_home = get_post_meta( $ev->ID, '_ssl_team_home', true ) ?: 'Equipa Casa';
                        $team_away = get_post_meta( $ev->ID, '_ssl_team_away', true ) ?: 'Equipa Visitante';
                        $status    = get_post_meta( $ev->ID, '_ssl_event_status', true ) ?: 'scheduled';
                        $token     = get_post_meta( $ev->ID, '_ssl_operator_token', true );
                        $op_url    = admin_url( 'edit.php?post_type=sport_event&page=ssl-operator&event_id=' . $ev->ID );
                        $ext_url   = self::get_public_operator_url( $ev->ID );
                        ?>
                        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <span class="badge" style="font-size: 11px; padding: 3px 8px; border-radius: 12px; background: <?php echo ( 'live' === $status ? '#dc2626; color: #fff;' : '#e2e8f0; color: #334155;' ); ?>">
                                    <?php echo esc_html( strtoupper( $status ) ); ?>
                                </span>
                                <small style="color: #64748b;">ID: #<?php echo esc_html( $ev->ID ); ?></small>
                            </div>
                            <h3 style="margin: 0 0 12px 0; font-size: 17px;"><?php echo esc_html( "$team_home vs $team_away" ); ?></h3>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 15px;">
                                <a href="<?php echo esc_url( $op_url ); ?>" class="button button-primary">
                                    ⚽ <?php esc_html_e( 'Abrir Consola Admin', 'yetustream' ); ?>
                                </a>
                                <?php if ( $ext_url ) : ?>
                                    <a href="<?php echo esc_url( $ext_url ); ?>" target="_blank" class="button button-secondary">
                                        📱 <?php esc_html_e( 'Modo Mobile / Campo', 'yetustream' ); ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <p><?php esc_html_e( 'Nenhum evento desportivo encontrado.', 'yetustream' ); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Retorna a URL pública do operador assinada com token
     *
     * @param int $event_id
     * @return string
     */
    public static function get_public_operator_url( int $event_id ): string {
        $token = get_post_meta( $event_id, '_ssl_operator_token', true );
        if ( empty( $token ) ) {
            $token = wp_generate_password( 32, false );
            update_post_meta( $event_id, '_ssl_operator_token', $token );
        }

        // Permite rewrite url ou query param
        return add_query_arg( array(
            'ssl_operator' => 1,
            'event_id'     => $event_id,
            'token'        => $token,
        ), home_url( '/' ) );
    }

    /**
     * Renderiza o ecrã completo do operador (aplicação tátil)
     *
     * @param int    $event_id
     * @param string $token
     * @param bool   $is_admin
     */
    public function render_operator_screen( int $event_id, string $token, bool $is_admin = false ): void {
        $post         = get_post( $event_id );
        $team_home    = get_post_meta( $event_id, '_ssl_team_home', true ) ?: 'Equipa Casa';
        $team_away    = get_post_meta( $event_id, '_ssl_team_away', true ) ?: 'Equipa Visitante';
        $score_home   = (int) get_post_meta( $event_id, '_ssl_score_home', true );
        $score_away   = (int) get_post_meta( $event_id, '_ssl_score_away', true );
        $match_period = get_post_meta( $event_id, '_ssl_match_period', true ) ?: '1ª Parte';
        $event_status = get_post_meta( $event_id, '_ssl_event_status', true ) ?: 'scheduled';
        $channel_slug = get_post_meta( $event_id, '_ssl_channel_slug', true );

        $clock_status = get_post_meta( $event_id, '_ssl_clock_status', true ) ?: 'stopped';
        $clock_minute = (int) get_post_meta( $event_id, '_ssl_clock_minute', true );
        $clock_seconds = (int) get_post_meta( $event_id, '_ssl_clock_seconds', true );
        $clock_stoppage = (int) get_post_meta( $event_id, '_ssl_clock_stoppage', true );
        $clock_started = (int) get_post_meta( $event_id, '_ssl_clock_started_at', true );

        $events_json  = get_post_meta( $event_id, '_ssl_events_log', true ) ?: '[]';
        $events_list  = json_decode( $events_json, true ) ?: array();

        $rest_url     = rest_url( 'yetustream/v1' );
        $public_op_url = self::get_public_operator_url( $event_id );
        $match_page    = get_permalink( $event_id );

        // Se for modo standalone (fora do WP-admin), renderiza HTML completo com cabeçalho
        if ( ! $is_admin ) {
            ?>
            <!DOCTYPE html>
            <html lang="<?php echo esc_attr( get_locale() ); ?>">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
                <meta name="theme-color" content="#090d16">
                <title>Operador: <?php echo esc_html( "$team_home vs $team_away" ); ?> — YetuStream</title>
                <link rel="stylesheet" href="<?php echo esc_url( YETUSTREAM_URL . 'assets/css/operator.css?v=' . YETUSTREAM_VERSION ); ?>">
            </head>
            <body class="ssl-operator-body">
            <?php
        } else {
            wp_enqueue_style( 'ssl-operator-css', YETUSTREAM_URL . 'assets/css/operator.css', array(), YETUSTREAM_VERSION );
        }
        ?>

        <div class="ssl-op-container" id="ssl-operator-app"
             data-event-id="<?php echo esc_attr( $event_id ); ?>"
             data-token="<?php echo esc_attr( $token ); ?>"
             data-rest-url="<?php echo esc_url( $rest_url ); ?>"
             data-team-home="<?php echo esc_attr( $team_home ); ?>"
             data-team-away="<?php echo esc_attr( $team_away ); ?>"
             data-clock-status="<?php echo esc_attr( $clock_status ); ?>"
             data-clock-minute="<?php echo esc_attr( $clock_minute ); ?>"
             data-clock-seconds="<?php echo esc_attr( $clock_seconds ); ?>"
             data-clock-stoppage="<?php echo esc_attr( $clock_stoppage ); ?>"
             data-clock-started="<?php echo esc_attr( $clock_started ); ?>">

            <!-- Barra Superior do Operador -->
            <header class="ssl-op-header">
                <div class="ssl-op-match-info">
                    <span class="ssl-op-live-tag <?php echo ( 'live' === $event_status ? 'is-live' : '' ); ?>" id="op-header-status-badge">
                        <?php echo esc_html( strtoupper( $event_status ) ); ?>
                    </span>
                    <h1 class="ssl-op-title"><?php echo esc_html( "$team_home vs $team_away" ); ?></h1>
                </div>

                <div class="ssl-op-header-actions">
                    <button type="button" class="ssl-op-btn-icon" id="op-copy-share-btn" data-url="<?php echo esc_url( $public_op_url ); ?>" title="Copiar link para WhatsApp do operador">
                        📱 Copiar Link
                    </button>
                    <a href="<?php echo esc_url( $match_page ); ?>" target="_blank" class="ssl-op-btn-icon" title="Ver transmissão pública">
                        👁️ Ver Live
                    </a>
                </div>
            </header>

            <!-- 1. BLOCO DO CRONÓMETRO GIGANTE -->
            <section class="ssl-op-card ssl-op-clock-section">
                <div class="ssl-clock-display-wrapper">
                    <div class="ssl-clock-digits" id="op-clock-display">
                        <span id="op-clock-min"><?php echo esc_html( str_pad( (string) $clock_minute, 2, '0', STR_PAD_LEFT ) ); ?></span>:<span id="op-clock-sec"><?php echo esc_html( str_pad( (string) $clock_seconds, 2, '0', STR_PAD_LEFT ) ); ?></span>
                    </div>
                    <div class="ssl-stoppage-badge" id="op-stoppage-badge" style="<?php echo ( $clock_stoppage > 0 ? '' : 'display:none;' ); ?>">
                        +<span id="op-stoppage-num"><?php echo esc_html( $clock_stoppage ); ?></span>'
                    </div>
                </div>

                <!-- Botões Principais do Cronómetro -->
                <div class="ssl-clock-main-controls">
                    <button type="button" class="ssl-btn-tactile ssl-btn-start <?php echo ( 'running' === $clock_status ? 'is-running' : '' ); ?>" id="op-clock-start-btn">
                        <?php echo ( 'running' === $clock_status ? '⏸️ PAUSAR CRONÓMETRO' : '▶️ INICIAR CRONÓMETRO' ); ?>
                    </button>
                    <button type="button" class="ssl-btn-tactile ssl-btn-reset" id="op-clock-reset-btn" title="Repor a 00:00">
                        🔄 Repor
                    </button>
                </div>

                <!-- Atalhos de Período do Jogo -->
                <div class="ssl-op-period-shortcuts">
                    <span class="ssl-op-sublabel">Transições Rápidas de Período:</span>
                    <div class="ssl-period-btn-grid">
                        <button type="button" class="ssl-btn-period <?php echo ( '1ª Parte' === $match_period ? 'active' : '' ); ?>" data-period="1ª Parte" data-set-min="0" data-auto-start="1">
                            ⚽ 1ª Parte (00')
                        </button>
                        <button type="button" class="ssl-btn-period <?php echo ( 'Intervalo' === $match_period ? 'active' : '' ); ?>" data-period="Intervalo" data-set-min="45" data-auto-start="0">
                            ☕ Intervalo (45')
                        </button>
                        <button type="button" class="ssl-btn-period <?php echo ( '2ª Parte' === $match_period ? 'active' : '' ); ?>" data-period="2ª Parte" data-set-min="45" data-auto-start="1">
                            🔥 2ª Parte (45')
                        </button>
                        <button type="button" class="ssl-btn-period <?php echo ( 'Prolongamento' === $match_period ? 'active' : '' ); ?>" data-period="Prolongamento" data-set-min="90" data-auto-start="1">
                            ⏱️ Prolong. (90')
                        </button>
                        <button type="button" class="ssl-btn-period <?php echo ( 'Penáltis' === $match_period ? 'active' : '' ); ?>" data-period="Penáltis" data-set-min="120" data-auto-start="0">
                            🥅 Penáltis
                        </button>
                        <button type="button" class="ssl-btn-period ssl-btn-ended <?php echo ( 'Terminado' === $match_period ? 'active' : '' ); ?>" data-period="Terminado" data-auto-start="0">
                            🏁 Terminado
                        </button>
                    </div>
                </div>

                <!-- Compensação / Tempo Extra -->
                <div class="ssl-op-stoppage-row">
                    <span class="ssl-op-sublabel">Tempo Extra:</span>
                    <div class="ssl-stoppage-btns">
                        <button type="button" class="ssl-btn-stop" data-stoppage="1">+1'</button>
                        <button type="button" class="ssl-btn-stop" data-stoppage="2">+2'</button>
                        <button type="button" class="ssl-btn-stop" data-stoppage="3">+3'</button>
                        <button type="button" class="ssl-btn-stop" data-stoppage="4">+4'</button>
                        <button type="button" class="ssl-btn-stop" data-stoppage="5">+5'</button>
                        <button type="button" class="ssl-btn-stop ssl-btn-stop-clear" data-stoppage="0">✕ Limpar</button>
                    </div>
                </div>
            </section>

            <!-- 2. BLOCO DO PLACAR TÁTIL GIGANTE -->
            <section class="ssl-op-scoreboard-section">
                <!-- Equipa da Casa -->
                <div class="ssl-op-team-card">
                    <div class="ssl-op-team-title"><?php echo esc_html( $team_home ); ?></div>
                    <div class="ssl-op-score-display" id="op-score-home"><?php echo esc_html( $score_home ); ?></div>
                    <div class="ssl-op-team-actions">
                        <button type="button" class="ssl-btn-goal" data-team="home" data-action="add_goal">
                            ⚽ +1 GOLO
                        </button>
                        <button type="button" class="ssl-btn-sub-score" data-team="home" data-action="minus_goal" title="Anular golo">
                            -1 Anular
                        </button>
                    </div>
                </div>

                <!-- Separador VS Central -->
                <div class="ssl-op-vs-divider">
                    <span class="ssl-op-period-current" id="op-period-display"><?php echo esc_html( $match_period ); ?></span>
                    <span class="ssl-vs-circle">VS</span>
                </div>

                <!-- Equipa Visitante -->
                <div class="ssl-op-team-card">
                    <div class="ssl-op-team-title"><?php echo esc_html( $team_away ); ?></div>
                    <div class="ssl-op-score-display" id="op-score-away"><?php echo esc_html( $score_away ); ?></div>
                    <div class="ssl-op-team-actions">
                        <button type="button" class="ssl-btn-goal" data-team="away" data-action="add_goal">
                            ⚽ +1 GOLO
                        </button>
                        <button type="button" class="ssl-btn-sub-score" data-team="away" data-action="minus_goal" title="Anular golo">
                            -1 Anular
                        </button>
                    </div>
                </div>
            </section>

            <!-- 3. BLOCO DE EVENTOS DA PARTIDA (GOLOS, CARTÕES, SUBSTITUIÇÕES) -->
            <section class="ssl-op-card ssl-op-events-section">
                <div class="ssl-op-card-header">
                    <h3>📋 Acontecimentos / Eventos do Jogo</h3>
                    <button type="button" class="ssl-btn-add-event" id="op-open-event-modal-btn">
                        ➕ Adicionar Evento
                    </button>
                </div>

                <div class="ssl-op-events-timeline" id="op-events-timeline">
                    <?php if ( ! empty( $events_list ) ) : ?>
                        <?php foreach ( array_reverse( $events_list ) as $ev_item ) :
                            $type_icons = array(
                                'goal'        => '⚽ GOLO',
                                'yellow_card' => '🟨 Amarelo',
                                'red_card'    => '🟥 Vermelho',
                                'sub'         => '🔄 Substituição',
                            );
                            $team_label = ( 'home' === ( $ev_item['team'] ?? '' ) ) ? $team_home : $team_away;
                            ?>
                            <div class="ssl-timeline-item" data-event-id="<?php echo esc_attr( $ev_item['id'] ?? '' ); ?>">
                                <span class="ssl-ev-min"><?php echo esc_html( ( $ev_item['minute'] ?? 0 ) . "'" ); ?></span>
                                <span class="ssl-ev-badge ssl-ev-<?php echo esc_attr( $ev_item['type'] ?? 'goal' ); ?>">
                                    <?php echo esc_html( $type_icons[ $ev_item['type'] ] ?? 'Evento' ); ?>
                                </span>
                                <span class="ssl-ev-text">
                                    <strong><?php echo esc_html( $team_label ); ?>:</strong>
                                    <?php echo esc_html( $ev_item['player'] ?? '' ); ?>
                                    <?php if ( ! empty( $ev_item['extra_info'] ) ) : ?>
                                        <small>(<?php echo esc_html( $ev_item['extra_info'] ); ?>)</small>
                                    <?php endif; ?>
                                </span>
                                <button type="button" class="ssl-ev-delete-btn" data-id="<?php echo esc_attr( $ev_item['id'] ?? '' ); ?>" title="Remover">✕</button>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p class="ssl-no-events" id="op-no-events-msg">Nenhum evento registado nesta partida ainda.</p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- MODAL RÁPIDA: ADICIONAR EVENTO DE PARTIDA -->
            <div class="ssl-op-modal" id="op-event-modal" style="display: none;">
                <div class="ssl-op-modal-backdrop"></div>
                <div class="ssl-op-modal-content">
                    <h3 class="ssl-modal-title">Registar Acontecimento</h3>

                    <div class="ssl-modal-field">
                        <label>Tipo de Evento:</label>
                        <div class="ssl-modal-type-selector">
                            <label><input type="radio" name="modal_ev_type" value="goal" checked> ⚽ Golo</label>
                            <label><input type="radio" name="modal_ev_type" value="yellow_card"> 🟨 Cartão Amarelo</label>
                            <label><input type="radio" name="modal_ev_type" value="red_card"> 🟥 Cartão Vermelho</label>
                            <label><input type="radio" name="modal_ev_type" value="sub"> 🔄 Substituição</label>
                        </div>
                    </div>

                    <div class="ssl-modal-field">
                        <label>Equipa:</label>
                        <select id="modal_ev_team" class="ssl-modal-select">
                            <option value="home"><?php echo esc_html( $team_home ); ?> (Casa)</option>
                            <option value="away"><?php echo esc_html( $team_away ); ?> (Visitante)</option>
                        </select>
                    </div>

                    <div class="ssl-modal-grid">
                        <div class="ssl-modal-field">
                            <label>Minuto:</label>
                            <input type="number" id="modal_ev_minute" min="0" max="150" value="<?php echo esc_attr( $clock_minute ); ?>" class="ssl-modal-input">
                        </div>
                        <div class="ssl-modal-field">
                            <label>Nome / Nº do Jogador:</label>
                            <input type="text" id="modal_ev_player" placeholder="Ex: 9 - Tiago Azulão" class="ssl-modal-input">
                        </div>
                    </div>

                    <div class="ssl-modal-field">
                        <label>Detalhes Opcionais:</label>
                        <input type="text" id="modal_ev_extra" placeholder="Ex: Grande penalidade / Sai nº 7 entra nº 11" class="ssl-modal-input">
                    </div>

                    <div class="ssl-modal-actions">
                        <button type="button" class="ssl-btn-modal-cancel" id="op-modal-close-btn">Cancelar</button>
                        <button type="button" class="ssl-btn-modal-save" id="op-modal-save-btn">💾 Gravar e Transmitir</button>
                    </div>
                </div>
            </div>

            <!-- Toast / Notificação de Status -->
            <div class="ssl-op-toast" id="op-toast-msg" style="display: none;"></div>

        </div>

        <script src="<?php echo esc_url( YETUSTREAM_URL . 'assets/js/operator.js?v=' . YETUSTREAM_VERSION ); ?>"></script>

        <?php
        if ( ! $is_admin ) {
            ?>
            </body>
            </html>
            <?php
        }
    }
}
