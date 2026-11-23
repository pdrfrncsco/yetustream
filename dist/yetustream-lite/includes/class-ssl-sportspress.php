<?php
/**
 * Integração Bidirecional Completa com o SportsPress
 * (Importação de Equipas/Escalações, Criação 1-Clique em sp_event e Write-Back de Resultados)
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_SportsPress {

    /**
     * Construtor
     */
    public function __construct() {
        if ( ! class_exists( 'SportsPress' ) ) {
            return;
        }

        add_action( 'add_meta_boxes', array( $this, 'add_sportspress_metabox' ) );
        add_action( 'save_post_sport_event', array( $this, 'save_sportspress_meta' ), 20, 2 );
        add_action( 'wp_ajax_ssl_import_sportspress_match', array( $this, 'ajax_import_sportspress_match' ) );
        add_action( 'wp_ajax_ssl_create_event_from_sportspress', array( $this, 'ajax_create_event_from_sportspress' ) );
    }

    /**
     * Regista Metaboxes em sport_event (Importar de SportsPress) e em sp_event (Criar Transmissão YetuStream)
     */
    public function add_sportspress_metabox(): void {
        add_meta_box(
            'ssl_sportspress_box',
            __( '🏆 SportsPress Integration', 'yetustream' ),
            array( $this, 'render_metabox' ),
            'sport_event',
            'side',
            'low'
        );

        add_meta_box(
            'ssl_sp_event_broadcast_box',
            __( '📡 YetuStream Live Broadcast', 'yetustream' ),
            array( $this, 'render_sp_event_metabox' ),
            'sp_event',
            'side',
            'high'
        );
    }

    /**
     * Renderiza o seletor de partidas do SportsPress dentro do sport_event
     */
    public function render_metabox( WP_Post $post ): void {
        $sp_event_id = (int) get_post_meta( $post->ID, '_ssl_sp_event_id', true );

        $matches = get_posts( array(
            'post_type'      => 'sp_event',
            'posts_per_page' => 50,
            'post_status'    => array( 'publish', 'future' ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );
        ?>
        <div class="ssl-sp-wrap">
            <p style="font-size: 12px; color: #64748b; margin-top: 0;">
                <?php esc_html_e( 'Link this broadcast to a SportsPress match to import teams, crests, lineups, and automatically sync results back.', 'yetustream' ); ?>
            </p>

            <select id="ssl_sp_event_id" name="_ssl_sp_event_id" class="widefat" style="margin-bottom: 10px;">
                <option value="0"><?php esc_html_e( '— Not linked to SportsPress —', 'yetustream' ); ?></option>
                <?php foreach ( $matches as $match ) : ?>
                    <option value="<?php echo esc_attr( $match->ID ); ?>" <?php selected( $sp_event_id, $match->ID ); ?>>
                        <?php echo esc_html( get_the_title( $match->ID ) . ' (' . get_the_date( 'd/m', $match->ID ) . ')' ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="button" id="ssl-btn-sync-sp" class="button button-secondary widefat" style="display: flex; align-items: center; justify-content: center; gap: 6px;">
                ⚡ <?php esc_html_e( 'Import Teams, Crests & Lineups', 'yetustream' ); ?>
            </button>
            <span id="ssl-sp-sync-msg" style="display: block; font-size: 11px; margin-top: 6px; font-weight: 600;"></span>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var syncBtn = document.getElementById('ssl-btn-sync-sp');
            var select  = document.getElementById('ssl_sp_event_id');
            var msg     = document.getElementById('ssl-sp-sync-msg');
            if (!syncBtn || !select) return;

            syncBtn.addEventListener('click', function(e) {
                e.preventDefault();
                var spId = select.value;
                if (!spId || spId === '0') {
                    alert(<?php echo wp_json_encode( __( 'Please select a SportsPress match first.', 'yetustream' ) ); ?>);
                    return;
                }

                syncBtn.disabled = true;
                msg.textContent  = <?php echo wp_json_encode( __( 'Syncing data...', 'yetustream' ) ); ?>;
                msg.style.color  = '#0284c7';

                var data = new FormData();
                data.append('action', 'ssl_import_sportspress_match');
                data.append('sp_event_id', spId);
                data.append('nonce', '<?php echo esc_js( wp_create_nonce( 'ssl_sp_nonce' ) ); ?>');

                fetch(ajaxurl, { method: 'POST', body: data })
                .then(function(r) { return r.json(); })
                .then(function(resp) {
                    syncBtn.disabled = false;
                    if (resp.success && resp.data) {
                        var d = resp.data;
                        if (d.home_team && document.getElementById('ssl_team_home')) document.getElementById('ssl_team_home').value = d.home_team;
                        if (d.away_team && document.getElementById('ssl_team_away')) document.getElementById('ssl_team_away').value = d.away_team;
                        if (d.home_logo && document.getElementById('ssl_team_home_logo')) {
                            document.getElementById('ssl_team_home_logo').value = d.home_logo;
                            var homePrev = document.getElementById('ssl-home-logo-preview');
                            if (homePrev) { homePrev.src = d.home_logo; homePrev.style.display = 'inline-block'; }
                        }
                        if (d.away_logo && document.getElementById('ssl_team_away_logo')) {
                            document.getElementById('ssl_team_away_logo').value = d.away_logo;
                            var awayPrev = document.getElementById('ssl-away-logo-preview');
                            if (awayPrev) { awayPrev.src = d.away_logo; awayPrev.style.display = 'inline-block'; }
                        }
                        if (d.competition && document.getElementById('ssl_competition')) document.getElementById('ssl_competition').value = d.competition;
                        if (d.stadium && document.getElementById('ssl_stadium')) document.getElementById('ssl_stadium').value = d.stadium;
                        if (d.match_date && document.getElementById('ssl_match_date')) document.getElementById('ssl_match_date').value = d.match_date;
                        if (d.lineups_home && document.getElementById('ssl_lineups_home')) document.getElementById('ssl_lineups_home').value = d.lineups_home;
                        if (d.lineups_away && document.getElementById('ssl_lineups_away')) document.getElementById('ssl_lineups_away').value = d.lineups_away;

                        msg.textContent = '✅ ' + <?php echo wp_json_encode( __( 'Data & lineups imported successfully!', 'yetustream' ) ); ?>;
                        msg.style.color = '#16a34a';
                    } else {
                        msg.textContent = '❌ ' + <?php echo wp_json_encode( __( 'Failed to import data.', 'yetustream' ) ); ?>;
                        msg.style.color = '#dc2626';
                    }
                })
                .catch(function() {
                    syncBtn.disabled = false;
                    msg.textContent = '❌ ' + <?php echo wp_json_encode( __( 'Communication error.', 'yetustream' ) ); ?>;
                    msg.style.color = '#dc2626';
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Renderiza a metabox dentro de sp_event (SportsPress) para criar ou abrir a transmissão YetuStream
     */
    public function render_sp_event_metabox( WP_Post $post ): void {
        $linked = get_posts( array(
            'post_type'      => 'sport_event',
            'posts_per_page' => 1,
            'post_status'    => array( 'publish', 'future', 'draft' ),
            'meta_query'     => array(
                array(
                    'key'     => '_ssl_sp_event_id',
                    'value'   => $post->ID,
                    'compare' => '=',
                ),
            ),
        ) );

        if ( ! empty( $linked ) ) {
            $ys_id = $linked[0]->ID;
            ?>
            <p style="font-size: 12px; color: #166534; font-weight: 600;">
                ✅ <?php esc_html_e( 'Linked to YetuStream Broadcast:', 'yetustream' ); ?> #<?php echo esc_html( $ys_id ); ?>
            </p>
            <p>
                <a href="<?php echo esc_url( admin_url( 'post.php?post=' . $ys_id . '&action=edit' ) ); ?>" class="button button-primary widefat">
                    🎥 <?php esc_html_e( 'Open Broadcast Settings', 'yetustream' ); ?>
                </a>
            </p>
            <p>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=sport_event&page=ssl-operator&event_id=' . $ys_id ) ); ?>" class="button button-secondary widefat">
                    ⚽ <?php esc_html_e( 'Open Live Operator Console', 'yetustream' ); ?>
                </a>
            </p>
            <?php
            return;
        }
        ?>
        <p style="font-size: 12px; color: #64748b; margin-top: 0;">
            <?php esc_html_e( 'Generate a YetuStream live broadcast pre-filled with teams, crests, lineups, and schedule from this match.', 'yetustream' ); ?>
        </p>
        <button type="button" id="ssl-btn-create-from-sp" class="button button-primary widefat" data-sp-id="<?php echo esc_attr( $post->ID ); ?>">
            📡 <?php esc_html_e( 'Create Live Broadcast', 'yetustream' ); ?>
        </button>
        <span id="ssl-sp-create-msg" style="display:block; font-size:11px; margin-top:6px; font-weight:600;"></span>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var btn = document.getElementById('ssl-btn-create-from-sp');
            var msg = document.getElementById('ssl-sp-create-msg');
            if (!btn) return;

            btn.addEventListener('click', function() {
                btn.disabled = true;
                msg.textContent = '⏳ Creating broadcast...';
                msg.style.color = '#0284c7';

                var fd = new FormData();
                fd.append('action', 'ssl_create_event_from_sportspress');
                fd.append('sp_event_id', btn.getAttribute('data-sp-id'));
                fd.append('nonce', '<?php echo esc_js( wp_create_nonce( 'ssl_sp_nonce' ) ); ?>');

                fetch(ajaxurl, { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(resp) {
                    if (resp.success && resp.data && resp.data.edit_url) {
                        msg.textContent = '✅ Redirecting...';
                        msg.style.color = '#16a34a';
                        window.location.href = resp.data.edit_url;
                    } else {
                        btn.disabled = false;
                        msg.textContent = '❌ Error creating broadcast.';
                        msg.style.color = '#dc2626';
                    }
                })
                .catch(function() {
                    btn.disabled = false;
                    msg.textContent = '❌ Communication error.';
                    msg.style.color = '#dc2626';
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Extrai os dados completos de um sp_event (incluindo escalações sp_players)
     *
     * @param int $sp_id
     * @return array
     */
    public static function extract_sportspress_event_data( int $sp_id ): array {
        $teams     = get_post_meta( $sp_id, 'sp_team', false );
        $home_id   = isset( $teams[0] ) ? (int) $teams[0] : 0;
        $away_id   = isset( $teams[1] ) ? (int) $teams[1] : 0;
        $home_name = $home_id ? get_the_title( $home_id ) : '';
        $away_name = $away_id ? get_the_title( $away_id ) : '';
        $home_logo = $home_id ? ( get_the_post_thumbnail_url( $home_id, 'thumbnail' ) ?: '' ) : '';
        $away_logo = $away_id ? ( get_the_post_thumbnail_url( $away_id, 'thumbnail' ) ?: '' ) : '';

        $leagues = get_the_terms( $sp_id, 'sp_league' );
        $comp    = ( ! empty( $leagues ) && ! is_wp_error( $leagues ) ) ? $leagues[0]->name : '';

        $venues  = get_the_terms( $sp_id, 'sp_venue' );
        $stadium = ( ! empty( $venues ) && ! is_wp_error( $venues ) ) ? $venues[0]->name : '';

        $match_post = get_post( $sp_id );
        $match_date = $match_post ? date( 'Y-m-d\TH:i', strtotime( $match_post->post_date ) ) : '';

        // Extrair escalações do sp_players (array [team_id => [player_id => stats]])
        $sp_players   = get_post_meta( $sp_id, 'sp_players', true );
        $lineups_home = self::format_sp_players_list( is_array( $sp_players ) && $home_id && isset( $sp_players[ $home_id ] ) ? $sp_players[ $home_id ] : array() );
        $lineups_away = self::format_sp_players_list( is_array( $sp_players ) && $away_id && isset( $sp_players[ $away_id ] ) ? $sp_players[ $away_id ] : array() );

        return array(
            'home_id'      => $home_id,
            'away_id'      => $away_id,
            'home_team'    => $home_name,
            'away_team'    => $away_name,
            'home_logo'    => $home_logo,
            'away_logo'    => $away_logo,
            'competition'  => $comp,
            'stadium'      => $stadium,
            'match_date'   => $match_date,
            'lineups_home' => $lineups_home,
            'lineups_away' => $lineups_away,
        );
    }

    /**
     * Formata lista de jogadores do SportsPress em linhas "#Número - Nome"
     *
     * @param array $players_map
     * @return string
     */
    private static function format_sp_players_list( array $players_map ): string {
        $lines = array();
        foreach ( $players_map as $player_id => $stats ) {
            $player_id = (int) $player_id;
            if ( $player_id <= 0 ) {
                continue;
            }
            $name   = get_the_title( $player_id );
            $number = get_post_meta( $player_id, 'sp_number', true );
            if ( ! empty( $name ) ) {
                $lines[] = ! empty( $number ) ? "{$number} - {$name}" : $name;
            }
        }
        return implode( "\n", $lines );
    }

    /**
     * Resposta AJAX para importação de partida do SportsPress
     */
    public function ajax_import_sportspress_match(): void {
        check_ajax_referer( 'ssl_sp_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized', 'yetustream' ) ) );
        }

        $sp_id = isset( $_POST['sp_event_id'] ) ? absint( $_POST['sp_event_id'] ) : 0;
        if ( ! $sp_id || 'sp_event' !== get_post_type( $sp_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid SportsPress match', 'yetustream' ) ) );
        }

        wp_send_json_success( self::extract_sportspress_event_data( $sp_id ) );
    }

    /**
     * Cria um sport_event YetuStream completo com 1 clique a partir de um sp_event do SportsPress
     */
    public function ajax_create_event_from_sportspress(): void {
        check_ajax_referer( 'ssl_sp_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized', 'yetustream' ) ) );
        }

        $sp_id = isset( $_POST['sp_event_id'] ) ? absint( $_POST['sp_event_id'] ) : 0;
        if ( ! $sp_id || 'sp_event' !== get_post_type( $sp_id ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid SportsPress match', 'yetustream' ) ) );
        }

        $d     = self::extract_sportspress_event_data( $sp_id );
        $title = trim( ( $d['home_team'] ?: 'Home' ) . ' vs ' . ( $d['away_team'] ?: 'Away' ) );

        $ys_id = wp_insert_post( array(
            'post_type'   => 'sport_event',
            'post_title'  => $title,
            'post_status' => 'publish',
        ) );

        if ( is_wp_error( $ys_id ) || ! $ys_id ) {
            wp_send_json_error( array( 'message' => 'Failed to insert sport_event' ) );
        }

        update_post_meta( $ys_id, '_ssl_sp_event_id', $sp_id );
        update_post_meta( $ys_id, '_ssl_team_home', $d['home_team'] );
        update_post_meta( $ys_id, '_ssl_team_away', $d['away_team'] );
        update_post_meta( $ys_id, '_ssl_team_home_logo', $d['home_logo'] );
        update_post_meta( $ys_id, '_ssl_team_away_logo', $d['away_logo'] );
        update_post_meta( $ys_id, '_ssl_competition', $d['competition'] );
        update_post_meta( $ys_id, '_ssl_stadium', $d['stadium'] );
        update_post_meta( $ys_id, '_ssl_match_date', $d['match_date'] );
        update_post_meta( $ys_id, '_ssl_lineups_home', $d['lineups_home'] );
        update_post_meta( $ys_id, '_ssl_lineups_away', $d['lineups_away'] );
        update_post_meta( $ys_id, '_ssl_event_status', 'scheduled' );
        update_post_meta( $ys_id, '_ssl_channel_slug', 'jogo_' . $ys_id . '_' . substr( wp_hash( (string) $ys_id . time() ), 0, 6 ) );
        update_post_meta( $ys_id, '_ssl_stream_key', wp_generate_password( 32, false ) );
        update_post_meta( $ys_id, '_ssl_operator_token', wp_generate_password( 32, false ) );

        wp_send_json_success( array(
            'event_id' => $ys_id,
            'edit_url' => admin_url( 'post.php?post=' . $ys_id . '&action=edit' ),
        ) );
    }

    /**
     * Write-Back Bidirecional: Sincroniza placar e desfecho do YetuStream de volta para sp_results no SportsPress
     *
     * @param int $event_id ID do sport_event no YetuStream.
     */
    public static function sync_result_to_sportspress( int $event_id ): void {
        if ( ! class_exists( 'SportsPress' ) ) {
            return;
        }

        $sp_id = (int) get_post_meta( $event_id, '_ssl_sp_event_id', true );
        if ( ! $sp_id || 'sp_event' !== get_post_type( $sp_id ) ) {
            return;
        }

        $teams = get_post_meta( $sp_id, 'sp_team', false );
        if ( empty( $teams ) || count( $teams ) < 2 ) {
            return;
        }

        $home_id = (int) $teams[0];
        $away_id = (int) $teams[1];

        $score_home = (int) get_post_meta( $event_id, '_ssl_score_home', true );
        $score_away = (int) get_post_meta( $event_id, '_ssl_score_away', true );
        $status     = get_post_meta( $event_id, '_ssl_event_status', true ) ?: 'scheduled';
        $sport      = get_post_meta( $event_id, '_ssl_sport_type', true ) ?: 'football';

        $existing_results = get_post_meta( $sp_id, 'sp_results', true );
        if ( ! is_array( $existing_results ) ) {
            $existing_results = array();
        }

        $primary_key = ( 'basketball' === $sport || 'volleyball' === $sport ) ? 'points' : 'goals';

        $home_res = isset( $existing_results[ $home_id ] ) && is_array( $existing_results[ $home_id ] ) ? $existing_results[ $home_id ] : array();
        $away_res = isset( $existing_results[ $away_id ] ) && is_array( $existing_results[ $away_id ] ) ? $existing_results[ $away_id ] : array();

        $home_res[ $primary_key ] = (string) $score_home;
        $away_res[ $primary_key ] = (string) $score_away;

        // Se for Futebol/Futsal/Andebol, também preenche 'goals' por compatibilidade
        $home_res['goals'] = (string) $score_home;
        $away_res['goals'] = (string) $score_away;

        if ( 'ended' === $status ) {
            if ( $score_home > $score_away ) {
                $home_res['outcome'] = array( 'win' );
                $away_res['outcome'] = array( 'loss' );
            } elseif ( $score_away > $score_home ) {
                $home_res['outcome'] = array( 'loss' );
                $away_res['outcome'] = array( 'win' );
            } else {
                $home_res['outcome'] = array( 'draw' );
                $away_res['outcome'] = array( 'draw' );
            }

            // Se o sp_event ainda estiver agendado ('future'), publica-o para entrar imediatamente nas tabelas da liga
            $sp_post = get_post( $sp_id );
            if ( $sp_post && 'future' === $sp_post->post_status ) {
                wp_update_post( array(
                    'ID'          => $sp_id,
                    'post_status' => 'publish',
                ) );
            }
        }

        $existing_results[ $home_id ] = $home_res;
        $existing_results[ $away_id ] = $away_res;

        update_post_meta( $sp_id, 'sp_results', $existing_results );
    }

    /**
     * Guarda a associação da partida SportsPress e sincroniza resultado se aplicável
     */
    public function save_sportspress_meta( int $post_id, WP_Post $post ): void {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( isset( $_POST['_ssl_sp_event_id'] ) ) {
            update_post_meta( $post_id, '_ssl_sp_event_id', absint( $_POST['_ssl_sp_event_id'] ) );
        }
        self::sync_result_to_sportspress( $post_id );
    }
}
