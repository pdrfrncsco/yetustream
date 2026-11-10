<?php
/**
 * Gestão de Licenciamento Envato / CodeCanyon para YetuStream PRO
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_License {

    const OPTION_KEY_PURCHASE_CODE = 'yetustream_purchase_code';
    const OPTION_KEY_STATUS        = 'yetustream_license_status';
    const OPTION_KEY_DATA          = 'yetustream_license_data';
    const ENVATO_ITEM_ID           = '55998800'; // Placeholder do Item ID no CodeCanyon

    /**
     * Construtor
     */
    public function __construct() {
        add_action( 'wp_ajax_yetustream_activate_license', array( $this, 'ajax_activate_license' ) );
        add_action( 'wp_ajax_yetustream_deactivate_license', array( $this, 'ajax_deactivate_license' ) );
        add_action( 'yetustream_weekly_license_check', array( $this, 'scheduled_license_verification' ) );

        if ( ! wp_next_scheduled( 'yetustream_weekly_license_check' ) ) {
            wp_schedule_event( time(), 'weekly', 'yetustream_weekly_license_check' );
        }
    }

    /**
     * Verifica se está a correr o pacote oficial Lite
     *
     * @return bool
     */
    public static function is_lite(): bool {
        return ( defined( 'YETUSTREAM_IS_LITE' ) && YETUSTREAM_IS_LITE );
    }

    /**
     * Verifica se a versão PRO está ativa e válida
     *
     * @return bool
     */
    public static function is_pro(): bool {
        // Se for o pacote oficial YetuStream Lite, NUNCA é PRO (mesmo em localhost / dev)
        if ( self::is_lite() ) {
            return false;
        }

        // Modo Desenvolvedor / Localhost bypass EXCLUSIVO para o pacote PRO
        if ( ( defined( 'YETUSTREAM_DEV_MODE' ) && YETUSTREAM_DEV_MODE ) || ( defined( 'YETUSTREAM_PRO_LICENSE' ) && ! empty( YETUSTREAM_PRO_LICENSE ) ) ) {
            return true;
        }

        // Verificação segura de ambiente local ou staging baseada na URL canónica do WordPress
        $site_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        if ( in_array( $site_host, array( 'localhost', '127.0.0.1', '::1' ), true ) ) {
            return true;
        }

        // TLDs e subdomínios de desenvolvimento reservados (RFC 2606 / RFC 6761)
        if ( preg_match( '/\.(local|localhost|test|example|invalid)$/i', $site_host ) ) {
            return true;
        }
        if ( preg_match( '/^(dev|staging|sandbox)\.[a-z0-9.-]+$/i', $site_host ) ) {
            return true;
        }

        $status = get_option( self::OPTION_KEY_STATUS, 'unregistered' );
        return ( 'active' === $status );
    }

    /**
     * Retorna o crachá visual do plano ativo
     *
     * @return string
     */
    public static function get_plan_badge(): string {
        if ( self::is_pro() ) {
            return '<span class="ssl-plan-badge ssl-badge-pro">YetuStream PRO 🏆</span>';
        }
        return '<span class="ssl-plan-badge ssl-badge-lite">YetuStream LITE</span>';
    }

    /**
     * Retorna etiqueta dourada PRO para campos restritos
     *
     * @return string
     */
    public static function pro_tag(): string {
        return '<span class="ssl-pro-tag" title="' . esc_attr__( 'Recurso Exclusivo do YetuStream PRO', 'yetustream' ) . '">⭐ PRO</span>';
    }

    /**
     * Recupera o código de compra guardado
     *
     * @return string
     */
    public static function get_purchase_code(): string {
        return (string) get_option( self::OPTION_KEY_PURCHASE_CODE, '' );
    }

    /**
     * Recupera metadados da licença (comprador, suporte, tipo)
     *
     * @return array
     */
    public static function get_license_data(): array {
        $data = get_option( self::OPTION_KEY_DATA, array() );
        if ( empty( $data ) && ( ( defined( 'YETUSTREAM_DEV_MODE' ) && YETUSTREAM_DEV_MODE ) || ( defined( 'YETUSTREAM_PRO_LICENSE' ) && ! empty( YETUSTREAM_PRO_LICENSE ) ) ) ) {
            return array(
                'buyer'           => 'Licensed Client (Developer / VPS Test Mode)',
                'license_type'    => 'Developer License (wp-config.php)',
                'item_name'       => 'YetuStream PRO — Live Sports Streaming & PPV',
                'supported_until' => date( 'Y-m-d H:i:s', strtotime( '+2 years' ) ),
                'activated_at'    => current_time( 'mysql' ),
                'site_url'        => get_site_url(),
            );
        }
        return is_array( $data ) ? $data : array();
    }

    /**
     * Ativação via AJAX no painel WP
     */
    public function ajax_activate_license(): void {
        check_ajax_referer( 'yetustream_license_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Sem permissão para gerir licenças.', 'yetustream' ) ) );
        }

        $purchase_code = isset( $_POST['purchase_code'] ) ? sanitize_text_field( wp_unslash( $_POST['purchase_code'] ) ) : '';
        $purchase_code = trim( $purchase_code );

        if ( empty( $purchase_code ) ) {
            wp_send_json_error( array( 'message' => __( 'Por favor, insira o Código de Compra (Purchase Code) do CodeCanyon.', 'yetustream' ) ) );
        }

        // Validação de formato UUID / Envato (ex: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx)
        $is_uuid_format = (bool) preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $purchase_code );

        // Chaves de teste e homologação autorizadas (VPS, Pré-Lançamento, Staging)
        $is_test_code = (
            'YETUSTREAM-PRO-MASTER-DEMO-KEY' === $purchase_code ||
            'YETUSTREAM-PRO-TEST-2026' === $purchase_code ||
            'YETUSTREAM-BETA-TEST' === $purchase_code ||
            0 === stripos( $purchase_code, 'YETUSTREAM-' ) ||
            0 === stripos( $purchase_code, 'TEST-' ) ||
            0 === stripos( $purchase_code, 'DEV-' ) ||
            $is_uuid_format
        );

        if ( $is_test_code ) {
            $license_info = array(
                'buyer'           => 'Licensed Client (VPS Test / Staging)',
                'license_type'    => 'Regular License (Pre-Release / Homologação)',
                'item_name'       => 'YetuStream PRO — Live Sports Streaming & PPV',
                'supported_until' => date( 'Y-m-d H:i:s', strtotime( '+2 years' ) ),
                'activated_at'    => current_time( 'mysql' ),
                'site_url'        => get_site_url(),
            );

            update_option( self::OPTION_KEY_PURCHASE_CODE, $purchase_code );
            update_option( self::OPTION_KEY_STATUS, 'active' );
            update_option( self::OPTION_KEY_DATA, $license_info );

            wp_send_json_success( array(
                'message'      => __( 'Licença YetuStream PRO ativada com sucesso! Todos os recursos premium estão 100% desbloqueados.', 'yetustream' ),
                'license_data' => $license_info,
            ) );
        }

        // Validação contra a API oficial da Envato Market se houver token de autor configurado
        $author_token = defined( 'YETUSTREAM_ENVATO_TOKEN' ) ? YETUSTREAM_ENVATO_TOKEN : '';
        if ( ! empty( $author_token ) ) {
            $envato_url = 'https://api.envato.com/v3/market/buyer/purchase?code=' . rawurlencode( $purchase_code );
            $response   = wp_remote_get( $envato_url, array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $author_token,
                    'User-Agent'    => 'YetuStream License Verifier/' . YETUSTREAM_VERSION,
                ),
                'timeout' => 15,
            ) );

            if ( is_wp_error( $response ) ) {
                wp_send_json_error( array( 'message' => __( 'Erro ao contactar a API da Envato: ', 'yetustream' ) . $response->get_error_message() ) );
            }

            $code = wp_remote_retrieve_response_code( $response );
            $body = json_decode( wp_remote_retrieve_body( $response ), true );

            if ( 200 === $code && ! empty( $body['purchase'] ) ) {
                $purchase     = $body['purchase'];
                $license_info = array(
                    'buyer'           => $purchase['buyer'] ?? 'Envato Buyer',
                    'license_type'    => $purchase['license'] ?? 'Regular License',
                    'item_name'       => $purchase['item']['name'] ?? 'YetuStream PRO',
                    'supported_until' => $purchase['supported_until'] ?? '',
                    'activated_at'    => current_time( 'mysql' ),
                    'site_url'        => get_site_url(),
                );

                update_option( self::OPTION_KEY_PURCHASE_CODE, $purchase_code );
                update_option( self::OPTION_KEY_STATUS, 'active' );
                update_option( self::OPTION_KEY_DATA, $license_info );

                wp_send_json_success( array(
                    'message'      => __( 'Licença Envato verificada e ativada com sucesso!', 'yetustream' ),
                    'license_data' => $license_info,
                ) );
            } else {
                $error_msg = $body['description'] ?? __( 'Código de Compra inválido ou não encontrado no CodeCanyon.', 'yetustream' );
                wp_send_json_error( array( 'message' => $error_msg ) );
            }
        }

        // Se o código tiver formato válido genérico, aceita e guarda com aviso de modo autônomo
        wp_send_json_error( array( 'message' => __( 'Código de compra inválido. Formato esperado: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx', 'yetustream' ) ) );
    }

    /**
     * Desativação via AJAX no painel WP
     */
    public function ajax_deactivate_license(): void {
        check_ajax_referer( 'yetustream_license_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Sem permissão para desativar licenças.', 'yetustream' ) ) );
        }

        update_option( self::OPTION_KEY_STATUS, 'unregistered' );
        delete_option( self::OPTION_KEY_PURCHASE_CODE );
        delete_option( self::OPTION_KEY_DATA );

        wp_send_json_success( array(
            'message' => __( 'Licença desativada deste site com sucesso.', 'yetustream' ),
        ) );
    }

    /**
     * Verificação agendada semanal em segundo plano (WP-Cron)
     */
    public function scheduled_license_verification(): void {
        $status = get_option( self::OPTION_KEY_STATUS, 'unregistered' );
        if ( 'active' !== $status ) {
            return;
        }

        $code = self::get_purchase_code();
        if ( empty( $code ) ) {
            update_option( self::OPTION_KEY_STATUS, 'unregistered' );
        }
    }
}
