/**
 * KyandaStream Live — Consola do Operador de Partida (JS Controller)
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const app = document.getElementById('ssl-operator-app');
        if (!app) return;

        const eventId = app.getAttribute('data-event-id');
        const token = app.getAttribute('data-token');
        const restUrl = app.getAttribute('data-rest-url');
        const teamHome = app.getAttribute('data-team-home');
        const teamAway = app.getAttribute('data-team-away');

        let clockStatus = app.getAttribute('data-clock-status') || 'stopped';
        let currentMin = parseInt(app.getAttribute('data-clock-minute'), 10) || 0;
        let currentSec = parseInt(app.getAttribute('data-clock-seconds'), 10) || 0;
        let stoppageMin = parseInt(app.getAttribute('data-clock-stoppage'), 10) || 0;
        let startedAt = parseInt(app.getAttribute('data-clock-started'), 10) || 0;

        let clockInterval = null;

        // Elementos DOM
        const clockMinEl = document.getElementById('op-clock-min');
        const clockSecEl = document.getElementById('op-clock-sec');
        const stoppageBadge = document.getElementById('op-stoppage-badge');
        const stoppageNum = document.getElementById('op-stoppage-num');
        const startBtn = document.getElementById('op-clock-start-btn');
        const resetBtn = document.getElementById('op-clock-reset-btn');
        const scoreHomeEl = document.getElementById('op-score-home');
        const scoreAwayEl = document.getElementById('op-score-away');
        const periodDisplay = document.getElementById('op-period-display');
        const toast = document.getElementById('op-toast-msg');
        const timeline = document.getElementById('op-events-timeline');
        const noEventsMsg = document.getElementById('op-no-events-msg');

        // Modal de Evento
        const modal = document.getElementById('op-event-modal');
        const openModalBtn = document.getElementById('op-open-event-modal-btn');
        const closeModalBtn = document.getElementById('op-modal-close-btn');
        const saveModalBtn = document.getElementById('op-modal-save-btn');
        const modalMinute = document.getElementById('modal_ev_minute');

        // Feedback Tátil (Vibração no Telemóvel)
        function vibrate(ms) {
            if (navigator.vibrate) {
                try { navigator.vibrate(ms || 40); } catch (e) {}
            }
        }

        // Exibir Toast
        function showToast(msg) {
            if (!toast) return;
            toast.textContent = msg;
            toast.style.display = 'block';
            setTimeout(function() {
                toast.style.display = 'none';
            }, 3000);
        }

        // Formatar Dígitos com Zero à Esquerda
        function pad2(num) {
            return String(num).padStart(2, '0');
        }

        // Atualizar Dígitos do Cronómetro no DOM
        function renderClockUI() {
            if (clockMinEl) clockMinEl.textContent = pad2(currentMin);
            if (clockSecEl) clockSecEl.textContent = pad2(currentSec);

            if (stoppageBadge) {
                if (stoppageMin > 0) {
                    stoppageNum.textContent = stoppageMin;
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
                startBtn.textContent = '⏸️ PAUSAR CRONÓMETRO';
                startBtn.classList.add('is-running');
            }
            clockStatus = 'running';
        }

        function pauseLocalTimer() {
            if (clockInterval) clearInterval(clockInterval);
            clockInterval = null;
            if (startBtn) {
                startBtn.textContent = '▶️ INICIAR CRONÓMETRO';
                startBtn.classList.remove('is-running');
            }
            clockStatus = 'paused';
        }

        // Iniciar timer local se o estado inicial for running
        if (clockStatus === 'running') {
            startLocalTimer();
        }

        // ----------------------------------------------------------------------
        // Chamadas REST API Seguras (Com Token de Operador)
        // ----------------------------------------------------------------------
        function apiRequest(endpoint, payload) {
            const url = restUrl + endpoint;
            const headers = {
                'Content-Type': 'application/json',
                'X-SSL-Operator-Token': token
            };

            return fetch(url, {
                method: 'POST',
                headers: headers,
                body: JSON.stringify(payload)
            }).then(function(res) {
                if (!res.ok) throw new Error('Falha na resposta do servidor');
                return res.json();
            });
        }

        // ----------------------------------------------------------------------
        // 1. Ações do Cronómetro
        // ----------------------------------------------------------------------
        if (startBtn) {
            startBtn.addEventListener('click', function() {
                vibrate(50);
                const nextAction = (clockStatus === 'running') ? 'pause' : 'start';

                if (nextAction === 'start') {
                    startLocalTimer();
                } else {
                    pauseLocalTimer();
                }

                apiRequest('/operator/clock/' + eventId, {
                    action: nextAction,
                    minute: currentMin,
                    seconds: currentSec
                }).then(function(data) {
                    showToast(nextAction === 'start' ? '▶️ Cronómetro iniciado!' : '⏸️ Cronómetro pausado!');
                }).catch(function(err) {
                    showToast('⚠️ Erro ao sincronizar cronómetro');
                });
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                if (!confirm('Tem a certeza que pretende repor o cronómetro a 00:00?')) return;
                vibrate(60);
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
                    showToast('🔄 Cronómetro reposto a 00:00');
                });
            });
        }

        // Atalhos de Período
        document.querySelectorAll('.ssl-btn-period').forEach(function(btn) {
            btn.addEventListener('click', function() {
                vibrate(40);
                const period = this.getAttribute('data-period');
                const setMin = this.getAttribute('data-set-min');
                const autoStart = this.getAttribute('data-auto-start') === '1';

                document.querySelectorAll('.ssl-btn-period').forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');

                if (periodDisplay) periodDisplay.textContent = period;

                if (setMin !== null && setMin !== '') {
                    currentMin = parseInt(setMin, 10);
                    currentSec = 0;
                    renderClockUI();
                }

                if (autoStart) {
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
                    showToast('⚽ Período alterado para: ' + period);
                });
            });
        });

        // Botões de Compensação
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
                    showToast(val > 0 ? ('⏱️ +' + val + ' min de compensação') : 'Compensação removida');
                });
            });
        });

        // ----------------------------------------------------------------------
        // 2. Ações de Placar Rápido (+1 GOLO / -1)
        // ----------------------------------------------------------------------
        document.querySelectorAll('.ssl-btn-goal, .ssl-btn-sub-score').forEach(function(btn) {
            btn.addEventListener('click', function() {
                vibrate(70);
                const team = this.getAttribute('data-team');
                const action = this.getAttribute('data-action');
                const isAdd = (action === 'add_goal');

                const targetEl = (team === 'home') ? scoreHomeEl : scoreAwayEl;
                let currentVal = parseInt(targetEl.textContent, 10) || 0;

                if (isAdd) {
                    currentVal++;
                } else {
                    currentVal = Math.max(0, currentVal - 1);
                }
                targetEl.textContent = currentVal;

                // Animação de pulso no número
                targetEl.style.transform = 'scale(1.2)';
                targetEl.style.color = isAdd ? '#4ade80' : '#f87171';
                setTimeout(function() {
                    targetEl.style.transform = 'scale(1)';
                    targetEl.style.color = '#ffffff';
                }, 400);

                const payload = {};
                if (team === 'home') {
                    payload.score_home = currentVal;
                } else {
                    payload.score_away = currentVal;
                }

                apiRequest('/score/' + eventId, payload).then(function() {
                    const teamName = (team === 'home') ? teamHome : teamAway;
                    showToast(isAdd ? ('⚽ GOLO! ' + teamName) : 'Golo anulado');
                });
            });
        });

        // ----------------------------------------------------------------------
        // 3. Modal de Eventos da Partida
        // ----------------------------------------------------------------------
        if (openModalBtn) {
            openModalBtn.addEventListener('click', function() {
                vibrate(30);
                if (modalMinute) modalMinute.value = currentMin;
                if (modal) modal.style.display = 'flex';
            });
        }

        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', function() {
                if (modal) modal.style.display = 'none';
            });
        }

        if (saveModalBtn) {
            saveModalBtn.addEventListener('click', function() {
                vibrate(50);
                const evType = document.querySelector('input[name="modal_ev_type"]:checked').value;
                const evTeam = document.getElementById('modal_ev_team').value;
                const evMinute = parseInt(document.getElementById('modal_ev_minute').value, 10) || currentMin;
                const evPlayer = document.getElementById('modal_ev_player').value.trim() || 'Jogador';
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
                    if (modal) modal.style.display = 'none';
                    showToast('✅ Acontecimento registado!');
                    // Limpar campos
                    document.getElementById('modal_ev_player').value = '';
                    document.getElementById('modal_ev_extra').value = '';

                    // Adicionar ao topo da timeline visual
                    if (res.event) {
                        appendEventToTimeline(res.event);
                    }
                }).catch(function() {
                    showToast('⚠️ Erro ao registar acontecimento');
                });
            });
        }

        function appendEventToTimeline(ev) {
            if (noEventsMsg) noEventsMsg.style.display = 'none';
            const item = document.createElement('div');
            item.className = 'ssl-timeline-item';
            item.setAttribute('data-event-id', ev.id);

            const typeMap = {
                goal: '⚽ GOLO',
                yellow_card: '🟨 Amarelo',
                red_card: '🟥 Vermelho',
                sub: '🔄 Substituição'
            };

            const teamLabel = (ev.team === 'home') ? teamHome : teamAway;

            item.innerHTML =
                '<span class="ssl-ev-min">' + ev.minute + "\'</span>" +
                '<span class="ssl-ev-badge ssl-ev-' + ev.type + '">' + (typeMap[ev.type] || 'Evento') + '</span>' +
                '<span class="ssl-ev-text"><strong>' + teamLabel + ':</strong> ' + ev.player + (ev.extra_info ? ' <small>(' + ev.extra_info + ')</small>' : '') + '</span>' +
                '<button type="button" class="ssl-ev-delete-btn" data-id="' + ev.id + '" title="Remover">✕</button>';

            timeline.insertBefore(item, timeline.firstChild);
            attachDeleteHandler(item.querySelector('.ssl-ev-delete-btn'));
        }

        function attachDeleteHandler(btn) {
            if (!btn) return;
            btn.addEventListener('click', function() {
                if (!confirm('Remover este evento?')) return;
                const id = this.getAttribute('data-id');
                const parent = this.closest('.ssl-timeline-item');

                apiRequest('/operator/event/' + eventId, {
                    action: 'delete_event',
                    event_id: id
                }).then(function() {
                    if (parent) parent.remove();
                    showToast('Evento removido');
                });
            });
        }

        document.querySelectorAll('.ssl-ev-delete-btn').forEach(attachDeleteHandler);

        // Copiar Link WhatsApp
        const copyShareBtn = document.getElementById('op-copy-share-btn');
        if (copyShareBtn) {
            copyShareBtn.addEventListener('click', function() {
                vibrate(30);
                const url = this.getAttribute('data-url');
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(function() {
                        showToast('📋 Link do Operador copiado!');
                    });
                } else {
                    showToast('Link: ' + url);
                }
            });
        }
    });
})();
