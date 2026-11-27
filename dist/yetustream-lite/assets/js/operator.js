/**
 * YetuStream — Consola do Operador de Partida ao Vivo (JS Controller)
 * Suporte Multi-Desporto: Futebol, Futsal, Basquetebol, Andebol, Voleibol
 * Sets, Cronómetro, Validação, Áudio Sintetizado e Undo Rápido
 *
 * @package YetuStream
 */
(function() {
    'use strict';

    function getI18n(key, fallback) {
        if (window.sslOperatorI18n && typeof window.sslOperatorI18n[key] !== 'undefined') {
            return window.sslOperatorI18n[key];
        }
        return fallback;
    }

    function escapeHtml(str) {
        if (!str && str !== 0) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const app = document.getElementById('ssl-operator-app');
        if (!app) return;

        const eventId = app.getAttribute('data-event-id');
        let token = app.getAttribute('data-token');
        const restNonce = app.getAttribute('data-nonce') || '';
        const restUrl = app.getAttribute('data-rest-url');
        const teamHome = app.getAttribute('data-team-home') || getI18n('homeTeam', 'Home Team');
        const teamAway = app.getAttribute('data-team-away') || getI18n('awayTeam', 'Away Team');

        // Configuração de Modalidade Desportiva
        const sportConfig = window.sslSportConfig || {};
        const sportType = app.getAttribute('data-sport-type') || sportConfig.sport_type || 'football';
        const sportEmoji = app.getAttribute('data-sport-emoji') || sportConfig.emoji || '⚽';
        const scoreLabel = app.getAttribute('data-score-label') || sportConfig.score_label || getI18n('goalLabel', 'GOAL');
        const hasSets = app.getAttribute('data-has-sets') === '1';
        const hasStoppage = app.getAttribute('data-has-stoppage') === '1';

        let setsScore = { home: 0, away: 0, current_set: 1, history: [] };
        try {
            const rawSets = app.getAttribute('data-sets-score');
            if (rawSets) setsScore = JSON.parse(rawSets);
        } catch(e) {}

        let clockStatus = app.getAttribute('data-clock-status') || 'stopped';
        let currentMin = parseInt(app.getAttribute('data-clock-minute'), 10) || 0;
        let currentSec = parseInt(app.getAttribute('data-clock-seconds'), 10) || 0;
        let stoppageMin = parseInt(app.getAttribute('data-clock-stoppage'), 10) || 0;
        let startedAt = parseInt(app.getAttribute('data-clock-started'), 10) || 0;

        let clockInterval = null;
        let soundEnabled = true;
        let lastScoreAction = null;
        let toastTimeout = null;

        // Elementos DOM Principais
        const clockMinEl = document.getElementById('op-clock-min');
        const clockSecEl = document.getElementById('op-clock-sec');
        const stoppageBadge = document.getElementById('op-stoppage-badge');
        const stoppageNum = document.getElementById('op-stoppage-num');
        const startBtn = document.getElementById('op-clock-start-btn');
        const resetBtn = document.getElementById('op-clock-reset-btn');
        const scoreHomeEl = document.getElementById('op-score-home');
        const scoreAwayEl = document.getElementById('op-score-away');
        const periodDisplay = document.getElementById('op-period-display');
        const statusBadge = document.getElementById('op-header-status-badge');
        const connStatus = document.getElementById('op-connection-status');
        const soundBtn = document.getElementById('op-sound-toggle-btn');
        const regenTokenBtn = document.getElementById('op-regen-token-btn');
        const copyShareBtn = document.getElementById('op-copy-share-btn');

        // Toast
        const toast = document.getElementById('op-toast-msg');
        const toastText = document.getElementById('op-toast-text');
        const toastUndoBtn = document.getElementById('op-toast-undo-btn');

        // Timeline
        const timeline = document.getElementById('op-events-timeline');
        const noEventsMsg = document.getElementById('op-no-events-msg');

        // Modal de Acontecimentos / Eventos
        const modal = document.getElementById('op-event-modal');
        const openModalBtn = document.getElementById('op-open-event-modal-btn');
        const closeModalBtn = document.getElementById('op-modal-close-btn');
        const saveModalBtn = document.getElementById('op-modal-save-btn');
        const modalMinute = document.getElementById('modal_ev_minute');

        // Modal de Sets (Voleibol)
        const setModal = document.getElementById('op-set-modal');
        const finishSetBtn = document.getElementById('op-finish-set-btn');
        const setModalCloseBtn = document.getElementById('op-set-modal-close-btn');
        const setModalConfirmBtn = document.getElementById('op-set-modal-confirm-btn');
        const modalSetScoreHome = document.getElementById('modal_set_score_home');
        const modalSetScoreAway = document.getElementById('modal_set_score_away');
        const modalSetWinner = document.getElementById('modal_set_winner');

        // Sets DOM
        const opSetsHome = document.getElementById('op-sets-home');
        const opSetsAway = document.getElementById('op-sets-away');
        const opCurrentSetBadge = document.getElementById('op-current-set-badge');
        const opSetsHistory = document.getElementById('op-sets-history');

        // Audiência ao Vivo (Live Viewers)
        const opViewersTag = document.getElementById('op-viewers-tag');
        const opViewersCount = document.getElementById('op-viewers-count');
        const scoreUrl = (restUrl ? (restUrl.replace(/\/operator\/?$/, '') + '/score/' + eventId) : '');

        // Mobile Thumb Dock DOM
        const dockHomeBtn = document.getElementById('op-dock-home-btn');
        const dockAwayBtn = document.getElementById('op-dock-away-btn');
        const dockClockBtn = document.getElementById('op-dock-clock-btn');
        const dockEventBtn = document.getElementById('op-dock-event-btn');
        const dockScoreHome = document.getElementById('op-dock-score-home');
        const dockScoreAway = document.getElementById('op-dock-score-away');
        const dockClockTime = document.getElementById('op-dock-clock-time');
        const dockClockIcon = document.getElementById('op-dock-clock-icon');

        function syncDockScore() {
            if (dockScoreHome && scoreHomeEl) dockScoreHome.textContent = scoreHomeEl.textContent;
            if (dockScoreAway && scoreAwayEl) dockScoreAway.textContent = scoreAwayEl.textContent;
        }

        // Feedback Tátil (Vibração no Telemóvel)
        function vibrate(ms) {
            if (navigator.vibrate) {
                try { navigator.vibrate(ms || 40); } catch (e) {}
            }
        }

        // Sintetizador de Áudio (Web Audio API sem ficheiros externos)
        function playSound(type) {
            if (!soundEnabled) return;
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);

                if (type === 'score') {
                    // Tom de golo/ponto alegre ascendente (Dó5 -> Mi5)
                    osc.frequency.setValueAtTime(523.25, now);
                    osc.frequency.setValueAtTime(659.25, now + 0.08);
                    gain.gain.setValueAtTime(0.25, now);
                    gain.gain.exponentialRampToValueAtTime(0.01, now + 0.28);
                    osc.start(now);
                    osc.stop(now + 0.28);
                } else if (type === 'period') {
                    // Sinal de transição de período (La4 -> La5)
                    osc.frequency.setValueAtTime(440, now);
                    osc.frequency.setValueAtTime(880, now + 0.1);
                    gain.gain.setValueAtTime(0.2, now);
                    gain.gain.exponentialRampToValueAtTime(0.01, now + 0.32);
                    osc.start(now);
                    osc.stop(now + 0.32);
                } else if (type === 'undo') {
                    // Tom de anulação / reversão
                    osc.frequency.setValueAtTime(261.63, now);
                    gain.gain.setValueAtTime(0.2, now);
                    gain.gain.exponentialRampToValueAtTime(0.01, now + 0.18);
                    osc.start(now);
                    osc.stop(now + 0.18);
                } else {
                    // Evento padrão / apito
                    osc.frequency.setValueAtTime(392, now);
                    gain.gain.setValueAtTime(0.18, now);
                    gain.gain.exponentialRampToValueAtTime(0.01, now + 0.2);
                    osc.start(now);
                    osc.stop(now + 0.2);
                }
            } catch(e) {}
        }

        // Alternar Áudio
        if (soundBtn) {
            soundBtn.addEventListener('click', function() {
                vibrate(30);
                soundEnabled = !soundEnabled;
                soundBtn.textContent = soundEnabled ? '🔊 ' + getI18n('soundOn', 'Sound: ON') : '🔇 ' + getI18n('soundOff', 'Sound: OFF');
                showToast(soundEnabled ? getI18n('soundEnabledToast', '🔊 Sound effects enabled') : getI18n('soundDisabledToast', '🔇 Sound effects disabled'));
            });
        }

        // Exibir Notificação Toast com Suporte a Undo
        function showToast(msg, undoFn) {
            if (!toast) return;
            if (toastTimeout) clearTimeout(toastTimeout);

            if (toastText) {
                toastText.textContent = msg;
            } else {
                toast.textContent = msg;
            }

            if (toastUndoBtn) {
                if (typeof undoFn === 'function') {
                    toastUndoBtn.style.display = 'inline-block';
                    toastUndoBtn.onclick = function() {
                        vibrate(40);
                        playSound('undo');
                        undoFn();
                        toast.style.display = 'none';
                    };
                } else {
                    toastUndoBtn.style.display = 'none';
                    toastUndoBtn.onclick = null;
                }
            }

            toast.style.display = 'flex';
            toastTimeout = setTimeout(function() {
                toast.style.display = 'none';
            }, 4500);
        }

        // Formatar Dígitos com Zero à Esquerda
        function pad2(num) {
            return String(num).padStart(2, '0');
        }

        // Atualizar Dígitos do Cronómetro no DOM
        function renderClockUI() {
            if (clockMinEl) clockMinEl.textContent = pad2(currentMin);
            if (clockSecEl) clockSecEl.textContent = pad2(currentSec);
            if (dockClockTime) dockClockTime.textContent = pad2(currentMin) + ':' + pad2(currentSec);

            if (stoppageBadge) {
                if (stoppageMin > 0) {
                    if (stoppageNum) stoppageNum.textContent = stoppageMin;
                    stoppageBadge.style.display = 'inline-block';
                } else {
                    stoppageBadge.style.display = 'none';
                }
            }
        }

        // Avançar o tempo local a cada segundo
        function tickClock() {
            currentSec++;
            if (currentSec >= 60) {
                currentSec = 0;
                currentMin++;
            }
            renderClockUI();
        }

        function startLocalTimer() {
            if (clockInterval) clearInterval(clockInterval);
            clockInterval = setInterval(tickClock, 1000);
            if (startBtn) {
                startBtn.textContent = getI18n('pauseTimer', '⏸️ PAUSE TIMER');
                startBtn.classList.add('is-running');
            }
            if (dockClockBtn) {
                dockClockBtn.classList.add('is-running');
                if (dockClockIcon) dockClockIcon.textContent = '⏸️';
            }
            clockStatus = 'running';
        }

        function pauseLocalTimer() {
            if (clockInterval) clearInterval(clockInterval);
            clockInterval = null;
            if (startBtn) {
                startBtn.textContent = getI18n('startTimer', '▶️ START TIMER');
                startBtn.classList.remove('is-running');
            }
            if (dockClockBtn) {
                dockClockBtn.classList.remove('is-running');
                if (dockClockIcon) dockClockIcon.textContent = '▶️';
            }
            clockStatus = 'paused';
        }

        if (clockStatus === 'running') {
            startLocalTimer();
        }

        // ----------------------------------------------------------------------
        // Chamadas REST API Seguras com Token e Gestão de Conexão
        // ----------------------------------------------------------------------
        function apiRequest(endpoint, payload) {
            const url = restUrl.replace(/\/?$/, '') + endpoint;
            const headers = {
                'Content-Type': 'application/json'
            };
            if (token) {
                headers['X-SSL-Operator-Token'] = token;
            }
            if (restNonce) {
                headers['X-WP-Nonce'] = restNonce;
            }

            return fetch(url, {
                method: 'POST',
                headers: headers,
                body: JSON.stringify(payload)
            }).then(function(res) {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                if (connStatus) {
                    connStatus.className = 'ssl-op-conn-dot connected';
                    connStatus.title = getI18n('activeConnection', 'Connected to server');
                }
                return res.json();
            }).catch(function(err) {
                if (connStatus) {
                    connStatus.className = 'ssl-op-conn-dot disconnected';
                    connStatus.title = getI18n('noConnection', 'Server connection lost') + ' (' + err.message + ')';
                }
                showToast(getI18n('networkError', '⚠️ Network synchronization error'));
                throw err;
            });
        }

        // ----------------------------------------------------------------------
        // 1. Cronómetro
        // ----------------------------------------------------------------------
        if (startBtn) {
            startBtn.addEventListener('click', function() {
                vibrate(50);
                const nextAction = (clockStatus === 'running') ? 'pause' : 'start';

                if (nextAction === 'start') {
                    startLocalTimer();
                    playSound('period');
                } else {
                    pauseLocalTimer();
                    playSound('undo');
                }

                apiRequest('/operator/clock/' + eventId, {
                    action: nextAction,
                    minute: currentMin,
                    seconds: currentSec
                }).then(function() {
                    showToast(nextAction === 'start' ? getI18n('timerRunning', '▶️ Timer running') : getI18n('timerPaused', '⏸️ Timer paused'));
                });
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                if (!confirm(getI18n('confirmResetTimer', 'Are you sure you want to reset the timer to 00:00?'))) return;
                vibrate(60);
                playSound('undo');
                pauseLocalTimer();
                currentMin = 0;
                currentSec = 0;
                stoppageMin = 0;
                renderClockUI();

                apiRequest('/operator/clock/' + eventId, {
                    action: 'reset',
                    minute: 0,
                    seconds: 0,
                    stoppage: 0
                }).then(function() {
                    showToast(getI18n('timerResetToast', '🔄 Timer reset to 00:00'));
                });
            });
        }

        // Atalhos de Período
        document.querySelectorAll('.ssl-btn-period').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const period = this.getAttribute('data-period');
                const setMin = this.getAttribute('data-set-min');
                const autoStart = this.getAttribute('data-auto-start') === '1';
                const isEndedPeriod = (this.getAttribute('data-is-ended') === '1' || period === 'Ended' || period === 'Terminado' || period === getI18n('endedPeriod', 'Ended'));

                // Confirmação segura para encerramento de partida
                if (isEndedPeriod) {
                    if (!confirm(getI18n('confirmEndMatch', 'Mark this match as ENDED? The status will switch to ended.'))) {
                        return;
                    }
                }

                vibrate(40);
                playSound('period');

                document.querySelectorAll('.ssl-btn-period').forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');

                if (periodDisplay) periodDisplay.textContent = period;

                if (setMin !== null && setMin !== '') {
                    currentMin = parseInt(setMin, 10);
                    currentSec = 0;
                    renderClockUI();
                }

                if (isEndedPeriod) {
                    pauseLocalTimer();
                    if (statusBadge) {
                        statusBadge.textContent = getI18n('endedBadge', 'ENDED');
                        statusBadge.classList.remove('is-live');
                    }
                } else if (autoStart) {
                    startLocalTimer();
                } else {
                    pauseLocalTimer();
                }

                apiRequest('/operator/clock/' + eventId, {
                    action: autoStart ? 'start' : 'pause',
                    period: period,
                    minute: currentMin,
                    seconds: currentSec
                }).then(function() {
                    showToast(sportEmoji + ' ' + getI18n('periodChangedToast', 'Period changed to:') + ' ' + period);
                });
            });
        });

        // Botões de Compensação (Futebol / Futsal)
        document.querySelectorAll('.ssl-btn-stop').forEach(function(btn) {
            btn.addEventListener('click', function() {
                vibrate(30);
                const val = parseInt(this.getAttribute('data-stoppage'), 10) || 0;
                stoppageMin = val;

                document.querySelectorAll('.ssl-btn-stop').forEach(function(b) { b.classList.remove('active'); });
                if (val > 0) this.classList.add('active');

                renderClockUI();

                apiRequest('/operator/clock/' + eventId, {
                    action: 'set_stoppage',
                    stoppage: val
                }).then(function() {
                    showToast(val > 0 ? ('⏱️ +' + val + ' ' + getI18n('stoppageAddedToast', 'min stoppage time')) : getI18n('stoppageRemovedToast', 'Stoppage time cleared'));
                });
            });
        });

        // ----------------------------------------------------------------------
        // 2. Placar Tátil com Suporte Multi-Pontos (+1, +2, +3) e Undo
        // ----------------------------------------------------------------------
        document.querySelectorAll('[data-action="add_score"], [data-action="minus_score"]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                const team = this.getAttribute('data-team');
                const action = this.getAttribute('data-action');
                const isAdd = (action === 'add_score');
                const points = parseInt(this.getAttribute('data-points'), 10) || 1;

                const targetEl = (team === 'home') ? scoreHomeEl : scoreAwayEl;
                const oldVal = parseInt(targetEl.textContent, 10) || 0;
                let newVal = oldVal;

                if (isAdd) {
                    newVal = oldVal + points;
                    vibrate(70);
                    playSound('score');
                } else {
                    newVal = Math.max(0, oldVal - 1);
                    vibrate(35);
                    playSound('undo');
                }

                targetEl.textContent = newVal;
                syncDockScore();

                // Animação visual de pulso
                targetEl.style.transform = 'scale(1.22)';
                targetEl.style.color = isAdd ? '#4ade80' : '#f87171';
                setTimeout(function() {
                    targetEl.style.transform = 'scale(1)';
                    targetEl.style.color = '#ffffff';
                }, 350);

                const teamName = (team === 'home') ? teamHome : teamAway;
                const payload = {};
                if (team === 'home') {
                    payload.score_home = newVal;
                } else {
                    payload.score_away = newVal;
                }

                // Guardar ação para Undo rápido
                lastScoreAction = {
                    team: team,
                    revertScore: oldVal,
                    teamName: teamName
                };

                apiRequest('/score/' + eventId, payload).then(function() {
                    const sign = isAdd ? '+' + points : '-1';
                    const msg = sportEmoji + ' ' + sign + ' ' + scoreLabel + '! (' + teamName + ' -> ' + newVal + ')';

                    showToast(msg, function() {
                        // Callback de Undo
                        targetEl.textContent = oldVal;
                        syncDockScore();
                        const revertPayload = {};
                        if (team === 'home') {
                            revertPayload.score_home = oldVal;
                        } else {
                            revertPayload.score_away = oldVal;
                        }
                        apiRequest('/score/' + eventId, revertPayload).then(function() {
                            showToast('↩️ ' + getI18n('scoreRevertedToast', 'Score reverted to') + ' ' + oldVal + ' (' + teamName + ')');
                        });
                    });
                });
            });
        });

        // ----------------------------------------------------------------------
        // 3. Gestão de Sets (Voleibol)
        // ----------------------------------------------------------------------
        let lastModalTrigger = null;

        function openOpModal(modalEl, triggerEl) {
            if (!modalEl) return;
            lastModalTrigger = triggerEl || document.activeElement;
            modalEl.style.display = 'flex';
            const firstFocusable = modalEl.querySelector('input, select, button, [tabindex]:not([tabindex="-1"])');
            if (firstFocusable) firstFocusable.focus();
        }

        function closeOpModal(modalEl) {
            if (!modalEl) return;
            modalEl.style.display = 'none';
            if (lastModalTrigger && typeof lastModalTrigger.focus === 'function') {
                lastModalTrigger.focus();
            }
            lastModalTrigger = null;
        }

        if (finishSetBtn && setModal) {
            finishSetBtn.addEventListener('click', function() {
                vibrate(40);
                const curH = parseInt(scoreHomeEl.textContent, 10) || 0;
                const curA = parseInt(scoreAwayEl.textContent, 10) || 0;
                if (modalSetScoreHome) modalSetScoreHome.value = curH;
                if (modalSetScoreAway) modalSetScoreAway.value = curA;
                if (modalSetWinner) {
                    modalSetWinner.value = (curH >= curA) ? 'home' : 'away';
                }
                openOpModal(setModal, this);
            });
        }

        if (setModalCloseBtn && setModal) {
            setModalCloseBtn.addEventListener('click', function() {
                closeOpModal(setModal);
            });
        }

        if (setModalConfirmBtn) {
            setModalConfirmBtn.addEventListener('click', function() {
                vibrate(60);
                const winner = modalSetWinner ? modalSetWinner.value : 'home';
                const sH = modalSetScoreHome ? parseInt(modalSetScoreHome.value, 10) : 0;
                const sA = modalSetScoreAway ? parseInt(modalSetScoreAway.value, 10) : 0;

                const payload = {
                    action: 'finish_set',
                    winner: winner,
                    score_home: sH,
                    score_away: sA
                };

                apiRequest('/operator/set/' + eventId, payload).then(function(res) {
                    if (setModal) closeOpModal(setModal);
                    playSound('period');

                    // Atualizar placar de sets
                    if (res.sets_score) {
                        setsScore = res.sets_score;
                        if (opSetsHome) opSetsHome.textContent = setsScore.home || 0;
                        if (opSetsAway) opSetsAway.textContent = setsScore.away || 0;
                        if (opCurrentSetBadge) {
                            opCurrentSetBadge.textContent = getI18n('setLabel', 'Set') + ' ' + (setsScore.current_set || 1) + ' ' + getI18n('inProgressLabel', 'in progress');
                        }
                        if (opSetsHistory && Array.isArray(setsScore.history)) {
                            opSetsHistory.innerHTML = '';
                            setsScore.history.forEach(function(h) {
                                const chip = document.createElement('span');
                                chip.className = 'ssl-set-chip';
                                chip.textContent = getI18n('setLabel', 'Set') + ' ' + (h.set || '') + ': ' + (h.home || 0) + '-' + (h.away || 0);
                                opSetsHistory.appendChild(chip);
                            });
                        }
                    }

                    // Resetar pontos do jogo no ecrã para 00
                    if (scoreHomeEl) scoreHomeEl.textContent = '0';
                    if (scoreAwayEl) scoreAwayEl.textContent = '0';

                    showToast(getI18n('setArchivedSuccess', '🏆 Set saved.'));

                    if (res.match_ended) {
                        if (statusBadge) {
                            statusBadge.textContent = getI18n('endedBadge', 'ENDED');
                            statusBadge.classList.remove('is-live');
                        }
                        if (periodDisplay) periodDisplay.textContent = getI18n('endedPeriod', 'Ended');
                        showToast(getI18n('matchWonBySets', '🏆 Match concluded by sets won.'));
                    }
                }).catch(function() {
                    showToast(getI18n('setArchiveError', '⚠️ Error archiving set'));
                });
            });
        }

        // ----------------------------------------------------------------------
        // 4. Modal de Eventos da Partida Dinâmico
        // ----------------------------------------------------------------------
        if (openModalBtn) {
            openModalBtn.addEventListener('click', function() {
                vibrate(30);
                if (modalMinute) modalMinute.value = currentMin;
                openOpModal(modal, this);
            });
        }

        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', function() {
                closeOpModal(modal);
            });
        }

        [modal, setModal].forEach(function(m) {
            if (!m) return;
            const bd = m.querySelector('.ssl-op-modal-backdrop');
            if (bd) bd.addEventListener('click', function() { closeOpModal(m); });
        });

        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Escape') return;
            if (modal && modal.style.display === 'flex') closeOpModal(modal);
            if (setModal && setModal.style.display === 'flex') closeOpModal(setModal);
        });

        if (saveModalBtn) {
            saveModalBtn.addEventListener('click', function() {
                vibrate(50);
                const evTypeRadio = document.querySelector('input[name="modal_ev_type"]:checked');
                const evType = evTypeRadio ? evTypeRadio.value : 'goal';
                const evTeam = document.getElementById('modal_ev_team').value;
                const evMinute = parseInt(document.getElementById('modal_ev_minute').value, 10) || currentMin;
                const evPlayer = document.getElementById('modal_ev_player').value.trim() || getI18n('playerFallback', 'Player');
                const evExtra = document.getElementById('modal_ev_extra').value.trim();

                const payload = {
                    action: 'add_event',
                    type: evType,
                    team: evTeam,
                    minute: evMinute,
                    player: evPlayer,
                    extra_info: evExtra
                };

                apiRequest('/operator/event/' + eventId, payload).then(function(res) {
                    if (modal) closeOpModal(modal);
                    playSound('score');
                    showToast(getI18n('eventRecordedToast', '✅ Event saved.'));

                    document.getElementById('modal_ev_player').value = '';
                    document.getElementById('modal_ev_extra').value = '';

                    if (res.event) {
                        appendEventToTimeline(res.event);
                    }
                }).catch(function(err) {
                    showToast(getI18n('eventRecordError', '⚠️ Could not save event.'));
                });
            });
        }

        function appendEventToTimeline(ev) {
            if (noEventsMsg) noEventsMsg.style.display = 'none';
            const item = document.createElement('div');
            item.className = 'ssl-timeline-item';
            item.setAttribute('data-event-id', ev.id);

            const eventTypes = (sportConfig && sportConfig.event_types) ? sportConfig.event_types : {};
            const typeInfo = eventTypes[ev.type] || { emoji: '⚡', label: ev.type };

            const teamLabel = (ev.team === 'home') ? teamHome : teamAway;

            item.innerHTML =
                '<span class="ssl-ev-min">' + escapeHtml(ev.minute) + "'</span>" +
                '<span class="ssl-ev-badge ssl-ev-' + escapeHtml(ev.type) + '">' + escapeHtml(typeInfo.emoji) + ' ' + escapeHtml(typeInfo.label) + '</span>' +
                '<span class="ssl-ev-text"><strong>' + escapeHtml(teamLabel) + ':</strong> ' + escapeHtml(ev.player) + (ev.extra_info ? ' <small>(' + escapeHtml(ev.extra_info) + ')</small>' : '') + '</span>' +
                '<button type="button" class="ssl-ev-delete-btn" data-id="' + escapeHtml(ev.id) + '" title="' + escapeHtml(getI18n('removeBtn', 'Remove')) + '">✕</button>';

            timeline.insertBefore(item, timeline.firstChild);
            attachDeleteHandler(item.querySelector('.ssl-ev-delete-btn'));
        }

        function attachDeleteHandler(btn) {
            if (!btn) return;
            btn.addEventListener('click', function() {
                if (!confirm(getI18n('confirmRemoveEvent', 'Are you sure you want to remove this event?'))) return;
                vibrate(30);
                playSound('undo');
                const id = this.getAttribute('data-id');
                const parent = this.closest('.ssl-timeline-item');

                apiRequest('/operator/event/' + eventId, {
                    action: 'delete_event',
                    event_id: id
                }).then(function() {
                    if (parent) parent.remove();
                    showToast(getI18n('eventRemovedToast', 'Event removed'));
                });
            });
        }

        document.querySelectorAll('.ssl-ev-delete-btn').forEach(attachDeleteHandler);

        // ----------------------------------------------------------------------
        // 5. Regenerar Token do Operador
        // ----------------------------------------------------------------------
        if (regenTokenBtn) {
            regenTokenBtn.addEventListener('click', function() {
                if (!confirm(getI18n('confirmRegenToken', "Do you really want to generate a new Secret Token for this match?\n\nThe previous link will stop working immediately for security reasons."))) {
                    return;
                }
                vibrate(50);
                apiRequest('/operator/regen-token/' + eventId, {}).then(function(res) {
                    if (res.token) {
                        token = res.token;
                        if (copyShareBtn && res.public_url) {
                            copyShareBtn.setAttribute('data-url', res.public_url);
                        }
                        if (window.history && window.history.replaceState) {
                            const newUrl = new URL(window.location.href);
                            newUrl.searchParams.set('token', res.token);
                            window.history.replaceState({}, '', newUrl.toString());
                        }
                        playSound('period');
                        showToast(getI18n('tokenRegenToast', '🔑 New security token generated!'));
                    }
                });
            });
        }

        // ----------------------------------------------------------------------
        // 5.1 Ações do Mobile Thumb Dock (Operador Rápido de Campo)
        // ----------------------------------------------------------------------
        if (dockHomeBtn) {
            dockHomeBtn.addEventListener('click', function(e) {
                e.preventDefault();
                vibrate(35);
                const btn = document.querySelector('[data-team="home"][data-action="add_score"]');
                if (btn) btn.click();
            });
        }

        if (dockAwayBtn) {
            dockAwayBtn.addEventListener('click', function(e) {
                e.preventDefault();
                vibrate(35);
                const btn = document.querySelector('[data-team="away"][data-action="add_score"]');
                if (btn) btn.click();
            });
        }

        if (dockClockBtn) {
            dockClockBtn.addEventListener('click', function(e) {
                e.preventDefault();
                vibrate(35);
                if (startBtn) startBtn.click();
            });
        }

        if (dockEventBtn) {
            dockEventBtn.addEventListener('click', function(e) {
                e.preventDefault();
                vibrate(35);
                if (openModalBtn) openModalBtn.click();
            });
        }

        // ----------------------------------------------------------------------
        // 6. Copiar Link do Operador
        // ----------------------------------------------------------------------
        if (copyShareBtn) {
            copyShareBtn.addEventListener('click', function() {
                vibrate(30);
                const url = this.getAttribute('data-url');
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(function() {
                        showToast(getI18n('linkCopiedToast', '📋 Operator link copied to clipboard!'));
                    });
                } else {
                    prompt(getI18n('copyLinkPrompt', 'Copy operator link:'), url);
                }
            });
        }

        // ----------------------------------------------------------------------
        // 7. Polling de Audiência ao Vivo & Conectividade na Consola do Operador
        // ----------------------------------------------------------------------
        function pollOperatorStats() {
            if (!scoreUrl) return;
            fetch(scoreUrl)
                .then(function(r) {
                    if (!r.ok) throw new Error('Network error');
                    return r.json();
                })
                .then(function(data) {
                    if (connStatus) {
                        connStatus.className = 'ssl-op-conn-dot connected';
                        connStatus.title = getI18n('connectedToServer', 'Connected to server');
                    }
                    if (opViewersTag && opViewersCount) {
                        const count = parseInt(data.viewers_count, 10) || 0;
                        if (count > 0 && (data.event_status === 'live' || !data.event_status)) {
                            opViewersTag.style.display = 'inline-flex';
                            opViewersCount.textContent = count.toLocaleString();
                        } else {
                            opViewersTag.style.display = 'none';
                        }
                    }
                })
                .catch(function() {
                    if (connStatus) {
                        connStatus.className = 'ssl-op-conn-dot disconnected';
                        connStatus.title = getI18n('disconnectedFromServer', 'Connection lost, retrying...');
                    }
                });
        }
        setInterval(pollOperatorStats, 6000);
        pollOperatorStats();
    });
})();
