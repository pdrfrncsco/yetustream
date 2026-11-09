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

        // Elementos do Cronómetro e Notificações de Eventos
        const clockTimeEl = document.getElementById('ssl-clock-' + eventId);
        const clockStopEl = document.getElementById('ssl-clock-stop-' + eventId);
        const goalToast = document.getElementById('ssl-goal-toast-' + eventId);
        const goalTag = document.getElementById('ssl-goal-toast-tag-' + eventId);
        const goalDesc = document.getElementById('ssl-goal-toast-desc-' + eventId);
        const goalIcon = document.getElementById('ssl-goal-toast-icon-' + eventId);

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
                                if (consecutiveNetworkErrors >= 3 && waitingOverlay && currentStatus !== 'ended') {
                                    waitingOverlay.style.display = 'flex';
                                }
                                if (!isRecovering) {
                                    isRecovering = true;
                                    clearTimeout(retryTimer);
                                    retryTimer = setTimeout(function() {
                                        isRecovering = false;
                                        if (hlsInstance) {
                                            hlsInstance.startLoad();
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

        if (currentStatus !== 'ended') {
            setupHls();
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

                        // 5. Atualizar Estado do Jogo (Live / Scheduled / Ended)
                        if (data.event_status && data.event_status !== currentStatus) {
                            const oldStatus = currentStatus;
                            currentStatus = data.event_status;
                            wrapper.setAttribute('data-event-status', currentStatus);

                            if (badge) {
                                const badgeText = badge.querySelector('.ssl-live-text');
                                if (currentStatus === 'live') {
                                    badge.classList.add('is-live');
                                    if (badgeText) badgeText.textContent = 'AO VIVO';
                                    if (oldStatus === 'scheduled') {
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

    // Inicialização ao carregar o DOM
    document.addEventListener('DOMContentLoaded', function() {
        const wrappers = document.querySelectorAll('.ssl-player-wrapper');
        wrappers.forEach(function(wrapper) {
            initKyandaPlayer(wrapper);
        });
    });
})();
