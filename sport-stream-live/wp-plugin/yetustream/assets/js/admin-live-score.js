/**
 * YetuStream — Admin Score & Broadcast Management
 */
(function($) {
    'use strict';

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
                alert('A biblioteca de mídia do WordPress não está carregada.');
                return;
            }

            if (mediaFrame) {
                mediaFrame.dispose();
            }

            const mediaType = $btn.data('type') || 'image';
            const frameTitle = $btn.data('frame-title') || 'Selecionar Emblema / Ficheiro';
            const frameBtn = $btn.data('frame-btn') || 'Usar este Ficheiro';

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
            const textToCopy = $btn.data('clipboard');

            if (!textToCopy) return;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(textToCopy).then(function() {
                    const originalText = $btn.html();
                    $btn.html('✅ Copiado!');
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
                $btn.html('✅ Copiado!');
                setTimeout(function() {
                    $btn.html(originalText);
                }, 2000);
            }
        });

        // 4. Regenerar Chave de Transmissão
        $('#ssl-regenerate-key').on('click', function(e) {
            e.preventDefault();
            if (confirm('Atenção: Ao regenerar a chave, qualquer transmissão ativa no OBS será interrompida imediatamente. Pretende continuar?')) {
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

                alert('Nova chave gerada! Guarde ou atualize este post para ativar a chave no servidor.');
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

            if (!confirm('Deseja criar um produto virtual no WooCommerce no valor de ' + price + ' para este jogo?')) {
                return;
            }

            $btn.prop('disabled', true).text('⏳ A criar bilhete...');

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
                        alert('🎟️ ' + response.data.message);
                        location.reload();
                    } else {
                        alert('Erro: ' + (response.data.message || 'Falha ao criar bilhete.'));
                    }
                },
                error: function() {
                    alert('Erro de comunicação ao criar bilhete.');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('🎟️ Criar Bilhete');
                }
            });
        });

        // 7. Atualização Instantânea via REST API sem Recarregar
        $('#ssl-sync-score-now').on('click', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $status = $('#ssl-sync-status');

            if (typeof sslAdminData === 'undefined' || !sslAdminData.restUrl) {
                alert('Erro: Endpoint REST não configurado.');
                return;
            }

            $btn.prop('disabled', true);
            $status.css('color', '#0284c7').text('A sincronizar com a transmissão...');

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
                    $status.css('color', '#16a34a').text('✅ Placar atualizado em tempo real!');
                    setTimeout(function() {
                        $status.text('');
                    }, 4000);
                },
                error: function(err) {
                    $status.css('color', '#dc2626').text('❌ Falha na atualização. Verifique a sessão.');
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        });

    });
})(jQuery);
