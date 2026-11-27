/**
 * YetuStream — Admin Score & Broadcast Management
 */
(function($) {
    'use strict';

    function getI18n(key, fallback) {
        if (typeof sslAdminData !== 'undefined' && sslAdminData.i18n && sslAdminData.i18n[key]) {
            return sslAdminData.i18n[key];
        }
        return fallback;
    }

    $(document).ready(function() {

        // 1. Auto-Preenchimento Inteligente do Título da Partida
        $('.ssl-team-input').on('input', function() {
            const home = $('#ssl_team_home').val().trim();
            const away = $('#ssl_team_away').val().trim();
            const $title = $('#title');

            if ($title.length) {
                const currentTitle = $title.val().trim();
                const wasAuto = $title.data('auto-generated');
                if (!currentTitle || wasAuto) {
                    if (home || away) {
                        $title.val(home + (home && away ? ' vs ' : '') + away);
                        $title.data('auto-generated', true);
                    }
                }
            }
        });

        $('#title').on('input', function() {
            $(this).data('auto-generated', false);
        });

        // 2. Botões de Incremento e Decremento do Placar
        $('.ssl-score-btn').on('click', function(e) {
            const targetId = $(this).data('target');
            const change = parseInt($(this).data('change'), 10);
            const $input = $('#' + targetId);

            let currentVal = parseInt($input.val(), 10) || 0;
            currentVal += change;
            if (currentVal < 0) currentVal = 0;

            $input.val(currentVal);
        });

        // 2.1. Upload de Emblema da Equipa via WordPress Media Library
        let mediaFrame = null;
        $(document).on('click', '.ssl-media-upload-btn', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const targetId = $btn.data('target');
            const previewId = $btn.data('preview');

            if (typeof wp === 'undefined' || !wp.media) {
                alert(getI18n('mediaLibraryError', 'WordPress media library is not loaded.'));
                return;
            }

            if (mediaFrame) {
                mediaFrame.dispose();
            }

            const mediaType = $btn.data('type') || 'image';
            const frameTitle = $btn.data('frame-title') || 'Select Media';
            const frameBtn = $btn.data('frame-btn') || 'Use this File';

            mediaFrame = wp.media({
                title: frameTitle,
                button: { text: frameBtn },
                multiple: false,
                library: { type: mediaType }
            });

            mediaFrame.on('select', function() {
                const attachment = mediaFrame.state().get('selection').first().toJSON();
                $('#' + targetId).val(attachment.url);
                if (previewId) {
                    $('#' + previewId).attr('src', attachment.url).show();
                    $btn.siblings('.ssl-media-remove-btn').show();
                }
            });

            mediaFrame.open();
        });

        $(document).on('click', '.ssl-media-remove-btn', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const targetId = $btn.data('target');
            const previewId = $btn.data('preview');

            $('#' + targetId).val('');
            if (previewId) {
                $('#' + previewId).attr('src', '').hide();
            }
            $btn.hide();
        });

        // 3. Copiar para a Área de Transferência
        $(document).on('click', '.ssl-copy-btn', function(e) {
            e.preventDefault();
            const $btn = $(this);
            let textToCopy = $btn.data('clipboard');
            if (!textToCopy && $btn.data('copy-target')) {
                textToCopy = $('#' + $btn.data('copy-target')).val();
            }

            if (!textToCopy) return;

            const copiedMsg = '✅ ' + getI18n('copied', 'Copied!');

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textToCopy).then(function() {
                    const originalText = $btn.html();
                    $btn.html(copiedMsg);
                    setTimeout(function() {
                        $btn.html(originalText);
                    }, 2000);
                });
            } else {
                // Fallback legado
                const tempInput = $('<input>');
                $('body').append(tempInput);
                tempInput.val(textToCopy).select();
                document.execCommand('copy');
                tempInput.remove();

                const originalText = $btn.html();
                $btn.html(copiedMsg);
                setTimeout(function() {
                    $btn.html(originalText);
                }, 2000);
            }
        });

        // 4. Regenerar Chave de Transmissão
        $('#ssl-regenerate-key').on('click', function(e) {
            e.preventDefault();
            if (confirm(getI18n('confirmRegenKey', 'Warning: Regenerating the stream key will immediately stop any active broadcast in OBS. Do you want to continue?'))) {
                const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
                let newKey = '';
                for (let i = 0; i < 32; i++) {
                    newKey += chars.charAt(Math.floor(Math.random() * chars.length));
                }

                $('#ssl_stream_key').val(newKey);

                // Adiciona um input flag para garantir que o backend também atualiza
                if ($('#ssl_regenerate_key_flag').length === 0) {
                    $('<input>').attr({
                        type: 'hidden',
                        id: 'ssl_regenerate_key_flag',
                        name: 'ssl_regenerate_key_flag',
                        value: '1'
                    }).appendTo('#post');
                }

                alert(getI18n('newKeyGenerated', 'New key generated! Save or update this post to activate the key on the server.'));
            }
        });

        // 5. Seletor de Tipo de Acesso e Pay-Per-View
        $('#ssl_access_type').on('change', function() {
            if ($(this).val() === 'ppv_woocommerce') {
                $('#ssl-wc-product-wrapper').slideDown(200);
            } else {
                $('#ssl-wc-product-wrapper').slideUp(200);
            }
        });

        // 6. Criação Rápida de Bilhete WooCommerce em 1-Clique
        $('#ssl-btn-auto-create-ticket').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const price = $('#ssl_quick_ticket_price').val() || '0';
            const nonce = $('#ssl_event_nonce').val();

            const confirmMsg = getI18n('confirmCreateTicket', 'Do you want to create a WooCommerce virtual ticket product for this match?').replace('%price%', price);
            if (!confirm(confirmMsg)) {
                return;
            }

            $btn.prop('disabled', true).text(getI18n('creatingTicket', '⏳ Creating ticket...'));

            $.ajax({
                url: ajaxurl,
                method: 'POST',
                data: {
                    action: 'ssl_auto_create_ticket',
                    nonce: nonce,
                    event_id: (typeof sslAdminData !== 'undefined' ? sslAdminData.postId : 0),
                    price: price
                },
                success: function(response) {
                    if (response.success) {
                        alert('🎟️ ' + (response.data.message || getI18n('ticketCreated', 'Ticket created!')));
                        location.reload();
                    } else {
                        alert(getI18n('ticketFailed', 'Failed to create ticket.') + ' ' + (response.data.message || ''));
                    }
                },
                error: function() {
                    alert(getI18n('commError', 'Communication error while creating ticket.'));
                },
                complete: function() {
                    $btn.prop('disabled', false).text(getI18n('createTicketBtn', '🎟️ Create Ticket'));
                }
            });
        });

        // 7. Atualização Instantânea via REST API sem Recarregar
        $('#ssl-sync-score-now').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $status = $('#ssl-sync-status');

            if (typeof sslAdminData === 'undefined' || !sslAdminData.restUrl) {
                alert(getI18n('restNotConfigured', 'Error: REST endpoint not configured.'));
                return;
            }

            $btn.prop('disabled', true);
            $status.css('color', '#0284c7').text(getI18n('syncing', 'Syncing with stream...'));

            const payload = {
                score_home: parseInt($('#ssl_score_home').val(), 10) || 0,
                score_away: parseInt($('#ssl_score_away').val(), 10) || 0,
                match_period: $('#ssl_match_period').val(),
                event_status: $('#ssl_event_status').val()
            };

            $.ajax({
                url: sslAdminData.restUrl,
                method: 'POST',
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', sslAdminData.nonce);
                },
                contentType: 'application/json',
                data: JSON.stringify(payload),
                success: function(response) {
                    $status.css('color', '#16a34a').text(getI18n('scoreUpdated', '✅ Score updated in real time!'));
                    setTimeout(function() {
                        $status.text('');
                    }, 4000);
                },
                error: function(err) {
                    $status.css('color', '#dc2626').text(getI18n('syncFailed', '❌ Update failed. Please check your session.'));
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });

        // 8. Fontes Externas (HLS / Mux / Cloudflare / YouTube / Vimeo) & Fallback Imediato
        function detectExternalStreamProvider(rawInput, hint) {
            const val = (rawInput || '').trim();
            if (!val) {
                return { type: 'empty', label: 'AUTO-DETECT', warning: '' };
            }
            if (/^rtmps?:\/\//i.test(val)) {
                return {
                    type: 'invalid',
                    label: '⚠️ RTMP (INGEST ONLY)',
                    warning: 'Browsers cannot play rtmp:// URLs directly. Paste an .m3u8, YouTube Live, or Vimeo link here, and put rtmp:// in External RTMP Ingest below.'
                };
            }
            if (hint === 'youtube' || /(youtube\.com|youtu\.be|youtube-nocookie\.com)/i.test(val)) {
                return { type: 'youtube', label: '🟥 YOUTUBE LIVE', warning: '' };
            }
            if (hint === 'vimeo' || /vimeo\.com/i.test(val)) {
                return { type: 'vimeo', label: '🟦 VIMEO LIVE', warning: '' };
            }
            if (/stream\.mux\.com/i.test(val) || (hint === 'mux' && /^[A-Za-z0-9]{10,64}$/.test(val))) {
                return { type: 'hls', label: '🟣 MUX HLS', warning: '' };
            }
            if (/(cloudflarestream\.com|videodelivery\.net)/i.test(val)) {
                return { type: 'hls', label: '🟠 CLOUDFLARE STREAM', warning: '' };
            }
            if (hint === 'mp4' || /\.(mp4|webm|ogg)(\?|#|$)/i.test(val)) {
                return { type: 'mp4', label: '🎞️ MP4 / DIRECT VIDEO', warning: '' };
            }
            if (/^https?:\/\//i.test(val)) {
                return { type: 'hls', label: '🟢 HLS (.M3U8)', warning: '' };
            }
            return {
                type: 'invalid',
                label: '❓ INVALID',
                warning: 'Enter a valid https:// playback URL (.m3u8, YouTube, Vimeo) or a Mux Playback ID.'
            };
        }

        function refreshStreamSourcePanels() {
            const $source = $('#ssl_stream_source');
            if (!$source.length) return;
            const globalMode = $('.ssl-broadcaster-box-wrapper').data('global-mode') || 'mediamtx';
            const selected = $source.val();
            const effective = (selected === 'global') ? globalMode : selected;
            const isExt = (effective === 'external');

            $('#ssl-external-stream-panel').toggle(isExt);
            $('#ssl-mediamtx-obs-panel').toggle(!isExt);
        }

        function refreshExternalUrlBadges() {
            const $extInput = $('#ssl_external_stream_url');
            const $fbInput = $('#ssl_fallback_stream_url');
            const hint = $('#ssl_external_provider').val() || 'auto';

            if ($extInput.length) {
                const res = detectExternalStreamProvider($extInput.val(), hint);
                $('#ssl-ext-provider-badge').text(res.label);
                const $fb = $('#ssl-ext-url-feedback');
                if (res.warning) {
                    $fb.html('<div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:8px 12px;border-radius:6px;font-weight:600;">⚠️ ' + $('<div>').text(res.warning).html() + '</div>').show();
                } else {
                    $fb.hide().empty();
                }

                const accessType = $('#ssl_access_type').val();
                const isEmbed = (res.type === 'youtube' || res.type === 'vimeo');
                $('#ssl-ppv-embed-warning').toggle(accessType === 'ppv_woocommerce' && isEmbed);
            }

            if ($fbInput.length) {
                const fbRes = detectExternalStreamProvider($fbInput.val(), 'auto');
                $('#ssl-fallback-provider-badge').text(fbRes.type === 'empty' ? 'INSTANT FAILOVER' : fbRes.label);
            }
        }

        $('#ssl_stream_source').on('change', refreshStreamSourcePanels);
        $('#ssl_external_stream_url, #ssl_fallback_stream_url').on('input', refreshExternalUrlBadges);
        $('#ssl_external_provider, #ssl_access_type').on('change', refreshExternalUrlBadges);

        $('#ssl-load-demo-hls-btn').on('click', function(e) {
            e.preventDefault();
            const demoUrl = $(this).data('demo-url');
            if (demoUrl) {
                $('#ssl_stream_source').val('external').trigger('change');
                $('#ssl_external_provider').val('auto');
                $('#ssl_external_stream_url').val(demoUrl).trigger('input');
            }
        });

        $('.ssl-rtmp-preset-btn').on('click', function(e) {
            e.preventDefault();
            const rtmpUrl = $(this).data('rtmp');
            if (rtmpUrl) {
                $('#ssl_external_rtmp_url').val(rtmpUrl);
            }
        });

        $('#ssl-quick-go-live-btn').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            $('#ssl_event_status').val('live');
            if (typeof sslAdminData !== 'undefined' && sslAdminData.restUrl) {
                $btn.prop('disabled', true).text('⏳ ...');
                $.ajax({
                    url: sslAdminData.restUrl,
                    method: 'POST',
                    beforeSend: function(xhr) {
                        xhr.setRequestHeader('X-WP-Nonce', sslAdminData.nonce);
                    },
                    contentType: 'application/json',
                    data: JSON.stringify({ event_status: 'live' }),
                    success: function() {
                        $btn.removeClass('button-primary').addClass('button-secondary').text('🔴 Currently LIVE');
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                    }
                });
            }
        });

        refreshStreamSourcePanels();
        refreshExternalUrlBadges();

    });
})(jQuery);
