(function () {
  'use strict';

  const copyBtn = document.getElementById('copy-installer-btn');
  const installerCmd = document.getElementById('installer-command');
  const copyStatus = document.getElementById('copy-status');

  if (copyBtn && installerCmd) {
    copyBtn.addEventListener('click', async () => {
      const cmdText = installerCmd.textContent.trim();
      const originalLabel = copyBtn.dataset.labelDefault || 'Copiar Comando';

      try {
        await navigator.clipboard.writeText(cmdText);
        copyBtn.textContent = '✓ Copiado!';
        if (copyStatus) {
          copyStatus.textContent = 'Comando do instalador copiado para a área de transferência.';
        }
      } catch (_err) {
        const range = document.createRange();
        range.selectNodeContents(installerCmd);
        const selection = window.getSelection();
        if (selection) {
          selection.removeAllRanges();
          selection.addRange(range);
        }
        copyBtn.textContent = 'Selecionado (Ctrl+C)';
      }

      window.setTimeout(() => {
        copyBtn.textContent = originalLabel;
        if (copyStatus) {
          copyStatus.textContent = '';
        }
      }, 2400);
    });
  }

  // Simulação leve de relógio no mockup respeitando prefers-reduced-motion
  const clockEl = document.getElementById('mockup-clock');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (clockEl && !reducedMotion) {
    let seconds = 42 * 60 + 18;
    window.setInterval(() => {
      seconds += 1;
      const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
      const secs = String(seconds % 60).padStart(2, '0');
      clockEl.textContent = `${mins}:${secs}`;
    }, 1000);
  }

  // Formulário "Fale Connosco" via WhatsApp com validação após interação e sincronização ARIA
  const quoteForm = document.getElementById('whatsapp-quote-form');
  if (quoteForm) {
    const WHATSAPP_NUMBER = '244955583402';
    const supportsUserInvalid =
      typeof CSS !== 'undefined' &&
      typeof CSS.supports === 'function' &&
      CSS.supports('selector(:user-invalid)');

    const feedbackEl = document.getElementById('whatsapp-form-feedback');
    const flagged = new WeakSet();
    const announced = new WeakSet();
    const fallbackDirty = new WeakMap();

    // Única live region cortês para anunciar erros ao sair de um campo sem interromper a leitura do próximo
    const announcer = document.createElement('div');
    announcer.setAttribute('aria-live', 'polite');
    announcer.classList.add('visually-hidden');
    document.body.append(announcer);
    let announceTimer;
    let announcedField;

    const spokenText = (node) => {
      const copy = node.cloneNode(true);
      copy.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
      copy
        .querySelectorAll('[role="img"][aria-label]')
        .forEach((n) => n.replaceWith(`${n.getAttribute('aria-label')}: `));
      return copy.textContent.replace(/\s+/g, ' ').trim();
    };

    const linkError = (el, shown) => {
      const errorId = el.dataset.error;
      if (!errorId) return;
      const ids = (el.getAttribute('aria-describedby') || '')
        .split(/\s+/)
        .filter((id) => id && id !== errorId);
      if (shown) ids.push(errorId);
      if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
      else el.removeAttribute('aria-describedby');
    };

    const announceError = (el) => {
      const errorEl = el.dataset.error ? document.getElementById(el.dataset.error) : null;
      if (!errorEl) return;
      const label = el.labels?.[0] ? `${spokenText(el.labels[0])}: ` : '';
      window.clearTimeout(announceTimer);
      announcer.textContent = '';
      announcedField = el;
      announceTimer = window.setTimeout(() => {
        announcer.textContent = label + spokenText(errorEl);
      }, 500);
    };

    const isFieldInvalidAfterInteraction = (el) => {
      if (supportsUserInvalid) {
        return el.matches(':user-invalid');
      }
      const state = fallbackDirty.get(el);
      if (!state || !state.hasBlurred) return false;
      const valid = el.validity.valid;
      el.classList.toggle('user-invalid-fallback', !valid);
      el.classList.toggle('user-valid-fallback', valid);
      return !valid;
    };

    const syncAria = (el, announce = false) => {
      if (!el?.matches?.('input, select, textarea')) return;
      const invalid = isFieldInvalidAfterInteraction(el);
      if (invalid) {
        if (announce && !announced.has(el)) {
          announceError(el);
          announced.add(el);
        }
        el.setAttribute('aria-invalid', 'true');
        linkError(el, true);
        flagged.add(el);
      } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
        el.setAttribute('aria-invalid', 'false');
        linkError(el, false);
        flagged.delete(el);
        announced.delete(el);
        if (announcedField === el) {
          window.clearTimeout(announceTimer);
          announcer.textContent = '';
        }
      }
    };

    const setLocalizedValidity = (el) => {
      if (!el?.setCustomValidity) return;
      if (el.validity.valueMissing && el.dataset.msgMissing) {
        el.setCustomValidity(el.dataset.msgMissing);
      } else if (el.validity.tooShort && el.dataset.msgShort) {
        el.setCustomValidity(el.dataset.msgShort);
      }
    };

    // Inicia todos os controlos do formulário com aria-invalid="false"
    quoteForm.querySelectorAll('input, select, textarea').forEach((el) => syncAria(el));

    quoteForm.addEventListener(
      'blur',
      (e) => {
        const el = e.target;
        if (!el?.matches?.('input, textarea')) return;
        if ((el.type === 'text' || el.tagName === 'TEXTAREA') && el.value.trim() !== el.value) {
          el.value = el.value.trim();
        }
        if (!supportsUserInvalid) {
          const state = fallbackDirty.get(el) || { hasInteracted: false, hasBlurred: false };
          if (state.hasInteracted) {
            state.hasBlurred = true;
            fallbackDirty.set(el, state);
          }
        }
        syncAria(el, true);
      },
      true
    );

    quoteForm.addEventListener('input', (e) => {
      const el = e.target;
      if (!el?.matches?.('input, select, textarea')) return;
      if (el.setCustomValidity) el.setCustomValidity('');
      if (!supportsUserInvalid) {
        const state = fallbackDirty.get(el) || { hasInteracted: false, hasBlurred: false };
        state.hasInteracted = true;
        fallbackDirty.set(el, state);
      }
      if (el.hasAttribute('aria-invalid')) syncAria(el);
    });

    quoteForm.addEventListener(
      'change',
      (e) => {
        const el = e.target;
        if (!el?.matches?.('input, select, textarea')) return;
        if (el.setCustomValidity) el.setCustomValidity('');
        if (!supportsUserInvalid) {
          const state = fallbackDirty.get(el) || { hasInteracted: false, hasBlurred: false };
          state.hasInteracted = true;
          state.hasBlurred = true;
          fallbackDirty.set(el, state);
        }
        syncAria(el, true);
      },
      true
    );

    quoteForm.addEventListener(
      'invalid',
      (e) => {
        const el = e.target;
        if (!el?.matches?.('input, select, textarea')) return;
        if (!supportsUserInvalid) {
          fallbackDirty.set(el, { hasInteracted: true, hasBlurred: true });
        }
        setLocalizedValidity(el);
        announced.add(el);
        syncAria(el);
      },
      true
    );

    quoteForm.addEventListener('reset', () => {
      window.setTimeout(() => {
        [...quoteForm.elements].forEach((el) => {
          if (el.setCustomValidity) el.setCustomValidity('');
          if (!supportsUserInvalid) {
            fallbackDirty.delete(el);
            el.classList.remove('user-invalid-fallback', 'user-valid-fallback');
          }
          syncAria(el);
        });
        if (feedbackEl) {
          feedbackEl.textContent = '';
          feedbackEl.classList.remove('is-visible');
        }
      });
    });

    quoteForm.addEventListener('submit', (e) => {
      e.preventDefault();

      // Normaliza espaços antes de validar e construir a mensagem
      quoteForm.querySelectorAll('input[type="text"], textarea').forEach((field) => {
        field.value = field.value.trim();
        if (field.setCustomValidity) field.setCustomValidity('');
      });

      if (!quoteForm.reportValidity()) {
        const firstInvalid = quoteForm.querySelector(':invalid');
        if (firstInvalid) firstInvalid.focus();
        return;
      }

      const formData = new FormData(quoteForm);
      const name = String(formData.get('name') || '').trim();
      const org = String(formData.get('organization') || '').trim();
      const topic = String(formData.get('topic') || 'Orçamento Plugin YetuStream PRO').trim();
      const message = String(formData.get('message') || '').trim();

      const lines = [
        'Olá YetuStream! Gostaria de entrar em contacto.',
        '',
        `*Nome:* ${name}`,
      ];
      if (org) {
        lines.push(`*Clube / Organização:* ${org}`);
      }
      lines.push(`*Assunto:* ${topic}`, '', '*Detalhes do pedido:*', message);

      const waUrl = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(lines.join('\n'))}`;
      window.open(waUrl, '_blank', 'noopener,noreferrer');

      if (feedbackEl) {
        feedbackEl.textContent = '';
        feedbackEl.append(
          document.createTextNode(
            'Pedido pronto! A abrir o WhatsApp (+244 955 583 402). Se a janela não abrir automaticamente, '
          )
        );
        const directLink = document.createElement('a');
        directLink.href = waUrl;
        directLink.target = '_blank';
        directLink.rel = 'noopener noreferrer';
        directLink.textContent = 'clique aqui para enviar no WhatsApp';
        feedbackEl.append(directLink, document.createTextNode('.'));
        feedbackEl.classList.add('is-visible');
      }
    });
  }
})();
