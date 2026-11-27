<?php
/**
 * Template de Exibição de Evento Desportivo Único do YetuStream
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();

$post_id        = get_the_ID();
$team_home      = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home Team', 'yetustream' );
$team_away      = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away Team', 'yetustream' );
$team_home_logo = get_post_meta( $post_id, '_ssl_team_home_logo', true ) ?: '';
$team_away_logo = get_post_meta( $post_id, '_ssl_team_away_logo', true ) ?: '';
$match_period   = get_post_meta( $post_id, '_ssl_match_period', true ) ?: __( '1st Half', 'yetustream' );
$event_status   = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
$access_type    = get_post_meta( $post_id, '_ssl_access_type', true ) ?: 'public';
$competition    = get_post_meta( $post_id, '_ssl_competition', true ) ?: '';
$match_date     = get_post_meta( $post_id, '_ssl_match_date', true ) ?: '';
$stadium        = get_post_meta( $post_id, '_ssl_stadium', true ) ?: '';
$permalink      = get_permalink( $post_id );
$page_title     = get_the_title( $post_id );

$status_labels = array(
    'scheduled' => __( '⏳ Scheduled', 'yetustream' ),
    'live'      => __( '🔴 LIVE', 'yetustream' ),
    'ended'     => __( '🏁 Ended', 'yetustream' ),
);
?>

<main id="primary" class="site-main ssl-event-main-container">
    <?php
    while ( have_posts() ) :
        the_post();
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class( 'ssl-single-event' ); ?>>
            <header class="ssl-event-header">
                <?php if ( ! empty( $competition ) ) : ?>
                    <div class="ssl-event-competition">
                        🏆 <?php echo esc_html( $competition ); ?>
                    </div>
                <?php endif; ?>

                <div class="ssl-event-title-row">
                    <?php if ( ! empty( $team_home_logo ) ) : ?>
                        <img src="<?php echo esc_url( $team_home_logo ); ?>" alt="<?php echo esc_attr( $team_home ); ?>" class="ssl-event-title-logo" />
                    <?php endif; ?>

                    <h1 class="ssl-event-title">
                        <?php the_title(); ?>
                    </h1>

                    <?php if ( ! empty( $team_away_logo ) ) : ?>
                        <img src="<?php echo esc_url( $team_away_logo ); ?>" alt="<?php echo esc_attr( $team_away ); ?>" class="ssl-event-title-logo" />
                    <?php endif; ?>
                </div>

                <div class="ssl-event-submeta">
                    <?php if ( ! empty( $match_date ) ) : ?>
                        <span>📅 <?php echo esc_html( date_i18n( 'd/m/Y H:i', strtotime( $match_date ) ) ); ?></span>
                    <?php else : ?>
                        <span>📅 <?php echo esc_html( get_the_date() ); ?></span>
                    <?php endif; ?>

                    <?php if ( ! empty( $stadium ) ) : ?>
                        <span>🏟️ <?php echo esc_html( $stadium ); ?></span>
                    <?php endif; ?>

                    <span>⚽ <?php echo esc_html( "$team_home vs $team_away" ); ?></span>
                </div>
            </header>

            <!-- Renderização do Player e Placar YetuStream -->
            <div class="ssl-event-player-area">
                <?php echo do_shortcode( '[yetustream_player id="' . esc_attr( $post_id ) . '"]' ); ?>
            </div>

            <!-- Barra de Partilha Social -->
            <div class="ssl-social-share-bar">
                <span class="ssl-share-bar-title">📢 <?php esc_html_e( 'Share Broadcast:', 'yetustream' ); ?></span>
                <div class="ssl-share-bar-actions">
                    <a href="https://api.whatsapp.com/send?text=<?php echo rawurlencode( $page_title . ' - ' . __( 'Watch Live: ', 'yetustream' ) . $permalink ); ?>" target="_blank" rel="noopener noreferrer" class="ssl-fallback-share-btn is-whatsapp">
                        WhatsApp
                    </a>
                    <a href="https://t.me/share/url?url=<?php echo rawurlencode( $permalink ); ?>&text=<?php echo rawurlencode( $page_title ); ?>" target="_blank" rel="noopener noreferrer" class="ssl-fallback-share-btn is-telegram">
                        Telegram
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo rawurlencode( $permalink ); ?>&text=<?php echo rawurlencode( $page_title ); ?>" target="_blank" rel="noopener noreferrer" class="ssl-fallback-share-btn is-x">
                        X (Twitter)
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode( $permalink ); ?>" target="_blank" rel="noopener noreferrer" class="ssl-fallback-share-btn is-facebook">
                        Facebook
                    </a>
                    <button type="button" class="ssl-fallback-share-btn is-copy ssl-copy-btn" data-clipboard="<?php echo esc_url( $permalink ); ?>">
                        📋 <?php esc_html_e( 'Copy Link', 'yetustream' ); ?>
                    </button>
                </div>
            </div>

            <!-- Linha do Tempo de Acontecimentos (Golos, Cartões, Substituições) -->
            <div class="ssl-event-timeline-area">
                <?php echo do_shortcode( '[yetustream_timeline id="' . esc_attr( $post_id ) . '"]' ); ?>
            </div>

            <!-- Ficha Técnica e Detalhes da Partida -->
            <div class="ssl-event-meta-card">
                <h3 class="ssl-event-meta-title">📋 <?php esc_html_e( 'Match Information', 'yetustream' ); ?></h3>
                <div class="ssl-meta-stats-grid">
                    <div class="ssl-stat-item">
                        <?php if ( ! empty( $team_home_logo ) ) : ?>
                            <img src="<?php echo esc_url( $team_home_logo ); ?>" alt="<?php echo esc_attr( $team_home ); ?>" class="ssl-meta-team-logo" />
                        <?php endif; ?>
                        <div>
                            <span class="ssl-stat-label"><?php esc_html_e( 'Home Team', 'yetustream' ); ?></span>
                            <strong class="ssl-stat-value"><?php echo esc_html( $team_home ); ?></strong>
                        </div>
                    </div>
                    <div class="ssl-stat-item">
                        <?php if ( ! empty( $team_away_logo ) ) : ?>
                            <img src="<?php echo esc_url( $team_away_logo ); ?>" alt="<?php echo esc_attr( $team_away ); ?>" class="ssl-meta-team-logo" />
                        <?php endif; ?>
                        <div>
                            <span class="ssl-stat-label"><?php esc_html_e( 'Away Team', 'yetustream' ); ?></span>
                            <strong class="ssl-stat-value"><?php echo esc_html( $team_away ); ?></strong>
                        </div>
                    </div>
                    <div class="ssl-stat-item">
                        <span class="ssl-stat-label"><?php esc_html_e( 'Match Status', 'yetustream' ); ?></span>
                        <strong class="ssl-stat-value"><?php echo esc_html( $status_labels[ $event_status ] ?? $event_status ); ?></strong>
                    </div>
                    <div class="ssl-stat-item">
                        <span class="ssl-stat-label"><?php esc_html_e( 'Access', 'yetustream' ); ?></span>
                        <strong class="ssl-stat-value">
                            <?php
                            if ( 'ppv_woocommerce' === $access_type ) {
                                esc_html_e( 'Pay-Per-View (Ticket Required)', 'yetustream' );
                            } elseif ( 'logged_in' === $access_type ) {
                                esc_html_e( 'Registered Members', 'yetustream' );
                            } else {
                                esc_html_e( 'Free Access', 'yetustream' );
                            }
                            ?>
                        </strong>
                    </div>
                </div>
            </div>

            <!-- Descrição e Conteúdo Editorial do Evento -->
            <div class="ssl-event-body-content">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>

<?php
get_footer();
