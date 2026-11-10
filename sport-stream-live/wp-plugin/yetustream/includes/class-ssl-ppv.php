<?php
/**
 * Gestão de Acesso, Automação Pay-Per-View com WooCommerce
 * e Proteção de Streams Anti-Pirataria via Tokens Assinados do YetuStream
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_PPV {

    /**
     * Construtor
     */
    public function __construct() {
        add_action( 'wp_ajax_ssl_auto_create_ticket', array( $this, 'ajax_auto_create_ticket' ) );
        add_action( 'woocommerce_thankyou', array( $this, 'render_thankyou_live_access' ), 20 );
    }

    /**
     * Verifica se o utilizador atual tem permissão para assistir ao evento.
     *
     * @param int $event_id ID do post sport_event
     * @return bool
     */
    public static function user_can_watch_event( int $event_id ): bool {
        $access_type = get_post_meta( $event_id, '_ssl_access_type', true );

        // 1. Acesso Público
        if ( empty( $access_type ) || 'public' === $access_type ) {
            return true;
        }

        // 2. Acesso apenas para Utilizadores com Sessão Iniciada
        if ( 'logged_in' === $access_type ) {
            return is_user_logged_in();
        }

        // 3. Pay-Per-View via WooCommerce
        if ( 'ppv_woocommerce' === $access_type ) {
            // Apenas Administradores e Editores têm permissão de auditoria sem aquisição de bilhete
            if ( current_user_can( 'edit_others_posts' ) ) {
                return true;
            }

            if ( ! is_user_logged_in() ) {
                return false;
            }

            if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_customer_bought_product' ) ) {
                return false;
            }

            $current_user = wp_get_current_user();
            $product_id   = (int) get_post_meta( $event_id, '_ssl_wc_product_id', true );

            // 3.1. Validação de Bilhete Individual da Partida
            if ( $product_id && wc_customer_bought_product( $current_user->user_email, $current_user->ID, $product_id ) ) {
                return true;
            }

            // 3.2. Validação de Passe de Temporada / Torneio Associado
            $season_pass_id = (int) get_post_meta( $event_id, '_ssl_wc_season_pass_id', true );
            if ( $season_pass_id && wc_customer_bought_product( $current_user->user_email, $current_user->ID, $season_pass_id ) ) {
                return true;
            }

            // 3.3. Validação de Passe Global de Temporada (All-Access)
            $global_pass_id = (int) get_option( 'ssl_global_season_pass_id', 0 );
            if ( $global_pass_id && wc_customer_bought_product( $current_user->user_email, $current_user->ID, $global_pass_id ) ) {
                return true;
            }

            return false;
        }

        return false;
    }

    /**
     * Cria automaticamente um produto de bilheteira digital no WooCommerce com 1 clique
     *
     * @param int   $event_id
     * @param float $price
     * @return int ID do produto criado ou 0 em caso de erro
     */
    public static function create_wc_ticket_product( int $event_id, float $price = 0.0 ): int {
        if ( ! class_exists( 'WC_Product_Simple' ) ) {
            return 0;
        }

        $team_home = get_post_meta( $event_id, '_ssl_team_home', true ) ?: __( 'Equipa Casa', 'yetustream' );
        $team_away = get_post_meta( $event_id, '_ssl_team_away', true ) ?: __( 'Equipa Visitante', 'yetustream' );
        $title     = sprintf( __( 'Bilhete Digital: %s vs %s', 'yetustream' ), $team_home, $team_away );

        $product = new WC_Product_Simple();
        $product->set_name( $title );
        $product->set_status( 'publish' );
        $product->set_catalog_visibility( 'visible' );
        $product->set_virtual( true );
        $product->set_sold_individually( true );
        $product->set_regular_price( (string) $price );
        $product->set_price( (string) $price );
        $product->set_description( sprintf(
            __( 'Bilhete de acesso Pay-Per-View para a transmissão ao vivo de %s vs %s na plataforma YetuStream.', 'yetustream' ),
            $team_home,
            $team_away
        ) );

        // Associa a imagem destacada do evento ao produto se existir
        if ( has_post_thumbnail( $event_id ) ) {
            $product->set_image_id( get_post_thumbnail_id( $event_id ) );
        }

        $product_id = $product->save();

        if ( $product_id ) {
            // Vincula o produto ao evento e vice-versa
            update_post_meta( $event_id, '_ssl_wc_product_id', $product_id );
            update_post_meta( $product_id, '_ssl_linked_event_id', $event_id );
        }

        return $product_id;
    }

    /**
     * Endpoint AJAX para criação rápida de bilhete pelo administrador
     */
    public function ajax_auto_create_ticket(): void {
        check_ajax_referer( 'ssl_save_event_meta', 'nonce' );

        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permissão negada.', 'yetustream' ) ), 403 );
        }

        $event_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
        $price    = isset( $_POST['price'] ) ? floatval( $_POST['price'] ) : 0.0;

        if ( ! $event_id ) {
            wp_send_json_error( array( 'message' => __( 'ID do evento inválido.', 'yetustream' ) ), 400 );
        }

        $product_id = self::create_wc_ticket_product( $event_id, $price );

        if ( $product_id ) {
            $product = wc_get_product( $product_id );
            wp_send_json_success( array(
                'product_id'   => $product_id,
                'product_name' => $product->get_name(),
                'price_html'   => $product->get_price_html(),
                'edit_url'     => admin_url( 'post.php?post=' . $product_id . '&action=edit' ),
                'message'      => __( 'Bilhete criado e vinculado com sucesso!', 'yetustream' ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Falha ao criar produto WooCommerce.', 'yetustream' ) ), 500 );
        }
    }

    /**
     * Gera um Token Criptográfico Temporário para Playback Seguro do Stream
     *
     * @param int $event_id
     * @param int $user_id
     * @return array
     */
    public static function generate_playback_token( int $event_id, int $user_id = 0 ): array {
        $slug   = get_post_meta( $event_id, '_ssl_channel_slug', true );
        $secret = get_option( 'ssl_webhook_secret' ) ?: wp_salt( 'auth' );
        // Expira em 4 horas (duração segura e otimizada para uma partida completa)
        $expires = time() + ( 4 * HOUR_IN_SECONDS );

        // Assinatura HMAC SHA-256
        $payload = "{$slug}|{$user_id}|{$expires}";
        $hash    = hash_hmac( 'sha256', $payload, $secret );

        return array(
            'token'        => $hash,
            'expires'      => $expires,
            'user_id'      => $user_id,
            'query_string' => "token={$hash}&expires={$expires}&user={$user_id}",
        );
    }

    /**
     * Valida um Token de Playback recebido pelo Webhook do MediaMTX (action: read)
     *
     * @param string $slug
     * @param string $token
     * @param int    $expires
     * @param int    $user_id
     * @return bool
     */
    public static function validate_playback_token( string $slug, string $token, int $expires, int $user_id ): bool {
        // 1. Verificação de expiração temporal
        if ( time() > $expires ) {
            return false;
        }

        $secret   = get_option( 'ssl_webhook_secret' ) ?: wp_salt( 'auth' );
        $payload  = "{$slug}|{$user_id}|{$expires}";
        $expected = hash_hmac( 'sha256', $payload, $secret );

        // 2. Comparação segura em tempo constante
        if ( ! hash_equals( $expected, $token ) ) {
            return false;
        }

        // 3. Localizar o evento
        $events = get_posts( array(
            'post_type'      => 'sport_event',
            'posts_per_page' => 1,
            'post_status'    => array( 'publish', 'future', 'draft' ),
            'meta_query'     => array(
                array(
                    'key'     => '_ssl_channel_slug',
                    'value'   => $slug,
                    'compare' => '=',
                ),
            ),
        ) );

        if ( empty( $events ) ) {
            return false;
        }

        $event_id    = $events[0]->ID;
        $access_type = get_post_meta( $event_id, '_ssl_access_type', true );

        // Se for público, autoriza sempre
        if ( empty( $access_type ) || 'public' === $access_type ) {
            return true;
        }

        // Se for exclusivo a utilizadores autenticados, valida utilizador real associado ao token
        if ( 'logged_in' === $access_type ) {
            return ( $user_id > 0 && (bool) get_userdata( $user_id ) );
        }

        // Se for PPV, valida se o utilizador realmente comprou o bilhete
        if ( 'ppv_woocommerce' === $access_type ) {
            if ( ! $user_id ) {
                return false;
            }

            // Administradores e Editores podem auditar sem compra
            if ( user_can( $user_id, 'edit_others_posts' ) ) {
                return true;
            }

            $product_id     = (int) get_post_meta( $event_id, '_ssl_wc_product_id', true );
            $season_pass_id = (int) get_post_meta( $event_id, '_ssl_wc_season_pass_id', true );
            $global_pass_id = (int) get_option( 'ssl_global_season_pass_id', 0 );

            if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_customer_bought_product' ) ) {
                return false;
            }

            $user = get_userdata( $user_id );
            if ( ! $user ) {
                return false;
            }

            // Validação de Bilhete Individual
            if ( $product_id && wc_customer_bought_product( $user->user_email, $user_id, $product_id ) ) {
                return true;
            }

            // Validação de Passe de Torneio / Temporada
            if ( $season_pass_id && wc_customer_bought_product( $user->user_email, $user_id, $season_pass_id ) ) {
                return true;
            }

            // Validação de Passe Global
            if ( $global_pass_id && wc_customer_bought_product( $user->user_email, $user_id, $global_pass_id ) ) {
                return true;
            }

            return false;
        }

        return true;
    }

    /**
     * Renderiza banner com botão direto para a transmissão na página de Obrigado do WooCommerce
     *
     * @param int $order_id
     */
    public function render_thankyou_live_access( $order_id ): void {
        if ( ! $order_id || ! class_exists( 'WooCommerce' ) ) {
            return;
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }

        $linked_event_id = 0;
        foreach ( $order->get_items() as $item ) {
            $prod_id = $item->get_product_id();
            $event_id = (int) get_post_meta( $prod_id, '_ssl_linked_event_id', true );
            if ( $event_id ) {
                $linked_event_id = $event_id;
                break;
            }
        }

        if ( ! $linked_event_id ) {
            return;
        }

        $event_url = get_permalink( $linked_event_id );
        $title     = get_the_title( $linked_event_id );
        ?>
        <div style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; padding: 24px; border-radius: 12px; margin: 30px 0; border: 1px solid #38bdf8; text-align: center; box-shadow: 0 8px 24px rgba(0,0,0,0.3);">
            <div style="font-size: 36px; margin-bottom: 8px;">🎟️ ⚽</div>
            <h2 style="color: #38bdf8; margin: 0 0 8px 0; font-size: 22px;">
                <?php esc_html_e( 'O seu Bilhete de Acesso está Ativo!', 'yetustream' ); ?>
            </h2>
            <p style="color: #cbd5e1; font-size: 15px; margin-bottom: 20px;">
                <?php echo esc_html( sprintf( __( 'A sua compra para o evento "%s" foi confirmada com sucesso.', 'yetustream' ), $title ) ); ?>
            </p>
            <a href="<?php echo esc_url( $event_url ); ?>" class="button button-primary" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); border: none; padding: 14px 28px; font-size: 16px; font-weight: 800; border-radius: 8px; text-decoration: none; display: inline-block; box-shadow: 0 4px 14px rgba(2,132,199,0.4);">
                🎥 <?php esc_html_e( 'Ir para a Transmissão ao Vivo Agora', 'yetustream' ); ?>
            </a>
        </div>
        <?php
    }

    /**
     * Renderiza o Paywall Card elegante caso o utilizador não tenha permissão
     *
     * @param int $event_id
     * @return string
     */
    public static function render_paywall_card( int $event_id ): string {
        $access_type    = get_post_meta( $event_id, '_ssl_access_type', true );
        $team_home      = get_post_meta( $event_id, '_ssl_team_home', true ) ?: __( 'Equipa Casa', 'yetustream' );
        $team_away      = get_post_meta( $event_id, '_ssl_team_away', true ) ?: __( 'Equipa Visitante', 'yetustream' );
        $product_id     = (int) get_post_meta( $event_id, '_ssl_wc_product_id', true );
        $season_pass_id = (int) get_post_meta( $event_id, '_ssl_wc_season_pass_id', true );

        ob_start();
        ?>
        <div class="ssl-player-wrapper">
            <div class="ssl-paywall-container">
                <div class="ssl-paywall-card">
                    <div class="ssl-paywall-lock-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </div>

                    <h3 class="ssl-paywall-title"><?php echo esc_html( "$team_home vs $team_away" ); ?></h3>

                    <?php if ( 'logged_in' === $access_type ) : ?>
                        <p class="ssl-paywall-subtitle">
                            <?php esc_html_e( 'Esta transmissão ao vivo é exclusiva para membros registados.', 'yetustream' ); ?>
                        </p>
                        <a href="<?php echo esc_url( wp_login_url( get_permalink( $event_id ) ) ); ?>" class="ssl-btn ssl-btn-primary">
                            <?php esc_html_e( 'Iniciar Sessão para Assistir', 'yetustream' ); ?>
                        </a>

                    <?php elseif ( 'ppv_woocommerce' === $access_type ) : ?>
                        <p class="ssl-paywall-subtitle">
                            <?php esc_html_e( 'Este evento ao vivo requer bilhete digital Pay-Per-View.', 'yetustream' ); ?>
                        </p>

                        <?php
                        if ( class_exists( 'WooCommerce' ) && $product_id ) {
                            $product    = wc_get_product( $product_id );
                            $price_html = $product ? $product->get_price_html() : '';
                            $buy_url    = wc_get_checkout_url() . '?add-to-cart=' . $product_id;

                            if ( ! empty( $price_html ) ) {
                                echo '<div class="ssl-paywall-price">' . wp_kses_post( $price_html ) . '</div>';
                            }

                            if ( is_user_logged_in() ) {
                                ?>
                                <a href="<?php echo esc_url( $buy_url ); ?>" class="ssl-btn ssl-btn-primary">
                                    🎟️ <?php esc_html_e( 'Comprar Bilhete de Acesso', 'yetustream' ); ?>
                                </a>
                                <?php
                            } else {
                                ?>
                                <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                                    <a href="<?php echo esc_url( wp_login_url( get_permalink( $event_id ) ) ); ?>" class="ssl-btn ssl-btn-secondary">
                                        <?php esc_html_e( 'Iniciar Sessão', 'yetustream' ); ?>
                                    </a>
                                    <a href="<?php echo esc_url( $buy_url ); ?>" class="ssl-btn ssl-btn-primary">
                                        🎟️ <?php esc_html_e( 'Comprar como Convidado', 'yetustream' ); ?>
                                    </a>
                                </div>
                                <?php
                            }
                        } else {
                            ?>
                            <div class="ssl-paywall-notice">
                                <?php esc_html_e( 'Bilhetes de acesso temporariamente indisponíveis.', 'yetustream' ); ?>
                            </div>
                            <?php
                        }

                        // Oferta Opcional do Passe de Temporada / Torneio
                        if ( class_exists( 'WooCommerce' ) && $season_pass_id ) {
                            $pass_prod = wc_get_product( $season_pass_id );
                            if ( $pass_prod ) {
                                $pass_buy_url = wc_get_checkout_url() . '?add-to-cart=' . $season_pass_id;
                                ?>
                                <div style="margin-top: 18px; padding-top: 14px; border-top: 1px dashed rgba(255,255,255,0.15); text-align: center;">
                                    <span style="font-size: 12px; color: #94a3b8; display: block; margin-bottom: 8px;">
                                        <?php esc_html_e( 'Ou poupe com o Passe de Temporada Completo (Todos os Jogos):', 'yetustream' ); ?>
                                    </span>
                                    <a href="<?php echo esc_url( $pass_buy_url ); ?>" class="ssl-btn ssl-btn-secondary" style="font-size: 12px; padding: 7px 14px; display: inline-flex; align-items: center; gap: 6px;">
                                        🏆 <?php echo esc_html( $pass_prod->get_name() ); ?> (<strong><?php echo wp_strip_all_tags( $pass_prod->get_price_html() ); ?></strong>)
                                    </a>
                                </div>
                                <?php
                            }
                        }
                        ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * Funções utilitárias globais para compatibilidade
 */
if ( ! function_exists( 'ssl_user_can_watch_event' ) ) {
    function ssl_user_can_watch_event( int $event_id ): bool {
        return SSL_PPV::user_can_watch_event( $event_id );
    }
}

if ( ! function_exists( 'ssl_render_paywall_card' ) ) {
    function ssl_render_paywall_card( int $event_id ): string {
        return SSL_PPV::render_paywall_card( $event_id );
    }
}
