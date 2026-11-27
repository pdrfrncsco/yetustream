/**
 * YetuStream — Player & Scoreboard Controller
 * (Low-Latency HLS, Native Fallback, Live Match Clock, Pre-Live Spot & HUD UX)
 */
(function() {
    'use strict';

    function getI18n(key, fallback) {
        if (window.YetuStreamPlayerI18n && typeof window.YetuStreamPlayerI18n[key] !== 'undefined') {
            return window.YetuStreamPlayerI18n[key];
        }
        return fallback;
    }

    /**
     * Sanitização estrita contra XSS em injeções dinâmicas no DOM
     */
    function escapeHtml(str) {
        if (!str && str !== 0) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    /**
     * Acrescenta/substitui um query param de forma segura sem duplicações
     */
    function setQueryParam(rawUrl, key, value) {
        try {
            const parsed = new URL(rawUrl, window.location.href);
            parsed.searchParams.set(key, String(value));
            return parsed.toString();
        } catch (e) {
            const cleanBase = rawUrl.replace(new RegExp('([?&])' + key + '=[^&]*(&|$)', 'g'), function(m, sep, tail) {
                return tail === '&' ? sep : '';
            }).replace(/[?&]$/, '');
            return cleanBase + (cleanBase.indexOf('?') !== -1 ? '&' : '?') + encodeURIComponent(key) + '=' + encodeURIComponent(String(value));
        }
    }

    /**
     * Inicializa cada player YetuStream na página
     */
    function initYetuStreamPlayer(wrapper) {
        const eventId = wrapper.getAttribute('data-event-id');
        let streamUrl = wrapper.getAttribute('data-stream-url') || '';
        let streamType = wrapper.getAttribute('data-stream-type') || 'mediamtx';
        let fallbackUrl = wrapper.getAttribute('data-fallback-url') || '';
        let fallbackType = wrapper.getAttribute('data-fallback-type') || 'hls';
        let fallbackTimeoutMs = parseInt(wrapper.getAttribute('data-fallback-timeout'), 10) || 4000;
        let playWhenScheduled = (wrapper.getAttribute('data-play-when-scheduled') === '1');
        let vodUrl = wrapper.getAttribute('data-vod-url') || '';
        const scoreUrl = wrapper.getAttribute('data-score-url') || '';
        let currentStatus = wrapper.getAttribute('data-event-status') || 'scheduled';

        const isVodStream = (currentStatus === 'ended' && !!vodUrl);

        function sanitizeMediaUrl(rawUrl, sourceType) {
            let url = rawUrl || '';
            if (!url) return '';
            if (window.location.protocol === 'https:' && url.startsWith('http://')) {
                url = url.replace('http://', 'https://');
            }
            // Apenas streams MediaMTX recebem normalização /hls e cookieCheck=1
            if (sourceType === 'mediamtx') {
                if (url.includes(':8888')) {
                    url = url.replace(':8888', '/hls');
                }
                if (!url.includes('/hls/') && !/\.(mp4|webm|ogg)(\?|#|$)/i.test(url)) {
                    try {
                        const parsedUrl = new URL(url, window.location.href);
                        if (!parsedUrl.pathname.startsWith('/hls/')) {
                            parsedUrl.pathname = '/hls' + parsedUrl.pathname;
                            url = parsedUrl.toString();
                        }
                    } catch (e) {}
                }
                if (!url.includes('cookieCheck=')) {
                    url += (url.includes('?') ? '&' : '?') + 'cookieCheck=1';
                }
            }
            return url;
        }

        if (streamUrl && !isVodStream) {
            streamUrl = sanitizeMediaUrl(streamUrl, streamType);
        }
        if (fallbackUrl) {
            fallbackUrl = sanitizeMediaUrl(fallbackUrl, fallbackType);
        }

        const video = document.getElementById('ssl-video-' + eventId);
        const embedContainer = document.getElementById('ssl-embed-' + eventId);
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

        // Elementos HUD (Customizador, Pré-Live Spot, Modo Cinema, Patrocinador)
        const scoreboardOverlay = document.getElementById('ssl-scoreboard-' + eventId);
        const toggleBoardBtn    = document.getElementById('ssl-toggle-board-' + eventId);
        const theatreBtn        = document.getElementById('ssl-theatre-' + eventId);
        const preliveBadge      = document.getElementById('ssl-prelive-badge-' + eventId);
        const sponsorBanner     = document.getElementById('ssl-sponsor-' + eventId);
        const sponsorCloseBtn   = document.getElementById('ssl-sponsor-close-' + eventId);
        const liveEdgeBtn       = document.getElementById('ssl-live-edge-' + eventId);
        const videoContainer    = document.getElementById('ssl-video-container-' + eventId) || video.closest('.ssl-video-container');
        const controlsCluster   = document.getElementById('ssl-controls-' + eventId) || (videoContainer ? videoContainer.querySelector('.ssl-floating-controls') : null);
        let bufferingSpinner    = document.getElementById('ssl-buffering-' + eventId) || (videoContainer ? videoContainer.querySelector('.ssl-buffering-spinner') : null);

        // Elementos do Ecrã de Espera Desportivo
        const waitingCard       = waitingOverlay ? waitingOverlay.querySelector('.ssl-waiting-card') : null;
        const waitingBadge      = document.getElementById('ssl-waiting-badge-' + eventId);
        const waitingBadgeText  = document.getElementById('ssl-waiting-badge-text-' + eventId);
        const waitingMsgEl      = document.getElementById('ssl-waiting-msg-' + eventId);
        const waitingHintEl     = document.getElementById('ssl-waiting-hint-' + eventId);
        const reconnectNoticeEl = document.getElementById('ssl-reconnect-notice-' + eventId);
        const reconnectTextEl   = document.getElementById('ssl-reconnect-text-' + eventId);
        const retryBtn          = document.getElementById('ssl-retry-btn-' + eventId);
        const waitingActionsEl  = document.getElementById('ssl-waiting-actions-' + eventId);

        const preliveUrl      = wrapper.getAttribute('data-prelive-url') || '';
        const preliveLoop     = (wrapper.getAttribute('data-prelive-loop') === '1');
        const sponsorDuration = parseInt(wrapper.getAttribute('data-sponsor-duration'), 10) || 0;

        if (!video) {
            return;
        }

        let isPreliveMode = false;
        let userRequestedAudio = false;
        let hlsInstance = null;
        let activePlaybackUrl = streamUrl;
        let activeStreamType = streamType;
        let activeTier = 'primary'; // 'primary' | 'fallback'
        let hasUsedFallback = false;
        let primaryWatchdogTimer = null;
        let isRecovering = false;
        let retryTimer = null;
        let safariListenersAttached = false;
        let mediaListenersAttached = false;

        // Estado do Auto-Hide dos Controlos & Buffering UX
        let controlsIdleTimer = null;
        let bufferingTimer = null;
        let isMouseInside = false;
        let isHoveringControls = false;
        let hasStartedPlaying = false;
        let lastTouchTime = 0;

        const initialUnmuteTextEl = unmuteBtn ? unmuteBtn.querySelector('.ssl-unmute-text') : null;
        const initialUnmuteLabel = (initialUnmuteTextEl && initialUnmuteTextEl.textContent) ? initialUnmuteTextEl.textContent.trim() : getI18n('unmute', 'Unmute');

        if (videoContainer && !bufferingSpinner) {
            bufferingSpinner = document.createElement('div');
            bufferingSpinner.className = 'ssl-buffering-spinner';
            bufferingSpinner.id = 'ssl-buffering-' + eventId;
            bufferingSpinner.setAttribute('aria-hidden', 'true');
            bufferingSpinner.innerHTML = '<span class="ssl-spinner-ring"></span>';
            videoContainer.insertBefore(bufferingSpinner, video);
        }

        // Promover title nativo -> data-tooltip estilizado (sem duplicação nativa e preservando aria-label)
        if (controlsCluster) {
            controlsCluster.querySelectorAll('button[title]').forEach(function(btn) {
                const tip = btn.getAttribute('title');
                if (tip) {
                    btn.setAttribute('data-tooltip', tip);
                    btn.removeAttribute('title');
                }
            });
        }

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
         * Controlo de visibilidade automática da barra flutuante (Hover Desktop / Toque Mobile)
         */
        function isWaitingVisible() {
            return !!(waitingOverlay && waitingOverlay.style.display !== 'none');
        }

        function isUserPaused() {
            return !!(hasStartedPlaying && video.paused && !video.ended && !isWaitingVisible());
        }

        function syncVideoPausedClass() {
            if (!videoContainer) return;
            videoContainer.classList.toggle('ssl-video-paused', isUserPaused());
        }

        function hideControls(fromIdleTimer) {
            if (!videoContainer) return;
            clearTimeout(controlsIdleTimer);
            controlsIdleTimer = null;

            if (isUserPaused()) {
                videoContainer.classList.remove('ssl-cursor-idle');
                return;
            }
            if (fromIdleTimer && isHoveringControls) {
                scheduleControlsHide();
                return;
            }

            videoContainer.classList.remove('ssl-controls-visible');

            const touchedRecently = (Date.now() - lastTouchTime) < 1200;
            if (fromIdleTimer && isMouseInside && !touchedRecently && hasStartedPlaying && !video.paused && !isWaitingVisible()) {
                videoContainer.classList.add('ssl-cursor-idle');
            } else if (!isMouseInside) {
                videoContainer.classList.remove('ssl-cursor-idle');
            }
        }

        function scheduleControlsHide() {
            clearTimeout(controlsIdleTimer);
            const delay = ((Date.now() - lastTouchTime) < 5000) ? 3500 : 2800;
            controlsIdleTimer = setTimeout(function() {
                hideControls(true);
            }, delay);
        }

        function showControls() {
            if (!videoContainer) return;
            videoContainer.classList.add('ssl-controls-visible');
            videoContainer.classList.remove('ssl-cursor-idle');
            scheduleControlsHide();
        }

        function showBuffering() {
            if (!videoContainer || bufferingTimer || !hasStartedPlaying) return;
            bufferingTimer = setTimeout(function() {
                bufferingTimer = null;
                if (!video.paused && !video.ended && !isWaitingVisible()) {
                    videoContainer.classList.add('is-buffering');
                }
            }, 350);
        }

        function hideBuffering() {
            clearTimeout(bufferingTimer);
            bufferingTimer = null;
            if (videoContainer) {
                videoContainer.classList.remove('is-buffering');
            }
        }

        if (videoContainer) {
            if (controlsCluster) {
                controlsCluster.addEventListener('mouseenter', function() {
                    isHoveringControls = true;
                    showControls();
                });
                controlsCluster.addEventListener('mouseleave', function() {
                    isHoveringControls = false;
                    scheduleControlsHide();
                });
            }

            videoContainer.addEventListener('mouseenter', function() {
                if ((Date.now() - lastTouchTime) < 800) return;
                isMouseInside = true;
                showControls();
            });

            videoContainer.addEventListener('mousemove', function() {
                if ((Date.now() - lastTouchTime) < 800) return;
                isMouseInside = true;
                showControls();
            });

            videoContainer.addEventListener('mouseleave', function() {
                isMouseInside = false;
                isHoveringControls = false;
                hideControls(false);
            });

            videoContainer.addEventListener('touchstart', function(e) {
                if (e.touches && e.touches.length > 1) return;
                lastTouchTime = Date.now();
                isMouseInside = false;

                // Toques em botões/links mantêm controlos ativos e não alternam fecho
                if (e.target && e.target.closest('button, a, .ssl-unmute-btn, .ssl-live-edge-btn, .ssl-floating-controls, .ssl-sponsor-banner')) {
                    showControls();
                    return;
                }

                // Ignorar faixa inferior reservada aos controlos nativos de vídeo
                const rect = videoContainer.getBoundingClientRect();
                const touchY = e.touches && e.touches[0] ? e.touches[0].clientY : 0;
                if (touchY && rect.bottom - touchY <= 48) {
                    return;
                }

                if (videoContainer.classList.contains('ssl-controls-visible') && !isUserPaused()) {
                    hideControls(false);
                } else {
                    showControls();
                }
            }, { passive: true });

            videoContainer.addEventListener('focusin', function(e) {
                if (e.target && typeof e.target.matches === 'function' && e.target.matches(':focus-visible')) {
                    showControls();
                }
            });

            wrapper.addEventListener('ssl:user-activity', function() {
                showControls();
                syncVideoPausedClass();
            });
        }

        /**
         * Sincroniza classes de estado no wrapper e visibilidade do crachá pré-live
         */
        function syncPlayerStateClasses() {
            wrapper.classList.remove('ssl-status-scheduled', 'ssl-status-live', 'ssl-status-ended');
            wrapper.classList.add('ssl-status-' + currentStatus);
            wrapper.classList.toggle('is-prelive', isPreliveMode);
            if (preliveBadge) {
                preliveBadge.style.display = isPreliveMode ? 'inline-flex' : 'none';
            }
        }

        /**
         * Verifica se existe media realmente ativa visível ao utilizador
         */
        function isEmbedType(type) {
            return type === 'youtube' || type === 'vimeo' || type === 'iframe';
        }

        function hasActiveMediaSource() {
            if (waitingOverlay && waitingOverlay.style.display !== 'none') {
                return false;
            }
            if (currentStatus === 'ended' && !vodUrl) {
                return false;
            }
            if (isPreliveMode && preliveUrl) {
                return true;
            }
            if (isEmbedType(activeStreamType) && embedContainer && embedContainer.style.display !== 'none') {
                return true;
            }
            return !!(hlsInstance || video.currentSrc || video.getAttribute('src'));
        }

        /**
         * Atualiza estado e rótulo do botão discreto "Ativar som"
         */
        function syncUnmuteButton() {
            if (!unmuteBtn) return;

            if (isEmbedType(activeStreamType) && !isPreliveMode) {
                unmuteBtn.style.display = 'none';
                return;
            }

            const textEl = unmuteBtn.querySelector('.ssl-unmute-text');
            if (textEl) {
                textEl.textContent = getI18n('unmute', initialUnmuteLabel);
            }

            if (hasActiveMediaSource() && (video.muted || video.volume === 0)) {
                unmuteBtn.style.display = 'inline-flex';
            } else {
                unmuteBtn.style.display = 'none';
            }
        }

        function showWaitingOverlay(typeOrMessage, customMessage) {
            hideBuffering();
            if (!waitingOverlay) return;

            waitingOverlay.style.display = 'flex';

            let mode = 'scheduled';
            let msg = '';

            // Detectar modo pretendido
            if (typeOrMessage === 'interrupted' || typeOrMessage === 'error') {
                mode = 'interrupted';
                msg = customMessage || getI18n('waitingEncoderSignal', 'Restoring live broadcast signal...');
            } else if (typeOrMessage === 'ended') {
                mode = 'ended';
                msg = customMessage || getI18n('broadcastEnded', 'Broadcast ended.');
            } else if (typeOrMessage === 'scheduled') {
                mode = 'scheduled';
                msg = customMessage || getI18n('waitingLiveSignal', 'Broadcast starting soon...');
            } else if (typeof typeOrMessage === 'string' && typeOrMessage) {
                // String direta passada (compatibilidade retroativa)
                const lower = typeOrMessage.toLowerCase();
                if (lower.includes('ended') || lower.includes('terminada') || lower.includes('terminado') || currentStatus === 'ended') {
                    mode = 'ended';
                    msg = typeOrMessage;
                } else if (currentStatus === 'live' || lower.includes('encoder') || lower.includes('obs') || lower.includes('interrup') || lower.includes('reconnect')) {
                    mode = 'interrupted';
                    // Se a mensagem contiver termos técnicos antigos, converte para mensagem amigável e limpa
                    if (lower.includes('obs') || lower.includes('codificador') || lower.includes('temporary') || lower.includes('interrup') || lower.includes('reconnect')) {
                        msg = getI18n('waitingEncoderSignal', 'Restoring live broadcast signal...');
                    } else {
                        msg = typeOrMessage;
                    }
                } else {
                    mode = 'scheduled';
                    msg = typeOrMessage;
                }
            } else {
                // Chamada sem argumentos
                if (currentStatus === 'ended') {
                    mode = 'ended';
                    msg = getI18n('broadcastEnded', 'Broadcast ended.');
                } else if (currentStatus === 'live') {
                    mode = 'interrupted';
                    msg = getI18n('waitingEncoderSignal', 'Restoring live broadcast signal...');
                } else {
                    mode = 'scheduled';
                    msg = getI18n('waitingLiveSignal', 'Broadcast starting soon...');
                }
            }

            // Atualizar o Badge de Estado
            if (waitingBadge && waitingBadgeText) {
                waitingBadge.classList.remove('ssl-badge-live', 'ssl-badge-scheduled', 'ssl-badge-ended');
                if (mode === 'interrupted') {
                    waitingBadge.classList.add('ssl-badge-live');
                    waitingBadgeText.textContent = getI18n('interruptedBadge', 'Signal Interrupted');
                } else if (mode === 'ended') {
                    waitingBadge.classList.add('ssl-badge-ended');
                    waitingBadgeText.textContent = getI18n('endedBadge', 'Broadcast Ended');
                } else {
                    waitingBadge.classList.add('ssl-badge-scheduled');
                    waitingBadgeText.textContent = getI18n('upcomingBadge', 'Broadcast Starting Soon');
                }
            }

            // Atualizar Mensagem Descritiva
            if (waitingMsgEl && msg) {
                waitingMsgEl.textContent = msg;
            }

            // Dica mantida sempre oculta para visual minimalista e limpo
            if (waitingHintEl) {
                waitingHintEl.style.display = 'none';
            }
            if (waitingActionsEl) {
                waitingActionsEl.style.display = (mode === 'ended') ? 'none' : 'flex';
            }
            if (reconnectTextEl) {
                if (mode === 'interrupted') {
                    reconnectTextEl.textContent = getI18n('reconnecting', 'Auto-reconnecting live stream...');
                } else {
                    reconnectTextEl.textContent = getI18n('waitingSignalNotice', 'Waiting for live signal...');
                }
            }

            if (liveEdgeBtn) {
                liveEdgeBtn.style.display = 'none';
            }
            if (videoContainer) {
                videoContainer.classList.add('has-waiting-overlay');
            }
            syncVideoPausedClass();
            syncUnmuteButton();
        }

        function hideWaitingOverlay() {
            if (waitingOverlay) {
                waitingOverlay.style.display = 'none';
            }
            if (videoContainer) {
                videoContainer.classList.remove('has-waiting-overlay');
            }
            syncVideoPausedClass();
            syncUnmuteButton();
        }

        /**
         * Tenta reproduzir vídeo preservando preferência prévia de áudio quando permitido pelo navegador
         */
        function playVideoSafely() {
            if (userRequestedAudio) {
                video.muted = false;
                video.defaultMuted = false;
                video.volume = 1.0;
            } else {
                video.muted = true;
                video.defaultMuted = true;
            }

            const playPromise = video.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function(err) {
                    if (userRequestedAudio && !video.muted) {
                        video.muted = true;
                        video.defaultMuted = true;
                        userRequestedAudio = false;
                        syncUnmuteButton();
                        video.play().catch(function() {});
                        return;
                    }
                    console.warn('[YetuStream] Autoplay aguardando interação do utilizador:', err);
                    syncUnmuteButton();
                });
            }
            syncUnmuteButton();
        }

        /**
         * Regista listeners permanentes no <video> apenas uma vez por instância
         */
        function attachVideoListenersOnce() {
            if (mediaListenersAttached) return;
            mediaListenersAttached = true;

            video.addEventListener('playing', function() {
                hasStartedPlaying = true;
                hideBuffering();
                hideWaitingOverlay();
                syncVideoPausedClass();
            });

            video.addEventListener('canplay', function() {
                hideBuffering();
            });

            video.addEventListener('waiting', showBuffering);
            video.addEventListener('stalled', showBuffering);

            video.addEventListener('pause', function() {
                hideBuffering();
                syncVideoPausedClass();
                if (isUserPaused()) {
                    showControls();
                }
            });

            video.addEventListener('play', function() {
                syncVideoPausedClass();
                if (videoContainer && videoContainer.classList.contains('ssl-controls-visible')) {
                    scheduleControlsHide();
                }
            });

            video.addEventListener('ended', function() {
                hideBuffering();
                syncVideoPausedClass();
                if (isPreliveMode && !preliveLoop) {
                    isPreliveMode = false;
                    syncPlayerStateClasses();
                    showWaitingOverlay(getI18n('waitingLiveSignal', 'Waiting for the live stream signal...'));
                }
            });

            video.addEventListener('error', function() {
                hideBuffering();
            });

            video.addEventListener('timeupdate', function() {
                if (video.currentTime > 0) {
                    hasStartedPlaying = true;
                    hideBuffering();
                    if (waitingOverlay && waitingOverlay.style.display !== 'none') {
                        hideWaitingOverlay();
                    }
                }
                if (liveEdgeBtn && hlsInstance && hlsInstance.liveSyncPosition && !isPreliveMode && currentStatus === 'live') {
                    const lag = hlsInstance.liveSyncPosition - video.currentTime;
                    liveEdgeBtn.style.display = (lag > 10) ? 'inline-flex' : 'none';
                }
            });

            video.addEventListener('volumechange', function() {
                if (!video.muted && video.volume > 0) {
                    userRequestedAudio = true;
                }
                syncUnmuteButton();
            });
        }

        function clearPrimaryWatchdog() {
            if (primaryWatchdogTimer) {
                clearTimeout(primaryWatchdogTimer);
                primaryWatchdogTimer = null;
            }
        }

        function clearEmbed() {
            if (embedContainer) {
                embedContainer.innerHTML = '';
                embedContainer.style.display = 'none';
            }
            video.style.display = 'block';
            wrapper.classList.remove('is-embed-active');
            if (videoContainer) {
                videoContainer.classList.remove('is-embed-active');
            }
            if (pipBtn && document.pictureInPictureEnabled) {
                pipBtn.style.display = '';
            }
        }

        function renderEmbed(embedUrl, type) {
            clearPrimaryWatchdog();
            clearTimeout(retryTimer);
            if (hlsInstance) {
                hlsInstance.destroy();
                hlsInstance = null;
            }
            video.pause();
            video.removeAttribute('src');
            video.load();
            video.style.display = 'none';

            if (!embedContainer || !embedUrl) {
                return;
            }

            const iframe = document.createElement('iframe');
            iframe.src = embedUrl;
            iframe.className = 'ssl-embed-iframe';
            iframe.setAttribute('allow', 'autoplay; encrypted-media; picture-in-picture; fullscreen; web-share');
            iframe.setAttribute('allowfullscreen', '');
            iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
            iframe.setAttribute('title', 'YetuStream Live Player');

            embedContainer.innerHTML = '';
            embedContainer.appendChild(iframe);
            embedContainer.style.display = 'block';

            wrapper.classList.add('is-embed-active');
            if (videoContainer) {
                videoContainer.classList.add('is-embed-active');
            }
            if (pipBtn) pipBtn.style.display = 'none';
            if (liveEdgeBtn) liveEdgeBtn.style.display = 'none';
            if (unmuteBtn) unmuteBtn.style.display = 'none';

            hideBuffering();
            hideWaitingOverlay();
        }

        function triggerImmediateFallback(reason) {
            if (hasUsedFallback || !fallbackUrl || isPreliveMode || currentStatus === 'ended') {
                return false;
            }
            hasUsedFallback = true;
            activeTier = 'fallback';
            clearPrimaryWatchdog();
            clearTimeout(retryTimer);
            wrapper.classList.add('is-using-fallback');
            console.warn('[YetuStream] Switching immediately to fallback stream (' + (reason || 'error') + '):', fallbackUrl);
            setupHls(fallbackUrl, fallbackType, true);
            return true;
        }

        /**
         * Inicialização do fluxo HLS, MP4 ou Embed externo (YouTube/Vimeo) com Fallback Imediato
         */
        function setupHls(targetUrl, targetType, isFallbackCall) {
            const playbackUrl = targetUrl || streamUrl;
            const resolvedType = targetType || (targetUrl === fallbackUrl ? fallbackType : streamType) || 'hls';

            clearPrimaryWatchdog();
            clearTimeout(retryTimer);

            if (!playbackUrl) {
                if (!isFallbackCall && fallbackUrl && !hasUsedFallback && (currentStatus === 'live' || playWhenScheduled)) {
                    triggerImmediateFallback('empty-primary');
                    return;
                }
                syncUnmuteButton();
                return;
            }

            activePlaybackUrl = playbackUrl;
            activeStreamType = resolvedType;
            if (!isFallbackCall && targetUrl !== fallbackUrl) {
                activeTier = 'primary';
            }

            isPreliveMode = false;
            syncPlayerStateClasses();

            if (liveEdgeBtn) {
                liveEdgeBtn.style.display = 'none';
            }

            if (isEmbedType(resolvedType)) {
                renderEmbed(playbackUrl, resolvedType);
                return;
            }

            clearEmbed();
            video.removeAttribute('loop');
            video.setAttribute('playsinline', '');
            video.setAttribute('webkit-playsinline', '');

            if (hlsInstance) {
                hlsInstance.destroy();
                hlsInstance = null;
            }

            const shouldArmFallbackWatchdog = (
                activeTier === 'primary' &&
                !!fallbackUrl &&
                !hasUsedFallback &&
                currentStatus !== 'ended' &&
                (currentStatus === 'live' || playWhenScheduled)
            );

            if (shouldArmFallbackWatchdog) {
                primaryWatchdogTimer = setTimeout(function() {
                    if (!hasStartedPlaying && activeTier === 'primary' && !isPreliveMode) {
                        triggerImmediateFallback('primary-timeout-' + fallbackTimeoutMs + 'ms');
                    }
                }, fallbackTimeoutMs);
            }

            const isDirectVideoFile = (resolvedType === 'mp4') || /\.(mp4|webm|ogg)(\?|#|$)/i.test(playbackUrl);
            if (isDirectVideoFile) {
                clearPrimaryWatchdog();
                if (waitingOverlay) waitingOverlay.style.display = 'none';
                stopClockTick();
                video.src = playbackUrl;
                playVideoSafely();
                return;
            }

            let consecutiveNetworkErrors = 0;

            if (window.Hls && window.Hls.isSupported()) {
                hlsInstance = new window.Hls({
                    lowLatencyMode: false,
                    backBufferLength: 30,
                    maxBufferLength: 30,
                    maxMaxBufferLength: 60,
                    maxBufferSize: 60 * 1000 * 1000,
                    liveSyncDurationCount: 4,         // 8 segundos de margem segura (absorve variações de rede)
                    liveMaxLatencyDurationCount: 8,   // tolerância suave de latência sem saltos bruscos
                    manifestLoadingTimeOut: 10000,
                    manifestLoadingMaxRetry: shouldArmFallbackWatchdog ? 1 : 8,
                    manifestLoadingRetryDelay: 1500,
                    levelLoadingTimeOut: 15000,
                    fragLoadingTimeOut: 20000,
                    fragLoadingMaxRetry: 6,
                    fragLoadingRetryDelay: 1000,
                    enableWorker: true,
                    xhrSetup: function(xhr) {
                        xhr.withCredentials = false;
                    }
                });

                hlsInstance.loadSource(playbackUrl);
                hlsInstance.attachMedia(video);

                hlsInstance.on(window.Hls.Events.MANIFEST_PARSED, function() {
                    consecutiveNetworkErrors = 0;
                    clearPrimaryWatchdog();
                    hideWaitingOverlay();
                    playVideoSafely();
                });

                hlsInstance.on(window.Hls.Events.FRAG_BUFFERED, function() {
                    consecutiveNetworkErrors = 0;
                    clearPrimaryWatchdog();
                    hideWaitingOverlay();
                });

                hlsInstance.on(window.Hls.Events.ERROR, function(event, data) {
                    if (data.fatal) {
                        switch (data.type) {
                            case window.Hls.ErrorTypes.NETWORK_ERROR:
                                consecutiveNetworkErrors++;
                                console.warn('[YetuStream] Erro de rede HLS #' + consecutiveNetworkErrors, data);

                                // Failover imediato quando a fonte primária falha (404 / CORS / Offline)
                                if (shouldArmFallbackWatchdog && !hasUsedFallback && (
                                    data.details === window.Hls.ErrorDetails.MANIFEST_LOAD_ERROR ||
                                    data.details === window.Hls.ErrorDetails.MANIFEST_LOAD_TIMEOUT ||
                                    data.details === window.Hls.ErrorDetails.MANIFEST_PARSING_ERROR ||
                                    consecutiveNetworkErrors >= 2
                                )) {
                                    if (triggerImmediateFallback(data.details || 'network-error')) {
                                        return;
                                    }
                                }

                                if (currentStatus !== 'ended') {
                                    showWaitingOverlay('interrupted');
                                }
                                if (!isRecovering) {
                                    isRecovering = true;
                                    clearTimeout(retryTimer);
                                    retryTimer = setTimeout(function() {
                                        isRecovering = false;
                                        if (hlsInstance && !isPreliveMode) {
                                            if (data.details === window.Hls.ErrorDetails.MANIFEST_LOAD_ERROR ||
                                                data.details === window.Hls.ErrorDetails.MANIFEST_LOAD_TIMEOUT ||
                                                data.details === window.Hls.ErrorDetails.MANIFEST_PARSING_ERROR) {
                                                hlsInstance.loadSource(activePlaybackUrl);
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
                                if (shouldArmFallbackWatchdog && !hasUsedFallback && triggerImmediateFallback('fatal-error')) {
                                    return;
                                }
                                if (currentStatus !== 'ended') {
                                    showWaitingOverlay('interrupted');
                                }
                                if (hlsInstance) {
                                    hlsInstance.destroy();
                                    hlsInstance = null;
                                }
                                clearTimeout(retryTimer);
                                retryTimer = setTimeout(function() {
                                    if (!isPreliveMode) {
                                        setupHls(activePlaybackUrl, activeStreamType, activeTier === 'fallback');
                                    }
                                }, 3000);
                                break;
                        }
                    }
                });
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                // Fallback nativo Safari / iOS
                if (!safariListenersAttached) {
                    safariListenersAttached = true;
                    video.addEventListener('loadedmetadata', function() {
                        if (isPreliveMode) return;
                        clearPrimaryWatchdog();
                        hideWaitingOverlay();
                        playVideoSafely();
                    });
                    video.addEventListener('error', function() {
                        if (isPreliveMode) return;
                        if (activeTier === 'primary' && fallbackUrl && !hasUsedFallback && (currentStatus === 'live' || playWhenScheduled)) {
                            if (triggerImmediateFallback('safari-error')) {
                                return;
                            }
                        }
                        if (currentStatus !== 'ended') {
                            showWaitingOverlay('interrupted');
                        }
                        clearTimeout(retryTimer);
                        retryTimer = setTimeout(function() {
                            if (isPreliveMode || (currentStatus === 'ended' && !vodUrl)) return;
                            video.src = setQueryParam(activePlaybackUrl, 't', Date.now());
                            video.load();
                        }, 5000);
                    });
                }

                video.src = playbackUrl;
                playVideoSafely();
            }
        }

        /**
         * Inicialização do Spot Promocional Pré-Live (WordPress Media Library)
         */
        function startPreliveSpot() {
            if (!preliveUrl || currentStatus === 'live' || currentStatus === 'ended') return;

            clearPrimaryWatchdog();
            clearEmbed();
            if (hlsInstance) {
                hlsInstance.destroy();
                hlsInstance = null;
            }
            clearTimeout(retryTimer);

            isPreliveMode = true;
            syncPlayerStateClasses();
            hideWaitingOverlay();
            if (liveEdgeBtn) liveEdgeBtn.style.display = 'none';

            video.setAttribute('playsinline', '');
            video.setAttribute('webkit-playsinline', '');
            if (preliveLoop) {
                video.setAttribute('loop', '');
            } else {
                video.removeAttribute('loop');
            }
            video.src = preliveUrl;
            playVideoSafely();
        }

        syncPlayerStateClasses();
        attachVideoListenersOnce();

        if (currentStatus === 'scheduled' && preliveUrl) {
            startPreliveSpot();
        } else if (currentStatus === 'ended' && vodUrl) {
            setupHls(vodUrl, 'hls', false);
        } else if (currentStatus === 'live' || (currentStatus === 'scheduled' && (playWhenScheduled || streamType === 'mediamtx'))) {
            setupHls(streamUrl, streamType, false);
        } else if (currentStatus !== 'ended') {
            showWaitingOverlay('scheduled');
        } else {
            syncUnmuteButton();
        }

        // Suporte para alternância programática de estados (ex.: Playground de testes)
        wrapper.addEventListener('ssl:set-mode', function(evt) {
            const detail = evt.detail || {};
            if (detail.status) {
                currentStatus = detail.status;
                wrapper.setAttribute('data-event-status', currentStatus);
            }
            if (badge) {
                const badgeText = badge.querySelector('.ssl-live-text');
                badge.classList.toggle('is-live', currentStatus === 'live');
                if (badgeText) {
                    badgeText.textContent = currentStatus === 'live' ? getI18n('live', 'LIVE') : (currentStatus === 'ended' ? getI18n('ended', 'ENDED') : getI18n('upcoming', 'UPCOMING'));
                }
            }
            if (detail.mode === 'prelive' && preliveUrl) {
                currentStatus = 'scheduled';
                wrapper.setAttribute('data-event-status', currentStatus);
                if (badge) {
                    badge.classList.remove('is-live');
                    const badgeText = badge.querySelector('.ssl-live-text');
                    if (badgeText) badgeText.textContent = getI18n('upcoming', 'UPCOMING');
                }
                startPreliveSpot();
            } else if (detail.mode === 'live') {
                currentStatus = 'live';
                wrapper.setAttribute('data-event-status', currentStatus);
                if (badge) {
                    badge.classList.add('is-live');
                    const badgeText = badge.querySelector('.ssl-live-text');
                    if (badgeText) badgeText.textContent = getI18n('live', 'LIVE');
                }
                setupHls(detail.url || streamUrl, detail.type || streamType, false);
            }
        });

        // 6. Controlo do Botão Flutuante de Áudio (Unmute)
        if (unmuteBtn) {
            unmuteBtn.addEventListener('click', function(e) {
                e.preventDefault();
                userRequestedAudio = true;
                video.muted = false;
                video.defaultMuted = false;
                video.volume = 1.0;
                if (video.paused) {
                    video.play().catch(function() {});
                }
                syncUnmuteButton();
            });
        }

        // 7. Controlo de Picture-in-Picture (PiP — Desktop)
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
            let isInitiallyHidden = scoreboardOverlay.classList.contains('is-hidden-default');
            try {
                const savedHidden = localStorage.getItem('ssl_board_hidden_' + eventId);
                if (savedHidden === '1') {
                    isInitiallyHidden = true;
                    scoreboardOverlay.classList.add('is-hidden-by-viewer');
                } else if (savedHidden === '0') {
                    isInitiallyHidden = false;
                    scoreboardOverlay.classList.remove('is-hidden-default');
                    scoreboardOverlay.classList.remove('is-hidden-by-viewer');
                }
            } catch (e) {}

            toggleBoardBtn.classList.toggle('is-active', !isInitiallyHidden);
            toggleBoardBtn.setAttribute('aria-pressed', isInitiallyHidden ? 'false' : 'true');

            toggleBoardBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const currentlyHidden = scoreboardOverlay.classList.contains('is-hidden-default') || scoreboardOverlay.classList.contains('is-hidden-by-viewer');
                const nextHidden = !currentlyHidden;
                scoreboardOverlay.classList.remove('is-hidden-default');
                scoreboardOverlay.classList.toggle('is-hidden-by-viewer', nextHidden);
                toggleBoardBtn.classList.toggle('is-active', !nextHidden);
                toggleBoardBtn.setAttribute('aria-pressed', nextHidden ? 'false' : 'true');
                try {
                    localStorage.setItem('ssl_board_hidden_' + eventId, nextHidden ? '1' : '0');
                } catch (err) {}
                showControls();
            });
        }

        // 9. Modo Cinema / Web-Fullscreen (Anti-Stripping de Overlays em iOS Safari e Android)
        function toggleTheatreMode() {
            const isTheatre = wrapper.classList.toggle('is-theatre-mode');
            document.body.classList.toggle('ssl-theatre-locked', isTheatre);
            if (theatreBtn) {
                theatreBtn.setAttribute('aria-pressed', isTheatre ? 'true' : 'false');
            }
            showControls();
        }

        if (theatreBtn) {
            theatreBtn.addEventListener('click', function(e) {
                e.preventDefault();
                toggleTheatreMode();
            });
        }

        // 9.1. Duplo-Toque (Mobile) e Duplo-Clique (Desktop) Alternam Modo Cinema
        if (videoContainer) {
            let lastTapTime = 0;
            let lastTapX = 0;
            let lastTapY = 0;

            videoContainer.addEventListener('touchend', function(e) {
                if (e.target && e.target.closest('button, a, .ssl-floating-controls, .ssl-hud-left, .ssl-sponsor-banner, .ssl-waiting-card, .ssl-paywall-card')) {
                    return;
                }
                const touch = (e.changedTouches && e.changedTouches[0]) ? e.changedTouches[0] : null;
                const now = Date.now();
                if (touch && (now - lastTapTime) < 320) {
                    const dx = Math.abs(touch.clientX - lastTapX);
                    const dy = Math.abs(touch.clientY - lastTapY);
                    if (dx < 35 && dy < 35) {
                        const rect = videoContainer.getBoundingClientRect();
                        if (rect.bottom - touch.clientY > 52) {
                            toggleTheatreMode();
                            lastTapTime = 0;
                            return;
                        }
                    }
                }
                if (touch) {
                    lastTapTime = now;
                    lastTapX = touch.clientX;
                    lastTapY = touch.clientY;
                }
            }, { passive: true });

            videoContainer.addEventListener('dblclick', function(e) {
                if (e.target && e.target.closest('button, a, .ssl-floating-controls, .ssl-hud-left, .ssl-sponsor-banner, .ssl-waiting-card, .ssl-paywall-card')) {
                    return;
                }
                const rect = videoContainer.getBoundingClientRect();
                if (rect.bottom - e.clientY <= 52) {
                    return;
                }
                e.preventDefault();
                toggleTheatreMode();
            });
        }

        // 9.2. Botão de Reconexão Manual do Ecrã de Espera
        if (retryBtn) {
            retryBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (retryBtn.disabled) return;
                retryBtn.disabled = true;
                const originalHtml = retryBtn.innerHTML;
                retryBtn.innerHTML = '<span class="ssl-spinner-ring" style="width:13px;height:13px;border-width:2px;display:inline-block;vertical-align:middle;margin-right:4px;"></span> <span>' + getI18n('checkingSignal', 'Checking signal...') + '</span>';
                if (reconnectTextEl) {
                    reconnectTextEl.textContent = getI18n('checkingSignal', 'Checking signal...');
                }
                hasUsedFallback = false;
                activeTier = 'primary';
                wrapper.classList.remove('is-using-fallback');
                setupHls(streamUrl, streamType, false);
                setTimeout(function() {
                    retryBtn.disabled = false;
                    retryBtn.innerHTML = originalHtml;
                    if (reconnectTextEl) {
                        reconnectTextEl.textContent = (currentStatus === 'live') ? getI18n('reconnecting', 'Auto-reconnecting live stream...') : getI18n('waitingSignalNotice', 'Waiting for live signal from venue...');
                    }
                }, 2500);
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
            let title = getI18n('goalToast', 'GOAL!');
            if (ev.type === 'yellow_card') {
                icon = '🟨';
                title = getI18n('yellowCardToast', 'YELLOW CARD');
            } else if (ev.type === 'red_card') {
                icon = '🟥';
                title = getI18n('redCardToast', 'RED CARD');
            } else if (ev.type === 'sub') {
                icon = '🔄';
                title = getI18n('subToast', 'SUBSTITUTION');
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
            // Gerar ou recuperar identificador anónimo do cliente para Heartbeat de Espectadores Reais
            let clientId = '';
            try {
                clientId = sessionStorage.getItem('ssl_client_id');
                if (!clientId) {
                    clientId = 'yc_' + Math.random().toString(36).substring(2, 10) + '_' + Date.now().toString(36);
                    sessionStorage.setItem('ssl_client_id', clientId);
                }
            } catch(e) {}

            setInterval(function() {
                const fetchHeaders = {};
                if (clientId) {
                    fetchHeaders['X-Yetu-Client-Id'] = clientId;
                }

                fetch(scoreUrl, { headers: fetchHeaders })
                    .then(function(res) {
                        if (!res.ok) throw new Error('Network response not ok');
                        return res.json();
                    })
                    .then(function(data) {
                        // 0. Notificar Tema e Widgets externos (elimina duplo polling)
                        try {
                            document.dispatchEvent(new CustomEvent('yetustream:score_update', {
                                detail: { eventId: String(eventId), data: data }
                            }));
                        } catch (err) {}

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
                                lastSeenEventId = data.latest_event.id;
                            } else if (data.latest_event.id !== lastSeenEventId) {
                                lastSeenEventId = data.latest_event.id;
                                triggerEventCelebration(data.latest_event, data.team_home, data.team_away);
                            }
                        }

                        // 4.1 Sincronizar Linha do Tempo em Tempo Real (Sem F5)
                        if (Array.isArray(data.events)) {
                            syncTimelineElements(eventId, data.events, data.team_home, data.team_away, data.sport_type);
                        }

                        // 5. Atualizar Contador de Espectadores ao Vivo
                        if (viewersBadge && viewersCountEl) {
                            const vCount = parseInt(data.viewers_count, 10) || 0;
                            if (vCount > 0 && currentStatus === 'live') {
                                viewersBadge.style.display = 'inline-flex';
                                const formatted = vCount.toLocaleString(document.documentElement.lang || undefined);
                                if (viewersCountEl.textContent !== formatted) {
                                    viewersCountEl.textContent = formatted;
                                    viewersBadge.classList.add('ssl-viewers-updated');
                                    setTimeout(function() {
                                        viewersBadge.classList.remove('ssl-viewers-updated');
                                    }, 400);
                                }
                            } else {
                                viewersBadge.style.display = 'none';
                            }
                        }

                        // 5.5 Sincronizar URLs dinâmicas (caso admin mude fonte externa ou fallback durante o jogo)
                        if (typeof data.stream_type !== 'undefined') {
                            streamType = data.stream_type || 'mediamtx';
                        }
                        if (typeof data.fallback_url !== 'undefined') {
                            fallbackType = data.fallback_type || 'hls';
                            fallbackUrl = data.fallback_url ? sanitizeMediaUrl(data.fallback_url, fallbackType) : '';
                        }
                        if (typeof data.fallback_timeout_ms !== 'undefined') {
                            fallbackTimeoutMs = parseInt(data.fallback_timeout_ms, 10) || fallbackTimeoutMs;
                        }
                        if (typeof data.play_when_scheduled !== 'undefined') {
                            playWhenScheduled = !!data.play_when_scheduled;
                        }
                        if (data.stream_url && data.event_status !== 'ended') {
                            const nextUrl = sanitizeMediaUrl(data.stream_url, streamType);
                            if (nextUrl && nextUrl !== streamUrl) {
                                streamUrl = nextUrl;
                                if (activeTier === 'primary' && !isPreliveMode && (data.event_status === 'live' || playWhenScheduled)) {
                                    hasUsedFallback = false;
                                    setupHls(streamUrl, streamType, false);
                                }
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
                                    if (badgeText) badgeText.textContent = getI18n('live', 'LIVE');
                                } else if (currentStatus === 'ended') {
                                    badge.classList.remove('is-live');
                                    if (badgeText) badgeText.textContent = getI18n('ended', 'ENDED');
                                } else {
                                    badge.classList.remove('is-live');
                                    if (badgeText) badgeText.textContent = getI18n('upcoming', 'UPCOMING');
                                }
                            }

                            if (currentStatus === 'live') {
                                if (isPreliveMode) {
                                    video.pause();
                                    setupHls(streamUrl, streamType, false);
                                } else if (oldStatus === 'scheduled') {
                                    setupHls(streamUrl, streamType, false);
                                } else {
                                    syncPlayerStateClasses();
                                }
                            } else if (currentStatus === 'ended') {
                                if (data.vod_url && (!vodUrl || vodUrl !== data.vod_url)) {
                                    vodUrl = data.vod_url;
                                    wrapper.setAttribute('data-vod-url', vodUrl);
                                }
                                stopClockTick();
                                clearPrimaryWatchdog();
                                clearEmbed();
                                if (viewersBadge) viewersBadge.style.display = 'none';
                                if (liveEdgeBtn) liveEdgeBtn.style.display = 'none';
                                isPreliveMode = false;
                                syncPlayerStateClasses();

                                if (vodUrl) {
                                    if (waitingOverlay) waitingOverlay.style.display = 'none';
                                    setupHls(vodUrl, 'hls', false);
                                } else {
                                    if (hlsInstance) {
                                        hlsInstance.destroy();
                                        hlsInstance = null;
                                    }
                                    video.pause();
                                    video.removeAttribute('src');
                                    video.load();
                                    showWaitingOverlay('ended');
                                }
                            } else if (currentStatus === 'scheduled') {
                                if (preliveUrl) {
                                    startPreliveSpot();
                                } else if (playWhenScheduled && streamUrl) {
                                    setupHls(streamUrl, streamType, false);
                                } else {
                                    syncPlayerStateClasses();
                                    showWaitingOverlay('scheduled');
                                }
                            }
                        }
                    })
                    .catch(function() {
                        // Silenciar erros de rede no polling
                    });
            }, 3500);
        }
    }

    /**
     * Dicionário Multi-Desportivo de Ícones e Rótulos para Acontecimentos
     */
    const SPORT_EVENT_LABELS = {
        goal: { emoji: '⚽', label: 'Goal' },
        yellow_card: { emoji: '🟨', label: 'Yellow Card' },
        red_card: { emoji: '🟥', label: 'Red Card' },
        sub: { emoji: '🔄', label: 'Substitution' },
        penalty_miss: { emoji: '❌', label: 'Penalty Missed' },
        var_decision: { emoji: '📺', label: 'VAR Decision' },
        foul_accumulated: { emoji: '🫸', label: 'Accumulated Foul' },
        penalty_6m: { emoji: '🥅', label: '6m/10m Penalty' },
        timeout: { emoji: '⏸️', label: 'Timeout' },
        '2pt': { emoji: '🏀', label: '2 Points' },
        '3pt': { emoji: '🎯', label: '3 Points' },
        free_throw: { emoji: '⭕', label: 'Free Throw (+1)' },
        foul: { emoji: '🤚', label: 'Personal Foul' },
        foul_tech: { emoji: '⚠️', label: 'Technical Foul' },
        block: { emoji: '🖐️', label: 'Block' },
        '7m_penalty': { emoji: '🥅', label: '7m Penalty Throw' },
        '7m_miss': { emoji: '❌', label: '7m Missed' },
        '2min_suspension': { emoji: '⏱️', label: '2-Minute Suspension' },
        blue_card: { emoji: '🟦', label: 'Blue Card (Report)' },
        point: { emoji: '🏐', label: 'Point' },
        ace: { emoji: '🎯', label: 'Service Ace' },
        attack_error: { emoji: '❌', label: 'Attack Error / Out' },
        set_won: { emoji: '🏆', label: 'Set Won' },
        challenge: { emoji: '📺', label: 'Video Challenge' },
        vod_ready: { emoji: '🎬', label: 'Replay HD Disponível' }
    };

    /**
     * Atualiza o DOM da Linha do Tempo (Shortcode [yetustream_timeline]) em Tempo Real
     */
    function syncTimelineElements(eventId, eventsList, teamHome, teamAway, sportType) {
        const timelineBoxes = document.querySelectorAll(
            '.ssl-timeline-box[data-event-id="' + eventId + '"], #ssl-timeline-box-' + eventId
        );
        if (!timelineBoxes || timelineBoxes.length === 0) return;

        const i18nEventLabels = (window.YetuStreamPlayerI18n && window.YetuStreamPlayerI18n.eventLabels) ? window.YetuStreamPlayerI18n.eventLabels : null;

        timelineBoxes.forEach(function(box) {
            const emptyEl = box.querySelector('.ssl-timeline-empty');
            let itemsEl = box.querySelector('.ssl-timeline-items');

            if (!itemsEl) {
                itemsEl = document.createElement('div');
                itemsEl.className = 'ssl-timeline-items';
                box.appendChild(itemsEl);
            }

            if (!eventsList || eventsList.length === 0) {
                if (emptyEl) emptyEl.style.display = 'block';
                itemsEl.style.display = 'none';
                itemsEl.innerHTML = '';
                return;
            }

            if (emptyEl) emptyEl.style.display = 'none';
            itemsEl.style.display = 'flex';

            // Guardar IDs existentes para animar com glow apenas novos acontecimentos
            const existingIds = new Set();
            itemsEl.querySelectorAll('.ssl-timeline-item').forEach(function(item) {
                const iId = item.getAttribute('data-event-id');
                if (iId) existingIds.add(iId);
            });

            // Ordenar em ordem cronológica decrescente (mais recente no topo)
            const reversed = eventsList.slice().reverse();
            let html = '';

            reversed.forEach(function(ev) {
                const isHome = (ev.team === 'home');
                const tName = isHome ? (teamHome || getI18n('home', 'Home')) : (teamAway || getI18n('away', 'Away'));
                const evType = ev.type || 'goal';
                const min = (typeof ev.minute !== 'undefined') ? ev.minute : '0';
                const player = ev.player ? String(ev.player).trim() : '';
                const extra = ev.extra_info ? String(ev.extra_info).trim() : '';

                const defaultCfg = SPORT_EVENT_LABELS[evType] || { emoji: '⚡', label: evType };
                const translatedLabel = (i18nEventLabels && i18nEventLabels[evType]) ? i18nEventLabels[evType] : defaultCfg.label;
                const evCfg = { emoji: defaultCfg.emoji, label: translatedLabel };
                const isNew = ev.id && existingIds.size > 0 && !existingIds.has(ev.id);
                const newClass = isNew ? ' ssl-timeline-item-new' : '';

                const cleanId     = escapeHtml(ev.id || '');
                const cleanMin    = escapeHtml(min);
                const cleanTeam   = escapeHtml(tName);
                const cleanPlayer = escapeHtml(player);
                const cleanExtra  = escapeHtml(extra);
                const cleanLabel  = escapeHtml(evCfg.label);

                html += '<div class="ssl-timeline-item ' + (isHome ? 'ssl-side-home' : 'ssl-side-away') + newClass + '" data-event-id="' + cleanId + '">';
                html += '<span class="ssl-timeline-minute">' + cleanMin + "\'</span>";
                html += '<span class="ssl-timeline-icon">' + evCfg.emoji + '</span>';
                html += '<div class="ssl-timeline-details">';
                html += '<strong class="ssl-timeline-team">' + cleanTeam + '</strong>';
                html += '<span class="ssl-timeline-desc">' + cleanLabel + (cleanPlayer ? ': ' + cleanPlayer : '') + (cleanExtra ? ' <small>(' + cleanExtra + ')</small>' : '') + '</span>';
                html += '</div></div>';
            });

            itemsEl.innerHTML = html;
        });
    }

    /**
     * Inicializa Linhas do Tempo Isoladas (quando a página não tem o player de vídeo ativo)
     */
    function initStandaloneTimeline(box) {
        const eventId = box.getAttribute('data-event-id');
        const scoreUrl = box.getAttribute('data-score-url');
        if (!eventId || !scoreUrl) return;

        // Se já existe um player ativo para este jogo, o player já conduz o polling principal
        const hasActivePlayer = document.querySelector('.ssl-player-wrapper[data-event-id="' + eventId + '"]');
        if (hasActivePlayer) return;

        setInterval(function() {
            fetch(scoreUrl)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data && Array.isArray(data.events)) {
                        syncTimelineElements(eventId, data.events, data.team_home, data.team_away, data.sport_type);
                    }
                })
                .catch(function() {});
        }, 3500);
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
            initYetuStreamPlayer(wrapper);
        });

        const scoreboards = document.querySelectorAll('.ssl-standalone-scoreboard');
        scoreboards.forEach(function(board) {
            initStandaloneScoreboard(board);
        });

        const timelineBoxes = document.querySelectorAll('.ssl-timeline-box');
        timelineBoxes.forEach(function(box) {
            initStandaloneTimeline(box);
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

        const activeWrapper = document.querySelector('.ssl-player-wrapper.is-theatre-mode')
            || document.querySelector('.ssl-player-wrapper:has(.ssl-video-container.ssl-controls-visible)')
            || document.querySelector('.ssl-player-wrapper:focus-within')
            || document.querySelector('.ssl-player-wrapper');
        if (!activeWrapper) return;
        const evId = activeWrapper.getAttribute('data-event-id');
        const vid = document.getElementById('ssl-video-' + evId);
        if (!vid) return;

        function wakeControls() {
            activeWrapper.dispatchEvent(new CustomEvent('ssl:user-activity'));
        }

        if (e.code === 'Space' || e.code === 'KeyK') {
            e.preventDefault();
            if (vid.paused) vid.play().catch(function() {});
            else vid.pause();
        } else if (e.code === 'KeyM') {
            e.preventDefault();
            vid.muted = !vid.muted;
            if (!vid.muted && vid.volume === 0) {
                vid.volume = 1.0;
            }
        } else if (e.code === 'KeyS' || e.code === 'KeyC') {
            e.preventDefault();
            const tbtn = document.getElementById('ssl-toggle-board-' + evId);
            if (tbtn) {
                tbtn.click();
            } else {
                const sc = document.getElementById('ssl-scoreboard-' + evId);
                if (sc) {
                    const isHidden = sc.classList.contains('is-hidden-default') || sc.classList.contains('is-hidden-by-viewer');
                    sc.classList.remove('is-hidden-default');
                    sc.classList.toggle('is-hidden-by-viewer', !isHidden);
                    try { localStorage.setItem('ssl_board_hidden_' + evId, !isHidden ? '1' : '0'); } catch (err) {}
                }
            }
        } else if (e.code === 'KeyT') {
            e.preventDefault();
            const isT = activeWrapper.classList.toggle('is-theatre-mode');
            document.body.classList.toggle('ssl-theatre-locked', isT);
            const tbtn = document.getElementById('ssl-theatre-' + evId);
            if (tbtn) {
                tbtn.setAttribute('aria-pressed', isT ? 'true' : 'false');
            }
        } else if (e.code === 'Escape' && activeWrapper.classList.contains('is-theatre-mode')) {
            e.preventDefault();
            activeWrapper.classList.remove('is-theatre-mode');
            document.body.classList.remove('ssl-theatre-locked');
            const tbtn = document.getElementById('ssl-theatre-' + evId);
            if (tbtn) {
                tbtn.setAttribute('aria-pressed', 'false');
            }
        } else if (e.code === 'KeyP') {
            e.preventDefault();
            if (document.pictureInPictureElement) {
                document.exitPictureInPicture().catch(function() {});
            } else if (document.pictureInPictureEnabled) {
                vid.requestPictureInPicture().catch(function() {});
            }
        }

        if (['Space', 'KeyK', 'KeyM', 'KeyS', 'KeyC', 'KeyT', 'Escape', 'KeyP'].indexOf(e.code) !== -1) {
            wakeControls();
        }
    });
})();
