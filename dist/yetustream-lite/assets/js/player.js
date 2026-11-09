/**
 * KyandaStream Live — Player & Scoreboard Controller
 * (Low-Latency HLS, Native Fallback, Live Match Clock & Celebratory Event Toasts)
 */
(function() {
    'use strict';

    /**
     * Inicializa cada player KyandaStream na página
     */
    function initKyandaPlayer(wrapper) {
        const eventId = wrapper.getAttribute('data-event-id');
        let streamUrl = wrapper.getAttribute('data-stream-url');
        const scoreUrl = wrapper.getAttribute('data-score-url');
        let currentStatus = wrapper.getAttribute('data-event-status');

        // Sanitização defensiva da URL de reprodução
        if (streamUrl) {
            // Previne bloqueio de Mixed Content em conexões HTTPS
            if (window.location.protocol === 'https:' && streamUrl.startsWith('http://')) {
                streamUrl = streamUrl.replace('http://', 'https://');
            }
            // Substitui porta interna 8888 pelo prefixo do proxy reverso Nginx /hls
            if (streamUrl.includes(':8888')) {
                streamUrl = streamUrl.replace(':8888', '/hls');
            }
            // Garante o prefixo /hls se o utilizador não o incluiu nas configurações da administração
            if (!streamUrl.includes('/hls/') && !streamUrl.includes('.mp4')) {
                try {
                    const parsedUrl = new URL(streamUrl);
                    if (!parsedUrl.pathname.startsWith('/hls/')) {
                        parsedUrl.pathname = '/hls' + parsedUrl.pathname;
                        streamUrl = parsedUrl.toString();
                    }
                } catch(e) {}
            }
            // Garante parâmetro cookieCheck=1 para evitar 302 redirect do MediaMTX v1.18+
            if (!streamUrl.includes('cookieCheck=')) {
                streamUrl += (streamUrl.includes('?') ? '&' : '?') + 'cookieCheck=1';
            }
        }

        const video = document.getElementById('ssl-video-' + eventId);
        const waitingOverlay = document.getElementById('ssl-waiting-' + eventId);
        const badge = document.getElementById('ssl-badge-' + eventId);
        const scoreHomeEl = document.getElementById('ssl-score-home-' + eventId);
        const scoreAwayEl = document.getElementById('ssl-score-away-' + eventId);
        const periodEl = document.getElementById('ssl-period-' + eventId);

        // Elementos de Controlo e Áudio
        const unmuteBtn = document.getElementById('ssl-unmute-' + eventId);
        const pipBtn = document.getElementById('ssl-pip-' + eventId);
        const viewersBadge = document.getElementById('ssl-viewers-' + eventId);
        const viewersCountEl = document.getElementById('ssl-viewers-count-' + eventId);

        // Elementos do Cronómetro e Notificações de Eventos
        const clockTimeEl = document.getElementById('ssl-clock-' + eventId);
        const clockStopEl = document.getElementById('ssl-clock-stop-' + eventId);
        const goalToast = document.getElementById('ssl-goal-toast-' + eventId);
        const goalTag = document.getElementById('ssl-goal-toast-tag-' + eventId);
        const goalDesc = document.getElementById('ssl-goal-toast-desc-' + eventId);
        const goalIcon = document.getElementById('ssl-goal-toast-icon-' + eventId);

        // Novos Elementos v1.4.0 (Customizador, Pré-Live Spot, Theatre Mode, Patrocinador)
        const scoreboardOverlay = document.getElementById('ssl-scoreboard-' + eventId);
        const toggleBoardBtn    = document.getElementById('ssl-toggle-board-' + eventId);
        const theatreBtn        = document.getElementById('ssl-theatre-' + eventId);
        const preliveBadge      = document.getElementById('ssl-prelive-badge-' + eventId);
        const sponsorBanner     = document.getElementById('ssl-sponsor-' + eventId);
        const sponsorCloseBtn   = document.getElementById('ssl-sponsor-close-' + eventId);
        const liveEdgeBtn       = document.getElementById('ssl-live-edge-' + eventId);

        const preliveUrl        = wrapper.getAttribute('data-prelive-url');
        const preliveLoop       = (wrapper.getAttribute('data-prelive-loop') === '1');
        const sponsorDuration   = parseInt(wrapper.getAttribute('data-sponsor-duration'), 10) || 0;
        let isPreliveMode       = false;

        if (!video || !streamUrl) {
            return;
        }

        let hlsInstance = null;
        let isRecovering = false;
        let retryTimer = null;

        // Estado do Cronómetro
        let localMin = 0;
        let localSec = 0;
        let localStoppage = 0;
        let clockRunning = false;
        let clockInterval = null;
        let lastSeenEventId = null;
        let toastTimeout = null;

        function pad2(num) {
            return String(num).padStart(2, '0');
        }

        function renderClock() {
            if (clockTimeEl) {
                clockTimeEl.textContent = pad2(localMin) + ':' + pad2(localSec);
            }
            if (clockStopEl) {
                if (localStoppage > 0) {
                    clockStopEl.textContent = '+' + localStoppage + '\'';
                    clockStopEl.style.display = 'inline-block';
                } else {
                    clockStopEl.style.display = 'none';
                }
            }
        }

        function startClockTick() {
            if (clockInterval) clearInterval(clockInterval);
            clockRunning = true;
            clockInterval = setInterval(function() {
                localSec++;
                if (localSec >= 60) {
                    localSec = 0;
                    localMin++;
                }
                renderClock();
            }, 1000);
        }

        function stopClockTick() {
            clockRunning = false;
            if (clockInterval) clearInterval(clockInterval);
            clockInterval = null;
        }

        /**
         * Inicialização do HLS
         */
        function setupHls() {
            // Garante atributos e propriedades essenciais para autoplay em todos os browsers
            video.muted = true;
            video.defaultMuted = true;
            video.setAttribute('playsinline', '');
            video.setAttribute('webkit-playsinline', '');

            // Sempre que o vídeo estiver ativamente a reproduzir frames, oculta o ecrã de espera
            video.addEventListener('playing', function() {
                if (waitingOverlay) {
                    waitingOverlay.style.display = 'none';
                }
            });
            video.addEventListener('timeupdate', function() {
                if (video.currentTime > 0 && waitingOverlay && waitingOverlay.style.display !== 'none') {
                    waitingOverlay.style.display = 'none';
                }
            });

            let consecutiveNetworkErrors = 0;

            if (window.Hls && window.Hls.isSupported()) {
                if (hlsInstance) {
                    hlsInstance.destroy();
                }

                hlsInstance = new window.Hls({
                    lowLatencyMode: false,
                    backBufferLength: 30,
                    maxBufferLength: 30,
                    maxMaxBufferLength: 60,
                    maxBufferSize: 60 * 1000 * 1000,
                    liveSyncDurationCount: 4,         // 8 segundos de margem segura (absorve variações de rede)
                    liveMaxLatencyDurationCount: 8,   // tolerância suave de latência sem saltos bruscos
                    manifestLoadingTimeOut: 15000,
                    manifestLoadingMaxRetry: 8,
                    manifestLoadingRetryDelay: 2000,
                    levelLoadingTimeOut: 15000,
                    fragLoadingTimeOut: 20000,
                    fragLoadingMaxRetry: 6,
                    fragLoadingRetryDelay: 1000,
                    enableWorker: true,
                    xhrSetup: function(xhr) {
                        xhr.withCredentials = false;
                    }
                });

                hlsInstance.loadSource(streamUrl);
                hlsInstance.attachMedia(video);

                hlsInstance.on(window.Hls.Events.MANIFEST_PARSED, function() {
                    consecutiveNetworkErrors = 0;
                    if (waitingOverlay) {
                        waitingOverlay.style.display = 'none';
                    }
                    video.play().catch(function(err) {
                        console.warn('[YetuStream] Autoplay bloqueado pelo navegador, aguardando clique:', err);
                    });
                });

                hlsInstance.on(window.Hls.Events.FRAG_BUFFERED, function() {
                    consecutiveNetworkErrors = 0;
                    if (waitingOverlay) {
                        waitingOverlay.style.display = 'none';
                    }
                });

                hlsInstance.on(window.Hls.Events.ERROR, function(event, data) {
                    if (data.fatal) {
                        switch (data.type) {
                            case window.Hls.ErrorTypes.NETWORK_ERROR:
                                consecutiveNetworkErrors++;
                                console.warn('[YetuStream] Erro de rede HLS #' + consecutiveNetworkErrors, data);
                                // Mostra ecrã de espera com mensagem informativa em vez de tela preta
                                if (waitingOverlay && currentStatus !== 'ended') {
                                    waitingOverlay.style.display = 'flex';
                                    const msg = document.getElementById('ssl-waiting-msg-' + eventId);
                                    if (msg) msg.textContent = 'A aguardar sinal do encoder (OBS)... Reconectando automaticamente.';
                                }
                                if (!isRecovering) {
                                    isRecovering = true;
                                    clearTimeout(retryTimer);
                                    retryTimer = setTimeout(function() {
                                        isRecovering = false;
                                        if (hlsInstance) {
                                            // Se o erro foi no manifesto ou 404, startLoad() não funciona: é OBRIGATÓRIO chamar loadSource()
                                            if (data.details === window.Hls.ErrorDetails.MANIFEST_LOAD_ERROR ||
                                                data.details === window.Hls.ErrorDetails.MANIFEST_LOAD_TIMEOUT ||
                                                data.details === window.Hls.ErrorDetails.MANIFEST_PARSING_ERROR) {
                                                console.log('[YetuStream] A recarregar fonte HLS após erro no manifesto...');
                                                hlsInstance.loadSource(streamUrl);
                                            } else {
                                                hlsInstance.startLoad();
                                            }
                                        }
                                    }, 3000);
                                }
                                break;
                            case window.Hls.ErrorTypes.MEDIA_ERROR:
                                console.warn('[YetuStream] Recuperando de erro de mídia HLS...', data);
                                hlsInstance.recoverMediaError();
                                break;
                            default:
                                console.error('[YetuStream] Erro fatal HLS irrecuperável:', data);
                                if (waitingOverlay && currentStatus !== 'ended') {
                                    waitingOverlay.style.display = 'flex';
                                }
                                hlsInstance.destroy();
                                setTimeout(setupHls, 3000);
                                break;
                        }
                    }
                });
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                // Fallback nativo Safari / iOS
                video.src = streamUrl;
                video.addEventListener('loadedmetadata', function() {
                    if (waitingOverlay) {
                        waitingOverlay.style.display = 'none';
                    }
                    video.play().catch(function() {});
                });
                video.addEventListener('error', function() {
                    if (waitingOverlay && currentStatus !== 'ended') {
                        waitingOverlay.style.display = 'flex';
                    }
                    clearTimeout(retryTimer);
                    retryTimer = setTimeout(function() {
                        video.src = streamUrl + (streamUrl.includes('?') ? '&' : '?') + 't=' + Date.now();
                        video.load();
                    }, 5000);
                });
            }
        }

        /**
         * Inicialização do Spot Promocional Pré-Live (WordPress Media Library)
         */
        function startPreliveSpot() {
            if (!preliveUrl || currentStatus === 'live' || currentStatus === 'ended') return;
            isPreliveMode = true;
            if (waitingOverlay) waitingOverlay.style.display = 'none';
            if (preliveBadge) preliveBadge.style.display = 'inline-flex';
            if (unmuteBtn) {
                unmuteBtn.style.display = 'inline-flex';
                const txt = unmuteBtn.querySelector('.ssl-unmute-text');
                if (txt) txt.textContent = 'Ativar Som do Spot';
            }
            video.muted = true;
            video.defaultMuted = true;
            video.setAttribute('playsinline', '');
            video.setAttribute('webkit-playsinline', '');
            video.src = preliveUrl;
            if (preliveLoop) {
                video.setAttribute('loop', '');
            } else {
                video.removeAttribute('loop');
            }
            video.play().catch(function(err) {
                console.log('[YetuStream] Autoplay do spot aguardando clique do utilizador:', err);
            });
        }

        if (currentStatus === 'scheduled' && preliveUrl) {
            startPreliveSpot();
        } else if (currentStatus !== 'ended') {
            setupHls();
        }

        // 6. Controlo do Botão Flutuante de Áudio (Unmute)
        if (unmuteBtn) {
            unmuteBtn.addEventListener('click', function(e) {
                e.preventDefault();
                video.muted = false;
                video.volume = 1.0;
                unmuteBtn.style.display = 'none';
            });

            video.addEventListener('volumechange', function() {
                if (!video.muted && video.volume > 0) {
                    unmuteBtn.style.display = 'none';
                }
            });
        }

        // 7. Controlo de Picture-in-Picture (PiP)
        if (pipBtn) {
            if (!document.pictureInPictureEnabled) {
                pipBtn.style.display = 'none';
            } else {
                pipBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (document.pictureInPictureElement) {
                        document.exitPictureInPicture().catch(function() {});
                    } else {
                        video.requestPictureInPicture().catch(function(err) {
                            console.warn('[YetuStream] Falha ao entrar em Picture-in-Picture:', err);
                        });
                    }
                });
            }
        }

        // 8. Controlo de Ligar / Desligar Placar no Ecrã (Scoreboard Viewer Toggle)
        if (scoreboardOverlay && toggleBoardBtn) {
            try {
                const savedHidden = localStorage.getItem('ssl_board_hidden_' + eventId);
                if (savedHidden === '1') {
                    scoreboardOverlay.classList.add('is-hidden-by-viewer');
                    toggleBoardBtn.classList.remove('is-active');
                } else {
                    toggleBoardBtn.classList.add('is-active');
                }
            } catch(e) {}

            toggleBoardBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const isHidden = scoreboardOverlay.classList.toggle('is-hidden-by-viewer');
                toggleBoardBtn.classList.toggle('is-active', !isHidden);
                try {
                    localStorage.setItem('ssl_board_hidden_' + eventId, isHidden ? '1' : '0');
                } catch(err) {}
            });
        }

        // 9. Modo Cinema / Web-Fullscreen (Anti-Stripping de Overlays em iOS Safari e Android)
        if (theatreBtn) {
            theatreBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const isTheatre = wrapper.classList.toggle('is-theatre-mode');
                document.body.classList.toggle('ssl-theatre-locked', isTheatre);
                const iconSpan = theatreBtn.querySelector('span');
                if (iconSpan) {
                    iconSpan.textContent = isTheatre ? '✕' : '⛶';
                }
            });
        }

        // 10. Banner de Patrocinador Rentabilizável (Fecho e Auto-Dismiss)
        if (sponsorBanner) {
            if (sponsorCloseBtn) {
                sponsorCloseBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    sponsorBanner.classList.add('is-hidden');
                });
            }
            if (sponsorDuration > 0) {
                setTimeout(function() {
                    sponsorBanner.classList.add('is-hidden');
                }, sponsorDuration * 1000);
            }
        }

        // 11. Botão Live Edge DVR ("Ir para Direto")
        if (liveEdgeBtn) {
            video.addEventListener('timeupdate', function() {
                if (hlsInstance && hlsInstance.liveSyncPosition && !isPreliveMode) {
                    const lag = hlsInstance.liveSyncPosition - video.currentTime;
                    if (lag > 10) {
                        liveEdgeBtn.style.display = 'inline-flex';
                    } else {
                        liveEdgeBtn.style.display = 'none';
                    }
                }
            });

            liveEdgeBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (hlsInstance && hlsInstance.liveSyncPosition) {
                    video.currentTime = hlsInstance.liveSyncPosition;
                    video.play().catch(function() {});
                    liveEdgeBtn.style.display = 'none';
                }
            });
        }

        /**
         * Animação suave quando um golo/ponto é marcado
         */
        function animateScoreChange(element, newVal) {
            if (element && element.textContent !== String(newVal)) {
                element.textContent = newVal;
                element.classList.add('ssl-score-updated');
                setTimeout(function() {
                    element.classList.remove('ssl-score-updated');
                }, 800);
            }
        }

        /**
         * Dispara a celebração flutuante de golo/evento no player
         */
        function triggerEventCelebration(ev, homeTeam, awayTeam) {
            if (!goalToast || !ev) return;

            const isHome = (ev.team === 'home');
            const teamName = isHome ? homeTeam : awayTeam;

            let icon = '⚽';
            let title = 'GOLO!';
            if (ev.type === 'yellow_card') {
                icon = '🟨';
                title = 'CARTÃO AMARELO';
            } else if (ev.type === 'red_card') {
                icon = '🟥';
                title = 'CARTÃO VERMELHO';
            } else if (ev.type === 'sub') {
                icon = '🔄';
                title = 'SUBSTITUIÇÃO';
            }

            if (goalIcon) goalIcon.textContent = icon;
            if (goalTag) goalTag.textContent = title;
            if (goalDesc) {
                goalDesc.textContent = teamName + ' (' + ev.minute + '\') ' + (ev.player || '');
            }

            goalToast.style.display = 'block';
            clearTimeout(toastTimeout);
            toastTimeout = setTimeout(function() {
                goalToast.style.display = 'none';
            }, 6000);
        }

        /**
         * Polling contínuo do placar, cronómetro e eventos (a cada 3.5 segundos)
         */
        if (scoreUrl) {
            setInterval(function() {
                fetch(scoreUrl)
                    .then(function(res) {
                        if (!res.ok) throw new Error('Network response not ok');
                        return res.json();
                    })
                    .then(function(data) {
                        // 1. Atualizar Placar
                        if (scoreHomeEl && typeof data.score_home !== 'undefined') {
                            animateScoreChange(scoreHomeEl, data.score_home);
                        }
                        if (scoreAwayEl && typeof data.score_away !== 'undefined') {
                            animateScoreChange(scoreAwayEl, data.score_away);
                        }

                        // 2. Atualizar Período do Jogo
                        if (periodEl && data.match_period) {
                            periodEl.textContent = data.match_period;
                        }

                        // 3. Atualizar Cronómetro Sincronizado
                        if (data.clock) {
                            localMin = parseInt(data.clock.minute, 10) || 0;
                            localSec = parseInt(data.clock.seconds, 10) || 0;
                            localStoppage = parseInt(data.clock.stoppage, 10) || 0;
                            renderClock();

                            if (data.clock.status === 'running') {
                                if (!clockRunning) startClockTick();
                            } else {
                                if (clockRunning) stopClockTick();
                            }
                        }

                        // 4. Detetar Novo Evento e Disparar Celebração
                        if (data.latest_event && data.latest_event.id) {
                            if (lastSeenEventId === null) {
                                // Primeira carga: apenas registar sem disparar toast histórico
                                lastSeenEventId = data.latest_event.id;
                            } else if (data.latest_event.id !== lastSeenEventId) {
                                lastSeenEventId = data.latest_event.id;
                                triggerEventCelebration(data.latest_event, data.team_home, data.team_away);
                            }
                        }

                        // 5. Atualizar Contador de Espectadores ao Vivo
                        if (viewersBadge && viewersCountEl) {
                            if (typeof data.viewers_count !== 'undefined' && data.viewers_count > 0 && currentStatus === 'live') {
                                viewersBadge.style.display = 'inline-flex';
                                viewersCountEl.textContent = Number(data.viewers_count).toLocaleString('pt-PT');
                            } else {
                                viewersBadge.style.display = 'none';
                            }
                        }

                        // 6. Atualizar Estado do Jogo (Live / Scheduled / Ended)
                        if (data.event_status && data.event_status !== currentStatus) {
                            const oldStatus = currentStatus;
                            currentStatus = data.event_status;
                            wrapper.setAttribute('data-event-status', currentStatus);

                            if (badge) {
                                const badgeText = badge.querySelector('.ssl-live-text');
                                if (currentStatus === 'live') {
                                    badge.classList.add('is-live');
                                    if (badgeText) badgeText.textContent = 'AO VIVO';
                                    if (isPreliveMode) {
                                        isPreliveMode = false;
                                        if (preliveBadge) preliveBadge.style.display = 'none';
                                        video.removeAttribute('loop');
                                        video.pause();
                                        setupHls();
                                    } else if (oldStatus === 'scheduled') {
                                        setupHls();
                                    }
                                } else if (currentStatus === 'ended') {
                                    badge.classList.remove('is-live');
                                    if (badgeText) badgeText.textContent = 'TERMINADO';
                                    stopClockTick();
                                    if (waitingOverlay) {
                                        waitingOverlay.style.display = 'flex';
                                        const msg = document.getElementById('ssl-waiting-msg-' + eventId);
                                        if (msg) msg.textContent = 'Transmissão finalizada. Obrigado por assistir!';
                                    }
                                    if (viewersBadge) viewersBadge.style.display = 'none';
                                } else {
                                    badge.classList.remove('is-live');
                                    if (badgeText) badgeText.textContent = 'EM BREVE';
                                }
                            }
                        }
                    })
                    .catch(function(err) {
                        // Silenciar erros de rede no polling
                    });
            }, 3500);
        }
    }

    /**
     * Inicializa Placares Isolados (Shortcode [yetustream_scoreboard])
     */
    function initStandaloneScoreboard(board) {
        const scoreUrl = board.getAttribute('data-score-url');
        const eventId = board.getAttribute('data-event-id');
        if (!scoreUrl || !eventId) return;

        const scoreHomeEl = document.getElementById('ssl-score-home-' + eventId);
        const scoreAwayEl = document.getElementById('ssl-score-away-' + eventId);
        const periodEl = document.getElementById('ssl-period-' + eventId);

        setInterval(function() {
            fetch(scoreUrl)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (scoreHomeEl && typeof data.score_home !== 'undefined') scoreHomeEl.textContent = data.score_home;
                    if (scoreAwayEl && typeof data.score_away !== 'undefined') scoreAwayEl.textContent = data.score_away;
                    if (periodEl && data.match_period) periodEl.textContent = data.match_period;
                })
                .catch(function() {});
        }, 3500);
    }

    // Inicialização ao carregar o DOM
    document.addEventListener('DOMContentLoaded', function() {
        const wrappers = document.querySelectorAll('.ssl-player-wrapper');
        wrappers.forEach(function(wrapper) {
            initKyandaPlayer(wrapper);
        });

        const scoreboards = document.querySelectorAll('.ssl-standalone-scoreboard');
        scoreboards.forEach(function(board) {
            initStandaloneScoreboard(board);
        });
    });

    /**
     * Atalhos de Teclado Desportivos Globais
     */
    document.addEventListener('keydown', function(e) {
        const tag = (document.activeElement && document.activeElement.tagName) ? document.activeElement.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (document.activeElement && document.activeElement.isContentEditable)) {
            return;
        }

        const activeWrapper = document.querySelector('.ssl-player-wrapper.is-theatre-mode') || document.querySelector('.ssl-player-wrapper');
        if (!activeWrapper) return;
        const evId = activeWrapper.getAttribute('data-event-id');
        const vid = document.getElementById('ssl-video-' + evId);
        if (!vid) return;

        if (e.code === 'Space' || e.code === 'KeyK') {
            e.preventDefault();
            if (vid.paused) vid.play().catch(function() {});
            else vid.pause();
        } else if (e.code === 'KeyM') {
            e.preventDefault();
            vid.muted = !vid.muted;
        } else if (e.code === 'KeyS' || e.code === 'KeyC') {
            e.preventDefault();
            const sc = document.getElementById('ssl-scoreboard-' + evId);
            const tbtn = document.getElementById('ssl-toggle-board-' + evId);
            if (sc) {
                const isH = sc.classList.toggle('is-hidden-by-viewer');
                if (tbtn) tbtn.classList.toggle('is-active', !isH);
                try { localStorage.setItem('ssl_board_hidden_' + evId, isH ? '1' : '0'); } catch(err) {}
            }
        } else if (e.code === 'KeyT') {
            e.preventDefault();
            const isT = activeWrapper.classList.toggle('is-theatre-mode');
            document.body.classList.toggle('ssl-theatre-locked', isT);
            const tbtn = document.getElementById('ssl-theatre-' + evId);
            if (tbtn) {
                const sp = tbtn.querySelector('span');
                if (sp) sp.textContent = isT ? '✕' : '⛶';
            }
        } else if (e.code === 'KeyP') {
            e.preventDefault();
            if (document.pictureInPictureElement) {
                document.exitPictureInPicture().catch(function() {});
            } else if (document.pictureInPictureEnabled) {
                vid.requestPictureInPicture().catch(function() {});
            }
        }
    });
})();
