<?php
/**
 * Consola do Operador de Jogo / Live Match Operator do YetuStream
 * (Suporte a WP-Admin e Link Público com Token Seguro)
 * Suporte Multi-Desporto: Futebol, Futsal, Basquetebol, Andebol, Voleibol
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
     * Retorna a matriz de configuração específica para a modalidade desportiva
     *
     * @param string $sport_type
     * @return array
     */
    public static function get_sport_config( string $sport_type ): array {
        $configs = array(
            'football' => array(
                'sport_type'      => 'football',
                'name'            => __( 'Futebol', 'yetustream' ),
                'emoji'           => '⚽',
                'score_label'     => __( 'GOLO', 'yetustream' ),
                'has_stoppage'    => true,
                'has_sets'        => false,
                'clock_direction' => 'up',
                'periods'         => array(
                    array( 'id' => '1st_half',   'label' => '1ª Parte',      'start_min' => 0,    'auto_start' => true ),
                    array( 'id' => 'halftime',   'label' => 'Intervalo',     'start_min' => 45,   'auto_start' => false ),
                    array( 'id' => '2nd_half',   'label' => '2ª Parte',      'start_min' => 45,   'auto_start' => true ),
                    array( 'id' => 'extra_time', 'label' => 'Prolongamento', 'start_min' => 90,   'auto_start' => true ),
                    array( 'id' => 'penalties',  'label' => 'Penáltis',      'start_min' => 120,  'auto_start' => false ),
                    array( 'id' => 'ended',      'label' => 'Terminado',     'start_min' => null, 'auto_start' => false ),
                ),
                'event_types'     => array(
                    'goal'         => array( 'emoji' => '⚽', 'label' => __( 'Golo', 'yetustream' ) ),
                    'yellow_card'  => array( 'emoji' => '🟨', 'label' => __( 'Cartão Amarelo', 'yetustream' ) ),
                    'red_card'     => array( 'emoji' => '🟥', 'label' => __( 'Cartão Vermelho', 'yetustream' ) ),
                    'sub'          => array( 'emoji' => '🔄', 'label' => __( 'Substituição', 'yetustream' ) ),
                    'penalty_miss' => array( 'emoji' => '❌', 'label' => __( 'Penálti Falhado', 'yetustream' ) ),
                    'var_decision' => array( 'emoji' => '📺', 'label' => __( 'Decisão VAR', 'yetustream' ) ),
                ),
                'score_buttons'   => array(
                    array( 'label' => '⚽ +1 GOLO', 'points' => 1, 'class' => 'ssl-btn-goal' ),
                ),
            ),
            'futsal' => array(
                'sport_type'      => 'futsal',
                'name'            => __( 'Futsal', 'yetustream' ),
                'emoji'           => '⚽',
                'score_label'     => __( 'GOLO', 'yetustream' ),
                'has_stoppage'    => true,
                'has_sets'        => false,
                'clock_direction' => 'up',
                'periods'         => array(
                    array( 'id' => '1st_half',   'label' => '1ª Parte',      'start_min' => 0,    'auto_start' => true ),
                    array( 'id' => 'halftime',   'label' => 'Intervalo',     'start_min' => 20,   'auto_start' => false ),
                    array( 'id' => '2nd_half',   'label' => '2ª Parte',      'start_min' => 20,   'auto_start' => true ),
                    array( 'id' => 'extra_time', 'label' => 'Prolongamento', 'start_min' => 40,   'auto_start' => true ),
                    array( 'id' => 'penalties',  'label' => 'Penáltis',      'start_min' => 50,   'auto_start' => false ),
                    array( 'id' => 'ended',      'label' => 'Terminado',     'start_min' => null, 'auto_start' => false ),
                ),
                'event_types'     => array(
                    'goal'             => array( 'emoji' => '⚽', 'label' => __( 'Golo', 'yetustream' ) ),
                    'yellow_card'      => array( 'emoji' => '🟨', 'label' => __( 'Cartão Amarelo', 'yetustream' ) ),
                    'red_card'         => array( 'emoji' => '🟥', 'label' => __( 'Cartão Vermelho', 'yetustream' ) ),
                    'sub'              => array( 'emoji' => '🔄', 'label' => __( 'Substituição', 'yetustream' ) ),
                    'foul_accumulated' => array( 'emoji' => '🫸', 'label' => __( 'Falta Acumulada', 'yetustream' ) ),
                    'penalty_6m'       => array( 'emoji' => '🥅', 'label' => __( 'Penálti 6m/10m', 'yetustream' ) ),
                    'timeout'          => array( 'emoji' => '⏸️', 'label' => __( 'Tempo Pedido', 'yetustream' ) ),
                ),
                'score_buttons'   => array(
                    array( 'label' => '⚽ +1 GOLO', 'points' => 1, 'class' => 'ssl-btn-goal' ),
                ),
            ),
            'basketball' => array(
                'sport_type'      => 'basketball',
                'name'            => __( 'Basquetebol', 'yetustream' ),
                'emoji'           => '🏀',
                'score_label'     => __( 'PONTOS', 'yetustream' ),
                'has_stoppage'    => false,
                'has_sets'        => false,
                'clock_direction' => 'up',
                'periods'         => array(
                    array( 'id' => '1st_qtr',  'label' => '1º Quarto',  'start_min' => 0,    'auto_start' => true ),
                    array( 'id' => '2nd_qtr',  'label' => '2º Quarto',  'start_min' => 10,   'auto_start' => true ),
                    array( 'id' => 'halftime', 'label' => 'Intervalo',  'start_min' => 20,   'auto_start' => false ),
                    array( 'id' => '3rd_qtr',  'label' => '3º Quarto',  'start_min' => 20,   'auto_start' => true ),
                    array( 'id' => '4th_qtr',  'label' => '4º Quarto',  'start_min' => 30,   'auto_start' => true ),
                    array( 'id' => 'overtime', 'label' => 'Overtime',   'start_min' => 40,   'auto_start' => true ),
                    array( 'id' => 'ended',    'label' => 'Terminado',  'start_min' => null, 'auto_start' => false ),
                ),
                'event_types'     => array(
                    '2pt'        => array( 'emoji' => '🏀', 'label' => __( '2 Pontos', 'yetustream' ) ),
                    '3pt'        => array( 'emoji' => '🎯', 'label' => __( '3 Pontos', 'yetustream' ) ),
                    'free_throw' => array( 'emoji' => '⭕', 'label' => __( 'Lance Livre (+1)', 'yetustream' ) ),
                    'foul'       => array( 'emoji' => '🤚', 'label' => __( 'Falta Pessoal', 'yetustream' ) ),
                    'foul_tech'  => array( 'emoji' => '⚠️', 'label' => __( 'Falta Técnica/Antidesportiva', 'yetustream' ) ),
                    'timeout'    => array( 'emoji' => '⏸️', 'label' => __( 'Timeout / Pedido de Tempo', 'yetustream' ) ),
                    'sub'        => array( 'emoji' => '🔄', 'label' => __( 'Substituição', 'yetustream' ) ),
                    'block'      => array( 'emoji' => '🖐️', 'label' => __( 'Toco / Bloco', 'yetustream' ) ),
                ),
                'score_buttons'   => array(
                    array( 'label' => '🏀 +1 LF',  'points' => 1, 'class' => 'ssl-btn-goal ssl-btn-score-1' ),
                    array( 'label' => '🏀 +2 PTS', 'points' => 2, 'class' => 'ssl-btn-goal ssl-btn-score-2' ),
                    array( 'label' => '🎯 +3 PTS', 'points' => 3, 'class' => 'ssl-btn-goal ssl-btn-score-3' ),
                ),
            ),
            'handball' => array(
                'sport_type'      => 'handball',
                'name'            => __( 'Andebol', 'yetustream' ),
                'emoji'           => '🤾',
                'score_label'     => __( 'GOLO', 'yetustream' ),
                'has_stoppage'    => false,
                'has_sets'        => false,
                'clock_direction' => 'up',
                'periods'         => array(
                    array( 'id' => '1st_half',   'label' => '1ª Parte',        'start_min' => 0,    'auto_start' => true ),
                    array( 'id' => 'halftime',   'label' => 'Intervalo',       'start_min' => 30,   'auto_start' => false ),
                    array( 'id' => '2nd_half',   'label' => '2ª Parte',        'start_min' => 30,   'auto_start' => true ),
                    array( 'id' => 'extra_1',    'label' => 'Prolongamento 1', 'start_min' => 60,   'auto_start' => true ),
                    array( 'id' => 'extra_2',    'label' => 'Prolongamento 2', 'start_min' => 65,   'auto_start' => true ),
                    array( 'id' => 'penalties',  'label' => 'Desempate 7m',    'start_min' => 70,   'auto_start' => false ),
                    array( 'id' => 'ended',      'label' => 'Terminado',       'start_min' => null, 'auto_start' => false ),
                ),
                'event_types'     => array(
                    'goal'            => array( 'emoji' => '🤾', 'label' => __( 'Golo', 'yetustream' ) ),
                    '7m_penalty'      => array( 'emoji' => '🥅', 'label' => __( 'Livre 7 Metros', 'yetustream' ) ),
                    '7m_miss'         => array( 'emoji' => '❌', 'label' => __( '7m Falhado', 'yetustream' ) ),
                    '2min_suspension' => array( 'emoji' => '⏱️', 'label' => __( 'Suspensão 2 Minutos', 'yetustream' ) ),
                    'yellow_card'     => array( 'emoji' => '🟨', 'label' => __( 'Cartão Amarelo', 'yetustream' ) ),
                    'red_card'        => array( 'emoji' => '🟥', 'label' => __( 'Cartão Vermelho', 'yetustream' ) ),
                    'blue_card'       => array( 'emoji' => '🟦', 'label' => __( 'Cartão Azul (Relatório)', 'yetustream' ) ),
                    'sub'             => array( 'emoji' => '🔄', 'label' => __( 'Substituição', 'yetustream' ) ),
                    'timeout'         => array( 'emoji' => '⏸️', 'label' => __( 'Tempo Pedido (Time-out)', 'yetustream' ) ),
                ),
                'score_buttons'   => array(
                    array( 'label' => '🤾 +1 GOLO', 'points' => 1, 'class' => 'ssl-btn-goal' ),
                ),
            ),
            'volleyball' => array(
                'sport_type'      => 'volleyball',
                'name'            => __( 'Voleibol', 'yetustream' ),
                'emoji'           => '🏐',
                'score_label'     => __( 'PONTOS', 'yetustream' ),
                'has_stoppage'    => false,
                'has_sets'        => true,
                'clock_direction' => 'none',
                'periods'         => array(
                    array( 'id' => 'set_1', 'label' => '1º Set',             'start_min' => null, 'auto_start' => false ),
                    array( 'id' => 'set_2', 'label' => '2º Set',             'start_min' => null, 'auto_start' => false ),
                    array( 'id' => 'set_3', 'label' => '3º Set',             'start_min' => null, 'auto_start' => false ),
                    array( 'id' => 'set_4', 'label' => '4º Set',             'start_min' => null, 'auto_start' => false ),
                    array( 'id' => 'set_5', 'label' => '5º Set (Tie-Break)', 'start_min' => null, 'auto_start' => false ),
                    array( 'id' => 'ended', 'label' => 'Terminado',          'start_min' => null, 'auto_start' => false ),
                ),
                'event_types'     => array(
                    'point'        => array( 'emoji' => '🏐', 'label' => __( 'Ponto', 'yetustream' ) ),
                    'ace'          => array( 'emoji' => '🎯', 'label' => __( 'Ás de Serviço (Ace)', 'yetustream' ) ),
                    'block'        => array( 'emoji' => '🖐️', 'label' => __( 'Bloco Ponto', 'yetustream' ) ),
                    'attack_error' => array( 'emoji' => '❌', 'label' => __( 'Erro de Ataque / Fora', 'yetustream' ) ),
                    'timeout'      => array( 'emoji' => '⏸️', 'label' => __( 'Tempo Técnico / Pedido', 'yetustream' ) ),
                    'sub'          => array( 'emoji' => '🔄', 'label' => __( 'Substituição', 'yetustream' ) ),
                    'set_won'      => array( 'emoji' => '🏆', 'label' => __( 'Set Vencido', 'yetustream' ) ),
                    'challenge'    => array( 'emoji' => '📺', 'label' => __( 'Desafio de Vídeo', 'yetustream' ) ),
                ),
                'score_buttons'   => array(
                    array( 'label' => '🏐 +1 PONTO', 'points' => 1, 'class' => 'ssl-btn-goal' ),
                ),
            ),
        );

        return $configs[ $sport_type ] ?? $configs['football'];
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
            'posts_per_page' => 30,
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
                        $team_home  = get_post_meta( $ev->ID, '_ssl_team_home', true ) ?: 'Equipa Casa';
                        $team_away  = get_post_meta( $ev->ID, '_ssl_team_away', true ) ?: 'Equipa Visitante';
                        $status     = get_post_meta( $ev->ID, '_ssl_event_status', true ) ?: 'scheduled';
                        $sport_type = get_post_meta( $ev->ID, '_ssl_sport_type', true ) ?: 'football';
                        $sport_cfg  = self::get_sport_config( $sport_type );
                        $token      = get_post_meta( $ev->ID, '_ssl_operator_token', true );
                        $op_url     = admin_url( 'edit.php?post_type=sport_event&page=ssl-operator&event_id=' . $ev->ID );
                        $ext_url    = self::get_public_operator_url( $ev->ID );
                        ?>
                        <div style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span class="badge" style="font-size: 11px; padding: 3px 8px; border-radius: 12px; background: <?php echo ( 'live' === $status ? '#dc2626; color: #fff;' : '#e2e8f0; color: #334155;' ); ?>">
                                        <?php echo esc_html( strtoupper( $status ) ); ?>
                                    </span>
                                    <span style="font-size: 11px; padding: 3px 8px; border-radius: 12px; background: #0f172a; color: #38bdf8; font-weight: 700;">
                                        <?php echo esc_html( $sport_cfg['emoji'] . ' ' . $sport_cfg['name'] ); ?>
                                    </span>
                                </div>
                                <small style="color: #64748b;">ID: #<?php echo esc_html( $ev->ID ); ?></small>
                            </div>
                            <h3 style="margin: 0 0 12px 0; font-size: 17px;"><?php echo esc_html( "$team_home vs $team_away" ); ?></h3>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 15px;">
                                <a href="<?php echo esc_url( $op_url ); ?>" class="button button-primary">
                                    <?php echo esc_html( $sport_cfg['emoji'] ); ?> <?php esc_html_e( 'Abrir Consola Admin', 'yetustream' ); ?>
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
        $token   = get_post_meta( $event_id, '_ssl_operator_token', true );
        $expires = (int) get_post_meta( $event_id, '_ssl_operator_token_expires', true );

        // Se não existir ou tiver expirado, renova com validade segura de 48 horas
        if ( empty( $token ) || ( $expires > 0 && time() > $expires ) ) {
            $token = wp_generate_password( 32, false );
            update_post_meta( $event_id, '_ssl_operator_token', $token );
            update_post_meta( $event_id, '_ssl_operator_token_expires', time() + ( 48 * HOUR_IN_SECONDS ) );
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

        $sport_type   = get_post_meta( $event_id, '_ssl_sport_type', true ) ?: 'football';
        $sport_config = self::get_sport_config( $sport_type );

        $clock_status   = get_post_meta( $event_id, '_ssl_clock_status', true ) ?: 'stopped';
        $clock_minute   = (int) get_post_meta( $event_id, '_ssl_clock_minute', true );
        $clock_seconds  = (int) get_post_meta( $event_id, '_ssl_clock_seconds', true );
        $clock_stoppage = (int) get_post_meta( $event_id, '_ssl_clock_stoppage', true );
        $clock_started  = (int) get_post_meta( $event_id, '_ssl_clock_started_at', true );

        $sets_json  = get_post_meta( $event_id, '_ssl_sets_score', true ) ?: '{"home":0,"away":0,"current_set":1,"history":[]}';
        $sets_score = json_decode( $sets_json, true ) ?: array( 'home' => 0, 'away' => 0, 'current_set' => 1, 'history' => array() );

        $events_json = get_post_meta( $event_id, '_ssl_events_log', true ) ?: '[]';
        $events_list = json_decode( $events_json, true ) ?: array();

        $rest_url      = rest_url( 'yetustream/v1' );
        $public_op_url = self::get_public_operator_url( $event_id );
        $match_page    = get_permalink( $event_id );

        // No WP-Admin autenticado, oculta o token do DOM por segurança e utiliza o Nonce nativo da REST API
        $dom_token  = $is_admin ? '' : $token;
        $rest_nonce = is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '';

        // Se for modo standalone (fora do WP-admin), renderiza HTML completo com cabeçalho
        if ( ! $is_admin ) {
            ?>
            <!DOCTYPE html>
            <html lang="<?php echo esc_attr( get_locale() ); ?>">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
                <meta name="theme-color" content="#090d16">
                <title>Operador [<?php echo esc_html( $sport_config['name'] ); ?>]: <?php echo esc_html( "$team_home vs $team_away" ); ?> — YetuStream</title>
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
             data-token="<?php echo esc_attr( $dom_token ); ?>"
             data-nonce="<?php echo esc_attr( $rest_nonce ); ?>"
             data-rest-url="<?php echo esc_url( $rest_url ); ?>"
             data-team-home="<?php echo esc_attr( $team_home ); ?>"
             data-team-away="<?php echo esc_attr( $team_away ); ?>"
             data-sport-type="<?php echo esc_attr( $sport_type ); ?>"
             data-sport-emoji="<?php echo esc_attr( $sport_config['emoji'] ); ?>"
             data-score-label="<?php echo esc_attr( $sport_config['score_label'] ); ?>"
             data-has-stoppage="<?php echo ! empty( $sport_config['has_stoppage'] ) ? '1' : '0'; ?>"
             data-has-sets="<?php echo ! empty( $sport_config['has_sets'] ) ? '1' : '0'; ?>"
             data-clock-direction="<?php echo esc_attr( $sport_config['clock_direction'] ); ?>"
             data-sets-score="<?php echo esc_attr( wp_json_encode( $sets_score ) ); ?>"
             data-clock-status="<?php echo esc_attr( $clock_status ); ?>"
             data-clock-minute="<?php echo esc_attr( $clock_minute ); ?>"
             data-clock-seconds="<?php echo esc_attr( $clock_seconds ); ?>"
             data-clock-stoppage="<?php echo esc_attr( $clock_stoppage ); ?>"
             data-clock-started="<?php echo esc_attr( $clock_started ); ?>">

            <!-- Barra Superior do Operador -->
            <header class="ssl-op-header">
                <div class="ssl-op-match-info">
                    <span id="op-connection-status" class="ssl-op-conn-dot connected" title="<?php esc_attr_e( 'Ligação Ativa ao Servidor', 'yetustream' ); ?>"></span>
                    <span class="ssl-op-live-tag <?php echo ( 'live' === $event_status ? 'is-live' : '' ); ?>" id="op-header-status-badge">
                        <?php echo esc_html( strtoupper( $event_status ) ); ?>
                    </span>
                    <span class="ssl-op-sport-tag">
                        <?php echo esc_html( $sport_config['emoji'] . ' ' . $sport_config['name'] ); ?>
                    </span>
                    <h1 class="ssl-op-title"><?php echo esc_html( "$team_home vs $team_away" ); ?></h1>
                </div>

                <div class="ssl-op-header-actions">
                    <button type="button" class="ssl-op-btn-icon" id="op-sound-toggle-btn" title="<?php esc_attr_e( 'Ativar/Desativar Efeitos Sonoros', 'yetustream' ); ?>">
                        🔊 Som: ON
                    </button>
                    <button type="button" class="ssl-op-btn-icon" id="op-regen-token-btn" title="<?php esc_attr_e( 'Regenerar Chave de Segurança Secreta', 'yetustream' ); ?>">
                        🔑 Novo Token
                    </button>
                    <button type="button" class="ssl-op-btn-icon" id="op-copy-share-btn" data-url="<?php echo esc_url( $public_op_url ); ?>" title="<?php esc_attr_e( 'Copiar link seguro para o operador de campo', 'yetustream' ); ?>">
                        📱 Copiar Link
                    </button>
                    <a href="<?php echo esc_url( $match_page ); ?>" target="_blank" class="ssl-op-btn-icon" title="<?php esc_attr_e( 'Ver transmissão pública no player', 'yetustream' ); ?>">
                        👁️ Ver Live
                    </a>
                </div>
            </header>

            <!-- 1. BLOCO DO CRONÓMETRO -->
            <section class="ssl-op-card ssl-op-clock-section">
                <?php if ( 'none' === $sport_config['clock_direction'] ) : ?>
                    <div class="ssl-op-no-clock-note">
                        🏐 <?php esc_html_e( 'Modalidade disputada por Sets e Pontos. O cronómetro abaixo pode ser usado livremente para medir a duração total da partida.', 'yetustream' ); ?>
                    </div>
                <?php endif; ?>

                <div class="ssl-clock-display-wrapper">
                    <div class="ssl-clock-digits" id="op-clock-display">
                        <span id="op-clock-min"><?php echo esc_html( str_pad( (string) $clock_minute, 2, '0', STR_PAD_LEFT ) ); ?></span>:<span id="op-clock-sec"><?php echo esc_html( str_pad( (string) $clock_seconds, 2, '0', STR_PAD_LEFT ) ); ?></span>
                    </div>
                    <?php if ( ! empty( $sport_config['has_stoppage'] ) ) : ?>
                        <div class="ssl-stoppage-badge" id="op-stoppage-badge" style="<?php echo ( $clock_stoppage > 0 ? '' : 'display:none;' ); ?>">
                            +<span id="op-stoppage-num"><?php echo esc_html( $clock_stoppage ); ?></span>'
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Botões Principais do Cronómetro -->
                <div class="ssl-clock-main-controls">
                    <button type="button" class="ssl-btn-tactile ssl-btn-start <?php echo ( 'running' === $clock_status ? 'is-running' : '' ); ?>" id="op-clock-start-btn">
                        <?php echo ( 'running' === $clock_status ? '⏸️ PAUSAR CRONÓMETRO' : '▶️ INICIAR CRONÓMETRO' ); ?>
                    </button>
                    <button type="button" class="ssl-btn-tactile ssl-btn-reset" id="op-clock-reset-btn" title="<?php esc_attr_e( 'Repor a 00:00', 'yetustream' ); ?>">
                        🔄 Repor
                    </button>
                </div>

                <!-- Atalhos Dinâmicos de Período do Jogo por Modalidade -->
                <div class="ssl-op-period-shortcuts">
                    <span class="ssl-op-sublabel"><?php esc_html_e( 'Transições Rápidas de Período:', 'yetustream' ); ?></span>
                    <div class="ssl-period-btn-grid">
                        <?php foreach ( $sport_config['periods'] as $p ) :
                            $is_active = ( $p['label'] === $match_period );
                            $is_ended  = ( 'Terminado' === $p['label'] );
                            $btn_class = 'ssl-btn-period' . ( $is_active ? ' active' : '' ) . ( $is_ended ? ' ssl-btn-ended' : '' );
                        ?>
                            <button type="button"
                                class="<?php echo esc_attr( $btn_class ); ?>"
                                data-period="<?php echo esc_attr( $p['label'] ); ?>"
                                data-set-min="<?php echo null !== $p['start_min'] ? esc_attr( $p['start_min'] ) : ''; ?>"
                                data-auto-start="<?php echo ! empty( $p['auto_start'] ) ? '1' : '0'; ?>">
                                <?php
                                $btn_text = $sport_config['emoji'] . ' ' . $p['label'];
                                if ( null !== $p['start_min'] ) {
                                    $btn_text .= ' (' . str_pad( (string) $p['start_min'], 2, '0', STR_PAD_LEFT ) . "')";
                                }
                                echo esc_html( $btn_text );
                                ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Compensação / Tempo Extra (Apenas quando a modalidade permite) -->
                <?php if ( ! empty( $sport_config['has_stoppage'] ) ) : ?>
                    <div class="ssl-op-stoppage-row">
                        <span class="ssl-op-sublabel"><?php esc_html_e( 'Tempo Extra / Compensação:', 'yetustream' ); ?></span>
                        <div class="ssl-stoppage-btns">
                            <button type="button" class="ssl-btn-stop" data-stoppage="1">+1'</button>
                            <button type="button" class="ssl-btn-stop" data-stoppage="2">+2'</button>
                            <button type="button" class="ssl-btn-stop" data-stoppage="3">+3'</button>
                            <button type="button" class="ssl-btn-stop" data-stoppage="4">+4'</button>
                            <button type="button" class="ssl-btn-stop" data-stoppage="5">+5'</button>
                            <button type="button" class="ssl-btn-stop ssl-btn-stop-clear" data-stoppage="0">✕ Limpar</button>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <!-- 2. BLOCO DE SETS (Exclusivo para modalidades com Sets como Voleibol) -->
            <?php if ( ! empty( $sport_config['has_sets'] ) ) : ?>
                <section class="ssl-op-card ssl-op-sets-section" id="op-sets-card">
                    <div class="ssl-op-sets-header">
                        <span class="ssl-op-sublabel">🏆 <?php esc_html_e( 'Controlo de Sets (Voleibol)', 'yetustream' ); ?></span>
                        <button type="button" class="ssl-btn-tactile ssl-btn-set-finish" id="op-finish-set-btn">
                            🏁 <?php esc_html_e( 'Concluir Set Atual', 'yetustream' ); ?>
                        </button>
                    </div>
                    <div class="ssl-sets-scoreboard">
                        <div class="ssl-sets-team">
                            <span class="ssl-sets-team-name"><?php echo esc_html( $team_home ); ?></span>
                            <span class="ssl-sets-count" id="op-sets-home"><?php echo esc_html( $sets_score['home'] ?? 0 ); ?></span>
                            <span class="ssl-sets-label"><?php esc_html_e( 'Sets Vencidos', 'yetustream' ); ?></span>
                        </div>
                        <div class="ssl-sets-center">
                            <span class="ssl-current-set-badge" id="op-current-set-badge">
                                <?php printf( esc_html__( 'Set %d em curso', 'yetustream' ), (int) ( $sets_score['current_set'] ?? 1 ) ); ?>
                            </span>
                            <div class="ssl-sets-history" id="op-sets-history">
                                <?php if ( ! empty( $sets_score['history'] ) ) : ?>
                                    <?php foreach ( $sets_score['history'] as $h ) : ?>
                                        <span class="ssl-set-chip">
                                            <?php echo esc_html( sprintf( 'Set %s: %d-%d', $h['set'] ?? '', $h['home'] ?? 0, $h['away'] ?? 0 ) ); ?>
                                        </span>
                                    <?php endforeach; ?>
                                <?php else : ?>
                                    <small style="color: #64748b;"><?php esc_html_e( 'Nenhum set concluído ainda', 'yetustream' ); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="ssl-sets-team">
                            <span class="ssl-sets-team-name"><?php echo esc_html( $team_away ); ?></span>
                            <span class="ssl-sets-count" id="op-sets-away"><?php echo esc_html( $sets_score['away'] ?? 0 ); ?></span>
                            <span class="ssl-sets-label"><?php esc_html_e( 'Sets Vencidos', 'yetustream' ); ?></span>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- 3. BLOCO DO PLACAR TÁTIL GIGANTE -->
            <section class="ssl-op-scoreboard-section">
                <!-- Equipa da Casa -->
                <div class="ssl-op-team-card">
                    <div class="ssl-op-team-title"><?php echo esc_html( $team_home ); ?></div>
                    <div class="ssl-op-score-display" id="op-score-home"><?php echo esc_html( $score_home ); ?></div>
                    <div class="ssl-op-team-actions">
                        <div class="ssl-op-score-btns-grid">
                            <?php foreach ( $sport_config['score_buttons'] as $sbtn ) : ?>
                                <button type="button" class="<?php echo esc_attr( $sbtn['class'] ); ?>" data-team="home" data-action="add_score" data-points="<?php echo esc_attr( $sbtn['points'] ); ?>">
                                    <?php echo esc_html( $sbtn['label'] ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="ssl-btn-sub-score" data-team="home" data-action="minus_score" title="<?php esc_attr_e( 'Anular / Reduzir pontuação', 'yetustream' ); ?>">
                            -1 <?php esc_html_e( 'Anular', 'yetustream' ); ?>
                        </button>
                    </div>
                </div>

                <!-- Separador VS Central -->
                <div class="ssl-op-vs-divider">
                    <span class="ssl-op-period-current" id="op-period-display"><?php echo esc_html( $match_period ); ?></span>
                    <span class="ssl-vs-circle">VS</span>
                    <small class="ssl-score-type-indicator"><?php echo esc_html( $sport_config['score_label'] ); ?></small>
                </div>

                <!-- Equipa Visitante -->
                <div class="ssl-op-team-card">
                    <div class="ssl-op-team-title"><?php echo esc_html( $team_away ); ?></div>
                    <div class="ssl-op-score-display" id="op-score-away"><?php echo esc_html( $score_away ); ?></div>
                    <div class="ssl-op-team-actions">
                        <div class="ssl-op-score-btns-grid">
                            <?php foreach ( $sport_config['score_buttons'] as $sbtn ) : ?>
                                <button type="button" class="<?php echo esc_attr( $sbtn['class'] ); ?>" data-team="away" data-action="add_score" data-points="<?php echo esc_attr( $sbtn['points'] ); ?>">
                                    <?php echo esc_html( $sbtn['label'] ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="ssl-btn-sub-score" data-team="away" data-action="minus_score" title="<?php esc_attr_e( 'Anular / Reduzir pontuação', 'yetustream' ); ?>">
                            -1 <?php esc_html_e( 'Anular', 'yetustream' ); ?>
                        </button>
                    </div>
                </div>
            </section>

            <!-- 4. BLOCO DE EVENTOS DA PARTIDA -->
            <section class="ssl-op-card ssl-op-events-section">
                <div class="ssl-op-card-header">
                    <h3>📋 <?php esc_html_e( 'Acontecimentos / Eventos da Partida', 'yetustream' ); ?></h3>
                    <button type="button" class="ssl-btn-add-event" id="op-open-event-modal-btn">
                        ➕ <?php esc_html_e( 'Adicionar Evento', 'yetustream' ); ?>
                    </button>
                </div>

                <div class="ssl-op-events-timeline" id="op-events-timeline">
                    <?php if ( ! empty( $events_list ) ) : ?>
                        <?php foreach ( array_reverse( $events_list ) as $ev_item ) :
                            $ev_key  = $ev_item['type'] ?? 'goal';
                            $ev_info = $sport_config['event_types'][ $ev_key ] ?? array( 'emoji' => '⚡', 'label' => ucfirst( $ev_key ) );
                            $team_label = ( 'home' === ( $ev_item['team'] ?? '' ) ) ? $team_home : $team_away;
                            ?>
                            <div class="ssl-timeline-item" data-event-id="<?php echo esc_attr( $ev_item['id'] ?? '' ); ?>">
                                <span class="ssl-ev-min"><?php echo esc_html( ( $ev_item['minute'] ?? 0 ) . "'" ); ?></span>
                                <span class="ssl-ev-badge ssl-ev-<?php echo esc_attr( $ev_key ); ?>">
                                    <?php echo esc_html( $ev_info['emoji'] . ' ' . $ev_info['label'] ); ?>
                                </span>
                                <span class="ssl-ev-text">
                                    <strong><?php echo esc_html( $team_label ); ?>:</strong>
                                    <?php echo esc_html( $ev_item['player'] ?? '' ); ?>
                                    <?php if ( ! empty( $ev_item['extra_info'] ) ) : ?>
                                        <small>(<?php echo esc_html( $ev_item['extra_info'] ); ?>)</small>
                                    <?php endif; ?>
                                </span>
                                <button type="button" class="ssl-ev-delete-btn" data-id="<?php echo esc_attr( $ev_item['id'] ?? '' ); ?>" title="<?php esc_attr_e( 'Remover evento', 'yetustream' ); ?>">✕</button>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p class="ssl-no-events" id="op-no-events-msg"><?php esc_html_e( 'Nenhum acontecimento registado nesta partida ainda.', 'yetustream' ); ?></p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- MODAL RÁPIDA: ADICIONAR EVENTO DE PARTIDA DINÂMICA -->
            <div class="ssl-op-modal" id="op-event-modal" style="display: none;">
                <div class="ssl-op-modal-backdrop"></div>
                <div class="ssl-op-modal-content">
                    <h3 class="ssl-modal-title"><?php esc_html_e( 'Registar Acontecimento', 'yetustream' ); ?></h3>

                    <div class="ssl-modal-field">
                        <label><?php esc_html_e( 'Tipo de Evento:', 'yetustream' ); ?></label>
                        <div class="ssl-modal-type-selector">
                            <?php
                            $first_key = array_key_first( $sport_config['event_types'] );
                            foreach ( $sport_config['event_types'] as $type_id => $et ) : ?>
                                <label>
                                    <input type="radio" name="modal_ev_type" value="<?php echo esc_attr( $type_id ); ?>" <?php checked( $type_id, $first_key ); ?>>
                                    <?php echo esc_html( $et['emoji'] . ' ' . $et['label'] ); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="ssl-modal-field">
                        <label><?php esc_html_e( 'Equipa:', 'yetustream' ); ?></label>
                        <select id="modal_ev_team" class="ssl-modal-select">
                            <option value="home"><?php echo esc_html( $team_home ); ?> (<?php esc_html_e( 'Casa', 'yetustream' ); ?>)</option>
                            <option value="away"><?php echo esc_html( $team_away ); ?> (<?php esc_html_e( 'Visitante', 'yetustream' ); ?>)</option>
                        </select>
                    </div>

                    <div class="ssl-modal-grid">
                        <div class="ssl-modal-field">
                            <label><?php esc_html_e( 'Minuto / Tempo:', 'yetustream' ); ?></label>
                            <input type="number" id="modal_ev_minute" min="0" max="200" value="<?php echo esc_attr( $clock_minute ); ?>" class="ssl-modal-input">
                        </div>
                        <div class="ssl-modal-field">
                            <label><?php esc_html_e( 'Nome / Nº do Jogador:', 'yetustream' ); ?></label>
                            <input type="text" id="modal_ev_player" placeholder="<?php esc_attr_e( 'Ex: 9 - Tiago Azulão', 'yetustream' ); ?>" class="ssl-modal-input">
                        </div>
                    </div>

                    <div class="ssl-modal-field">
                        <label><?php esc_html_e( 'Detalhes Opcionais:', 'yetustream' ); ?></label>
                        <input type="text" id="modal_ev_extra" placeholder="<?php esc_attr_e( 'Ex: Grande penalidade / Sai nº 7 entra nº 11', 'yetustream' ); ?>" class="ssl-modal-input">
                    </div>

                    <div class="ssl-modal-actions">
                        <button type="button" class="ssl-btn-modal-cancel" id="op-modal-close-btn"><?php esc_html_e( 'Cancelar', 'yetustream' ); ?></button>
                        <button type="button" class="ssl-btn-modal-save" id="op-modal-save-btn">💾 <?php esc_html_e( 'Gravar e Transmitir', 'yetustream' ); ?></button>
                    </div>
                </div>
            </div>

            <!-- MODAL RÁPIDA: CONCLUIR SET (VOLEIBOL) -->
            <?php if ( ! empty( $sport_config['has_sets'] ) ) : ?>
                <div class="ssl-op-modal" id="op-set-modal" style="display: none;">
                    <div class="ssl-op-modal-backdrop"></div>
                    <div class="ssl-op-modal-content">
                        <h3 class="ssl-modal-title">🏆 <?php esc_html_e( 'Concluir Set Atual', 'yetustream' ); ?></h3>
                        <p style="color: #cbd5e1; font-size: 13.5px; margin: 0 0 16px 0;">
                            <?php esc_html_e( 'Confirme o resultado do set para arquivar os pontos e avançar a contagem de sets:', 'yetustream' ); ?>
                        </p>

                        <div class="ssl-modal-grid" style="grid-template-columns: 1fr 1fr; margin-bottom: 16px;">
                            <div class="ssl-modal-field" style="text-align: center;">
                                <label><?php echo esc_html( $team_home ); ?></label>
                                <input type="number" id="modal_set_score_home" value="<?php echo esc_attr( $score_home ); ?>" min="0" max="99" class="ssl-modal-input" style="font-size: 24px; text-align: center; font-weight: 800;">
                            </div>
                            <div class="ssl-modal-field" style="text-align: center;">
                                <label><?php echo esc_html( $team_away ); ?></label>
                                <input type="number" id="modal_set_score_away" value="<?php echo esc_attr( $score_away ); ?>" min="0" max="99" class="ssl-modal-input" style="font-size: 24px; text-align: center; font-weight: 800;">
                            </div>
                        </div>

                        <div class="ssl-modal-field">
                            <label><?php esc_html_e( 'Equipa Vencedora deste Set:', 'yetustream' ); ?></label>
                            <select id="modal_set_winner" class="ssl-modal-select">
                                <option value="home" <?php selected( $score_home >= $score_away, true ); ?>><?php echo esc_html( $team_home ); ?></option>
                                <option value="away" <?php selected( $score_away > $score_home, true ); ?>><?php echo esc_html( $team_away ); ?></option>
                            </select>
                        </div>

                        <div class="ssl-modal-actions">
                            <button type="button" class="ssl-btn-modal-cancel" id="op-set-modal-close-btn"><?php esc_html_e( 'Cancelar', 'yetustream' ); ?></button>
                            <button type="button" class="ssl-btn-modal-save" id="op-set-modal-confirm-btn">💾 <?php esc_html_e( 'Arquivar Set e Continuar', 'yetustream' ); ?></button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- BARRA TÁTIL RÁPIDA INFERIOR (THUMB DOCK MOBILE) -->
            <?php
            $dock_pts = $sport_config['score_buttons'][0]['points'] ?? 1;
            ?>
            <div class="ssl-op-mobile-dock" id="op-mobile-dock">
                <button type="button" class="ssl-dock-btn ssl-dock-team ssl-dock-home" id="op-dock-home-btn" title="<?php echo esc_attr( $team_home ); ?>">
                    <span class="ssl-dock-team-name"><?php echo esc_html( $team_home ); ?></span>
                    <span class="ssl-dock-score-pill"><strong id="op-dock-score-home"><?php echo esc_html( $score_home ); ?></strong></span>
                    <span class="ssl-dock-action-tag">+<?php echo esc_html( $dock_pts ); ?></span>
                </button>

                <button type="button" class="ssl-dock-btn ssl-dock-clock <?php echo ( 'running' === $clock_status ? 'is-running' : '' ); ?>" id="op-dock-clock-btn" title="<?php esc_attr_e( 'Iniciar/Pausar Cronómetro', 'yetustream' ); ?>">
                    <span class="ssl-dock-clock-icon" id="op-dock-clock-icon"><?php echo ( 'running' === $clock_status ? '⏸️' : '▶️' ); ?></span>
                    <span class="ssl-dock-clock-time" id="op-dock-clock-time"><?php echo esc_html( str_pad( (string) $clock_minute, 2, '0', STR_PAD_LEFT ) . ':' . str_pad( (string) $clock_seconds, 2, '0', STR_PAD_LEFT ) ); ?></span>
                </button>

                <button type="button" class="ssl-dock-btn ssl-dock-team ssl-dock-away" id="op-dock-away-btn" title="<?php echo esc_attr( $team_away ); ?>">
                    <span class="ssl-dock-team-name"><?php echo esc_html( $team_away ); ?></span>
                    <span class="ssl-dock-score-pill"><strong id="op-dock-score-away"><?php echo esc_html( $score_away ); ?></strong></span>
                    <span class="ssl-dock-action-tag">+<?php echo esc_html( $dock_pts ); ?></span>
                </button>

                <button type="button" class="ssl-dock-btn ssl-dock-event" id="op-dock-event-btn" title="<?php esc_attr_e( 'Registar Acontecimento', 'yetustream' ); ?>">
                    <span class="ssl-dock-event-icon">📋</span>
                    <span class="ssl-dock-event-lbl"><?php esc_html_e( 'Evento', 'yetustream' ); ?></span>
                </button>
            </div>

            <!-- Toast / Notificação de Status com Botão Undo -->
            <div class="ssl-op-toast" id="op-toast-msg" style="display: none;">
                <span id="op-toast-text"></span>
                <button type="button" id="op-toast-undo-btn" style="display: none;" class="ssl-toast-undo">↩️ <?php esc_html_e( 'Desfazer', 'yetustream' ); ?></button>
            </div>

        </div>

        <script>
            window.sslSportConfig = <?php echo wp_json_encode( $sport_config ); ?>;
        </script>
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
