<?php
/**
 * Endpoints REST API para YetuStream
 * (Webhook MediaMTX Auth, Score Polling & Live Match Operator)
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_API {

    /**
     * Namespace principal da API REST
     */
    const NAMESPACE = 'yetustream/v1';

    /**
     * Namespace de retrocompatibilidade
     */
    const LEGACY_NAMESPACE = 'sportstream/v1';

    /**
     * Construtor
     */
    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /**
     * Regista as rotas da REST API (em ambos os namespaces para compatibilidade total)
     */
    public function register_routes(): void {
        $namespaces = array( self::NAMESPACE, self::LEGACY_NAMESPACE );

        foreach ( $namespaces as $ns ) {
            // 1. Webhook de Autenticação do MediaMTX (publish / read)
            register_rest_route( $ns, '/auth', array(
                'methods'             => WP_REST_Server::CREATABLE, // POST
                'callback'            => array( $this, 'handle_mediamtx_auth' ),
                'permission_callback' => '__return_true',
            ) );

            // 2. Consulta pública de placar, cronómetro e eventos em tempo real (Polling frontend)
            register_rest_route( $ns, '/score/(?P<id>\d+)', array(
                'methods'             => WP_REST_Server::READABLE, // GET
                'callback'            => array( $this, 'get_score' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'id' => array(
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            ) );

            // 2.1 Rota de compatibilidade retroativa para temas e integrações (/event/{id})
            register_rest_route( $ns, '/event/(?P<id>\d+)', array(
                'methods'             => WP_REST_Server::READABLE, // GET
                'callback'            => array( $this, 'get_score' ),
                'permission_callback' => '__return_true',
                'args'                => array(
                    'id' => array(
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            ) );

            // 3. Atualização rápida de placar e período (Painel Admin & Consola do Operador)
            register_rest_route( $ns, '/score/(?P<id>\d+)', array(
                'methods'             => WP_REST_Server::CREATABLE, // POST
                'callback'            => array( $this, 'update_score' ),
                'permission_callback' => array( $this, 'check_operator_permission' ),
                'args'                => array(
                    'id' => array(
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            ) );

            // 4. Controlo do Cronómetro do Jogo (Iniciar, Pausar, Repor, Compensação)
            register_rest_route( $ns, '/operator/clock/(?P<id>\d+)', array(
                'methods'             => WP_REST_Server::CREATABLE, // POST
                'callback'            => array( $this, 'handle_operator_clock' ),
                'permission_callback' => array( $this, 'check_operator_permission' ),
                'args'                => array(
                    'id' => array(
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            ) );

            // 5. Registo de Acontecimentos / Eventos (Golos, Cartões, Substituições)
            register_rest_route( $ns, '/operator/event/(?P<id>\d+)', array(
                'methods'             => WP_REST_Server::CREATABLE, // POST
                'callback'            => array( $this, 'handle_operator_event' ),
                'permission_callback' => array( $this, 'check_operator_permission' ),
                'args'                => array(
                    'id' => array(
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            ) );

            // 6. Regeneração Segura de Token do Operador (Apenas administradores/autores com permissão no evento)
            register_rest_route( $ns, '/operator/regen-token/(?P<id>\d+)', array(
                'methods'             => WP_REST_Server::CREATABLE, // POST
                'callback'            => array( $this, 'handle_operator_regen_token' ),
                'permission_callback' => array( $this, 'check_admin_edit_permission' ),
                'args'                => array(
                    'id' => array(
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            ) );

            // 7. Atualização das Estatísticas da Partida (Posse, Remates, Cantos, Faltas)
            register_rest_route( $ns, '/operator/stats/(?P<id>\d+)', array(
                'methods'             => WP_REST_Server::CREATABLE, // POST
                'callback'            => array( $this, 'update_stats' ),
                'permission_callback' => array( $this, 'check_operator_permission' ),
                'args'                => array(
                    'id' => array(
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            ) );

            // 7. Gestão de Sets (Voleibol)
            register_rest_route( $ns, '/operator/set/(?P<id>\d+)', array(
                'methods'             => WP_REST_Server::CREATABLE, // POST
                'callback'            => array( $this, 'handle_operator_set' ),
                'permission_callback' => array( $this, 'check_operator_permission' ),
                'args'                => array(
                    'id' => array(
                        'validate_callback' => function( $param ) {
                            return is_numeric( $param );
                        },
                    ),
                ),
            ) );
        }
    }

    /**
     * Validação estrita para operações de alta criticidade (apenas utilizadores com permissão de edição no post)
     *
     * @param WP_REST_Request $request
     * @return bool
     */
    public function check_admin_edit_permission( WP_REST_Request $request ): bool {
        $post_id = (int) $request['id'];
        if ( ! $post_id ) {
            return false;
        }
        return current_user_can( 'edit_post', $post_id );
    }

    /**
     * Validação flexível e segura de permissões do operador
     * (Suporta sessão administrativa do WordPress com permissão no post OU Token Secreto do Operador válido e não expirado)
     *
     * @param WP_REST_Request $request
     * @return bool
     */
    public function check_operator_permission( WP_REST_Request $request ): bool {
        $post_id = (int) $request['id'];
        if ( ! $post_id ) {
            return false;
        }

        // 1. Utilizador com sessão iniciada e capacidade de editar ESTE post específico
        if ( current_user_can( 'edit_post', $post_id ) ) {
            return true;
        }

        // 2. Validação por Token Secreto do Operador (Header prioritário ou Parâmetro)
        $token = $request->get_header( 'x-ssl-operator-token' );
        if ( empty( $token ) ) {
            $token = $request->get_param( 'operator_token' );
        }

        $saved_token = get_post_meta( $post_id, '_ssl_operator_token', true );

        if ( ! empty( $token ) && ! empty( $saved_token ) && hash_equals( $saved_token, $token ) ) {
            // Verificação de expiração temporal do token do operador (se configurada)
            $expires = (int) get_post_meta( $post_id, '_ssl_operator_token_expires', true );
            if ( $expires > 0 && time() > $expires ) {
                return false;
            }
            return true;
        }

        return false;
    }

    /**
     * Trata o webhook enviado pelo MediaMTX
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function handle_mediamtx_auth( WP_REST_Request $request ): WP_REST_Response {
        $body   = $request->get_body();
        $params = $request->get_json_params();
        if ( empty( $params ) && ! empty( $body ) ) {
            $params = json_decode( $body, true );
        }
        if ( empty( $params ) ) {
            $params = $request->get_params();
        }

        $action   = isset( $params['action'] ) ? sanitize_text_field( $params['action'] ) : '';
        $path     = isset( $params['path'] ) ? sanitize_text_field( $params['path'] ) : '';
        $query    = isset( $params['query'] ) ? (string) $params['query'] : '';
        $password = isset( $params['password'] ) ? (string) $params['password'] : '';

        // 0. Mitigação contra Força Bruta por IP em falhas repetidas
        $client_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
        $fail_key  = 'ssl_auth_fail_' . md5( $client_ip );
        $fail_cnt  = (int) get_transient( $fail_key );
        if ( $fail_cnt >= 20 ) {
            return new WP_REST_Response( array(
                'error'   => 'Too many failed attempts',
                'message' => __( 'Too many failed authentication attempts. Temporary block active.', 'yetustream' ),
            ), 429 );
        }

        // Verificação opcional de Segredo de Webhook (Header X-MediaMTX-Secret ou parâmetro secret)
        $configured_secret = (string) get_option( 'ssl_webhook_secret', '' );
        if ( ! empty( $configured_secret ) ) {
            $received_secret = $request->get_header( 'x-mediamtx-secret' );
            if ( empty( $received_secret ) ) {
                $received_secret = $request->get_param( 'secret' );
            }
            if ( ! empty( $received_secret ) && ! hash_equals( $configured_secret, (string) $received_secret ) ) {
                set_transient( $fail_key, $fail_cnt + 1, 10 * MINUTE_IN_SECONDS );
                return new WP_REST_Response( array(
                    'error'   => 'Invalid webhook secret',
                    'message' => __( 'Invalid MediaMTX webhook secret.', 'yetustream' ),
                ), 401 );
            }
        }

        // Validação de Leitura / Playback (HLS & WebRTC WHEP)
        if ( in_array( $action, array( 'read', 'playback' ), true ) ) {
            $events = get_posts( array(
                'post_type'      => 'sport_event',
                'posts_per_page' => 1,
                'post_status'    => array( 'publish', 'future', 'draft' ),
                'meta_query'     => array(
                    array(
                        'key'     => '_ssl_channel_slug',
                        'value'   => $path,
                        'compare' => '=',
                    ),
                ),
            ) );

            // Se o evento não for encontrado, bloqueia a leitura (evita consumo indevido de canais não registrados)
            if ( empty( $events ) ) {
                return new WP_REST_Response( array(
                    'error'   => 'Stream channel not found',
                    'message' => __( 'Stream channel not found.', 'yetustream' ),
                ), 404 );
            }

            $event_id    = $events[0]->ID;
            $access_type = get_post_meta( $event_id, '_ssl_access_type', true );

            // Acesso público: leitura livre sem exigência de token
            if ( empty( $access_type ) || 'public' === $access_type ) {
                return new WP_REST_Response( array( 'status' => 'OK' ), 200 );
            }

            // Acesso restrito Pay-Per-View: validação do token criptográfico assinado
            parse_str( $query, $query_params );
            $token   = isset( $query_params['token'] ) ? sanitize_text_field( $query_params['token'] ) : '';
            $expires = isset( $query_params['expires'] ) ? absint( $query_params['expires'] ) : 0;
            $user_id = isset( $query_params['user'] ) ? absint( $query_params['user'] ) : 0;

            if ( empty( $token ) || empty( $expires ) ) {
                return new WP_REST_Response( array(
                    'error'   => 'Playback token missing',
                    'message' => __( 'This broadcast requires a Pay-Per-View access token.', 'yetustream' ),
                ), 401 );
            }

            if ( SSL_PPV::validate_playback_token( $path, $token, $expires, $user_id ) ) {
                return new WP_REST_Response( array( 'status' => 'OK' ), 200 );
            }

            return new WP_REST_Response( array(
                'error'   => 'Invalid or expired playback token',
                'message' => __( 'Invalid or expired playback token, or ticket not purchased.', 'yetustream' ),
            ), 401 );
        }

        // Validação de publicação (OBS Studio / vMix / WebRTC WHIP)
        if ( 'publish' === $action ) {
            $raw_path = trim( $path, '/' );
            if ( strpos( $raw_path, '?' ) !== false ) {
                list( $raw_path, $path_query ) = explode( '?', $raw_path, 2 );
                if ( empty( $query ) ) {
                    $query = $path_query;
                }
            }
            $clean_path = preg_replace( '#^(live|stream)/#', '', $raw_path );

            parse_str( $query, $query_params );
            $provided_key = isset( $query_params['key'] ) ? sanitize_text_field( $query_params['key'] ) : '';

            // Fallback caso a chave venha no corpo da query sem "key="
            if ( empty( $provided_key ) && ! empty( $query ) && strpos( $query, '=' ) === false ) {
                $provided_key = sanitize_text_field( $query );
            }

            // Fallback caso a chave tenha vindo no campo password (autenticação HTTP básica do encoder)
            if ( empty( $provided_key ) && ! empty( $password ) ) {
                $provided_key = sanitize_text_field( $password );
            }

            if ( empty( $raw_path ) || empty( $provided_key ) ) {
                return new WP_REST_Response( array(
                    'error'   => 'Missing path or stream key',
                    'message' => __( 'Missing path or stream key.', 'yetustream' ),
                ), 401 );
            }

            $master_secret = (string) get_option( 'ssl_webhook_secret', '' );

            // Procurar evento desportivo compatível por slug (suporta slugs com ou sem prefixo)
            $slugs_to_search = array_unique( array_filter( array( $raw_path, $clean_path ) ) );

            $events = get_posts( array(
                'post_type'      => 'sport_event',
                'posts_per_page' => 1,
                'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
                'meta_query'     => array(
                    array(
                        'key'     => '_ssl_channel_slug',
                        'value'   => $slugs_to_search,
                        'compare' => 'IN',
                    ),
                ),
            ) );

            // Caso de teste com Master Secret se o evento específico não existir
            if ( empty( $events ) ) {
                if ( ! empty( $master_secret ) && hash_equals( $master_secret, $provided_key ) ) {
                    delete_transient( $fail_key );
                    return new WP_REST_Response( array(
                        'status'   => 'OK',
                        'event_id' => 0,
                        'message'  => __( 'Stream authorized via Master Webhook Secret.', 'yetustream' ),
                    ), 200 );
                }

                set_transient( $fail_key, $fail_cnt + 1, 10 * MINUTE_IN_SECONDS );
                return new WP_REST_Response( array(
                    'error'   => 'Stream channel not found',
                    'message' => sprintf( __( 'No channel matches this slug (%s). Create an event under YetuStream > All Events.', 'yetustream' ), esc_html( $clean_path ) ),
                ), 401 );
            }

            $event_id     = $events[0]->ID;
            $saved_key    = (string) get_post_meta( $event_id, '_ssl_stream_key', true );
            $event_status = get_post_meta( $event_id, '_ssl_event_status', true );

            // Validação de segurança: aceita a chave da partida OU a chave mestra global
            $key_is_valid = false;
            if ( ! empty( $saved_key ) && hash_equals( $saved_key, $provided_key ) ) {
                $key_is_valid = true;
            } elseif ( ! empty( $master_secret ) && hash_equals( $master_secret, $provided_key ) ) {
                $key_is_valid = true;
            }

            if ( ! $key_is_valid ) {
                set_transient( $fail_key, $fail_cnt + 1, 10 * MINUTE_IN_SECONDS );
                return new WP_REST_Response( array(
                    'error'   => 'Invalid stream key',
                    'message' => sprintf( __( 'Invalid stream key for channel %s.', 'yetustream' ), esc_html( $clean_path ) ),
                ), 401 );
            }

            // Limpa o contador de falhas em caso de sucesso
            delete_transient( $fail_key );

            // Se o post foi aberto mas ainda é auto-draft, promover para publicação automática
            if ( 'auto-draft' === $events[0]->post_status ) {
                wp_update_post( array(
                    'ID'          => $event_id,
                    'post_status' => 'publish',
                ) );
            }

            // Atualização automática de status para 'live' (mesmo que o jogo estivesse anteriormente 'ended' ou 'scheduled')
            update_post_meta( $event_id, '_ssl_event_status', 'live' );

            return new WP_REST_Response( array(
                'status'   => 'OK',
                'event_id' => $event_id,
                'message'  => __( 'Stream authorized.', 'yetustream' ),
            ), 200 );
        }

        // Desconexão do Encoder (OBS Studio desconectou)
        if ( 'unpublish' === $action ) {
            return new WP_REST_Response( array(
                'status'  => 'OK',
                'message' => __( 'Stream disconnect logged.', 'yetustream' ),
            ), 200 );
        }

        return new WP_REST_Response( array(
            'error'   => 'Unsupported action',
            'message' => __( 'Unsupported stream action.', 'yetustream' ),
        ), 401 );
    }

    /**
     * Retorna o placar, cronómetro e estado atual do jogo
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function get_score( WP_REST_Request $request ): WP_REST_Response {
        $post_id = (int) $request['id'];
        $post    = get_post( $post_id );

        if ( ! $post || 'sport_event' !== $post->post_type ) {
            return new WP_REST_Response( array( 'error' => __( 'Event not found', 'yetustream' ) ), 404 );
        }

        $team_home      = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home Team', 'yetustream' );
        $team_away      = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away Team', 'yetustream' );
        $team_home_logo = get_post_meta( $post_id, '_ssl_team_home_logo', true ) ?: '';
        $team_away_logo = get_post_meta( $post_id, '_ssl_team_away_logo', true ) ?: '';
        $score_home     = (int) get_post_meta( $post_id, '_ssl_score_home', true );
        $score_away     = (int) get_post_meta( $post_id, '_ssl_score_away', true );
        $match_period   = get_post_meta( $post_id, '_ssl_match_period', true ) ?: __( '1st Half', 'yetustream' );
        $event_status   = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
        $channel_slug   = get_post_meta( $post_id, '_ssl_channel_slug', true );
        $sport_type     = get_post_meta( $post_id, '_ssl_sport_type', true ) ?: 'football';
        $sets_json      = get_post_meta( $post_id, '_ssl_sets_score', true ) ?: '{"home":0,"away":0,"current_set":1,"history":[]}';
        $sets_score     = json_decode( $sets_json, true ) ?: array( 'home' => 0, 'away' => 0, 'current_set' => 1, 'history' => array() );

        // Cálculo de Espectadores ao Vivo (MediaMTX Readers + Prova Social)
        $viewers_count = 0;
        if ( 'live' === $event_status ) {
            $transient_key  = 'ssl_viewers_' . $post_id;
            $cached_viewers = get_transient( $transient_key );

            if ( false !== $cached_viewers ) {
                $viewers_count = (int) $cached_viewers;
            } else {
                $base_viewers = (int) get_option( 'ssl_viewers_base', 0 );
                $multiplier   = (float) get_option( 'ssl_viewers_multiplier', 1.0 );
                $real_readers = 0;

                // Tentar consultar API interna do MediaMTX se configurada
                $mediamtx_api = get_option( 'ssl_mediamtx_api_url', '' );
                if ( ! empty( $mediamtx_api ) && ! empty( $channel_slug ) ) {
                    $api_endpoint = rtrim( $mediamtx_api, '/' ) . '/v3/paths/get/' . $channel_slug;
                    $resp = wp_remote_get( $api_endpoint, array( 'timeout' => 1 ) );
                    if ( ! is_wp_error( $resp ) && 200 === wp_remote_retrieve_response_code( $resp ) ) {
                        $body_data = json_decode( wp_remote_retrieve_body( $resp ), true );
                        if ( isset( $body_data['readers'] ) && is_array( $body_data['readers'] ) ) {
                            $real_readers = count( $body_data['readers'] );
                        } elseif ( isset( $body_data['readerCount'] ) ) {
                            $real_readers = (int) $body_data['readerCount'];
                        }
                    }
                }

                $viewers_count = (int) round( ( $real_readers * $multiplier ) + $base_viewers );
                if ( $viewers_count < 1 && $base_viewers > 0 ) {
                    $viewers_count = $base_viewers;
                }

                // Cache de 3 segundos para proteger o WordPress e VPS sob picos de audiência
                set_transient( $transient_key, $viewers_count, 3 );
            }
        }

        // Dados do Cronómetro
        $clock_status   = get_post_meta( $post_id, '_ssl_clock_status', true ) ?: 'stopped';
        $clock_minute   = (int) get_post_meta( $post_id, '_ssl_clock_minute', true );
        $clock_seconds  = (int) get_post_meta( $post_id, '_ssl_clock_seconds', true );
        $clock_stoppage = (int) get_post_meta( $post_id, '_ssl_clock_stoppage', true );
        $clock_started  = (int) get_post_meta( $post_id, '_ssl_clock_started_at', true );

        // Se o relógio estiver a rodar, calcular tempo exato decorrido para sincronização perfeita
        if ( 'running' === $clock_status && $clock_started > 0 ) {
            $elapsed_since_start = time() - $clock_started;
            if ( $elapsed_since_start > 0 ) {
                $total_seconds = ( $clock_minute * 60 ) + $clock_seconds + $elapsed_since_start;
                $clock_minute  = (int) floor( $total_seconds / 60 );
                $clock_seconds = $total_seconds % 60;
            }
        }

        // Histórico de Acontecimentos / Eventos
        $events_json = get_post_meta( $post_id, '_ssl_events_log', true ) ?: '[]';
        $events_list = json_decode( $events_json, true ) ?: array();

        // Último evento para disparo de notificações / celebrações no player
        $latest_event = ! empty( $events_list ) ? end( $events_list ) : null;

        $hls_url     = get_option( 'ssl_hls_url', 'http://localhost:8888' );
        $access_type = get_post_meta( $post_id, '_ssl_access_type', true );

        // Validação Segura de Paywall: Só expõe a URL da stream se o utilizador puder assistir ao evento
        $can_watch = true;
        if ( in_array( $access_type, array( 'ppv_woocommerce', 'logged_in' ), true ) ) {
            if ( function_exists( 'ssl_user_can_watch_event' ) ) {
                $can_watch = ssl_user_can_watch_event( $post_id );
            } else {
                $can_watch = is_user_logged_in() && current_user_can( 'edit_post', $post_id );
            }
        }

        // Estatísticas do Jogo
        $stats_json = get_post_meta( $post_id, '_ssl_match_stats', true ) ?: '{}';
        $stats_data = json_decode( $stats_json, true ) ?: array(
            'possession_home'      => 50,
            'possession_away'      => 50,
            'shots_home'           => 0,
            'shots_away'           => 0,
            'shots_on_target_home' => 0,
            'shots_on_target_away' => 0,
            'corners_home'         => 0,
            'corners_away'         => 0,
            'fouls_home'           => 0,
            'fouls_away'           => 0,
        );

        // Escalações das Equipas
        $lineups_home = get_post_meta( $post_id, '_ssl_lineups_home', true ) ?: '';
        $lineups_away = get_post_meta( $post_id, '_ssl_lineups_away', true ) ?: '';

        $stream_url = $can_watch ? ( rtrim( $hls_url, '/' ) . '/' . $channel_slug . '/index.m3u8' ) : '';

        return new WP_REST_Response( array(
            'id'             => $post_id,
            'team_home'      => $team_home,
            'team_away'      => $team_away,
            'team_home_logo' => $team_home_logo,
            'team_away_logo' => $team_away_logo,
            'score_home'     => $score_home,
            'score_away'     => $score_away,
            'match_period'   => $match_period,
            'event_status'   => $event_status,
            'sport_type'     => $sport_type,
            'sets_score'     => $sets_score,
            'viewers_count'  => $viewers_count,
            'stream_url'     => $stream_url,
            'stats'          => $stats_data,
            'lineups'        => array(
                'home' => $lineups_home,
                'away' => $lineups_away,
            ),
            'clock'          => array(
                'status'      => $clock_status,
                'minute'      => $clock_minute,
                'seconds'     => $clock_seconds,
                'stoppage'    => $clock_stoppage,
                'started_at'  => $clock_started,
                'server_time' => time(),
            ),
            'events'       => array_slice( $events_list, -35 ),
            'latest_event' => $latest_event,
        ), 200 );
    }

    /**
     * Atualização das estatísticas da partida via Consola do Operador
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function update_stats( WP_REST_Request $request ): WP_REST_Response {
        $post_id = (int) $request['id'];
        $post    = get_post( $post_id );

        if ( ! $post || 'sport_event' !== $post->post_type ) {
            return new WP_REST_Response( array( 'error' => __( 'Event not found', 'yetustream' ) ), 404 );
        }

        $params = $request->get_json_params() ?: $request->get_params();

        $stats = array(
            'possession_home'      => isset( $params['possession_home'] ) ? min( 100, max( 0, absint( $params['possession_home'] ) ) ) : 50,
            'possession_away'      => isset( $params['possession_away'] ) ? min( 100, max( 0, absint( $params['possession_away'] ) ) ) : 50,
            'shots_home'           => isset( $params['shots_home'] ) ? absint( $params['shots_home'] ) : 0,
            'shots_away'           => isset( $params['shots_away'] ) ? absint( $params['shots_away'] ) : 0,
            'shots_on_target_home' => isset( $params['shots_on_target_home'] ) ? absint( $params['shots_on_target_home'] ) : 0,
            'shots_on_target_away' => isset( $params['shots_on_target_away'] ) ? absint( $params['shots_on_target_away'] ) : 0,
            'corners_home'         => isset( $params['corners_home'] ) ? absint( $params['corners_home'] ) : 0,
            'corners_away'         => isset( $params['corners_away'] ) ? absint( $params['corners_away'] ) : 0,
            'fouls_home'           => isset( $params['fouls_home'] ) ? absint( $params['fouls_home'] ) : 0,
            'fouls_away'           => isset( $params['fouls_away'] ) ? absint( $params['fouls_away'] ) : 0,
        );

        update_post_meta( $post_id, '_ssl_match_stats', wp_json_encode( $stats ) );

        return new WP_REST_Response( array(
            'success' => true,
            'message' => __( 'Match statistics updated successfully', 'yetustream' ),
            'stats'   => $stats,
        ), 200 );
    }

    /**
     * Atualização do placar via consola do operador ou painel administrativo
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function update_score( WP_REST_Request $request ): WP_REST_Response {
        $post_id = (int) $request['id'];
        $post    = get_post( $post_id );

        if ( ! $post || 'sport_event' !== $post->post_type ) {
            return new WP_REST_Response( array( 'error' => __( 'Event not found', 'yetustream' ) ), 404 );
        }

        $params = $request->get_json_params() ?: $request->get_params();

        if ( isset( $params['score_home'] ) ) {
            update_post_meta( $post_id, '_ssl_score_home', absint( $params['score_home'] ) );
        }
        if ( isset( $params['score_away'] ) ) {
            update_post_meta( $post_id, '_ssl_score_away', absint( $params['score_away'] ) );
        }
        if ( isset( $params['match_period'] ) ) {
            update_post_meta( $post_id, '_ssl_match_period', sanitize_text_field( $params['match_period'] ) );
        }
        if ( isset( $params['event_status'] ) ) {
            update_post_meta( $post_id, '_ssl_event_status', sanitize_text_field( $params['event_status'] ) );
        }
        if ( isset( $params['sets_score'] ) ) {
            $sets_val = is_array( $params['sets_score'] ) ? wp_json_encode( $params['sets_score'] ) : sanitize_text_field( $params['sets_score'] );
            update_post_meta( $post_id, '_ssl_sets_score', $sets_val );
        }

        return $this->get_score( $request );
    }

    /**
     * Gestão do Cronómetro pela Consola do Operador
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function handle_operator_clock( WP_REST_Request $request ): WP_REST_Response {
        $post_id = (int) $request['id'];
        $post    = get_post( $post_id );

        if ( ! $post || 'sport_event' !== $post->post_type ) {
            return new WP_REST_Response( array( 'error' => __( 'Event not found', 'yetustream' ) ), 404 );
        }

        $params = $request->get_json_params() ?: $request->get_params();
        $action = isset( $params['action'] ) ? sanitize_text_field( $params['action'] ) : 'start';

        $current_min = isset( $params['minute'] ) ? absint( $params['minute'] ) : (int) get_post_meta( $post_id, '_ssl_clock_minute', true );
        $current_sec = isset( $params['seconds'] ) ? absint( $params['seconds'] ) : (int) get_post_meta( $post_id, '_ssl_clock_seconds', true );

        if ( 'start' === $action ) {
            update_post_meta( $post_id, '_ssl_clock_status', 'running' );
            update_post_meta( $post_id, '_ssl_clock_minute', $current_min );
            update_post_meta( $post_id, '_ssl_clock_seconds', $current_sec );
            update_post_meta( $post_id, '_ssl_clock_started_at', time() );
            // Se o jogo estava agendado, muda para live automaticamente
            $status = get_post_meta( $post_id, '_ssl_event_status', true );
            if ( 'scheduled' === $status ) {
                update_post_meta( $post_id, '_ssl_event_status', 'live' );
            }
        } elseif ( 'pause' === $action ) {
            update_post_meta( $post_id, '_ssl_clock_status', 'paused' );
            update_post_meta( $post_id, '_ssl_clock_minute', $current_min );
            update_post_meta( $post_id, '_ssl_clock_seconds', $current_sec );
            update_post_meta( $post_id, '_ssl_clock_started_at', 0 );
        } elseif ( 'reset' === $action ) {
            update_post_meta( $post_id, '_ssl_clock_status', 'stopped' );
            update_post_meta( $post_id, '_ssl_clock_minute', 0 );
            update_post_meta( $post_id, '_ssl_clock_seconds', 0 );
            update_post_meta( $post_id, '_ssl_clock_stoppage', 0 );
            update_post_meta( $post_id, '_ssl_clock_started_at', 0 );
        } elseif ( 'set_stoppage' === $action ) {
            $stoppage = isset( $params['stoppage'] ) ? absint( $params['stoppage'] ) : 0;
            update_post_meta( $post_id, '_ssl_clock_stoppage', $stoppage );
        }

        if ( ! empty( $params['period'] ) ) {
            update_post_meta( $post_id, '_ssl_match_period', sanitize_text_field( $params['period'] ) );
            if ( in_array( $params['period'], array( 'Ended', 'Terminado', __( 'Ended', 'yetustream' ) ), true ) ) {
                update_post_meta( $post_id, '_ssl_event_status', 'ended' );
                update_post_meta( $post_id, '_ssl_clock_status', 'stopped' );
            }
        }

        return $this->get_score( $request );
    }

    /**
     * Registo e Gestão de Acontecimentos / Eventos da Partida
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function handle_operator_event( WP_REST_Request $request ): WP_REST_Response {
        $post_id = (int) $request['id'];
        $post    = get_post( $post_id );

        if ( ! $post || 'sport_event' !== $post->post_type ) {
            return new WP_REST_Response( array( 'error' => __( 'Event not found', 'yetustream' ) ), 404 );
        }

        $params = $request->get_json_params() ?: $request->get_params();
        $action = isset( $params['action'] ) ? sanitize_text_field( $params['action'] ) : 'add_event';

        $events_json = get_post_meta( $post_id, '_ssl_events_log', true ) ?: '[]';
        $events_list = json_decode( $events_json, true ) ?: array();

        if ( 'add_event' === $action ) {
            $ev_type    = sanitize_text_field( $params['type'] ?? 'goal' );
            $sport_type = get_post_meta( $post_id, '_ssl_sport_type', true ) ?: 'football';
            $sport_cfg  = class_exists( 'SSL_Operator' ) ? SSL_Operator::get_sport_config( $sport_type ) : array();
            $valid_types = ! empty( $sport_cfg['event_types'] ) ? array_keys( $sport_cfg['event_types'] ) : array( 'goal', 'yellow_card', 'red_card', 'sub' );

            if ( ! in_array( $ev_type, $valid_types, true ) ) {
                return new WP_REST_Response( array(
                    'error'   => 'invalid_event_type',
                    'message' => sprintf( __( 'Event type "%1$s" is not valid for sport %2$s.', 'yetustream' ), $ev_type, $sport_type ),
                ), 400 );
            }

            // Proteção contra DoS e Esgotamento de Memória: Limite de 100 acontecimentos por partida
            if ( count( $events_list ) >= 100 ) {
                return new WP_REST_Response( array(
                    'error'   => 'limit_reached',
                    'message' => __( 'Maximum limit of 100 match events reached for this match.', 'yetustream' ),
                ), 400 );
            }

            $event_uuid = function_exists( 'wp_generate_uuid4' ) ? 'ev_' . wp_generate_uuid4() : uniqid( 'ev_', true );

            $new_event = array(
                'id'         => $event_uuid,
                'type'       => $ev_type,
                'team'       => sanitize_text_field( $params['team'] ?? 'home' ),
                'minute'     => absint( $params['minute'] ?? 0 ),
                'player'     => sanitize_text_field( $params['player'] ?? '' ),
                'extra_info' => sanitize_text_field( $params['extra_info'] ?? '' ),
                'created_at' => time(),
            );

            $events_list[] = $new_event;
            update_post_meta( $post_id, '_ssl_events_log', wp_json_encode( $events_list ) );

            return new WP_REST_Response( array(
                'status'  => 'OK',
                'event'   => $new_event,
                'message' => __( 'Event added successfully.', 'yetustream' ),
            ), 200 );
        } elseif ( 'delete_event' === $action ) {
            $event_id = sanitize_text_field( $params['event_id'] ?? '' );
            $events_list = array_values( array_filter( $events_list, function( $item ) use ( $event_id ) {
                return ( ( $item['id'] ?? '' ) !== $event_id );
            } ) );

            update_post_meta( $post_id, '_ssl_events_log', wp_json_encode( $events_list ) );

            return new WP_REST_Response( array(
                'status'  => 'OK',
                'message' => __( 'Event removed successfully.', 'yetustream' ),
            ), 200 );
        }

        return new WP_REST_Response( array( 'error' => __( 'Invalid event action', 'yetustream' ) ), 400 );
    }

    /**
     * Regenera o Token Secreto do Operador da partida
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function handle_operator_regen_token( WP_REST_Request $request ): WP_REST_Response {
        $post_id = (int) $request['id'];
        $post    = get_post( $post_id );

        if ( ! $post || 'sport_event' !== $post->post_type ) {
            return new WP_REST_Response( array( 'error' => __( 'Event not found', 'yetustream' ) ), 404 );
        }

        $new_token = wp_generate_password( 32, false );
        update_post_meta( $post_id, '_ssl_operator_token', $new_token );

        $public_url = class_exists( 'SSL_Operator' ) ? SSL_Operator::get_public_operator_url( $post_id ) : '';

        return new WP_REST_Response( array(
            'status'     => 'OK',
            'token'      => $new_token,
            'public_url' => $public_url,
            'message'    => __( 'Operator security key regenerated successfully.', 'yetustream' ),
        ), 200 );
    }

    /**
     * Gestão de Sets e Transição de Sets (Voleibol)
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function handle_operator_set( WP_REST_Request $request ): WP_REST_Response {
        $post_id = (int) $request['id'];
        $post    = get_post( $post_id );

        if ( ! $post || 'sport_event' !== $post->post_type ) {
            return new WP_REST_Response( array( 'error' => __( 'Event not found', 'yetustream' ) ), 404 );
        }

        $params = $request->get_json_params() ?: $request->get_params();
        $action = isset( $params['action'] ) ? sanitize_text_field( $params['action'] ) : 'finish_set';

        $sets_json  = get_post_meta( $post_id, '_ssl_sets_score', true ) ?: '{"home":0,"away":0,"current_set":1,"history":[]}';
        $sets_score = json_decode( $sets_json, true ) ?: array( 'home' => 0, 'away' => 0, 'current_set' => 1, 'history' => array() );

        if ( 'finish_set' === $action ) {
            $winner   = sanitize_text_field( $params['winner'] ?? 'home' );
            $score_h  = absint( $params['score_home'] ?? get_post_meta( $post_id, '_ssl_score_home', true ) );
            $score_a  = absint( $params['score_away'] ?? get_post_meta( $post_id, '_ssl_score_away', true ) );
            $curr_set = (int) ( $sets_score['current_set'] ?? 1 );

            if ( 'home' === $winner ) {
                $sets_score['home'] = (int) ( $sets_score['home'] ?? 0 ) + 1;
            } else {
                $sets_score['away'] = (int) ( $sets_score['away'] ?? 0 ) + 1;
            }

            if ( ! isset( $sets_score['history'] ) || ! is_array( $sets_score['history'] ) ) {
                $sets_score['history'] = array();
            }

            $sets_score['history'][] = array(
                'set'  => $curr_set,
                'home' => $score_h,
                'away' => $score_a,
            );

            $next_set = $curr_set + 1;
            $sets_score['current_set'] = $next_set;

            // Verificar se atingiu vitória (ex: 3 sets ganhos)
            $match_ended = false;
            if ( ( $sets_score['home'] ?? 0 ) >= 3 || ( $sets_score['away'] ?? 0 ) >= 3 ) {
                $match_ended = true;
                update_post_meta( $post_id, '_ssl_event_status', 'ended' );
                update_post_meta( $post_id, '_ssl_match_period', __( 'Ended', 'yetustream' ) );
            } else {
                $next_label = ( 5 === $next_set ) ? __( '5th Set (Tie-Break)', 'yetustream' ) : sprintf( __( '%dth Set', 'yetustream' ), $next_set );
                update_post_meta( $post_id, '_ssl_match_period', $next_label );
            }

            // Registar evento no log
            $team_name_h = get_post_meta( $post_id, '_ssl_team_home', true ) ?: __( 'Home', 'yetustream' );
            $team_name_a = get_post_meta( $post_id, '_ssl_team_away', true ) ?: __( 'Away', 'yetustream' );
            $win_label   = ( 'home' === $winner ) ? $team_name_h : $team_name_a;

            $events_json = get_post_meta( $post_id, '_ssl_events_log', true ) ?: '[]';
            $events_list = json_decode( $events_json, true ) ?: array();
            $events_list[] = array(
                'id'         => uniqid( 'ev_set_' ),
                'type'       => 'set_won',
                'team'       => $winner,
                'minute'     => $curr_set,
                'player'     => sprintf( __( 'Set %1$d Won (%2$d-%3$d)', 'yetustream' ), $curr_set, $score_h, $score_a ),
                'extra_info' => sprintf( __( 'Sets record: %1$d-%2$d', 'yetustream' ), $sets_score['home'], $sets_score['away'] ),
                'created_at' => time(),
            );
            update_post_meta( $post_id, '_ssl_events_log', wp_json_encode( $events_list ) );

            // Resetar pontos do set atual para 0-0
            update_post_meta( $post_id, '_ssl_score_home', 0 );
            update_post_meta( $post_id, '_ssl_score_away', 0 );
            update_post_meta( $post_id, '_ssl_sets_score', wp_json_encode( $sets_score ) );

            return new WP_REST_Response( array(
                'status'      => 'OK',
                'sets_score'  => $sets_score,
                'match_ended' => $match_ended,
                'message'     => sprintf( __( 'Set %d concluded successfully.', 'yetustream' ), $curr_set ),
            ), 200 );
        }

        return new WP_REST_Response( array( 'error' => __( 'Invalid set action', 'yetustream' ) ), 400 );
    }
}
