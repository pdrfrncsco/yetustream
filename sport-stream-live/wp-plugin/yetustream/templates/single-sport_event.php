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

<main id="primary" class="site-main ssl-event-main-container" style="max-width: 1100px; margin: 40px auto; padding: 0 20px;">
    <?php
    while ( have_posts() ) :
        the_post();
        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class( 'ssl-single-event' ); ?>>
            <header class="ssl-event-header" style="margin-bottom: 24px;">
                <?php if ( ! empty( $competition ) ) : ?>
                    <div style="font-size: 13px; font-weight: 800; text-transform: uppercase; color: var(--ssl-primary, #0284c7); letter-spacing: 0.05em; margin-bottom: 6px;">
                        🏆 <?php echo esc_html( $competition ); ?>
                    </div>
                <?php endif; ?>

                <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 12px; flex-wrap: wrap;">
                    <?php if ( ! empty( $team_home_logo ) ) : ?>
                        <img src="<?php echo esc_url( $team_home_logo ); ?>" alt="<?php echo esc_attr( $team_home ); ?>" style="width: 38px; height: 38px; object-fit: contain;" />
                    <?php endif; ?>

                    <h1 class="ssl-event-title" style="font-size: clamp(1.4rem, 1rem + 2.5vw, 2.2rem); margin: 0; font-weight: 800; text-wrap: balance;">
                        <?php the_title(); ?>
                    </h1>

                    <?php if ( ! empty( $team_away_logo ) ) : ?>
                        <img src="<?php echo esc_url( $team_away_logo ); ?>" alt="<?php echo esc_attr( $team_away ); ?>" style="width: 38px; height: 38px; object-fit: contain;" />
                    <?php endif; ?>
                </div>

                <div class="ssl-event-submeta" style="color: #64748b; font-size: 14px; display: flex; gap: 14px; flex-wrap: wrap; align-items: center;">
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
            <div class="ssl-social-share-bar" style="margin-top: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #f8fafc; padding: 12px 18px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <span style="font-size: 13px; font-weight: 700; color: #334155;">📢 <?php esc_html_e( 'Share Broadcast:', 'yetustream' ); ?></span>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="https://api.whatsapp.com/send?text=<?php echo rawurlencode( $page_title . ' - ' . __( 'Watch Live: ', 'yetustream' ) . $permalink ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" style="background: #25d366; color: #fff; border: none; font-weight: 600;">
                        WhatsApp
                    </a>
                    <a href="https://t.me/share/url?url=<?php echo rawurlencode( $permalink ); ?>&text=<?php echo rawurlencode( $page_title ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" style="background: #229ed9; color: #fff; border: none; font-weight: 600;">
                        Telegram
                    </a>
                    <a href="https://twitter.com/intent/tweet?url=<?php echo rawurlencode( $permalink ); ?>&text=<?php echo rawurlencode( $page_title ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" style="background: #000; color: #fff; border: none; font-weight: 600;">
                        X (Twitter)
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode( $permalink ); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" style="background: #1877f2; color: #fff; border: none; font-weight: 600;">
                        Facebook
                    </a>
                    <button type="button" class="button button-small ssl-copy-btn" data-clipboard="<?php echo esc_url( $permalink ); ?>">
                        📋 <?php esc_html_e( 'Copy Link', 'yetustream' ); ?>
                    </button>
                </div>
            </div>

            <!-- Linha do Tempo de Acontecimentos (Golos, Cartões, Substituições) -->
            <div class="ssl-event-timeline-area" style="margin-top: 20px;">
                <?php echo do_shortcode( '[yetustream_timeline id="' . esc_attr( $post_id ) . '"]' ); ?>
            </div>

            <!-- Ficha Técnica e Detalhes da Partida -->
            <div class="ssl-event-meta-card" style="margin-top: 24px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px;">
                <h3 style="margin-top: 0; font-size: 16px; color: #0f172a;">📋 <?php esc_html_e( 'Match Information', 'yetustream' ); ?></h3>
                <div class="ssl-meta-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-top: 14px;">
                    <div class="ssl-stat-item" style="display: flex; align-items: center; gap: 8px;">
                        <?php if ( ! empty( $team_home_logo ) ) : ?>
                            <img src="<?php echo esc_url( $team_home_logo ); ?>" alt="<?php echo esc_attr( $team_home ); ?>" style="width: 28px; height: 28px; object-fit: contain;" />
                        <?php endif; ?>
                        <div>
                            <span class="ssl-stat-label" style="display: block; font-size: 12px; color: #64748b;"><?php esc_html_e( 'Home Team', 'yetustream' ); ?></span>
                            <strong class="ssl-stat-value" style="font-size: 15px; color: #0f172a;"><?php echo esc_html( $team_home ); ?></strong>
                        </div>
                    </div>
                    <div class="ssl-stat-item" style="display: flex; align-items: center; gap: 8px;">
                        <?php if ( ! empty( $team_away_logo ) ) : ?>
                            <img src="<?php echo esc_url( $team_away_logo ); ?>" alt="<?php echo esc_attr( $team_away ); ?>" style="width: 28px; height: 28px; object-fit: contain;" />
                        <?php endif; ?>
                        <div>
                            <span class="ssl-stat-label" style="display: block; font-size: 12px; color: #64748b;"><?php esc_html_e( 'Away Team', 'yetustream' ); ?></span>
                            <strong class="ssl-stat-value" style="font-size: 15px; color: #0f172a;"><?php echo esc_html( $team_away ); ?></strong>
                        </div>
                    </div>
                    <div class="ssl-stat-item">
                        <span class="ssl-stat-label" style="display: block; font-size: 12px; color: #64748b;"><?php esc_html_e( 'Match Status', 'yetustream' ); ?></span>
                        <strong class="ssl-stat-value" style="font-size: 15px; color: #0f172a;"><?php echo esc_html( $status_labels[ $event_status ] ?? $event_status ); ?></strong>
                    </div>
                    <div class="ssl-stat-item">
                        <span class="ssl-stat-label" style="display: block; font-size: 12px; color: #64748b;"><?php esc_html_e( 'Access', 'yetustream' ); ?></span>
                        <strong class="ssl-stat-value" style="font-size: 15px; color: #0f172a;">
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
            <div class="ssl-event-body-content" style="margin-top: 30px; line-height: 1.7; font-size: 16px;">
                <?php the_content(); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>

<?php
get_footer();
