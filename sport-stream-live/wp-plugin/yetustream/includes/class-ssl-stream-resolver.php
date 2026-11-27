<?php
/**
 * Resolvedor e Normalizador de Fontes de Stream (MediaMTX, HLS, Mux, Cloudflare, YouTube, Vimeo & Fallback)
 *
 * @package YetuStream
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SSL_Stream_Resolver {

    /**
     * URL pública de demonstração HLS (Mux Big Buck Bunny) para testes em 5 minutos sem VPS
     */
    const DEMO_HLS_URL = 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8';

    /**
     * Presets de servidores RTMP externos para o Painel do Operador OBS/vMix
     *
     * @return array
     */
    public static function get_rtmp_presets(): array {
        return array(
            'youtube' => array(
                'label' => 'YouTube Live',
                'rtmp'  => 'rtmp://a.rtmp.youtube.com/live2',
            ),
            'mux' => array(
                'label' => 'Mux Live',
                'rtmp'  => 'rtmps://global-live.mux.com:443/app',
            ),
            'cloudflare' => array(
                'label' => 'Cloudflare Stream',
                'rtmp'  => 'rtmps://live.cloudflare.com:443/live/',
            ),
            'vimeo' => array(
                'label' => 'Vimeo Live',
                'rtmp'  => 'rtmps://rtmp-global.cloud.vimeo.com:443/live',
            ),
        );
    }

    /**
     * Analisa e normaliza qualquer URL ou ID externo colado pelo utilizador.
     *
     * @param string $raw_input     URL ou Playback ID bruto.
     * @param string $hint_provider Dica opcional ('auto', 'hls', 'mux', 'cloudflare', 'youtube', 'vimeo', 'mp4').
     * @return array
     */
    public static function parse_source( string $raw_input, string $hint_provider = 'auto' ): array {
        $input = trim( $raw_input );
        $hint  = sanitize_key( $hint_provider ) ?: 'auto';

        if ( '' === $input ) {
            return array(
                'type'         => 'empty',
                'provider'     => 'none',
                'playback_url' => '',
                'embed_id'     => '',
                'warnings'     => array(),
            );
        }

        // 1. Detetar RTMP/RTMPS colado acidentalmente num campo de Playback
        if ( preg_match( '#^rtmps?://#i', $input ) ) {
            return array(
                'type'         => 'invalid',
                'provider'     => 'rtmp',
                'playback_url' => '',
                'embed_id'     => '',
                'warnings'     => array(
                    __( 'Browsers cannot play rtmp:// URLs directly. Paste the playback URL (.m3u8, YouTube Live, or Vimeo) here, and use the External RTMP Ingest fields below for OBS Studio.', 'yetustream' ),
                ),
            );
        }

        // 2. YouTube Live / Watch / Short URLs / Channel Live
        if ( 'youtube' === $hint || preg_match( '#(youtube\.com|youtu\.be|youtube-nocookie\.com)#i', $input ) ) {
            $yt = self::parse_youtube_url( $input );
            if ( ! empty( $yt['playback_url'] ) ) {
                return $yt;
            }
        }

        // 3. Vimeo Video / Live Event
        if ( 'vimeo' === $hint || preg_match( '#vimeo\.com#i', $input ) ) {
            $vm = self::parse_vimeo_url( $input );
            if ( ! empty( $vm['playback_url'] ) ) {
                return $vm;
            }
        }

        // 4. Mux (aceita URL stream.mux.com/*.m3u8 ou apenas Playback ID alfanumérico)
        if ( false !== stripos( $input, 'stream.mux.com' ) || ( 'mux' === $hint && preg_match( '/^[A-Za-z0-9]{10,64}$/', $input ) ) ) {
            $mux_id = $input;
            if ( preg_match( '#stream\.mux\.com/([A-Za-z0-9_-]+)#i', $input, $m ) ) {
                $mux_id = $m[1];
            }
            $mux_url = ( 0 === stripos( $input, 'http' ) ) ? $input : 'https://stream.mux.com/' . $mux_id . '.m3u8';
            $mux_url = self::enforce_https_if_ssl( $mux_url );
            return array(
                'type'         => 'hls',
                'provider'     => 'mux',
                'playback_url' => esc_url_raw( $mux_url ),
                'embed_id'     => $mux_id,
                'warnings'     => array(),
            );
        }

        // 5. Cloudflare Stream
        if ( preg_match( '#(cloudflarestream\.com|videodelivery\.net)#i', $input ) ) {
            $cf = self::parse_cloudflare_url( $input );
            if ( ! empty( $cf['playback_url'] ) ) {
                return $cf;
            }
        }

        // 6. Vídeo direto MP4 / WebM / OGG
        if ( 'mp4' === $hint || preg_match( '~\.(mp4|webm|ogg)(\?|#|$)~i', $input ) ) {
            $url = self::enforce_https_if_ssl( $input );
            return array(
                'type'         => 'mp4',
                'provider'     => 'mp4',
                'playback_url' => esc_url_raw( $url ),
                'embed_id'     => '',
                'warnings'     => array(),
            );
        }

        // 7. HLS genérico (.m3u8 ou URL HTTP/HTTPS)
        if ( preg_match( '#^https?://#i', $input ) ) {
            $url = self::enforce_https_if_ssl( $input );
            return array(
                'type'         => 'hls',
                'provider'     => ( false !== stripos( $url, '.m3u8' ) ) ? 'hls' : ( 'hls' === $hint ? 'hls' : 'hls' ),
                'playback_url' => esc_url_raw( $url ),
                'embed_id'     => '',
                'warnings'     => array(),
            );
        }

        return array(
            'type'         => 'invalid',
            'provider'     => 'unknown',
            'playback_url' => '',
            'embed_id'     => '',
            'warnings'     => array(
                __( 'Invalid stream URL format. Use an https:// .m3u8 URL, YouTube Live link, Vimeo link, or Mux Playback ID.', 'yetustream' ),
            ),
        );
    }

    /**
     * Extrai URL de embed segura para YouTube Live / Vídeos
     *
     * @param string $input
     * @return array
     */
    private static function parse_youtube_url( string $input ): array {
        $video_id   = '';
        $channel_id = '';

        // Canal ao vivo: youtube.com/channel/UCxxxx/live
        if ( preg_match( '#youtube\.com/channel/(UC[A-Za-z0-9_-]+)#i', $input, $m ) ) {
            $channel_id = $m[1];
        } elseif ( preg_match( '#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|live/|embed/|shorts/))([A-Za-z0-9_-]{11})#i', $input, $m ) ) {
            $video_id = $m[1];
        } elseif ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $input ) ) {
            $video_id = $input;
        }

        if ( ! empty( $video_id ) ) {
            $embed_url = 'https://www.youtube-nocookie.com/embed/' . rawurlencode( $video_id ) . '?autoplay=1&mute=1&playsinline=1&enablejsapi=1&rel=0&modestbranding=1';
            return array(
                'type'         => 'youtube',
                'provider'     => 'youtube',
                'playback_url' => $embed_url,
                'embed_id'     => $video_id,
                'warnings'     => array(),
            );
        }

        if ( ! empty( $channel_id ) ) {
            $embed_url = 'https://www.youtube-nocookie.com/embed/live_stream?channel=' . rawurlencode( $channel_id ) . '&autoplay=1&mute=1&playsinline=1&enablejsapi=1&rel=0';
            return array(
                'type'         => 'youtube',
                'provider'     => 'youtube',
                'playback_url' => $embed_url,
                'embed_id'     => $channel_id,
                'warnings'     => array(),
            );
        }

        return array(
            'type'         => 'invalid',
            'provider'     => 'youtube',
            'playback_url' => '',
            'embed_id'     => '',
            'warnings'     => array(
                __( 'Could not extract a YouTube Video ID or Channel ID from this link. Example: https://www.youtube.com/watch?v=VIDEO_ID or https://youtube.com/live/VIDEO_ID', 'yetustream' ),
            ),
        );
    }

    /**
     * Extrai URL de embed segura para Vimeo / Vimeo Live Events
     *
     * @param string $input
     * @return array
     */
    private static function parse_vimeo_url( string $input ): array {
        // Vimeo Live Event: vimeo.com/event/123456(/embed)
        if ( preg_match( '#vimeo\.com/event/([0-9]+)#i', $input, $m ) ) {
            $event_id  = $m[1];
            $embed_url = 'https://vimeo.com/event/' . $event_id . '/embed?autoplay=1&muted=1';
            return array(
                'type'         => 'vimeo',
                'provider'     => 'vimeo',
                'playback_url' => $embed_url,
                'embed_id'     => $event_id,
                'warnings'     => array(),
            );
        }

        // Vimeo vídeo padrão ou não-listado (vimeo.com/123456 ou vimeo.com/123456/hash)
        if ( preg_match( '#(?:player\.)?vimeo\.com/(?:video/|channels/[^/]+/)?([0-9]+)(?:/([A-Za-z0-9]+))?#i', $input, $m ) ) {
            $video_id  = $m[1];
            $hash      = $m[2] ?? '';
            $embed_url = 'https://player.vimeo.com/video/' . $video_id . '?autoplay=1&muted=1&playsinline=1';
            if ( ! empty( $hash ) ) {
                $embed_url .= '&h=' . rawurlencode( $hash );
            }
            return array(
                'type'         => 'vimeo',
                'provider'     => 'vimeo',
                'playback_url' => $embed_url,
                'embed_id'     => $video_id,
                'warnings'     => array(),
            );
        }

        if ( preg_match( '/^[0-9]{6,12}$/', $input ) ) {
            return array(
                'type'         => 'vimeo',
                'provider'     => 'vimeo',
                'playback_url' => 'https://player.vimeo.com/video/' . $input . '?autoplay=1&muted=1&playsinline=1',
                'embed_id'     => $input,
                'warnings'     => array(),
            );
        }

        return array(
            'type'         => 'invalid',
            'provider'     => 'vimeo',
            'playback_url' => '',
            'embed_id'     => '',
            'warnings'     => array(
                __( 'Could not extract a Vimeo Video or Event ID from this URL.', 'yetustream' ),
            ),
        );
    }

    /**
     * Normaliza URLs do Cloudflare Stream para HLS .m3u8 (quando possível) ou iframe
     *
     * @param string $input
     * @return array
     */
    private static function parse_cloudflare_url( string $input ): array {
        $url = self::enforce_https_if_ssl( $input );

        // Já é manifesto HLS (.m3u8)
        if ( false !== stripos( $url, '.m3u8' ) ) {
            return array(
                'type'         => 'hls',
                'provider'     => 'cloudflare',
                'playback_url' => esc_url_raw( $url ),
                'embed_id'     => '',
                'warnings'     => array(),
            );
        }

        // Subdomínio do cliente Cloudflare: customer-xxx.cloudflarestream.com/{id}/watch -> converte para /manifest/video.m3u8
        if ( preg_match( '#^(https://customer-[a-z0-9-]+\.cloudflarestream\.com/([A-Za-z0-9_-]+))(?:/(?:watch|iframe))?#i', $url, $m ) ) {
            return array(
                'type'         => 'hls',
                'provider'     => 'cloudflare',
                'playback_url' => esc_url_raw( $m[1] . '/manifest/video.m3u8' ),
                'embed_id'     => $m[2],
                'warnings'     => array(),
            );
        }

        // watch.cloudflarestream.com/{id} ou iframe.videodelivery.net/{id}
        if ( preg_match( '#(?:watch\.cloudflarestream\.com|iframe\.videodelivery\.net)/([A-Za-z0-9_-]+)#i', $url, $m ) ) {
            return array(
                'type'         => 'iframe',
                'provider'     => 'cloudflare',
                'playback_url' => 'https://iframe.videodelivery.net/' . rawurlencode( $m[1] ) . '?autoplay=true&muted=true',
                'embed_id'     => $m[1],
                'warnings'     => array(),
            );
        }

        return array(
            'type'         => 'hls',
            'provider'     => 'cloudflare',
            'playback_url' => esc_url_raw( $url ),
            'embed_id'     => '',
            'warnings'     => array(),
        );
    }

    /**
     * Garante HTTPS quando o site corre sobre SSL para evitar bloqueio de Mixed Content
     *
     * @param string $url
     * @return string
     */
    private static function enforce_https_if_ssl( string $url ): string {
        if ( is_ssl() && 0 === stripos( $url, 'http://' ) ) {
            return 'https://' . substr( $url, 7 );
        }
        return $url;
    }

    /**
     * Constrói a URL HLS do MediaMTX próprio para um evento
     *
     * @param int $post_id
     * @return array
     */
    public static function build_mediamtx_stream( int $post_id ): array {
        $channel_slug = (string) get_post_meta( $post_id, '_ssl_channel_slug', true );
        $hls_base_url = (string) get_option( 'ssl_hls_url', 'https://live.bolayetu.com/hls' );

        if ( empty( $channel_slug ) || empty( $hls_base_url ) ) {
            return array(
                'type'         => 'empty',
                'provider'     => 'mediamtx',
                'playback_url' => '',
                'embed_id'     => '',
                'warnings'     => array(),
            );
        }

        $hls_base_url = self::enforce_https_if_ssl( $hls_base_url );

        if ( false !== strpos( $hls_base_url, ':8888' ) ) {
            $hls_base_url = str_replace( ':8888', '/hls', $hls_base_url );
        }

        if ( false === strpos( $hls_base_url, '/hls' ) ) {
            $hls_base_url = rtrim( $hls_base_url, '/' ) . '/hls';
        }

        $stream_url = rtrim( $hls_base_url, '/' ) . '/' . $channel_slug . '/index.m3u8';

        // Injeta token assinado se evento for PPV ou restrito a utilizadores autenticados
        $access_type = get_post_meta( $post_id, '_ssl_access_type', true );
        if ( in_array( $access_type, array( 'ppv_woocommerce', 'logged_in' ), true ) && class_exists( 'SSL_PPV' ) ) {
            $token_data  = SSL_PPV::generate_playback_token( $post_id, get_current_user_id() );
            $stream_url .= '?' . $token_data['query_string'];
        }

        // Bypassa redirect 302 do MediaMTX v1.18+
        $stream_url = add_query_arg( 'cookieCheck', '1', $stream_url );

        return array(
            'type'         => 'mediamtx',
            'provider'     => 'mediamtx',
            'playback_url' => $stream_url,
            'embed_id'     => $channel_slug,
            'warnings'     => array(),
        );
    }

    /**
     * Resolve fonte primária, fonte de fallback imediato e metadados de playback de um evento
     *
     * @param int  $post_id
     * @param bool $can_watch
     * @return array
     */
    public static function resolve_event_streams( int $post_id, bool $can_watch = true ): array {
        $empty_source = array(
            'type'         => 'empty',
            'provider'     => 'none',
            'playback_url' => '',
            'embed_id'     => '',
            'warnings'     => array(),
        );

        $fallback_timeout_sec = max( 1, min( 15, (int) get_option( 'ssl_fallback_timeout', 4 ) ) );
        $play_when_scheduled  = ( '1' === get_post_meta( $post_id, '_ssl_play_when_scheduled', true ) );

        if ( ! $can_watch ) {
            return array(
                'mode'                => 'restricted',
                'primary'             => $empty_source,
                'fallback'            => $empty_source,
                'vod'                 => '',
                'fallback_timeout_ms' => $fallback_timeout_sec * 1000,
                'play_when_scheduled' => false,
            );
        }

        $event_status = get_post_meta( $post_id, '_ssl_event_status', true ) ?: 'scheduled';
        $vod_url      = (string) get_post_meta( $post_id, '_ssl_vod_replay_url', true );

        // 1. Determinar o modo efetivo (global vs override por partida)
        $event_source = get_post_meta( $post_id, '_ssl_stream_source', true ) ?: 'global';
        $global_mode  = get_option( 'ssl_stream_mode', 'mediamtx' );
        $effective    = ( 'global' === $event_source ) ? $global_mode : $event_source;

        if ( ! in_array( $effective, array( 'mediamtx', 'external' ), true ) ) {
            $effective = 'mediamtx';
        }

        // 2. Resolver fonte primária
        if ( 'external' === $effective ) {
            $raw_ext  = (string) get_post_meta( $post_id, '_ssl_external_stream_url', true );
            $provider = (string) get_post_meta( $post_id, '_ssl_external_provider', true ) ?: 'auto';
            if ( empty( $raw_ext ) ) {
                $raw_ext = (string) get_option( 'ssl_global_external_url', '' );
            }
            $primary = self::parse_source( $raw_ext, $provider );
        } else {
            $primary = self::build_mediamtx_stream( $post_id );
        }

        // 3. Resolver fonte de fallback imediato (evento -> global)
        $raw_fallback = (string) get_post_meta( $post_id, '_ssl_fallback_stream_url', true );
        if ( empty( $raw_fallback ) ) {
            $raw_fallback = (string) get_option( 'ssl_global_fallback_url', '' );
        }
        $fallback = ! empty( $raw_fallback ) ? self::parse_source( $raw_fallback, 'auto' ) : $empty_source;

        // Evitar loop caso fallback seja idêntico ao primário
        if ( ! empty( $fallback['playback_url'] ) && $fallback['playback_url'] === $primary['playback_url'] ) {
            $fallback = $empty_source;
        }

        // 4. VoD override quando jogo terminou
        if ( 'ended' === $event_status && ! empty( $vod_url ) ) {
            $vod_parsed = self::parse_source( $vod_url, 'auto' );
            if ( ! empty( $vod_parsed['playback_url'] ) ) {
                $primary = $vod_parsed;
            } else {
                $primary = array(
                    'type'         => 'mp4',
                    'provider'     => 'vod',
                    'playback_url' => esc_url_raw( $vod_url ),
                    'embed_id'     => '',
                    'warnings'     => array(),
                );
            }
        }

        return array(
            'mode'                => $effective,
            'primary'             => $primary,
            'fallback'            => $fallback,
            'vod'                 => $vod_url,
            'fallback_timeout_ms' => $fallback_timeout_sec * 1000,
            'play_when_scheduled' => $play_when_scheduled,
        );
    }
}
