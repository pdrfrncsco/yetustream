<?php
/**
 * Página de Upgrade e Apresentação do YetuStream PRO (Funil Freemium)
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_Upgrade {

    const CODECANYON_URL = 'https://codecanyon.net/item/yetustream-pro-live-sports-streaming-platform/55998800';

    /**
     * Construtor
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_upgrade_menu' ), 20 );
        add_action( 'admin_notices', array( $this, 'check_active_stream_limits' ) );
    }

    /**
     * Regista a página de Upgrade no submenu do YetuStream
     */
    public function register_upgrade_menu(): void {
        if ( ! SSL_License::is_pro() ) {
            add_submenu_page(
                'edit.php?post_type=sport_event',
                __( 'Upgrade para YetuStream PRO — Canais Ilimitados & Pay-Per-View', 'yetustream' ),
                __( '⭐ Upgrade para PRO', 'yetustream' ),
                'manage_options',
                'yetustream-upgrade',
                array( $this, 'render_upgrade_page' )
            );
        }
    }

    /**
     * Alerta informativo amigável quando o limite de 1 stream ativa da versão Lite é atingido
     */
    public function check_active_stream_limits(): void {
        if ( SSL_License::is_pro() ) {
            return;
        }

        $screen = get_current_screen();
        if ( ! $screen || 'sport_event' !== $screen->post_type ) {
            return;
        }

        $active_events = get_posts( array(
            'post_type'      => 'sport_event',
            'post_status'    => 'publish',
            'posts_per_page' => 2,
            'meta_query'     => array(
                array(
                    'key'     => '_ssl_event_status',
                    'value'   => 'live',
                    'compare' => '=',
                ),
            ),
        ) );

        if ( count( $active_events ) > 1 ) {
            ?>
            <div class="notice notice-warning is-dismissible" style="border-left-color: #0284c7; padding: 14px 18px;">
                <h4 style="margin: 0 0 6px 0; color: #0f172a; font-size: 15px;">
                    📡 <?php esc_html_e( 'Limite de Transmissões Simultâneas (YetuStream Lite)', 'yetustream' ); ?>
                </h4>
                <p style="margin: 0; color: #334155; font-size: 13.5px; line-height: 1.5;">
                    <?php esc_html_e( 'A versão Lite permite transmitir 1 partida em direto por vez. Tem múltiplos jogos marcados como "AO VIVO". Para transmitir partidas simultâneas em múltiplos campos ou ligas, desbloqueie o YetuStream PRO.', 'yetustream' ); ?>
                    <a href="<?php echo esc_url( self::CODECANYON_URL ); ?>" target="_blank" style="font-weight: 700; color: #0284c7; text-decoration: underline; margin-left: 6px;">
                        <?php esc_html_e( 'Desbloquear Transmissões Ilimitadas ➔', 'yetustream' ); ?>
                    </a>
                </p>
            </div>
            <?php
        }
    }

    /**
     * Renderiza a página visual de apresentação do PRO
     */
    public function render_upgrade_page(): void {
        ?>
        <style>
            .ssl-upgrade-wrap {
                max-width: 1000px;
                margin: 30px auto;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
                color: #1e293b;
            }
            .ssl-upgrade-hero {
                text-align: center;
                background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
                color: #ffffff;
                padding: 48px 24px;
                border-radius: 16px;
                margin-bottom: 36px;
                box-shadow: 0 10px 30px rgba(15, 23, 42, 0.15);
            }
            .ssl-upgrade-badge {
                display: inline-block;
                background: rgba(56, 189, 248, 0.2);
                color: #38bdf8;
                border: 1px solid rgba(56, 189, 248, 0.4);
                padding: 4px 14px;
                border-radius: 20px;
                font-size: 12px;
                font-weight: 800;
                letter-spacing: 0.05em;
                text-transform: uppercase;
                margin-bottom: 14px;
            }
            .ssl-upgrade-title {
                font-size: 32px;
                font-weight: 800;
                margin: 0 0 12px 0;
                letter-spacing: -0.02em;
            }
            .ssl-upgrade-subtitle {
                font-size: 16px;
                color: #94a3b8;
                max-width: 650px;
                margin: 0 auto 24px auto;
                line-height: 1.6;
            }
            .ssl-btn-cta {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                background: #0284c7;
                color: #ffffff;
                text-decoration: none;
                font-weight: 800;
                font-size: 16px;
                padding: 14px 28px;
                border-radius: 10px;
                transition: all 0.2s;
                box-shadow: 0 4px 15px rgba(2, 132, 199, 0.4);
            }
            .ssl-btn-cta:hover {
                background: #0369a1;
                color: #ffffff;
                transform: translateY(-2px);
            }

            /* Tabela Comparativa */
            .ssl-compare-table-wrap {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                overflow: hidden;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
            }
            .ssl-compare-table {
                width: 100%;
                border-collapse: collapse;
                text-align: left;
            }
            .ssl-compare-table th {
                padding: 16px 20px;
                font-size: 15px;
                font-weight: 800;
                border-bottom: 2px solid #e2e8f0;
            }
            .ssl-compare-table th.col-lite {
                background: #f8fafc;
                color: #64748b;
                width: 25%;
                text-align: center;
            }
            .ssl-compare-table th.col-pro {
                background: #f0f9ff;
                color: #0284c7;
                width: 30%;
                text-align: center;
                border-left: 2px solid #bae6fd;
            }
            .ssl-compare-table td {
                padding: 14px 20px;
                font-size: 14px;
                border-bottom: 1px solid #f1f5f9;
                color: #334155;
            }
            .ssl-compare-table td.col-lite {
                text-align: center;
                background: #fafafa;
                color: #64748b;
            }
            .ssl-compare-table td.col-pro {
                text-align: center;
                background: #f0f9ff;
                font-weight: 700;
                color: #0369a1;
                border-left: 2px solid #bae6fd;
            }
            .ssl-feature-check {
                color: #10b981;
                font-size: 18px;
            }
            .ssl-feature-cross {
                color: #cbd5e1;
                font-size: 18px;
            }

            /* Grid de Benefícios */
            .ssl-perks-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 20px;
                margin-top: 36px;
            }
            .ssl-perk-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                padding: 22px;
            }
            .ssl-perk-icon {
                font-size: 28px;
                margin-bottom: 10px;
            }
            .ssl-perk-title {
                font-size: 16px;
                font-weight: 800;
                margin: 0 0 6px 0;
                color: #0f172a;
            }
            .ssl-perk-desc {
                font-size: 13.5px;
                color: #64748b;
                margin: 0;
                line-height: 1.5;
            }
        </style>

        <div class="wrap ssl-upgrade-wrap">
            <div class="ssl-upgrade-hero">
                <span class="ssl-upgrade-badge"><?php esc_html_e( 'Edição Profissional', 'yetustream' ); ?></span>
                <h1 class="ssl-upgrade-title"><?php esc_html_e( 'Desbloqueie o Poder Total do YetuStream PRO', 'yetustream' ); ?></h1>
                <p class="ssl-upgrade-subtitle">
                    <?php esc_html_e( 'Transmita múltiplos jogos simultâneos, venda bilhetes online com WooCommerce Pay-Per-View, utilize a consola tátil de operador e transmita qualquer desporto sem limitações.', 'yetustream' ); ?>
                </p>
                <a href="<?php echo esc_url( self::CODECANYON_URL ); ?>" target="_blank" class="ssl-btn-cta">
                    🚀 <?php esc_html_e( 'Adquirir Licença no CodeCanyon ($49)', 'yetustream' ); ?>
                </a>
            </div>

            <!-- Tabela Comparativa Lite vs PRO -->
            <div class="ssl-compare-table-wrap">
                <table class="ssl-compare-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Funcionalidades & Recursos', 'yetustream' ); ?></th>
                            <th class="col-lite"><?php esc_html_e( 'YetuStream Lite', 'yetustream' ); ?></th>
                            <th class="col-pro"><?php esc_html_e( 'YetuStream PRO', 'yetustream' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong><?php esc_html_e( 'Transmissões Simultâneas Ativas', 'yetustream' ); ?></strong></td>
                            <td class="col-lite">1 Jogo / Transmissão</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Ilimitadas</strong></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Player Low-Latency HLS com Placar', 'yetustream' ); ?></strong></td>
                            <td class="col-lite"><span class="ssl-feature-check">✓</span> Sim</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> Sim (Otimizado)</td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Bilhética Pay-Per-View com WooCommerce', 'yetustream' ); ?></strong></td>
                            <td class="col-lite"><span class="ssl-feature-cross">✕</span> Não</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Sim (Tokens Criptográficos)</strong></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Consola Tátil de Operador de Jogo', 'yetustream' ); ?></strong></td>
                            <td class="col-lite"><span class="ssl-feature-cross">✕</span> Não</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Sim (Mesa & Árbitro)</strong></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Celebração Flutuante de Golos & Cartões', 'yetustream' ); ?></strong></td>
                            <td class="col-lite"><span class="ssl-feature-cross">✕</span> Não</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Sim (Toasts Animados)</strong></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Cronómetro Oficial & Minutos de Compensação', 'yetustream' ); ?></strong></td>
                            <td class="col-lite">Manual</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Sincronizado (+Compensação)</strong></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Múltiplas Modalidades Desportivas', 'yetustream' ); ?></strong></td>
                            <td class="col-lite">Futebol</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Futebol, Basquete, Futsal, Andebol, Volei</strong></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Gravação e Replay VoD Automático', 'yetustream' ); ?></strong></td>
                            <td class="col-lite"><span class="ssl-feature-cross">✕</span> Não</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Sim (MP4 na VPS)</strong></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Personalização de Cores da Marca', 'yetustream' ); ?></strong></td>
                            <td class="col-lite">Padrão</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Whitelabel Total</strong></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Suporte Técnico Direto & Atualizações', 'yetustream' ); ?></strong></td>
                            <td class="col-lite">Fórum Comunitário</td>
                            <td class="col-pro"><span class="ssl-feature-check">✓</span> <strong>Suporte Oficial Envato 6 Meses</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="ssl-perks-grid">
                <div class="ssl-perk-card">
                    <div class="ssl-perk-icon">🎟️</div>
                    <h3 class="ssl-perk-title"><?php esc_html_e( 'Monetize os Seus Jogos', 'yetustream' ); ?></h3>
                    <p class="ssl-perk-desc"><?php esc_html_e( 'Com o WooCommerce PPV, pode cobrar por passe diário, época inteira ou bilhete individual com pagamentos automáticos.', 'yetustream' ); ?></p>
                </div>
                <div class="ssl-perk-card">
                    <div class="ssl-perk-icon">🎛️</div>
                    <h3 class="ssl-perk-title"><?php esc_html_e( 'Controlo no Estádio sem Complicações', 'yetustream' ); ?></h3>
                    <p class="ssl-perk-desc"><?php esc_html_e( 'Qualquer operador pode gerir o cronómetro e eventos da partida num tablet no banco de suplentes sem tocar no painel de administração.', 'yetustream' ); ?></p>
                </div>
                <div class="ssl-perk-card">
                    <div class="ssl-perk-icon">⚡</div>
                    <h3 class="ssl-perk-title"><?php esc_html_e( 'Sem Mensalidades de Vídeo', 'yetustream' ); ?></h3>
                    <p class="ssl-perk-desc"><?php esc_html_e( 'Pague uma única vez pelo plugin. Os seus servidores transmitem sem taxas por minuto ou limites impostos por plataformas SaaS.', 'yetustream' ); ?></p>
                </div>
            </div>

            <div style="text-align: center; margin-top: 40px;">
                <a href="<?php echo esc_url( self::CODECANYON_URL ); ?>" target="_blank" class="ssl-btn-cta">
                    🏆 <?php esc_html_e( 'Fazer Upgrade para YetuStream PRO Agora', 'yetustream' ); ?>
                </a>
            </div>
        </div>
        <?php
    }
}
