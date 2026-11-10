<?php
/**
 * Integração e Sincronização Opcional com o SportsPress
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
        add_action( 'save_post_sport_event', array( $this, 'save_sportspress_meta' ), 10, 2 );
        add_action( 'wp_ajax_ssl_import_sportspress_match', array( $this, 'ajax_import_sportspress_match' ) );
    }

    /**
     * Regista a Metabox do SportsPress se o plugin estiver ativo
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
    }

    /**
     * Renderiza o seletor de partidas do SportsPress
     */
    public function render_metabox( WP_Post $post ): void {
        $sp_event_id = (int) get_post_meta( $post->ID, '_ssl_sp_event_id', true );

        $matches = get_posts( array(
            'post_type'      => 'sp_event',
            'posts_per_page' => 40,
            'post_status'    => array( 'publish', 'future' ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        ?>
        <div class="ssl-sp-wrap">
            <p style="font-size: 12px; color: #64748b; margin-top: 0;">
                <?php esc_html_e( 'Link this broadcast to a match recorded in SportsPress to import teams, crests, and schedule.', 'yetustream' ); ?>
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
                ⚡ <?php esc_html_e( 'Import Teams and Crests', 'yetustream' ); ?>
            </button>
            <span id="ssl-sp-sync-msg" style="display: block; font-size: 11px; margin-top: 6px; font-weight: 600;"></span>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var syncBtn = document.getElementById('ssl-btn-sync-sp');
            var select = document.getElementById('ssl_sp_event_id');
            var msg = document.getElementById('ssl-sp-sync-msg');

            if (!syncBtn || !select) return;

            syncBtn.addEventListener('click', function(e) {
                e.preventDefault();
                var spId = select.value;
                if (!spId || spId === '0') {
                    alert(<?php echo wp_json_encode( __( 'Please select a SportsPress match first.', 'yetustream' ) ); ?>);
                    return;
                }

                syncBtn.disabled = true;
                msg.textContent = <?php echo wp_json_encode( __( 'Syncing data...', 'yetustream' ) ); ?>;
                msg.style.color = '#0284c7';

                var data = new FormData();
                data.append('action', 'ssl_import_sportspress_match');
                data.append('sp_event_id', spId);
                data.append('nonce', '<?php echo esc_js( wp_create_nonce( 'ssl_sp_nonce' ) ); ?>');

                fetch(ajaxurl, {
                    method: 'POST',
                    body: data
                })
                .then(function(r) { return r.json(); })
                .then(function(resp) {
                    syncBtn.disabled = false;
                    if (resp.success && resp.data) {
                        var d = resp.data;
                        if (d.home_team) document.getElementById('ssl_team_home').value = d.home_team;
                        if (d.away_team) document.getElementById('ssl_team_away').value = d.away_team;
                        if (d.home_logo) {
                            document.getElementById('ssl_team_home_logo').value = d.home_logo;
                            var homePrev = document.getElementById('ssl-home-logo-preview');
                            if (homePrev) { homePrev.src = d.home_logo; homePrev.style.display = 'inline-block'; }
                        }
                        if (d.away_logo) {
                            document.getElementById('ssl_team_away_logo').value = d.away_logo;
                            var awayPrev = document.getElementById('ssl-away-logo-preview');
                            if (awayPrev) { awayPrev.src = d.away_logo; awayPrev.style.display = 'inline-block'; }
                        }
                        if (d.competition) document.getElementById('ssl_competition').value = d.competition;
                        if (d.stadium) document.getElementById('ssl_stadium').value = d.stadium;
                        if (d.match_date) document.getElementById('ssl_match_date').value = d.match_date;

                        msg.textContent = '✅ ' + <?php echo wp_json_encode( __( 'Data imported successfully!', 'yetustream' ) ); ?>;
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

        $teams = get_post_meta( $sp_id, 'sp_team', false );
        $home_name = '';
        $away_name = '';
        $home_logo = '';
        $away_logo = '';

        if ( ! empty( $teams ) && is_array( $teams ) ) {
            if ( isset( $teams[0] ) ) {
                $home_name = get_the_title( $teams[0] );
                $home_logo = get_the_post_thumbnail_url( $teams[0], 'thumbnail' ) ?: '';
            }
            if ( isset( $teams[1] ) ) {
                $away_name = get_the_title( $teams[1] );
                $away_logo = get_the_post_thumbnail_url( $teams[1], 'thumbnail' ) ?: '';
            }
        }

        // Liga / Competição
        $leagues = get_the_terms( $sp_id, 'sp_league' );
        $comp = ( ! empty( $leagues ) && ! is_wp_error( $leagues ) ) ? $leagues[0]->name : '';

        // Estádio / Venue
        $venues = get_the_terms( $sp_id, 'sp_venue' );
        $stadium = ( ! empty( $venues ) && ! is_wp_error( $venues ) ) ? $venues[0]->name : '';

        // Data / Hora
        $match_post = get_post( $sp_id );
        $match_date = $match_post ? date( 'Y-m-d\TH:i', strtotime( $match_post->post_date ) ) : '';

        wp_send_json_success( array(
            'home_team'   => $home_name,
            'away_team'   => $away_name,
            'home_logo'   => $home_logo,
            'away_logo'   => $away_logo,
            'competition' => $comp,
            'stadium'     => $stadium,
            'match_date'  => $match_date,
        ) );
    }

    /**
     * Guarda a associação da partida SportsPress
     */
    public function save_sportspress_meta( int $post_id, WP_Post $post ): void {
        if ( isset( $_POST['_ssl_sp_event_id'] ) ) {
            update_post_meta( $post_id, '_ssl_sp_event_id', absint( $_POST['_ssl_sp_event_id'] ) );
        }
    }
}
